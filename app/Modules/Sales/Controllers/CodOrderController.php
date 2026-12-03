<?php

namespace App\Modules\Sales\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Customers\Queries\CustomerOptions;
use App\Modules\Inventory\Queries\StockAvailability;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Sales\Actions\CancelCodOrder;
use App\Modules\Sales\Actions\ConfirmCodOrder;
use App\Modules\Sales\Actions\RecordCodOrder;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Queries\NeedsPurchase;
use App\Modules\Sales\Requests\CancelCodOrderRequest;
use App\Modules\Sales\Requests\StoreCodOrderRequest;
use App\Shared\Support\CalendarDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Website COD orders entered manually by staff (Phase 4B-1): list, entry,
 * details, confirmation with stock reservation, reservation retry for orders
 * waiting for purchase, cancellation before dispatch and the needs-purchase list.
 */
class CodOrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SalesOrder::class);

        // Whitelisted filters only: number/customer/phone search, order and fulfillment status.
        $search = Str::limit(trim((string) $request->query('q', '')), 50, '');
        $status = SalesOrderStatus::tryFrom((string) $request->query('status', ''));
        $fulfillment = FulfillmentStatus::tryFrom((string) $request->query('fulfillment', ''));

        $orders = SalesOrder::query()
            ->select(['id', 'number', 'customer_name', 'customer_phone', 'order_date', 'total', 'status', 'fulfillment_status'])
            ->where('channel', SalesChannel::Website->value)
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('number', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($fulfillment, fn ($query) => $query->where('fulfillment_status', $fulfillment->value))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('sales::orders.index', [
            'orders' => $orders,
            'search' => $search,
            'status' => $status,
            'fulfillment' => $fulfillment,
            'statuses' => [SalesOrderStatus::Pending, SalesOrderStatus::Confirmed, SalesOrderStatus::Completed, SalesOrderStatus::PartiallyReturned, SalesOrderStatus::Returned, SalesOrderStatus::DeliveryFailed, SalesOrderStatus::Cancelled],
            'fulfillments' => FulfillmentStatus::cases(),
            'filtered' => $search !== '' || $status !== null || $fulfillment !== null,
        ]);
    }

    public function needsPurchase(NeedsPurchase $needsPurchase): View
    {
        Gate::authorize('viewAny', SalesOrder::class);

        $orders = SalesOrder::query()
            ->select(['id', 'number', 'customer_name', 'order_date', 'total'])
            ->where('channel', SalesChannel::Website->value)
            ->where('status', SalesOrderStatus::Confirmed->value)
            ->where('fulfillment_status', FulfillmentStatus::AwaitingStock->value)
            ->orderBy('confirmed_at')
            ->limit(200)
            ->get();

        return view('sales::orders.needs-purchase', ['items' => $needsPurchase->items(), 'orders' => $orders]);
    }

    public function create(CustomerOptions $customers, WarehouseOptions $warehouses, FindVariant $variants, StockAvailability $availability): View
    {
        Gate::authorize('create', SalesOrder::class);

        $locations = $warehouses->receivable();
        $defaultLocationId = count($locations) === 1 ? array_key_first($locations) : null;
        $available = $defaultLocationId === null ? null : $availability->atLocation($defaultLocationId);

        // Picker data: code, name, barcode, default retail price and free stock (display only).
        $skuOptions = array_map(fn (array $option) => [
            'sku' => $option['sku'],
            'name' => $option['name'],
            'barcode' => $option['barcode'],
            'price' => $option['price'],
            'available' => $available === null ? null : ($available[$option['id']] ?? 0),
        ], $variants->retailOptions());

        return view('sales::orders.create', [
            'operationKey' => (string) Str::uuid(),
            'customers' => $customers->individuals(),
            'locations' => $locations,
            'defaultLocationId' => $defaultLocationId,
            'skuOptions' => $skuOptions,
            'today' => CalendarDate::today(),
        ]);
    }

    public function store(StoreCodOrderRequest $request, RecordCodOrder $recordOrder): RedirectResponse
    {
        $order = $recordOrder->handle($request->toOrder());

        return redirect()->route('sales.orders.show', $order)->with('status', __('sales::orders.messages.created'));
    }

    public function show(SalesOrder $order, WarehouseOptions $warehouses): View
    {
        Gate::authorize('view', $order);
        abort_unless($order->channel === SalesChannel::Website, 404);

        $order->load(['items', 'events.actor:id,name', 'creator:id,name', 'canceller:id,name', 'returns']);

        return view('sales::orders.show', [
            'order' => $order,
            'locationName' => $warehouses->names([$order->location_id])[$order->location_id] ?? '—',
        ]);
    }

    public function confirm(SalesOrder $order, ConfirmCodOrder $confirmOrder): RedirectResponse
    {
        Gate::authorize('confirm', $order);
        abort_unless($order->channel === SalesChannel::Website, 404);

        $order = $confirmOrder->handle($order);
        $message = $order->fulfillment_status === FulfillmentStatus::Allocated ? 'confirmed_reserved' : 'confirmed_awaiting';

        return redirect()->route('sales.orders.show', $order)->with('status', __('sales::orders.messages.'.$message));
    }

    public function reserve(SalesOrder $order, ConfirmCodOrder $confirmOrder): RedirectResponse
    {
        Gate::authorize('confirm', $order);
        abort_unless($order->channel === SalesChannel::Website, 404);

        $confirmOrder->reserveAwaiting($order);

        return redirect()->route('sales.orders.show', $order)->with('status', __('sales::orders.messages.reserved'));
    }

    public function cancel(CancelCodOrderRequest $request, SalesOrder $order, CancelCodOrder $cancelOrder): RedirectResponse
    {
        abort_unless($order->channel === SalesChannel::Website, 404);

        $cancelOrder->handle($order, $request->validated('reason'));

        return redirect()->route('sales.orders.show', $order)->with('status', __('sales::orders.messages.cancelled'));
    }
}
