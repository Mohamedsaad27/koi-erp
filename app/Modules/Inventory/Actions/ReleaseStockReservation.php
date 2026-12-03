<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Enums\ReservationStatus;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Inventory\Services\StockLedger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Gives a source document's held units back to free stock (BR-INV-06). Only
 * active reservations are released, each once; repeating the call changes
 * nothing. Runs inside the caller's transaction with the usual lock order.
 */
class ReleaseStockReservation
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return int number of reservation lines released
     */
    public function handle(string $sourceType, int $sourceId, string $reason): int
    {
        return DB::transaction(function () use ($sourceType, $sourceId, $reason) {
            $variantIds = StockReservation::query()
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('status', ReservationStatus::Active->value)
                ->orderBy('variant_id')
                ->pluck('variant_id')
                ->all();

            $released = 0;

            foreach ($variantIds as $variantId) {
                $this->ledger->lockCostPool($variantId);

                $reservation = StockReservation::query()
                    ->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->where('variant_id', $variantId)
                    ->lockForUpdate()
                    ->first();

                if ($reservation === null || $reservation->status !== ReservationStatus::Active) {
                    continue;
                }

                $balance = $this->ledger->lockDefaultBalance($variantId, $reservation->location_id);
                $balance->reserved -= $reservation->quantity;
                $balance->save();

                $reservation->status = ReservationStatus::Released;
                $reservation->released_at = now();
                $reservation->released_by = Auth::id();
                $reservation->release_reason = mb_substr($reason, 0, 500);
                $reservation->save();

                $released++;
            }

            return $released;
        });
    }
}
