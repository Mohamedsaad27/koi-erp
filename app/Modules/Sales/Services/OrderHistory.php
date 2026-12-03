<?php

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderEvent;
use Illuminate\Support\Facades\Auth;

/**
 * Appends one row to a sales order's status history (BR-ORD-08), inside the
 * transaction of the action that changed the order.
 */
class OrderHistory
{
    public function record(SalesOrder $order, string $event, ?SalesOrderStatus $fromStatus, ?FulfillmentStatus $fromFulfillment, ?string $reason = null): SalesOrderEvent
    {
        $row = new SalesOrderEvent;
        $row->sales_order_id = $order->id;
        $row->event = $event;
        $row->from_status = $fromStatus?->value;
        $row->to_status = $order->status->value;
        $row->from_fulfillment = $fromFulfillment?->value;
        $row->to_fulfillment = $order->fulfillment_status?->value;
        $row->reason = $reason === null ? null : mb_substr($reason, 0, 500);
        $row->actor_id = Auth::id();
        $row->save();

        return $row;
    }
}
