<?php

namespace App\Modules\Sales\Enums;

/**
 * What happens to the money of a sales return (owner decisions 2026-12-03).
 */
enum ReturnSettlement: string
{
    /** Refund paid at once from a chosen treasury account. */
    case RefundNow = 'refund_now';

    /** Refund owed to the customer (Refund liabilities 2300), paid later. */
    case RefundLater = 'refund_later';

    /** COD goods refused at the door: the customer never paid, the courier receivable is reduced. */
    case NotPaid = 'not_paid';

    public function label(): string
    {
        return __('sales::returns.settlements.'.$this->value);
    }

    /**
     * Settlements open to an order of the given channel; not_paid only for COD.
     *
     * @return list<self>
     */
    public static function forChannel(SalesChannel $channel): array
    {
        return $channel === SalesChannel::Website
            ? [self::RefundNow, self::RefundLater, self::NotPaid]
            : [self::RefundNow, self::RefundLater];
    }
}
