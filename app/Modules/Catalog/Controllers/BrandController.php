<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\SaveBrand;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Requests\SaveBrandRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Brand::class);

        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $status = RecordStatus::tryFrom((string) $request->query('status', ''));

        $brands = Brand::query()
            ->select(['id', 'name', 'status', 'created_at'])
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('catalog::brands.index', [
            'brands' => $brands,
            'search' => $search,
            'status' => $status,
            'statuses' => RecordStatus::cases(),
            'filtered' => $search !== '' || $status !== null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Brand::class);

        return view('catalog::brands.form', ['brand' => null]);
    }

    public function store(SaveBrandRequest $request, SaveBrand $saveBrand): RedirectResponse
    {
        $saveBrand->handle(null, $request->validated('name'));

        return redirect()->route('catalog.brands.index')->with('status', __('catalog::brands.messages.created'));
    }

    public function edit(Brand $brand): View
    {
        Gate::authorize('update', $brand);

        return view('catalog::brands.form', ['brand' => $brand]);
    }

    public function update(SaveBrandRequest $request, Brand $brand, SaveBrand $saveBrand): RedirectResponse
    {
        $saveBrand->handle($brand, $request->validated('name'));

        return redirect()->route('catalog.brands.edit', $brand)->with('status', __('catalog::brands.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, Brand $brand, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $brand);
        $changeStatus->handle($brand, RecordStatus::Archived, 'brand', $request->validated('reason'));

        return redirect()->route('catalog.brands.edit', $brand)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, Brand $brand, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $brand);
        $changeStatus->handle($brand, RecordStatus::Active, 'brand', $request->validated('reason'));

        return redirect()->route('catalog.brands.edit', $brand)->with('status', __('ui.record_status.restored_message'));
    }
}
