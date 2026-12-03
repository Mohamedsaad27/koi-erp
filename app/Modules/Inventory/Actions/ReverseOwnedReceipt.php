<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Enums\MovementType;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockLedger;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Public Inventory boundary: exact undo of an owned-stock receipt (purchase
 * cancellation, owner decision 2026-12-02).
 *
 * Removes each received quantity at the receipt's own value. The moving average
 * stays exact only while no outflow of those variants happened after the receipt
 * (later receipts and their exact reversals are fine), so that case is rejected,
 * as is a receipt whose units are no longer free in the location. Runs in the
 * caller's transaction; repeating it returns the original reversal movements.
 */
class ReverseOwnedReceipt
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return list<StockMovement>
     */
    public function handle(string $sourceType, int $sourceId, string $businessDate, string $reason): array
    {
        if (! CalendarDate::isValid($businessDate) || trim($reason) === '') {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_reversal'), 'STOCK_INVALID_REVERSAL');
        }

        return DB::transaction(function () use ($sourceType, $sourceId, $businessDate, $reason) {
            $receipts = $this->movements($sourceType, $sourceId, MovementType::PurchaseReceipt);

            if ($receipts === []) {
                throw new BusinessRuleException(__('inventory::stock.errors.receipt_not_found'), 'STOCK_RECEIPT_NOT_FOUND');
            }

            $existing = $this->movements($sourceType, $sourceId, MovementType::PurchaseReversal);

            if ($existing !== []) {
                return $existing;
            }

            $pools = [];
            $balances = [];

            foreach ($receipts as $receipt) {
                $pools[$receipt->id] = $this->ledger->lockCostPool($receipt->variant_id);
                $balances[$receipt->id] = $this->ledger->lockDefaultBalance($receipt->variant_id, $receipt->location_id);
            }

            $this->ledger->assertNoOutflowAfterMovement(
                array_map(fn (StockMovement $movement) => $movement->variant_id, $receipts),
                max(array_map(fn (StockMovement $movement) => $movement->id, $receipts)),
            );

            $reversals = [];

            foreach ($receipts as $receipt) {
                $pool = $pools[$receipt->id];
                $balance = $balances[$receipt->id];
                $value = Decimal::of($receipt->signed_value);
                $newValue = Decimal::of($pool->active_value)->minus($value);

                if ($balance->on_hand - $balance->reserved < $receipt->signed_qty
                    || $pool->active_qty < $receipt->signed_qty
                    || $newValue->isNegative()) {
                    throw new BusinessRuleException(__('inventory::stock.errors.insufficient_for_reversal'), 'STOCK_INSUFFICIENT_FOR_REVERSAL');
                }

                $newQty = $pool->active_qty - $receipt->signed_qty;

                if ($newQty === 0 && ! $newValue->isZero()) {
                    throw new LogicException('Cost pool would keep value without quantity.');
                }

                $pool->active_qty = $newQty;
                $pool->active_value = Decimal::cost($newValue);
                $pool->average_cost = $newQty === 0
                    ? Decimal::cost('0')
                    : Decimal::cost($newValue->dividedBy($newQty, Decimal::COST_SCALE, Decimal::rounding()));
                $pool->save();

                $balance->on_hand -= $receipt->signed_qty;
                $balance->save();

                $movement = new StockMovement;
                $movement->variant_id = $receipt->variant_id;
                $movement->location_id = $receipt->location_id;
                $movement->batch_id = $receipt->batch_id;
                $movement->signed_qty = -$receipt->signed_qty;
                $movement->signed_value = Decimal::cost($value->negated());
                $movement->unit_cost = $receipt->unit_cost;
                $movement->movement_type = MovementType::PurchaseReversal;
                $movement->source_type = $sourceType;
                $movement->source_id = $sourceId;
                $movement->source_reference = $receipt->source_reference;
                $movement->operation_key = $sourceType.':'.$sourceId.':'.$receipt->variant_id.':reversal';
                $movement->business_date = $businessDate;
                $movement->actor_id = Auth::id();
                $movement->reason = mb_substr($reason, 0, 500);
                $movement->save();

                $reversals[] = $movement;
            }

            return $reversals;
        });
    }

    /**
     * @return list<StockMovement>
     */
    private function movements(string $sourceType, int $sourceId, MovementType $type): array
    {
        return StockMovement::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('movement_type', $type->value)
            ->orderBy('variant_id')
            ->get()
            ->all();
    }
}
