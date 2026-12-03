<?php

namespace App\Modules\Sales\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Sales\Actions\PayRefund;
use App\Modules\Sales\Actions\RecordSalesReturn;
use App\Modules\Sales\Enums\ReturnSettlement;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Queries\ReturnedQuantities;
use App\Modules\Sales\Requests\PayRefundRequest;
use App\Modules\Sales\Requests\StoreSalesReturnRequest;
use App\Shared\Support\CalendarDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Sales returns (Phase 4C): list, one-step return entry from a sold order,
 * details, and payment of a refund owed.
 */
class SalesReturnController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SalesReturn::class);

        // Whitelisted filter only: return/order number or customer search.
        $search = Str::limit(trim((string) $request->query('q', '')), 50, '');

        $returns = SalesReturn::query()
            ->select(['id', 'number', 'order_number', 'channel', 'customer_name', 'return_date', 'settlement', 'total', 'refund_due', 'refunded_total'])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('order_number', 'like', $like)->orWhere('customer_name', 'like', $like));
            })
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('sales::returns.index', [
            'returns' => $returns,
            'search' => $search,
            'filtered' => $search !== '',
        ]);
    }

    public function create(Request $request, ReturnedQuantities $returned, TreasuryOptions $treasury): View
    {
        $order = SalesOrder::query()->findOrFail((int) $request->query('order'));
        Gate::authorize('create', [SalesReturn::class, $order]);
        abort_unless($order->isReturnable(), 404);

        $order->load('items');
        $returnedQuantities = $returned->forOrder($order->id);

        return view('sales::returns.create', [
            'order' => $order,
            'orderUrl' => $this->orderUrl($order),
            'returned' => $returnedQuantities,
            'settlements' => ReturnSettlement::forChannel($order->channel),
            'treasuryAccounts' => $treasury->selectable(),
            'operationKey' => (string) Str::uuid(),
            'today' => CalendarDate::today(),
        ]);
    }

    public function store(StoreSalesReturnRequest $request, RecordSalesReturn $recordReturn): RedirectResponse
    {
        $return = $recordReturn->handle($request->toEntry());

        return redirect()->route('sales.returns.show', $return)->with('status', __('sales::returns.messages.recorded'));
    }

    public function show(SalesReturn $return, TreasuryOptions $treasury, WarehouseOptions $warehouses): View
    {
        Gate::authorize('view', $return);

        $return->load(['items', 'refunds.creator:id,name', 'creator:id,name', 'order:id,channel']);
        $accountIds = $return->refunds->pluck('financial_account_id')->unique()->values()->all();

        return view('sales::returns.show', [
            'return' => $return,
            'orderUrl' => $this->orderUrl($return->order),
            'locationName' => $warehouses->names([$return->location_id])[$return->location_id] ?? '—',
            'treasuryNames' => $accountIds === [] ? [] : $treasury->names($accountIds),
            'treasuryAccounts' => $treasury->selectable(),
            'operationKey' => (string) Str::uuid(),
            'today' => CalendarDate::today(),
        ]);
    }

    public function refund(PayRefundRequest $request, SalesReturn $return, PayRefund $payRefund): RedirectResponse
    {
        $payRefund->handle($request->toPayment());

        return redirect()->route('sales.returns.show', $return)->with('status', __('sales::returns.messages.refunded'));
    }

    private function orderUrl(SalesOrder $order): string
    {
        return $order->channel === SalesChannel::Wholesale
            ? route('sales.wholesale.show', $order->id)
            : route('sales.orders.show', $order->id);
    }
}
