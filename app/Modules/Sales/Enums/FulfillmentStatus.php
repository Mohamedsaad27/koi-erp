<?php

namespace App\Modules\Sales\Enums;

/**
 * Fulfillment dimension of a COD order (BR-ORD-03): reservation (4B-1), then
 * the courier steps (4B-2).
 */
enum FulfillmentStatus: string
{
    /** Nothing reserved yet (order not confirmed). */
    case Unallocated = 'unallocated';

    /** Confirmed, but not every line is in stock: nothing held, waits for purchase. */
    case AwaitingStock = 'awaiting_stock';

    /** Every line reserved in full; ready to hand to a courier. */
    case Allocated = 'allocated';

    /** Handed to a courier: goods in transit, cost fixed, no sale yet. */
    case Shipped = 'shipped';

    /** Delivered in full: revenue and cost recognized. */
    case Delivered = 'delivered';

    /** Courier reported failure; goods still with the courier (in transit). */
    case Failed = 'failed';

    /** Goods of a failed delivery received back into the warehouse. */
    case Returned = 'returned';

    public function label(): string
    {
        return __('sales::orders.fulfillment.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Unallocated => 'neutral',
            self::AwaitingStock => 'warning',
            self::Allocated => 'success',
            self::Shipped => 'info',
            self::Delivered => 'success',
            self::Failed => 'danger',
            self::Returned => 'neutral',
        };
    }
}
