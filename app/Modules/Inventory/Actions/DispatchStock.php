<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\DTOs\StockIssue;
use App\Modules\Inventory\DTOs\StockIssueLine;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Enums\MovementType;
use App\Modules\Inventory\Enums\ReservationStatus;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Inventory\Services\StockLedger;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\DB;

/**
 * Public Inventory boundary: reserved goods handed to a courier (COD dispatch,
 * owner decision 2026-12-03). The source's active reservations are consumed
 * once and must match the requested lines exactly. Per variant the units leave
 * the warehouse at the moving average (AR-VAL-05, last units take the residual)
 * and enter the system transit location at that same fixed cost, so later
 * purchases never change it (AR-VAL-06, DC-01 resolved for outbound transit).
 *
 * Runs in the caller's transaction. Lock order: cost pool, reservation, then
 * the two balances in ascending location id. Repeating the same source returns
 * the original dispatch-out movements without changing stock.
 */
class DispatchStock
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return list<StockMovement> warehouse dispatch-out movements, ordered by variant id; signed_value is minus the dispatched cost
     */
    public function handle(StockIssue $dispatch): array
    {
        $this->validate($dispatch);

        return DB::transaction(function () use ($dispatch) {
            $existing = $this->ledger->movementsFor($dispatch->sourceType, $dispatch->sourceId, MovementType::DispatchOut);

            if ($existing !== []) {
                return $existing;
            }

            $warehouse = StockLocation::query()->sharedLock()->find($dispatch->locationId);

            if ($warehouse === null || ! $warehouse->isActive() || $warehouse->type !== LocationType::Internal) {
                throw new BusinessRuleException(__('inventory::stock.errors.location_not_issuable'), 'STOCK_LOCATION_NOT_ISSUABLE');
            }

            $transit = $this->ledger->transitLocation();

            $lines = $dispatch->lines;
            usort($lines, fn (StockIssueLine $a, StockIssueLine $b) => $a->variantId <=> $b->variantId);

            $activeCount = StockReservation::query()
                ->where('source_type', $dispatch->sourceType)
                ->where('source_id', $dispatch->sourceId)
                ->where('status', ReservationStatus::Active->value)
                ->count();

            if ($activeCount !== count($lines)) {
                $this->mismatch();
            }

            $locked = [];

            foreach ($lines as $line) {
                $pool = $this->ledger->lockCostPool($line->variantId);

                $reservation = StockReservation::query()
                    ->where('source_type', $dispatch->sourceType)
                    ->where('source_id', $dispatch->sourceId)
                    ->where('variant_id', $line->variantId)
                    ->lockForUpdate()
                    ->first();

                $matches = $reservation !== null
                    && $reservation->status === ReservationStatus::Active
                    && $reservation->quantity === $line->quantity
                    && $reservation->location_id === $warehouse->id;

                if (! $matches) {
                    $this->mismatch();
                }

                $balances = $this->ledger->lockBalancePair($line->variantId, $warehouse->id, $transit->id);
                $locked[$line->variantId] = [$pool, $reservation, $balances[$warehouse->id], $balances[$transit->id]];
            }

            // Checked under the pool locks, so no receipt can slip in between.
            $this->ledger->assertNoInflowAfterDate(array_keys($locked), $dispatch->businessDate);

            $movements = [];

            foreach ($lines as $line) {
                [$pool, $reservation, $stock, $inTransit] = $locked[$line->variantId];

                if ($stock->reserved < $line->quantity || $pool->active_qty < $line->quantity) {
                    throw new BusinessRuleException(__('inventory::stock.errors.insufficient_stock'), 'STOCK_INSUFFICIENT');
                }

                $value = $this->ledger->takeFromPool($pool, $line->quantity);

                $stock->on_hand -= $line->quantity;
                $stock->reserved -= $line->quantity;
                $stock->save();

                $inTransit->on_hand += $line->quantity;
                $inTransit->save();

                $reservation->status = ReservationStatus::Consumed;
                $reservation->consumed_at = now();
                $reservation->save();

                $movements[] = $this->ledger->writeMovement(
                    MovementType::DispatchOut, $stock, -$line->quantity, $value->negated(),
                    $dispatch->sourceType, $dispatch->sourceId, $dispatch->sourceReference, $dispatch->businessDate,
                );

                $this->ledger->writeMovement(
                    MovementType::DispatchIn, $inTransit, $line->quantity, $value,
                    $dispatch->sourceType, $dispatch->sourceId, $dispatch->sourceReference, $dispatch->businessDate,
                );
            }

            return $movements;
        });
    }

    private function validate(StockIssue $dispatch): void
    {
        $valid = $dispatch->sourceType !== '' && mb_strlen($dispatch->sourceType) <= 100
            && $dispatch->sourceId > 0
            && CalendarDate::isValid($dispatch->businessDate)
            && $dispatch->lines !== [];

        $variantIds = [];

        foreach ($dispatch->lines as $line) {
            $valid = $valid && $line instanceof StockIssueLine && $line->variantId > 0 && $line->quantity > 0;

            if (! $valid) {
                break;
            }

            $variantIds[] = $line->variantId;
        }

        if (! $valid || count($variantIds) !== count(array_unique($variantIds))) {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_dispatch'), 'STOCK_INVALID_DISPATCH');
        }
    }

    private function mismatch(): never
    {
        throw new BusinessRuleException(__('inventory::stock.errors.reservation_mismatch'), 'STOCK_RESERVATION_MISMATCH');
    }
}
