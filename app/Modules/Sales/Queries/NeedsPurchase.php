<?php

namespace App\Modules\Sales\Queries;

use App\Modules\Inventory\Queries\StockAvailability;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * Items that confirmed COD orders are waiting for (fulfillment awaiting stock):
 * per item the units needed by those orders, the free units in the warehouse
 * and the shortage to buy. Read-only, for the needs-purchase list.
 */
class NeedsPurchase
{
    public function __construct(private readonly StockAvailability $availability) {}

    /**
     * @return list<array{variant_id: int, sku: string, name: string, needed: int, orders: int, available: int, shortage: int}>
     */
    public function items(): array
    {
        $rows = DB::table('sales_items')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_items.sales_order_id')
            ->where('sales_orders.channel', SalesChannel::Website->value)
            ->where('sales_orders.status', SalesOrderStatus::Confirmed->value)
            ->where('sales_orders.fulfillment_status', FulfillmentStatus::AwaitingStock->value)
            ->groupBy('sales_items.variant_id', 'sales_orders.location_id')
            ->selectRaw('sales_items.variant_id, sales_orders.location_id, MAX(sales_items.sku) AS sku, MAX(sales_items.name) AS name, SUM(sales_items.quantity) AS needed, COUNT(DISTINCT sales_orders.id) AS orders')
            ->orderBy('sku')
            ->limit(500)
            ->get();

        $available = [];

        foreach ($rows->pluck('location_id')->unique() as $locationId) {
            $available[$locationId] = $this->availability->atLocation((int) $locationId);
        }

        return $rows->map(function (object $row) use ($available) {
            $free = $available[$row->location_id][$row->variant_id] ?? 0;

            return [
                'variant_id' => (int) $row->variant_id,
                'sku' => (string) $row->sku,
                'name' => (string) $row->name,
                'needed' => (int) $row->needed,
                'orders' => (int) $row->orders,
                'available' => $free,
                'shortage' => max(0, (int) $row->needed - $free),
            ];
        })->values()->all();
    }
}
