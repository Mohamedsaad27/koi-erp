<?php

namespace App\Modules\Purchasing\Enums;

enum PurchaseInvoiceStatus: string
{
    /** Posted: stock received, journal posted, paid in cash. */
    case Posted = 'posted';

    /** Cancelled by the owner: stock and journal reversed. */
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('purchasing::invoices.statuses.'.$this->value);
    }

    public function tone(): string
    {
        return $this === self::Posted ? 'success' : 'neutral';
    }
}
