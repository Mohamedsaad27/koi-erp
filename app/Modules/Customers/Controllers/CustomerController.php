<?php

namespace App\Modules\Customers\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Actions\SaveCustomer;
use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Requests\SaveCustomerRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use App\Shared\Support\EgyptianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);

        // Whitelisted filters; a phone-looking search matches the normalized phone exactly.
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $type = CustomerType::tryFrom((string) $request->query('type', ''));
        $status = RecordStatus::tryFrom((string) $request->query('status', ''));
        $phone = $search !== '' ? EgyptianPhone::normalize($search) : null;

        $customers = Customer::query()
            ->select(['id', 'type', 'name', 'normalized_phone', 'status', 'created_at'])
            ->when($phone, fn ($query) => $query->where('normalized_phone', $phone))
            ->when($search !== '' && $phone === null, fn ($query) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($type, fn ($query) => $query->where('type', $type->value))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('customers::customers.index', [
            'customers' => $customers,
            'search' => $search,
            'type' => $type,
            'status' => $status,
            'types' => CustomerType::cases(),
            'statuses' => RecordStatus::cases(),
            'filtered' => $search !== '' || $type !== null || $status !== null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers::customers.form', ['customer' => null, 'types' => CustomerType::cases()]);
    }

    public function store(SaveCustomerRequest $request, SaveCustomer $saveCustomer): RedirectResponse
    {
        $customer = $saveCustomer->handle(
            null,
            CustomerType::from($request->validated('type')),
            $request->validated('name'),
            $request->validated('phone'),
            $request->validated('address'),
        );

        return redirect()->route('customers.edit', $customer)->with('status', __('customers::customers.messages.created'));
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers::customers.form', ['customer' => $customer, 'types' => CustomerType::cases()]);
    }

    public function update(SaveCustomerRequest $request, Customer $customer, SaveCustomer $saveCustomer): RedirectResponse
    {
        $saveCustomer->handle(
            $customer,
            CustomerType::from($request->validated('type')),
            $request->validated('name'),
            $request->validated('phone'),
            $request->validated('address'),
        );

        return redirect()->route('customers.edit', $customer)->with('status', __('customers::customers.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, Customer $customer, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $customer);
        $changeStatus->handle($customer, RecordStatus::Archived, 'customer', $request->validated('reason'));

        return redirect()->route('customers.edit', $customer)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, Customer $customer, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $customer);
        $changeStatus->handle($customer, RecordStatus::Active, 'customer', $request->validated('reason'));

        return redirect()->route('customers.edit', $customer)->with('status', __('ui.record_status.restored_message'));
    }
}
