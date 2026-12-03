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
 * Public Inventory boundary: dispatched goods delivered to the customer. Every
 * unit the source sent to transit leaves it at the cost fixed at dispatch
 * (AR-VAL-05); the averaging pool is not touched. The returned values are the
 * cost of goods sold. Rejected once the goods were received back instead.
 *
 * Runs in the caller's transaction; repeating it returns the original movements.
 */
class DeliverStock
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @return list<StockMovement> transit delivery movements, ordered by variant id; signed_value is minus the delivered cost
     */
    public function handle(string $sourceType, int $sourceId, ?string $sourceReference, string $businessDate): array
    {
        if (! CalendarDate::isValid($businessDate)) {
            throw new BusinessRuleException(__('inventory::stock.errors.invalid_dispatch'), 'STOCK_INVALID_DISPATCH');
        }

        return DB::transaction(function () use ($sourceType, $sourceId, $sourceReference, $businessDate) {
            $existing = $this->ledger->movementsFor($sourceType, $sourceId, MovementType::DeliveryIssue);

            if ($existing !== []) {
                return $existing;
            }

            $dispatched = $this->ledger->movementsFor($sourceType, $sourceId, MovementType::DispatchIn);

            if ($dispatched === []) {
                throw new BusinessRuleException(__('inventory::stock.errors.dispatch_not_found'), 'STOCK_DISPATCH_NOT_FOUND');
            }

            if ($this->ledger->movementsFor($sourceType, $sourceId, MovementType::ReturnOut) !== []) {
                throw new BusinessRuleException(__('inventory::stock.errors.already_returned'), 'STOCK_ALREADY_RETURNED');
            }

            $movements = [];

            foreach ($dispatched as $in) {
                $this->ledger->lockCostPool($in->variant_id);
                $balance = $this->ledger->lockDefaultBalance($in->variant_id, $in->location_id);

                if ($balance->on_hand < $in->signed_qty) {
                    throw new LogicException('Transit stock is lower than the dispatched quantity.');
                }

                $balance->on_hand -= $in->signed_qty;
                $balance->save();

                $movements[] = $this->ledger->writeMovement(
                    MovementType::DeliveryIssue, $balance, -$in->signed_qty, Decimal::of($in->signed_value)->negated(),
                    $sourceType, $sourceId, $sourceReference, $businessDate,
                );
            }

            return $movements;
        });
    }
}
