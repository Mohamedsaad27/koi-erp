<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\CreateVariant;
use App\Modules\Catalog\Actions\UpdateVariant;
use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Requests\SaveVariantRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VariantController extends Controller
{
    public function create(Product $product): View
    {
        Gate::authorize('create', ProductVariant::class);

        return view('catalog::variants.form', ['product' => $product, 'variant' => null]);
    }

    public function store(SaveVariantRequest $request, Product $product, CreateVariant $createVariant): RedirectResponse
    {
        $variant = $createVariant->handle($product, VariantData::fromValidated($request->validated()));

        return redirect()->route('catalog.products.edit', $product)
            ->with('status', __('catalog::products.messages.variant_created', ['sku' => $variant->sku]));
    }

    public function edit(ProductVariant $variant): View
    {
        Gate::authorize('update', $variant);

        return view('catalog::variants.form', ['product' => $variant->product, 'variant' => $variant]);
    }

    public function update(SaveVariantRequest $request, ProductVariant $variant, UpdateVariant $updateVariant): RedirectResponse
    {
        $updateVariant->handle($variant, VariantData::fromValidated($request->validated()));

        return redirect()->route('catalog.variants.edit', $variant)->with('status', __('catalog::products.messages.variant_updated'));
    }

    public function archive(RecordStatusRequest $request, ProductVariant $variant, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $variant);
        $changeStatus->handle($variant, RecordStatus::Archived, 'variant', $request->validated('reason'));

        return redirect()->route('catalog.variants.edit', $variant)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, ProductVariant $variant, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $variant);
        $changeStatus->handle($variant, RecordStatus::Active, 'variant', $request->validated('reason'));

        return redirect()->route('catalog.variants.edit', $variant)->with('status', __('ui.record_status.restored_message'));
    }
}
