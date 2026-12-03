<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Enums\MovementType;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockLedger;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Public Inventory boundary: goods of a failed delivery physically received back
 * (owner decision 2026-12-03, BR-ORD-14). Every unit the source sent to transit
 * leaves it and re-enters the warehouse it was dispatched from, at the cost it
 * left with (AR-VAL-07), back into the averaging pool. Rejected once the goods
 * were delivered instead.
 *
 * Runs in the caller's transaction. Lock order: cost pool, then the two
 * balances in ascending location id. Repeating it returns the original
 * warehouse movements.
 */
class ReturnTransitStock
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return list<StockMovement> warehouse return-in movements, ordered by variant id; signed_value is the restored cost
     */
    public function handle(string $sourceType, int $sourceId, ?string $sourceReference, string $businessDate, string $reason): array
    {
        if (! CalendarDate::isValid($businessDate) || trim($reason) === '') {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_dispatch'), 'STOCK_INVALID_DISPATCH');
        }

        return DB::transaction(function () use ($sourceType, $sourceId, $sourceReference, $businessDate, $reason) {
            $existing = $this->ledger->movementsFor($sourceType, $sourceId, MovementType::ReturnIn);

            if ($existing !== []) {
                return $existing;
            }

            $sent = collect($this->ledger->movementsFor($sourceType, $sourceId, MovementType::DispatchOut))->keyBy('variant_id');
            $dispatched = $this->ledger->movementsFor($sourceType, $sourceId, MovementType::DispatchIn);

            if ($dispatched === [] || $sent->count() !== count($dispatched)) {
                throw new BusinessRuleException(__('inventory::stock.errors.dispatch_not_found'), 'STOCK_DISPATCH_NOT_FOUND');
            }

            if ($this->ledger->movementsFor($sourceType, $sourceId, MovementType::DeliveryIssue) !== []) {
                throw new BusinessRuleException(__('inventory::stock.errors.already_delivered'), 'STOCK_ALREADY_DELIVERED');
            }

            $movements = [];

            foreach ($dispatched as $in) {
                $warehouseId = $sent[$in->variant_id]->location_id;
                $quantity = $in->signed_qty;
                $value = Decimal::of($in->signed_value);

                $pool = $this->ledger->lockCostPool($in->variant_id);
                $balances = $this->ledger->lockBalancePair($in->variant_id, $in->location_id, $warehouseId);
                $inTransit = $balances[$in->location_id];
                $stock = $balances[$warehouseId];

                if ($inTransit->on_hand < $quantity) {
                    throw new LogicException('Transit stock is lower than the dispatched quantity.');
                }

                $inTransit->on_hand -= $quantity;
                $inTransit->save();

                $this->ledger->writeMovement(
                    MovementType::ReturnOut, $inTransit, -$quantity, $value->negated(),
                    $sourceType, $sourceId, $sourceReference, $businessDate, $reason,
                );

                $this->ledger->returnToPool($pool, $quantity, $value);

                $stock->on_hand += $quantity;
                $stock->save();

                $movements[] = $this->ledger->writeMovement(
                    MovementType::ReturnIn, $stock, $quantity, $value,
                    $sourceType, $sourceId, $sourceReference, $businessDate, $reason,
                );
            }

            return $movements;
        });
    }
}
