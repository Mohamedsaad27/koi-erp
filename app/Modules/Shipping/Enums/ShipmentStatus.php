<?php

namespace App\Modules\Shipping\Enums;

/**
 * Where a shipment stands (Phase 4B-2, whole order at once).
 */
enum ShipmentStatus: string
{
    /** With the courier, on the way to the customer. */
    case InTransit = 'in_transit';

    /** Delivered and collected by the courier. */
    case Delivered = 'delivered';

    /** Courier reported failure; goods still with the courier. */
    case Failed = 'failed';

    /** Goods of the failed delivery received back into the warehouse. */
    case Returned = 'returned';

    public function label(): string
    {
        return __('shipping::shipments.statuses.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::InTransit => 'info',
            self::Delivered => 'success',
            self::Failed => 'danger',
            self::Returned => 'neutral',
        };
    }
}
