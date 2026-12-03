<?php

namespace App\Modules\Purchasing\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Purchasing\Actions\CancelCashPurchase;
use App\Modules\Purchasing\Actions\RecordCashPurchase;
use App\Modules\Purchasing\Enums\PurchaseInvoiceStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Requests\CancelCashPurchaseRequest;
use App\Modules\Purchasing\Requests\StoreCashPurchaseRequest;
use App\Modules\Suppliers\Queries\SupplierOptions;
use App\Shared\Support\CalendarDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchaseInvoiceController extends Controller
{
    public function index(Request $request, SupplierOptions $suppliers): View
    {
        Gate::authorize('viewAny', PurchaseInvoice::class);

        // Whitelisted filters only: number/supplier reference search and status.
        $search = Str::limit(trim((string) $request->query('q', '')), 50, '');
        $status = PurchaseInvoiceStatus::tryFrom((string) $request->query('status', ''));

        $invoices = PurchaseInvoice::query()
            ->select(['id', 'number', 'supplier_id', 'supplier_reference', 'invoice_date', 'total', 'shipping_cost', 'status'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('supplier_reference', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('purchasing::invoices.index', [
            'invoices' => $invoices,
            'supplierNames' => $suppliers->names($invoices->pluck('supplier_id')->unique()->values()->all()),
            'search' => $search,
            'status' => $status,
            'statuses' => PurchaseInvoiceStatus::cases(),
            'filtered' => $search !== '' || $status !== null,
        ]);
    }

    public function create(SupplierOptions $suppliers, TreasuryOptions $treasury, WarehouseOptions $warehouses, FindVariant $variants): View
    {
        Gate::authorize('create', PurchaseInvoice::class);

        $locations = $warehouses->receivable();

        return view('purchasing::invoices.create', [
            'operationKey' => (string) Str::uuid(),
            'suppliers' => $suppliers->selectable(),
            'treasuryAccounts' => $treasury->selectable(),
            'locations' => $locations,
            'defaultLocationId' => count($locations) === 1 ? array_key_first($locations) : null,
            'skuOptions' => $variants->selectableOptions(),
            'today' => CalendarDate::today(),
        ]);
    }

    public function store(StoreCashPurchaseRequest $request, RecordCashPurchase $recordPurchase): RedirectResponse
    {
        $invoice = $recordPurchase->handle($request->toPurchase());

        return redirect()->route('purchasing.invoices.show', $invoice)->with('status', __('purchasing::invoices.messages.posted'));
    }

    public function show(PurchaseInvoice $invoice, SupplierOptions $suppliers, TreasuryOptions $treasury, WarehouseOptions $warehouses, FindVariant $variants): View
    {
        Gate::authorize('view', $invoice);

        return view('purchasing::invoices.show', $this->invoiceDetails($invoice, $suppliers, $treasury, $warehouses, $variants));
    }

    /**
     * Printable A4 copy of the invoice (DESIGN.md §12), with the KOI logo.
     */
    public function print(PurchaseInvoice $invoice, SupplierOptions $suppliers, TreasuryOptions $treasury, WarehouseOptions $warehouses, FindVariant $variants): View
    {
        Gate::authorize('view', $invoice);

        return view('purchasing::invoices.print', $this->invoiceDetails($invoice, $suppliers, $treasury, $warehouses, $variants));
    }

    /**
     * @return array{invoice: PurchaseInvoice, variants: array<int, array{id: int, sku: string, name: string}>, supplierName: string, treasuryName: string, locationName: string}
     */
    private function invoiceDetails(PurchaseInvoice $invoice, SupplierOptions $suppliers, TreasuryOptions $treasury, WarehouseOptions $warehouses, FindVariant $variants): array
    {
        $invoice->load(['items', 'creator:id,name', 'canceller:id,name']);

        return [
            'invoice' => $invoice,
            'variants' => $variants->byIds($invoice->items->pluck('variant_id')->all()),
            'supplierName' => $suppliers->names([$invoice->supplier_id])[$invoice->supplier_id] ?? '—',
            'treasuryName' => $treasury->names([$invoice->financial_account_id])[$invoice->financial_account_id] ?? '—',
            'locationName' => $warehouses->names([$invoice->location_id])[$invoice->location_id] ?? '—',
        ];
    }

    public function cancel(CancelCashPurchaseRequest $request, PurchaseInvoice $invoice, CancelCashPurchase $cancelPurchase): RedirectResponse
    {
        $cancelPurchase->handle($invoice, $request->validated('reason'));

        return redirect()->route('purchasing.invoices.show', $invoice)->with('status', __('purchasing::invoices.messages.cancelled'));
    }
}
