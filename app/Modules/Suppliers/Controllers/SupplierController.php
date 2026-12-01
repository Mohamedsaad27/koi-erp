<?php

namespace App\Modules\Suppliers\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Suppliers\Actions\SaveSupplier;
use App\Modules\Suppliers\Models\Supplier;
use App\Modules\Suppliers\Models\SupplierProduct;
use App\Modules\Suppliers\Requests\SaveSupplierRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Supplier::class);

        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $status = RecordStatus::tryFrom((string) $request->query('status', ''));

        $suppliers = Supplier::query()
            ->select(['id', 'name', 'phone', 'status', 'created_at'])
            ->withCount(['offers' => fn ($query) => $query->where('status', RecordStatus::Active->value)])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('suppliers::suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'status' => $status,
            'statuses' => RecordStatus::cases(),
            'filtered' => $search !== '' || $status !== null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Supplier::class);

        return view('suppliers::suppliers.form', ['supplier' => null]);
    }

    public function store(SaveSupplierRequest $request, SaveSupplier $saveSupplier): RedirectResponse
    {
        $supplier = $saveSupplier->handle(null, $request->validated('name'), $request->validated('phone'), $request->validated('address'));

        return redirect()->route('suppliers.edit', $supplier)->with('status', __('suppliers::suppliers.messages.created'));
    }

    public function edit(Supplier $supplier, FindVariant $findVariant): View
    {
        Gate::authorize('update', $supplier);

        $offers = $supplier->offers()
            ->select(['id', 'supplier_id', 'variant_id', 'supplier_sku', 'quoted_cost', 'indicative_qty', 'confirmed_at', 'status'])
            ->orderByDesc('id')
            ->paginate(25);

        return view('suppliers::suppliers.form', [
            'supplier' => $supplier,
            'offers' => $offers,
            'variants' => $findVariant->byIds($offers->pluck('variant_id')->all()),
            'canSeeCosts' => Gate::allows('manageCosts', SupplierProduct::class),
        ]);
    }

    public function update(SaveSupplierRequest $request, Supplier $supplier, SaveSupplier $saveSupplier): RedirectResponse
    {
        $saveSupplier->handle($supplier, $request->validated('name'), $request->validated('phone'), $request->validated('address'));

        return redirect()->route('suppliers.edit', $supplier)->with('status', __('suppliers::suppliers.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, Supplier $supplier, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $supplier);
        $changeStatus->handle($supplier, RecordStatus::Archived, 'supplier', $request->validated('reason'));

        return redirect()->route('suppliers.edit', $supplier)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, Supplier $supplier, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $supplier);
        $changeStatus->handle($supplier, RecordStatus::Active, 'supplier', $request->validated('reason'));

        return redirect()->route('suppliers.edit', $supplier)->with('status', __('ui.record_status.restored_message'));
    }
}
