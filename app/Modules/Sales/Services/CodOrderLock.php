<?php

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Models\SalesOrder;
use App\Shared\Exceptions\BusinessRuleException;

/**
 * Locks a COD (website) order row for a state change; every COD workflow step
 * starts here so concurrent steps on one order run one after another.
 */
class CodOrderLock
{
    public static function lock(int $orderId): SalesOrder
    {
        $order = SalesOrder::query()->lockForUpdate()->findOrFail($orderId);

        if ($order->channel !== SalesChannel::Website) {
            throw new BusinessRuleException(__('sales::orders.errors.not_cod_order'), 'ORDER_NOT_COD');
        }

        return $order;
    }
}
