<?php

namespace App\Modules\Sales\Enums;

/**
 * Order dimension of a sales order (BR-ORD-02). Fulfillment is tracked
 * separately in FulfillmentStatus.
 */
enum SalesOrderStatus: string
{
    /** COD order entered, waiting for staff to confirm it with the customer. */
    case Pending = 'pending';

    /** COD order confirmed with the customer; fulfillment in progress. */
    case Confirmed = 'confirmed';

    /** Wholesale cash sale saved: goods issued, cash received, journal posted. */
    case Completed = 'completed';

    /** Cancelled: no remaining stock or ledger effect. */
    case Cancelled = 'cancelled';

    /** COD order closed after a failed delivery whose goods came back: no sale. */
    case DeliveryFailed = 'delivery_failed';

    /** Completed sale with some, not all, delivered units returned (Phase 4C). */
    case PartiallyReturned = 'partially_returned';

    /** Completed sale with every delivered unit returned (Phase 4C). */
    case Returned = 'returned';

    public function label(): string
    {
        return __('sales::wholesale.statuses.'.$this->value);
    }

    /**
     * Closed orders never change again.
     */
    public function isClosed(): bool
    {
        return $this === self::Cancelled || $this === self::DeliveryFailed;
    }

    /**
     * A sale whose goods reached the customer: revenue was recognized, and it may
     * have returns.
     */
    public function isSold(): bool
    {
        return in_array($this, [self::Completed, self::PartiallyReturned, self::Returned], true);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Completed => 'success',
            self::Cancelled => 'neutral',
            self::DeliveryFailed => 'danger',
            self::PartiallyReturned => 'warning',
            self::Returned => 'neutral',
        };
    }
}
