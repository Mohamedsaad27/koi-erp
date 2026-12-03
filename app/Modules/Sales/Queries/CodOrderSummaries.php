<?php

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Public Sales boundary for Shipping: read-only summaries of COD orders (the
 * ones ready to hand to a courier, and the order behind a shipment). Shipping
 * never reads Sales models directly.
 */
class CodOrderSummaries
{
    private const COLUMNS = [
        'id', 'number', 'customer_name', 'customer_phone', 'delivery_address', 'order_date',
        'total', 'shipping_fee', 'status', 'fulfillment_status', 'confirmed_at',
    ];

    /**
     * Confirmed orders with every line reserved, oldest confirmation first.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function readyToShip(string $search = '', int $perPage = 25): LengthAwarePaginator
    {
        $search = Str::limit(trim($search), 100, '');

        return SalesOrder::query()
            ->select(self::COLUMNS)
            ->where('channel', SalesChannel::Website->value)
            ->where('status', SalesOrderStatus::Confirmed->value)
            ->where('fulfillment_status', FulfillmentStatus::Allocated->value)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('customer_name', 'like', $like)->orWhere('customer_phone', 'like', $like));
            })
            ->orderBy('confirmed_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (SalesOrder $order) => $this->summary($order));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $orderId): ?array
    {
        $order = SalesOrder::query()
            ->select(self::COLUMNS)
            ->where('channel', SalesChannel::Website->value)
            ->find($orderId);

        return $order === null ? null : $this->summary($order);
    }

    /**
     * @param  list<int>  $orderIds
     * @return array<int, array<string, mixed>>
     */
    public function forIds(array $orderIds): array
    {
        return SalesOrder::query()
            ->select(self::COLUMNS)
            ->whereIn('id', $orderIds)
            ->get()
            ->mapWithKeys(fn (SalesOrder $order) => [$order->id => $this->summary($order)])
            ->all();
    }

    /**
     * @return array{id: int, number: string, customer_name: string, customer_phone: ?string, delivery_address: ?string, order_date: Carbon, total: string, shipping_fee: string, ready_to_ship: bool, status_label: string, status_tone: string, fulfillment_label: ?string, fulfillment_tone: ?string}
     */
    private function summary(SalesOrder $order): array
    {
        return [
            'id' => $order->id,
            'number' => $order->number,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'delivery_address' => $order->delivery_address,
            'order_date' => $order->order_date,
            'total' => $order->total,
            'shipping_fee' => $order->shipping_fee,
            'ready_to_ship' => $order->status === SalesOrderStatus::Confirmed && $order->fulfillment_status === FulfillmentStatus::Allocated,
            'status_label' => $order->status->label(),
            'status_tone' => $order->status->tone(),
            'fulfillment_label' => $order->fulfillment_status?->label(),
            'fulfillment_tone' => $order->fulfillment_status?->tone(),
        ];
    }
}
