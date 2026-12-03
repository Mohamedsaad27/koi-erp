<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\DTOs\StockIssueLine;
use App\Modules\Inventory\DTOs\StockReservationRequest;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Enums\ReservationStatus;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Inventory\Services\StockLedger;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Holds free owned units for a source document, all or nothing (owner decision
 * 2026-12-03): every line is reserved in full, or nothing is written and the
 * caller gets false (the order waits for purchase). Reservations consume
 * availability, not ownership; no stock movement is written (BR-INV-12).
 *
 * Runs inside the caller's transaction. Rows are locked pool then balance,
 * variants in ascending id, like every other stock action. Repeating the call
 * for a source that already holds reservations returns true without change.
 */
class ReserveStock
{
    public function __construct(private readonly StockLedger $ledger) {}

    public function handle(StockReservationRequest $request): bool
    {
        $this->validate($request);

        return DB::transaction(function () use ($request) {
            $exists = StockReservation::query()
                ->where('source_type', $request->sourceType)
                ->where('source_id', $request->sourceId)
                ->exists();

            if ($exists) {
                return true;
            }

            $location = StockLocation::query()->sharedLock()->find($request->locationId);

            if ($location === null || ! $location->isActive() || $location->type !== LocationType::Internal) {
                throw new BusinessRuleException(__('inventory::stock.errors.location_not_issuable'), 'STOCK_LOCATION_NOT_ISSUABLE');
            }

            $lines = $request->lines;
            usort($lines, fn (StockIssueLine $a, StockIssueLine $b) => $a->variantId <=> $b->variantId);

            $balances = [];

            foreach ($lines as $line) {
                $this->ledger->lockCostPool($line->variantId);
                $balances[$line->variantId] = $this->ledger->lockDefaultBalance($line->variantId, $location->id);
            }

            foreach ($lines as $line) {
                $balance = $balances[$line->variantId];

                if ($balance->on_hand - $balance->reserved < $line->quantity) {
                    return false;
                }
            }

            foreach ($lines as $line) {
                $balance = $balances[$line->variantId];
                $balance->reserved += $line->quantity;
                $balance->save();

                $reservation = new StockReservation;
                $reservation->variant_id = $line->variantId;
                $reservation->location_id = $location->id;
                $reservation->batch_id = $balance->batch_id;
                $reservation->quantity = $line->quantity;
                $reservation->source_type = $request->sourceType;
                $reservation->source_id = $request->sourceId;
                $reservation->source_reference = $request->sourceReference;
                $reservation->status = ReservationStatus::Active;
                $reservation->created_by = Auth::id();
                $reservation->save();
            }

            return true;
        });
    }

    private function validate(StockReservationRequest $request): void
    {
        $valid = $request->sourceType !== '' && mb_strlen($request->sourceType) <= 100
            && $request->sourceId > 0
            && $request->lines !== [];

        $variantIds = [];

        foreach ($request->lines as $line) {
            $valid = $valid && $line instanceof StockIssueLine && $line->variantId > 0 && $line->quantity > 0;

            if (! $valid) {
                break;
            }

            $variantIds[] = $line->variantId;
        }

        if (! $valid || count($variantIds) !== count(array_unique($variantIds))) {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_reservation'), 'STOCK_INVALID_RESERVATION');
        }
    }
}
