<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Enums\MovementType;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\StockBalance;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Row locking and outflow checks shared by Inventory's stock actions.
 *
 * Lock order is always: cost pool of a variant, then its balance rows, variants
 * in ascending id. Each row is locked FOR UPDATE first and inserted only when it
 * does not exist yet (same shape as Shared NextNumber): an insert that hits an
 * existing key takes a shared lock, and two callers upgrading shared locks
 * deadlock.
 */
class StockLedger
{
    public function lockCostPool(int $variantId): CostPool
    {
        $this->assertInTransaction();

        $find = fn () => CostPool::query()->where('variant_id', $variantId)->lockForUpdate()->first();

        $pool = $find();

        if ($pool === null) {
            DB::table('inventory_cost_pools')->insertOrIgnore([
                'variant_id' => $variantId,
                'active_qty' => 0,
                'active_value' => '0',
                'average_cost' => '0',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $pool = $find();
        }

        return $pool ?? throw new LogicException('Cost pool row could not be created.');
    }

    /**
     * Locked balance of the variant's default batch at the location (created on first use).
     */
    public function lockDefaultBalance(int $variantId, int $locationId): StockBalance
    {
        $this->assertInTransaction();

        $findBatchId = fn () => InventoryBatch::query()
            ->where('variant_id', $variantId)
            ->where('location_id', $locationId)
            ->where('batch_key', InventoryBatch::DEFAULT_KEY)
            ->lockForUpdate()
            ->value('id');

        $batchId = $findBatchId();

        if ($batchId === null) {
            DB::table('inventory_batches')->insertOrIgnore([
                'variant_id' => $variantId,
                'location_id' => $locationId,
                'batch_key' => InventoryBatch::DEFAULT_KEY,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $batchId = $findBatchId() ?? throw new LogicException('Default batch row could not be created.');
        }

        $findBalance = fn () => StockBalance::query()
            ->where('variant_id', $variantId)
            ->where('location_id', $locationId)
            ->where('batch_id', $batchId)
            ->lockForUpdate()
            ->first();

        $balance = $findBalance();

        if ($balance === null) {
            DB::table('stock_balances')->insertOrIgnore([
                'variant_id' => $variantId,
                'location_id' => $locationId,
                'batch_id' => $batchId,
                'on_hand' => 0,
                'reserved' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $balance = $findBalance();
        }

        return $balance ?? throw new LogicException('Stock balance row could not be created.');
    }

    /**
     * Rejects a receipt dated before an existing outflow of any of the variants:
     * it would change the average cost that outflow already consumed.
     *
     * @param  list<int>  $variantIds
     */
    public function assertNoOutflowAfterDate(array $variantIds, string $businessDate): void
    {
        $exists = StockMovement::query()
            ->whereIn('variant_id', $variantIds)
            ->whereNotIn('movement_type', MovementType::nonOutflowValues())
            ->where('signed_qty', '<', 0)
            ->whereDate('business_date', '>', $businessDate)
            ->exists();

        if ($exists) {
            throw new BusinessRuleException(__('inventory::stock.errors.backdated_receipt'), 'STOCK_BACKDATED_RECEIPT');
        }
    }

    /**
     * Rejects an issue dated before an existing later-dated inflow of any of the
     * variants: the current average already includes goods it could not have sold.
     *
     * @param  list<int>  $variantIds
     */
    public function assertNoInflowAfterDate(array $variantIds, string $businessDate): void
    {
        $exists = StockMovement::query()
            ->whereIn('variant_id', $variantIds)
            ->whereNotIn('movement_type', MovementType::nonPoolInflowValues())
            ->where('signed_qty', '>', 0)
            ->whereDate('business_date', '>', $businessDate)
            ->exists();

        if ($exists) {
            throw new BusinessRuleException(__('inventory::stock.errors.backdated_issue'), 'STOCK_BACKDATED_ISSUE');
        }
    }

    /**
     * Rejects an exact reversal once any of the variants left stock after the
     * given movement: that outflow was costed at an average including it.
     *
     * @param  list<int>  $variantIds
     */
    public function assertNoOutflowAfterMovement(array $variantIds, int $movementId): void
    {
        $exists = StockMovement::query()
            ->whereIn('variant_id', $variantIds)
            ->whereNotIn('movement_type', MovementType::nonOutflowValues())
            ->where('signed_qty', '<', 0)
            ->where('id', '>', $movementId)
            ->exists();

        if ($exists) {
            throw new BusinessRuleException(__('inventory::stock.errors.consumed_after_receipt'), 'STOCK_CONSUMED_AFTER_RECEIPT');
        }
    }

    /**
     * Value taken out of the active pool for an outflow: quantity × average
     * rounded half-up to piastres (AR-VAL-14); the last units take the exact
     * remaining value (AR-VAL-09), and an outflow never takes more value than the
     * pool holds.
     */
    public function issuedValue(BigDecimal $poolValue, int $poolQty, int $quantity): BigDecimal
    {
        if ($quantity === $poolQty) {
            return $poolValue;
        }

        $value = $poolValue->multipliedBy($quantity)->dividedBy($poolQty, Decimal::MONEY_SCALE, Decimal::rounding());

        return $value->isGreaterThan($poolValue) ? $poolValue : $value;
    }

    /**
     * Takes units out of a locked pool at the moving average and returns the value
     * taken; the pool keeps quantity and value separately (AR-VAL-03).
     */
    public function takeFromPool(CostPool $pool, int $quantity): BigDecimal
    {
        $poolValue = Decimal::of($pool->active_value);
        $value = $this->issuedValue($poolValue, $pool->active_qty, $quantity);
        $this->setPool($pool, $pool->active_qty - $quantity, $poolValue->minus($value));

        return $value;
    }

    /**
     * Puts units back into a locked pool at a known cost (a reversal or a return
     * at the cost the goods left with, AR-VAL-07).
     */
    public function returnToPool(CostPool $pool, int $quantity, BigDecimal $value): void
    {
        $this->setPool($pool, $pool->active_qty + $quantity, Decimal::of($pool->active_value)->plus($value));
    }

    /**
     * The single active system transit location (seeded by SystemLocationsSeeder).
     */
    public function transitLocation(): StockLocation
    {
        $location = StockLocation::query()
            ->where('type', LocationType::Transit->value)
            ->where('is_system', true)
            ->sharedLock()
            ->first();

        if ($location === null || ! $location->isActive()) {
            throw new BusinessRuleException(__('inventory::stock.errors.transit_missing'), 'STOCK_TRANSIT_MISSING');
        }

        return $location;
    }

    /**
     * The single active system returns location (seeded by SystemLocationsSeeder),
     * where damaged customer returns are recorded before their write-off.
     */
    public function returnsLocation(): StockLocation
    {
        $location = StockLocation::query()
            ->where('type', LocationType::Returns->value)
            ->where('is_system', true)
            ->sharedLock()
            ->first();

        if ($location === null || ! $location->isActive()) {
            throw new BusinessRuleException(__('inventory::stock.errors.returns_location_missing'), 'STOCK_RETURNS_LOCATION_MISSING');
        }

        return $location;
    }

    /**
     * Writes one immutable movement on a locked balance. The operation key is
     * source + variant + movement type, so each step of a document moves a
     * variant once (database unique constraint).
     */
    public function writeMovement(
        MovementType $type,
        StockBalance $balance,
        int $signedQty,
        BigDecimal $signedValue,
        string $sourceType,
        int $sourceId,
        ?string $sourceReference,
        string $businessDate,
        ?string $reason = null,
    ): StockMovement {
        $movement = new StockMovement;
        $movement->variant_id = $balance->variant_id;
        $movement->location_id = $balance->location_id;
        $movement->batch_id = $balance->batch_id;
        $movement->signed_qty = $signedQty;
        $movement->signed_value = Decimal::cost($signedValue);
        $movement->unit_cost = Decimal::cost($signedValue->abs()->dividedBy(abs($signedQty), Decimal::COST_SCALE, Decimal::rounding()));
        $movement->movement_type = $type;
        $movement->source_type = $sourceType;
        $movement->source_id = $sourceId;
        $movement->source_reference = $sourceReference;
        $movement->operation_key = $sourceType.':'.$sourceId.':'.$balance->variant_id.':'.$type->value;
        $movement->business_date = $businessDate;
        $movement->actor_id = Auth::id();
        $movement->reason = $reason === null ? null : mb_substr($reason, 0, 500);
        $movement->save();

        return $movement;
    }

    /**
     * Movements of one type written for a source document, by variant id.
     *
     * @return list<StockMovement>
     */
    public function movementsFor(string $sourceType, int $sourceId, MovementType $type): array
    {
        return StockMovement::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('movement_type', $type->value)
            ->orderBy('variant_id')
            ->get()
            ->all();
    }

    /**
     * Locks a variant's default-batch balances at two locations in ascending
     * location id (the shared lock order) and returns them keyed by location id.
     *
     * @return array<int, StockBalance>
     */
    public function lockBalancePair(int $variantId, int $firstLocationId, int $secondLocationId): array
    {
        $ids = [$firstLocationId, $secondLocationId];
        sort($ids);

        $balances = [];

        foreach ($ids as $locationId) {
            $balances[$locationId] = $this->lockDefaultBalance($variantId, $locationId);
        }

        return $balances;
    }

    private function setPool(CostPool $pool, int $quantity, BigDecimal $value): void
    {
        $pool->active_qty = $quantity;
        $pool->active_value = Decimal::cost($value);
        $pool->average_cost = $quantity === 0
            ? Decimal::cost('0')
            : Decimal::cost($value->dividedBy($quantity, Decimal::COST_SCALE, Decimal::rounding()));
        $pool->save();
    }

    private function assertInTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Stock rows must be locked inside the business transaction.');
        }
    }
}
