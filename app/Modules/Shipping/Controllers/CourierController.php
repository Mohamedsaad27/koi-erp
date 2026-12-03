<?php

namespace App\Modules\Shipping\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Shipping\Actions\SaveCourier;
use App\Modules\Shipping\Models\Courier;
use App\Modules\Shipping\Requests\SaveCourierRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CourierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Courier::class);

        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $status = RecordStatus::tryFrom((string) $request->query('status', ''));

        $couriers = Courier::query()
            ->select(['id', 'name', 'normalized_phone', 'status'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('shipping::couriers.index', [
            'couriers' => $couriers,
            'search' => $search,
            'status' => $status,
            'statuses' => RecordStatus::cases(),
            'filtered' => $search !== '' || $status !== null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Courier::class);

        return view('shipping::couriers.form', ['courier' => null]);
    }

    public function store(SaveCourierRequest $request, SaveCourier $saveCourier): RedirectResponse
    {
        $courier = $saveCourier->handle(null, $request->validated('name'), $request->validated('phone'), $request->validated('notes'));

        return redirect()->route('shipping.couriers.edit', $courier)->with('status', __('shipping::couriers.messages.created'));
    }

    public function edit(Courier $courier): View
    {
        Gate::authorize('update', $courier);

        return view('shipping::couriers.form', ['courier' => $courier]);
    }

    public function update(SaveCourierRequest $request, Courier $courier, SaveCourier $saveCourier): RedirectResponse
    {
        $saveCourier->handle($courier, $request->validated('name'), $request->validated('phone'), $request->validated('notes'));

        return redirect()->route('shipping.couriers.edit', $courier)->with('status', __('shipping::couriers.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, Courier $courier, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $courier);
        $changeStatus->handle($courier, RecordStatus::Archived, 'courier', $request->validated('reason'));

        return redirect()->route('shipping.couriers.edit', $courier)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, Courier $courier, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $courier);
        $changeStatus->handle($courier, RecordStatus::Active, 'courier', $request->validated('reason'));

        return redirect()->route('shipping.couriers.edit', $courier)->with('status', __('ui.record_status.restored_message'));
    }
}
