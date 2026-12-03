<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Actions\ReleaseStockReservation;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\OrderHistory;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a COD order before it is handed to a courier (BR-ORD-18): any stock
 * reserved for it is released once and the order is kept as "cancelled". There
 * is no ledger effect: nothing was posted before dispatch.
 */
class CancelCodOrder
{
    /**
     * @var list<FulfillmentStatus>
     */
    private const CANCELLABLE_FULFILLMENT = [
        FulfillmentStatus::Unallocated,
        FulfillmentStatus::AwaitingStock,
        FulfillmentStatus::Allocated,
    ];

    public function __construct(
        private readonly ReleaseStockReservation $releaseReservation,
        private readonly OrderHistory $history,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(SalesOrder $order, string $reason): SalesOrder
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new BusinessRuleException(__('sales::orders.errors.reason_required'), 'ORDER_REASON_REQUIRED');
        }

        return DB::transaction(function () use ($order, $reason) {
            $order = SalesOrder::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->channel !== SalesChannel::Website) {
                throw new BusinessRuleException(__('sales::orders.errors.not_cod_order'), 'ORDER_NOT_COD');
            }

            $cancellable = in_array($order->status, [SalesOrderStatus::Pending, SalesOrderStatus::Confirmed], true)
                && in_array($order->fulfillment_status, self::CANCELLABLE_FULFILLMENT, true);

            if (! $cancellable) {
                throw new BusinessRuleException(__('sales::orders.errors.not_cancellable'), 'ORDER_NOT_CANCELLABLE');
            }

            $before = $order->auditSnapshot();
            $fromStatus = $order->status;
            $fromFulfillment = $order->fulfillment_status;

            $this->releaseReservation->handle(ConfirmCodOrder::SOURCE_TYPE, $order->id, $reason);

            $order->status = SalesOrderStatus::Cancelled;
            $order->fulfillment_status = FulfillmentStatus::Unallocated;
            $order->cancelled_at = now();
            $order->cancelled_by = Auth::id();
            $order->cancellation_reason = mb_substr($reason, 0, 500);
            $order->save();

            $this->history->record($order, 'cancelled', $fromStatus, $fromFulfillment, $reason);
            $this->audit->handle('sales_order.cancelled', $order, before: $before, after: $order->auditSnapshot(), reason: $reason);

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }
}
