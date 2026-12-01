<?php

namespace App\Modules\Inventory\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\ChangeStockLocationStatus;
use App\Modules\Inventory\Actions\CreateStockLocation;
use App\Modules\Inventory\Actions\UpdateStockLocation;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Requests\SaveStockLocationRequest;
use App\Modules\Suppliers\Queries\SupplierOptions;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockLocationController extends Controller
{
    /**
     * Locations are small, bounded reference data: system locations first, then by name.
     */
    public function index(SupplierOptions $suppliers): View
    {
        Gate::authorize('viewAny', StockLocation::class);

        $locations = StockLocation::query()
            ->orderByDesc('is_system')
            ->orderBy('type')
            ->orderBy('name')
            ->limit(500)
            ->get();

        return view('inventory::locations.index', [
            'locations' => $locations,
            'supplierNames' => $suppliers->names($locations->pluck('supplier_id')->filter()->unique()->values()->all()),
        ]);
    }

    public function create(SupplierOptions $suppliers): View
    {
        Gate::authorize('create', StockLocation::class);

        return view('inventory::locations.form', [
            'location' => null,
            'types' => LocationType::creatable(),
            'suppliers' => $suppliers->selectable(),
            'supplierName' => null,
        ]);
    }

    public function store(SaveStockLocationRequest $request, CreateStockLocation $createLocation): RedirectResponse
    {
        $supplierId = $request->validated('supplier_id');

        $createLocation->handle(
            $request->validated('name'),
            LocationType::from($request->validated('type')),
            $supplierId === null ? null : (int) $supplierId,
        );

        return redirect()->route('inventory.locations.index')->with('status', __('inventory::locations.messages.created'));
    }

    public function edit(StockLocation $location, SupplierOptions $suppliers): View
    {
        Gate::authorize('update', $location);

        return view('inventory::locations.form', [
            'location' => $location,
            'types' => [],
            'suppliers' => [],
            'supplierName' => $location->supplier_id ? ($suppliers->names([$location->supplier_id])[$location->supplier_id] ?? null) : null,
        ]);
    }

    public function update(SaveStockLocationRequest $request, StockLocation $location, UpdateStockLocation $updateLocation): RedirectResponse
    {
        $updateLocation->handle($location, $request->validated('name'));

        return redirect()->route('inventory.locations.edit', $location)->with('status', __('inventory::locations.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, StockLocation $location, ChangeStockLocationStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $location);
        $changeStatus->handle($location, RecordStatus::Archived, $request->validated('reason'));

        return redirect()->route('inventory.locations.edit', $location)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, StockLocation $location, ChangeStockLocationStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $location);
        $changeStatus->handle($location, RecordStatus::Active, $request->validated('reason'));

        return redirect()->route('inventory.locations.edit', $location)->with('status', __('ui.record_status.restored_message'));
    }
}
