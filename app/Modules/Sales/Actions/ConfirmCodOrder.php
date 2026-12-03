<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Actions\ReserveStock;
use App\Modules\Inventory\DTOs\StockIssueLine;
use App\Modules\Inventory\DTOs\StockReservationRequest;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\OrderHistory;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Confirms a pending COD order and tries to reserve its stock, all or nothing
 * (owner decisions 2026-12-03): every line reserved in full makes the order
 * ready to ship; otherwise nothing is held and the order waits as "awaiting
 * purchase" (BR-INV-05). Also used to retry the reservation of an order that
 * is waiting (reserveAwaiting).
 */
class ConfirmCodOrder
{
    public const SOURCE_TYPE = 'sales_order';

    public function __construct(
        private readonly ReserveStock $reserveStock,
        private readonly OrderHistory $history,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(SalesOrder $order): SalesOrder
    {
        return DB::transaction(function () use ($order) {
            $order = $this->lockWebsiteOrder($order);

            if ($order->status !== SalesOrderStatus::Pending) {
                throw new BusinessRuleException(__('sales::orders.errors.not_pending'), 'ORDER_NOT_PENDING');
            }

            $before = $order->auditSnapshot();
            $fromFulfillment = $order->fulfillment_status;

            $order->status = SalesOrderStatus::Confirmed;
            $order->fulfillment_status = $this->reserve($order) ? FulfillmentStatus::Allocated : FulfillmentStatus::AwaitingStock;
            $order->confirmed_at = now();
            $order->confirmed_by = Auth::id();
            $order->save();

            $this->history->record($order, 'confirmed', SalesOrderStatus::Pending, $fromFulfillment);
            $this->audit->handle('sales_order.confirmed', $order, before: $before, after: $order->auditSnapshot());

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }

    /**
     * Reserves an order waiting for purchase once the warehouse holds every line.
     */
    public function reserveAwaiting(SalesOrder $order): SalesOrder
    {
        return DB::transaction(function () use ($order) {
            $order = $this->lockWebsiteOrder($order);

            if ($order->status !== SalesOrderStatus::Confirmed || $order->fulfillment_status !== FulfillmentStatus::AwaitingStock) {
                throw new BusinessRuleException(__('sales::orders.errors.not_awaiting'), 'ORDER_NOT_AWAITING');
            }

            if (! $this->reserve($order)) {
                throw new BusinessRuleException(__('sales::orders.errors.still_insufficient'), 'ORDER_STILL_INSUFFICIENT');
            }

            $before = $order->auditSnapshot();
            $order->fulfillment_status = FulfillmentStatus::Allocated;
            $order->save();

            $this->history->record($order, 'reserved', SalesOrderStatus::Confirmed, FulfillmentStatus::AwaitingStock);
            $this->audit->handle('sales_order.reserved', $order, before: $before, after: $order->auditSnapshot());

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }

    private function reserve(SalesOrder $order): bool
    {
        return $this->reserveStock->handle(new StockReservationRequest(
            locationId: $order->location_id,
            sourceType: self::SOURCE_TYPE,
            sourceId: $order->id,
            sourceReference: $order->number,
            lines: $order->items()->get()->map(fn (SalesItem $item) => new StockIssueLine($item->variant_id, $item->quantity))->all(),
        ));
    }

    private function lockWebsiteOrder(SalesOrder $order): SalesOrder
    {
        $locked = SalesOrder::query()->lockForUpdate()->findOrFail($order->id);

        if ($locked->channel !== SalesChannel::Website) {
            throw new BusinessRuleException(__('sales::orders.errors.not_cod_order'), 'ORDER_NOT_COD');
        }

        return $locked;
    }
}
