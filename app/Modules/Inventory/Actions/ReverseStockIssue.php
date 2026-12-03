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

/**
 * Public Inventory boundary: exact undo of a sale issue (sale cancellation, owner
 * decision 2026-12-03). The units return to the same location at the cost they
 * left with (like a saleable return, AR-VAL-07), so no other cost is rewritten.
 * Runs in the caller's transaction; repeating it returns the original movements.
 */
class ReverseStockIssue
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
            $issues = $this->movements($sourceType, $sourceId, MovementType::SaleIssue);

            if ($issues === []) {
                throw new BusinessRuleException(__('inventory::stock.errors.issue_not_found'), 'STOCK_ISSUE_NOT_FOUND');
            }

            $existing = $this->movements($sourceType, $sourceId, MovementType::SaleIssueReversal);

            if ($existing !== []) {
                return $existing;
            }

            $locked = [];

            foreach ($issues as $issue) {
                $locked[$issue->id] = [
                    $this->ledger->lockCostPool($issue->variant_id),
                    $this->ledger->lockDefaultBalance($issue->variant_id, $issue->location_id),
                ];
            }

            $reversals = [];

            foreach ($issues as $issue) {
                [$pool, $balance] = $locked[$issue->id];
                $quantity = -$issue->signed_qty;
                $value = Decimal::of($issue->signed_value)->negated();
                $this->ledger->returnToPool($pool, $quantity, $value);

                $balance->on_hand += $quantity;
                $balance->save();

                $movement = new StockMovement;
                $movement->variant_id = $issue->variant_id;
                $movement->location_id = $issue->location_id;
                $movement->batch_id = $issue->batch_id;
                $movement->signed_qty = $quantity;
                $movement->signed_value = Decimal::cost($value);
                $movement->unit_cost = $issue->unit_cost;
                $movement->movement_type = MovementType::SaleIssueReversal;
                $movement->source_type = $sourceType;
                $movement->source_id = $sourceId;
                $movement->source_reference = $issue->source_reference;
                $movement->operation_key = $sourceType.':'.$sourceId.':'.$issue->variant_id.':issue_reversal';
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
