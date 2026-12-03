<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\DTOs\StockReceipt;
use App\Modules\Inventory\DTOs\StockReceiptLine;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Enums\MovementType;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockLedger;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Public Inventory boundary: owned goods enter an active internal location
 * (owner decision 2026-12-02: one KOI warehouse).
 *
 * Per variant it raises the default-batch balance, adds quantity and value to the
 * moving-average cost pool (AR-VAL-02) and writes one immutable movement. Runs in
 * the caller's transaction. Repeating the same source returns the original
 * movements without changing stock.
 */
class ReceiveOwnedStock
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return list<StockMovement>
     */
    public function handle(StockReceipt $receipt): array
    {
        $this->validate($receipt);

        return DB::transaction(function () use ($receipt) {
            $existing = $this->existingMovements($receipt);

            if ($existing !== []) {
                return $existing;
            }

            $location = StockLocation::query()->sharedLock()->find($receipt->locationId);

            if ($location === null || ! $location->isActive() || $location->type !== LocationType::Internal) {
                throw new BusinessRuleException(__('inventory::stock.errors.location_not_receivable'), 'STOCK_LOCATION_NOT_RECEIVABLE');
            }

            $lines = $receipt->lines;
            usort($lines, fn (StockReceiptLine $a, StockReceiptLine $b) => $a->variantId <=> $b->variantId);

            $locked = [];

            foreach ($lines as $line) {
                $locked[$line->variantId] = [
                    $this->ledger->lockCostPool($line->variantId),
                    $this->ledger->lockDefaultBalance($line->variantId, $location->id),
                ];
            }

            // Checked under the pool locks, so no outflow can slip in between.
            $this->ledger->assertNoOutflowAfterDate(array_keys($locked), $receipt->businessDate);

            $movements = [];

            foreach ($lines as $line) {
                [$pool, $balance] = $locked[$line->variantId];

                $value = Decimal::of($line->value);
                $newQty = $pool->active_qty + $line->quantity;
                $newValue = Decimal::of($pool->active_value)->plus($value);

                $pool->active_qty = $newQty;
                $pool->active_value = Decimal::cost($newValue);
                $pool->average_cost = Decimal::cost($newValue->dividedBy($newQty, Decimal::COST_SCALE, Decimal::rounding()));
                $pool->save();

                $balance->on_hand += $line->quantity;
                $balance->save();

                $movement = new StockMovement;
                $movement->variant_id = $line->variantId;
                $movement->location_id = $location->id;
                $movement->batch_id = $balance->batch_id;
                $movement->signed_qty = $line->quantity;
                $movement->signed_value = Decimal::cost($value);
                $movement->unit_cost = Decimal::cost($value->dividedBy($line->quantity, Decimal::COST_SCALE, Decimal::rounding()));
                $movement->movement_type = MovementType::PurchaseReceipt;
                $movement->source_type = $receipt->sourceType;
                $movement->source_id = $receipt->sourceId;
                $movement->source_reference = $receipt->sourceReference;
                $movement->operation_key = $receipt->sourceType.':'.$receipt->sourceId.':'.$line->variantId.':receipt';
                $movement->business_date = $receipt->businessDate;
                $movement->actor_id = Auth::id();
                $movement->save();

                $movements[] = $movement;
            }

            return $movements;
        });
    }

    private function validate(StockReceipt $receipt): void
    {
        $valid = $receipt->sourceType !== '' && mb_strlen($receipt->sourceType) <= 100
            && $receipt->sourceId > 0
            && CalendarDate::isValid($receipt->businessDate)
            && $receipt->lines !== [];

        $variantIds = [];

        foreach ($receipt->lines as $line) {
            $valid = $valid
                && $line instanceof StockReceiptLine
                && $line->variantId > 0
                && $line->quantity > 0
                && Decimal::isValid($line->value, Decimal::COST_SCALE)
                && Decimal::of($line->value)->isPositive();

            if (! $valid) {
                break;
            }

            $variantIds[] = $line->variantId;
        }

        if (! $valid || count($variantIds) !== count(array_unique($variantIds))) {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_receipt'), 'STOCK_INVALID_RECEIPT');
        }
    }

    /**
     * @return list<StockMovement>
     */
    private function existingMovements(StockReceipt $receipt): array
    {
        return StockMovement::query()
            ->where('source_type', $receipt->sourceType)
            ->where('source_id', $receipt->sourceId)
            ->where('movement_type', MovementType::PurchaseReceipt->value)
            ->orderBy('variant_id')
            ->get()
            ->all();
    }
}
