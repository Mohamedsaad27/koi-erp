<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\DTOs\StockReturn;
use App\Modules\Inventory\DTOs\StockReturnLine;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Enums\MovementType;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockLedger;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\DB;

/**
 * Public Inventory boundary: goods of a customer return, received and inspected
 * in one step (owner decisions 2026-12-03, BR-RET-04, AR-VAL-07).
 *
 * - Saleable units re-enter the warehouse at the cost they left with and go back
 *   into the averaging pool. A pool inflow dated before a later outflow of the
 *   variant would change cost already consumed, so it is refused.
 * - Damaged units enter the system returns location at that cost and are written
 *   off at once (net zero there); the averaging pool is not touched.
 *
 * Runs in the caller's transaction. Lock order: cost pool, then balances in
 * ascending location id, variants in ascending id. Repeating it for the same
 * source returns the original movements.
 */
class RestockReturn
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return list<StockMovement> restock and write-off movements, ordered by variant id
     */
    public function handle(StockReturn $return): array
    {
        $lines = $this->validLines($return);

        return DB::transaction(function () use ($return, $lines) {
            $existing = $this->existing($return);

            if ($existing !== []) {
                return $existing;
            }

            $warehouse = StockLocation::query()->sharedLock()->find($return->warehouseId);

            if ($warehouse === null || ! $warehouse->isActive() || $warehouse->type !== LocationType::Internal) {
                throw new BusinessRuleException(__('inventory::stock.errors.location_not_receivable'), 'STOCK_LOCATION_NOT_RECEIVABLE');
            }

            $saleableIds = array_values(array_unique(array_map(
                fn (StockReturnLine $line) => $line->variantId,
                array_filter($lines, fn (StockReturnLine $line) => ! $line->damaged),
            )));

            if ($saleableIds !== []) {
                try {
                    $this->ledger->assertNoOutflowAfterDate($saleableIds, $return->businessDate);
                } catch (BusinessRuleException) {
                    throw new BusinessRuleException(__('inventory::stock.errors.backdated_return'), 'STOCK_BACKDATED_RETURN');
                }
            }

            $returnsLocation = null;
            $movements = [];

            foreach ($this->byVariant($lines) as $variantId => $variantLines) {
                $pool = $this->ledger->lockCostPool($variantId);
                $hasDamaged = array_filter($variantLines, fn (StockReturnLine $line) => $line->damaged) !== [];

                if ($hasDamaged) {
                    $returnsLocation ??= $this->ledger->returnsLocation();
                    $balances = $this->ledger->lockBalancePair($variantId, $warehouse->id, $returnsLocation->id);
                } else {
                    $balances = [$warehouse->id => $this->ledger->lockDefaultBalance($variantId, $warehouse->id)];
                }

                foreach ($variantLines as $line) {
                    $value = Decimal::of($line->value);

                    if (! $line->damaged) {
                        $this->ledger->returnToPool($pool, $line->quantity, $value);

                        $stock = $balances[$warehouse->id];
                        $stock->on_hand += $line->quantity;
                        $stock->save();

                        $movements[] = $this->ledger->writeMovement(
                            MovementType::SalesReturnRestock, $stock, $line->quantity, $value,
                            $return->sourceType, $return->sourceId, $return->sourceReference, $return->businessDate, $return->reason,
                        );

                        continue;
                    }

                    // In and straight out again: the trail shows the damaged units came back and were written off.
                    $damaged = $balances[$returnsLocation->id];
                    $this->ledger->writeMovement(
                        MovementType::SalesReturnDamagedIn, $damaged, $line->quantity, $value,
                        $return->sourceType, $return->sourceId, $return->sourceReference, $return->businessDate, $return->reason,
                    );
                    $movements[] = $this->ledger->writeMovement(
                        MovementType::SalesReturnWriteOff, $damaged, -$line->quantity, $value->negated(),
                        $return->sourceType, $return->sourceId, $return->sourceReference, $return->businessDate, $return->reason,
                    );
                }
            }

            return $movements;
        });
    }

    /**
     * @return list<StockReturnLine>
     */
    private function validLines(StockReturn $return): array
    {
        $valid = $return->warehouseId > 0
            && $return->sourceType !== ''
            && $return->sourceId > 0
            && trim($return->reason) !== ''
            && CalendarDate::isValid($return->businessDate)
            && $return->lines !== [];

        $seen = [];

        foreach ($return->lines as $line) {
            $key = $line instanceof StockReturnLine ? $line->variantId.':'.($line->damaged ? 'd' : 's') : null;

            $valid = $valid
                && $key !== null
                && $line->variantId > 0
                && $line->quantity > 0
                && Decimal::isValid($line->value, Decimal::COST_SCALE)
                && ! Decimal::of($line->value)->isNegative()
                && ! isset($seen[$key]);

            if ($key !== null) {
                $seen[$key] = true;
            }
        }

        if (! $valid) {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_return'), 'STOCK_INVALID_RETURN');
        }

        return $return->lines;
    }

    /**
     * Lines grouped by variant in ascending id (the shared lock order), saleable first.
     *
     * @param  list<StockReturnLine>  $lines
     * @return array<int, list<StockReturnLine>>
     */
    private function byVariant(array $lines): array
    {
        $grouped = [];

        foreach ($lines as $line) {
            $grouped[$line->variantId][] = $line;
        }

        ksort($grouped);

        foreach ($grouped as &$variantLines) {
            usort($variantLines, fn (StockReturnLine $a, StockReturnLine $b) => $a->damaged <=> $b->damaged);
        }

        return $grouped;
    }

    /**
     * @return list<StockMovement>
     */
    private function existing(StockReturn $return): array
    {
        return StockMovement::query()
            ->where('source_type', $return->sourceType)
            ->where('source_id', $return->sourceId)
            ->whereIn('movement_type', [MovementType::SalesReturnRestock->value, MovementType::SalesReturnWriteOff->value])
            ->orderBy('variant_id')
            ->orderBy('id')
            ->get()
            ->all();
    }
}
