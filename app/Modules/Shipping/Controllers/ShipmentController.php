<?php

namespace App\Modules\Shipping\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Queries\CodOrderSummaries;
use App\Modules\Shipping\Actions\DispatchShipment;
use App\Modules\Shipping\Actions\RecordShipmentOutcome;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Queries\CourierOptions;
use App\Modules\Shipping\Requests\DispatchShipmentRequest;
use App\Modules\Shipping\Requests\ShipmentOutcomeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function index(Request $request, CodOrderSummaries $orders): View
    {
        Gate::authorize('viewAny', Shipment::class);

        // Whitelisted filters only: shipment/order/tracking number search, status, courier.
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $status = ShipmentStatus::tryFrom((string) $request->query('status', ''));
        $courierId = (int) $request->query('courier', 0);

        $shipments = Shipment::query()
            ->select(['id', 'number', 'sales_order_id', 'order_number', 'courier_id', 'tracking_number', 'status', 'expected_cod', 'dispatched_on'])
            ->with('courier:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('order_number', 'like', $like)->orWhere('tracking_number', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($courierId > 0, fn ($query) => $query->where('courier_id', $courierId))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('shipping::shipments.index', [
            'shipments' => $shipments,
            'orders' => $orders->forIds($shipments->pluck('sales_order_id')->all()),
            'search' => $search,
            'status' => $status,
            'statuses' => ShipmentStatus::cases(),
            'courierId' => $courierId,
            'couriers' => app(CourierOptions::class)->selectable($courierId > 0 ? $courierId : null),
            'filtered' => $search !== '' || $status !== null || $courierId > 0,
        ]);
    }

    public function ready(Request $request, CodOrderSummaries $orders): View
    {
        Gate::authorize('create', Shipment::class);

        $search = (string) $request->query('q', '');

        return view('shipping::shipments.ready', [
            'orders' => $orders->readyToShip($search),
            'search' => Str::limit(trim($search), 100, ''),
        ]);
    }

    public function create(Request $request, CodOrderSummaries $orders, CourierOptions $couriers): View|RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $order = $orders->find((int) $request->query('order', 0));

        if ($order === null) {
            abort(404);
        }

        $existing = Shipment::query()->where('sales_order_id', $order['id'])->first();

        if ($existing !== null) {
            return redirect()->route('shipping.shipments.show', $existing);
        }

        return view('shipping::shipments.create', [
            'order' => $order,
            'couriers' => $couriers->selectable(),
            'operationKey' => (string) Str::uuid(),
        ]);
    }

    public function store(DispatchShipmentRequest $request, DispatchShipment $dispatch): RedirectResponse
    {
        $shipment = $dispatch->handle(
            $request->validated('operation_key'),
            (int) $request->validated('order_id'),
            (int) $request->validated('courier_id'),
            $request->validated('tracking_number'),
        );

        return redirect()->route('shipping.shipments.show', $shipment)->with('status', __('shipping::shipments.messages.dispatched'));
    }

    public function show(Shipment $shipment, CodOrderSummaries $orders): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['courier:id,name', 'dispatcher:id,name']);

        return view('shipping::shipments.show', [
            'shipment' => $shipment,
            'order' => $orders->find($shipment->sales_order_id),
        ]);
    }

    public function deliver(ShipmentOutcomeRequest $request, Shipment $shipment, RecordShipmentOutcome $outcome): RedirectResponse
    {
        $outcome->delivered($shipment, $request->validated('delivered_on'));

        return redirect()->route('shipping.shipments.show', $shipment)->with('status', __('shipping::shipments.messages.delivered'));
    }

    public function fail(ShipmentOutcomeRequest $request, Shipment $shipment, RecordShipmentOutcome $outcome): RedirectResponse
    {
        $outcome->failed($shipment, $request->validated('reason'));

        return redirect()->route('shipping.shipments.show', $shipment)->with('status', __('shipping::shipments.messages.failed'));
    }

    public function receive(ShipmentOutcomeRequest $request, Shipment $shipment, RecordShipmentOutcome $outcome): RedirectResponse
    {
        $outcome->receivedBack($shipment, $request->validated('reason'));

        return redirect()->route('shipping.shipments.show', $shipment)->with('status', __('shipping::shipments.messages.returned'));
    }
}
