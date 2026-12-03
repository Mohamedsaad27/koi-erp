<?php

namespace App\Modules\Sales\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Customers\Queries\CustomerOptions;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Queries\StockAvailability;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Sales\Actions\CancelCashSale;
use App\Modules\Sales\Actions\RecordCashSale;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Requests\CancelCashSaleRequest;
use App\Modules\Sales\Requests\StoreCashSaleRequest;
use App\Shared\Support\CalendarDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Wholesale cash sales to pharmacies (Phase 4A): list, one-step entry, details,
 * printable receipt and cancellation of an entry error.
 */
class WholesaleSaleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SalesOrder::class);

        // Whitelisted filters only: number/pharmacy search and status.
        $search = Str::limit(trim((string) $request->query('q', '')), 50, '');
        $status = SalesOrderStatus::tryFrom((string) $request->query('status', ''));

        $sales = SalesOrder::query()
            ->select(['id', 'number', 'customer_name', 'sale_date', 'total', 'status'])
            ->where('channel', SalesChannel::Wholesale->value)
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('customer_name', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('sales::wholesale.index', [
            'sales' => $sales,
            'search' => $search,
            'status' => $status,
            'statuses' => SalesOrderStatus::cases(),
            'filtered' => $search !== '' || $status !== null,
        ]);
    }

    public function create(CustomerOptions $customers, TreasuryOptions $treasury, WarehouseOptions $warehouses, FindVariant $variants, StockAvailability $availability): View
    {
        Gate::authorize('create', SalesOrder::class);

        $locations = $warehouses->receivable();
        $defaultLocationId = count($locations) === 1 ? array_key_first($locations) : null;
        $available = $defaultLocationId === null ? null : $availability->atLocation($defaultLocationId);

        // Picker data: code, name, barcode, default wholesale price and free stock (display only).
        $skuOptions = array_map(fn (array $option) => [
            'sku' => $option['sku'],
            'name' => $option['name'],
            'barcode' => $option['barcode'],
            'price' => $option['price'],
            'available' => $available === null ? null : ($available[$option['id']] ?? 0),
        ], $variants->wholesaleOptions());

        return view('sales::wholesale.create', [
            'operationKey' => (string) Str::uuid(),
            'customers' => $customers->pharmacies(),
            'treasuryAccounts' => $treasury->selectable(),
            'locations' => $locations,
            'defaultLocationId' => $defaultLocationId,
            'skuOptions' => $skuOptions,
            'today' => CalendarDate::today(),
        ]);
    }

    public function store(StoreCashSaleRequest $request, RecordCashSale $recordSale): RedirectResponse
    {
        $sale = $recordSale->handle($request->toSale());

        return redirect()->route('sales.wholesale.show', $sale)->with('status', __('sales::wholesale.messages.posted'));
    }

    public function show(SalesOrder $sale, TreasuryOptions $treasury, WarehouseOptions $warehouses): View
    {
        Gate::authorize('view', $sale);

        return view('sales::wholesale.show', $this->saleDetails($sale, $treasury, $warehouses));
    }

    /**
     * Printable A4 receipt of the sale (DESIGN.md §12), with the KOI logo.
     */
    public function print(SalesOrder $sale, TreasuryOptions $treasury, WarehouseOptions $warehouses): View
    {
        Gate::authorize('view', $sale);

        return view('sales::wholesale.print', $this->saleDetails($sale, $treasury, $warehouses));
    }

    public function cancel(CancelCashSaleRequest $request, SalesOrder $sale, CancelCashSale $cancelSale): RedirectResponse
    {
        $cancelSale->handle($sale, $request->validated('reason'));

        return redirect()->route('sales.wholesale.show', $sale)->with('status', __('sales::wholesale.messages.cancelled'));
    }

    /**
     * @return array{sale: SalesOrder, treasuryName: string, locationName: string}
     */
    private function saleDetails(SalesOrder $sale, TreasuryOptions $treasury, WarehouseOptions $warehouses): array
    {
        abort_unless($sale->channel === SalesChannel::Wholesale, 404);

        $sale->load(['items', 'creator:id,name', 'canceller:id,name', 'returns']);

        return [
            'sale' => $sale,
            'treasuryName' => $treasury->names([$sale->financial_account_id])[$sale->financial_account_id] ?? '—',
            'locationName' => $warehouses->names([$sale->location_id])[$sale->location_id] ?? '—',
        ];
    }
}
