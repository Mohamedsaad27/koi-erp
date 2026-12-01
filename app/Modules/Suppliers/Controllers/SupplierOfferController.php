<?php

namespace App\Modules\Suppliers\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Suppliers\Actions\SaveSupplierOffer;
use App\Modules\Suppliers\Models\Supplier;
use App\Modules\Suppliers\Models\SupplierProduct;
use App\Modules\Suppliers\Requests\SaveSupplierOfferRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierOfferController extends Controller
{
    public function create(Supplier $supplier): View
    {
        Gate::authorize('create', SupplierProduct::class);

        return view('suppliers::offers.form', [
            'supplier' => $supplier,
            'offer' => null,
            'variant' => null,
            'canSeeCosts' => Gate::allows('manageCosts', SupplierProduct::class),
            'history' => collect(),
        ]);
    }

    public function store(SaveSupplierOfferRequest $request, Supplier $supplier, SaveSupplierOffer $saveOffer): RedirectResponse
    {
        $saveOffer->handle(
            $supplier,
            null,
            $request->variantId(),
            $request->validated('supplier_sku'),
            $this->quantity($request),
            (bool) $request->validated('confirm_now'),
            $request->validated('quoted_cost'),
        );

        return redirect()->route('suppliers.edit', $supplier)->with('status', __('suppliers::offers.messages.created'));
    }

    public function edit(SupplierProduct $offer, FindVariant $findVariant): View
    {
        Gate::authorize('update', $offer);
        $canSeeCosts = Gate::allows('manageCosts', SupplierProduct::class);

        return view('suppliers::offers.form', [
            'supplier' => $offer->supplier,
            'offer' => $offer,
            'variant' => $findVariant->byId($offer->variant_id),
            'canSeeCosts' => $canSeeCosts,
            // Never load cost history for users who may not see costs.
            'history' => $canSeeCosts ? $offer->priceHistory()->with('actor:id,name')->limit(50)->get() : collect(),
        ]);
    }

    public function update(SaveSupplierOfferRequest $request, SupplierProduct $offer, SaveSupplierOffer $saveOffer): RedirectResponse
    {
        $saveOffer->handle(
            $offer->supplier,
            $offer,
            null,
            $request->validated('supplier_sku'),
            $this->quantity($request),
            (bool) $request->validated('confirm_now'),
            $request->validated('quoted_cost'),
        );

        return redirect()->route('suppliers.offers.edit', $offer)->with('status', __('suppliers::offers.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, SupplierProduct $offer, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $offer);
        $changeStatus->handle($offer, RecordStatus::Archived, 'supplier_offer', $request->validated('reason'));

        return redirect()->route('suppliers.offers.edit', $offer)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, SupplierProduct $offer, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $offer);
        $changeStatus->handle($offer, RecordStatus::Active, 'supplier_offer', $request->validated('reason'));

        return redirect()->route('suppliers.offers.edit', $offer)->with('status', __('ui.record_status.restored_message'));
    }

    private function quantity(SaveSupplierOfferRequest $request): ?int
    {
        $quantity = $request->validated('indicative_qty');

        return $quantity === null ? null : (int) $quantity;
    }
}
