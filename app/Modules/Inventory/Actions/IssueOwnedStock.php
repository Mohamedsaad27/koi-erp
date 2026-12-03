<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\DTOs\StockIssue;
use App\Modules\Inventory\DTOs\StockIssueLine;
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
 * Public Inventory boundary: owned goods leave an internal location for a sale
 * (Phase 4A wholesale cash sale, owner decision 2026-12-03).
 *
 * Per variant, under the cost-pool and balance locks, it checks free stock (on
 * hand minus reserved), takes the units out at the moving average (AR-VAL-05)
 * and writes one immutable negative movement. The issued value is rounded half-up
 * to two decimals and the last units take the pool's exact residual (AR-VAL-09),
 * so pool values stay in whole piastres and reconcile with the Owned inventory
 * ledger account. Runs in the caller's transaction; repeating the same source
 * returns the original movements without changing stock.
 */
class IssueOwnedStock
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return list<StockMovement> one per variant, ordered by variant id; signed_value is minus the issued cost
     */
    public function handle(StockIssue $issue): array
    {
        $this->validate($issue);

        return DB::transaction(function () use ($issue) {
            $existing = $this->existingMovements($issue);

            if ($existing !== []) {
                return $existing;
            }

            $location = StockLocation::query()->sharedLock()->find($issue->locationId);

            if ($location === null || ! $location->isActive() || $location->type !== LocationType::Internal) {
                throw new BusinessRuleException(__('inventory::stock.errors.location_not_issuable'), 'STOCK_LOCATION_NOT_ISSUABLE');
            }

            $lines = $issue->lines;
            usort($lines, fn (StockIssueLine $a, StockIssueLine $b) => $a->variantId <=> $b->variantId);

            $locked = [];

            foreach ($lines as $line) {
                $locked[$line->variantId] = [
                    $this->ledger->lockCostPool($line->variantId),
                    $this->ledger->lockDefaultBalance($line->variantId, $location->id),
                ];
            }

            // Checked under the pool locks, so no receipt can slip in between.
            $this->ledger->assertNoInflowAfterDate(array_keys($locked), $issue->businessDate);

            $movements = [];

            foreach ($lines as $line) {
                [$pool, $balance] = $locked[$line->variantId];

                if ($balance->on_hand - $balance->reserved < $line->quantity || $pool->active_qty < $line->quantity) {
                    throw new BusinessRuleException(__('inventory::stock.errors.insufficient_stock'), 'STOCK_INSUFFICIENT');
                }

                $value = $this->ledger->takeFromPool($pool, $line->quantity);

                $balance->on_hand -= $line->quantity;
                $balance->save();

                $movement = new StockMovement;
                $movement->variant_id = $line->variantId;
                $movement->location_id = $location->id;
                $movement->batch_id = $balance->batch_id;
                $movement->signed_qty = -$line->quantity;
                $movement->signed_value = Decimal::cost($value->negated());
                $movement->unit_cost = Decimal::cost($value->dividedBy($line->quantity, Decimal::COST_SCALE, Decimal::rounding()));
                $movement->movement_type = MovementType::SaleIssue;
                $movement->source_type = $issue->sourceType;
                $movement->source_id = $issue->sourceId;
                $movement->source_reference = $issue->sourceReference;
                $movement->operation_key = $issue->sourceType.':'.$issue->sourceId.':'.$line->variantId.':issue';
                $movement->business_date = $issue->businessDate;
                $movement->actor_id = Auth::id();
                $movement->save();

                $movements[] = $movement;
            }

            return $movements;
        });
    }

    private function validate(StockIssue $issue): void
    {
        $valid = $issue->sourceType !== '' && mb_strlen($issue->sourceType) <= 100
            && $issue->sourceId > 0
            && CalendarDate::isValid($issue->businessDate)
            && $issue->lines !== [];

        $variantIds = [];

        foreach ($issue->lines as $line) {
            $valid = $valid && $line instanceof StockIssueLine && $line->variantId > 0 && $line->quantity > 0;

            if (! $valid) {
                break;
            }

            $variantIds[] = $line->variantId;
        }

        if (! $valid || count($variantIds) !== count(array_unique($variantIds))) {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_issue'), 'STOCK_INVALID_ISSUE');
        }
    }

    /**
     * @return list<StockMovement>
     */
    private function existingMovements(StockIssue $issue): array
    {
        return StockMovement::query()
            ->where('source_type', $issue->sourceType)
            ->where('source_id', $issue->sourceId)
            ->where('movement_type', MovementType::SaleIssue->value)
            ->orderBy('variant_id')
            ->get()
            ->all();
    }
}
