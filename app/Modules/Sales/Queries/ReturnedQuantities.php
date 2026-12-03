<?php

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Models\SalesReturnItem;

/**
 * Units of each sales line already returned (all conditions). Display and form
 * validation only: RecordSalesReturn re-checks under the order lock.
 */
class ReturnedQuantities
{
    /**
     * @return array<int, int> sales_item_id => returned units
     */
    public function forOrder(int $orderId): array
    {
        return SalesReturnItem::query()
            ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_items.sales_return_id')
            ->where('sales_returns.sales_order_id', $orderId)
            ->groupBy('sales_return_items.sales_item_id')
            ->selectRaw('sales_return_items.sales_item_id, SUM(sales_return_items.quantity) AS quantity')
            ->pluck('quantity', 'sales_item_id')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();
    }
}
