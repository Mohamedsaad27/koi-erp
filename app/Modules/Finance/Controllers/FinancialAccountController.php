<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Actions\ChangeFinancialAccountStatus;
use App\Modules\Finance\Actions\CreateFinancialAccount;
use App\Modules\Finance\Actions\UpdateFinancialAccount;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Requests\ChangeFinancialAccountStatusRequest;
use App\Modules\Finance\Requests\StoreFinancialAccountRequest;
use App\Modules\Finance\Requests\UpdateFinancialAccountRequest;
use App\Shared\Enums\RecordStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FinancialAccountController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FinancialAccount::class);

        // Whitelisted filters only (search by name, type, status).
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $type = FinancialAccountType::tryFrom((string) $request->query('type', ''));
        $status = RecordStatus::tryFrom((string) $request->query('status', ''));

        $accounts = FinancialAccount::query()
            ->select(['id', 'name', 'type', 'chart_account_id', 'status', 'created_at'])
            ->with('chartAccount:id,code')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($type, fn ($query) => $query->where('type', $type->value))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('finance::financial-accounts.index', [
            'accounts' => $accounts,
            'search' => $search,
            'type' => $type,
            'status' => $status,
            'types' => FinancialAccountType::cases(),
            'statuses' => RecordStatus::cases(),
            'filtered' => $search !== '' || $type !== null || $status !== null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', FinancialAccount::class);

        return view('finance::financial-accounts.create', ['types' => FinancialAccountType::cases()]);
    }

    public function store(StoreFinancialAccountRequest $request, CreateFinancialAccount $createFinancialAccount): RedirectResponse
    {
        $createFinancialAccount->handle(
            $request->validated('name'),
            FinancialAccountType::from($request->validated('type')),
        );

        return redirect()->route('finance.financial-accounts.index')->with('status', __('finance::financial_accounts.messages.created'));
    }

    public function edit(FinancialAccount $financialAccount): View
    {
        Gate::authorize('update', $financialAccount);

        return view('finance::financial-accounts.edit', ['account' => $financialAccount->load('chartAccount:id,code')]);
    }

    public function update(UpdateFinancialAccountRequest $request, FinancialAccount $financialAccount, UpdateFinancialAccount $updateFinancialAccount): RedirectResponse
    {
        $updateFinancialAccount->handle($financialAccount, $request->validated('name'));

        return redirect()->route('finance.financial-accounts.edit', $financialAccount)->with('status', __('finance::financial_accounts.messages.updated'));
    }

    public function archive(ChangeFinancialAccountStatusRequest $request, FinancialAccount $financialAccount, ChangeFinancialAccountStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($financialAccount, RecordStatus::Archived, $request->validated('reason'));

        return redirect()->route('finance.financial-accounts.edit', $financialAccount)->with('status', __('finance::financial_accounts.messages.archived'));
    }

    public function restore(ChangeFinancialAccountStatusRequest $request, FinancialAccount $financialAccount, ChangeFinancialAccountStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($financialAccount, RecordStatus::Active, $request->validated('reason'));

        return redirect()->route('finance.financial-accounts.edit', $financialAccount)->with('status', __('finance::financial_accounts.messages.restored'));
    }
}
