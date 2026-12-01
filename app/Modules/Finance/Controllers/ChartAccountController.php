<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Actions\RenameChartAccount;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Requests\UpdateChartAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChartAccountController extends Controller
{
    /**
     * The chart of accounts is small, bounded reference data, so it is listed
     * in full (ordered by code) to keep the parent/child tree intact.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', ChartAccount::class);

        $accounts = ChartAccount::query()
            ->select(['id', 'code', 'name_ar', 'type', 'normal_balance', 'parent_id', 'posting_allowed', 'is_system', 'status'])
            ->withExists('financialAccount')
            ->orderBy('code')
            ->limit(1000)
            ->get();

        return view('finance::accounts.index', ['accounts' => $accounts]);
    }

    public function edit(ChartAccount $chartAccount): View
    {
        Gate::authorize('update', $chartAccount);

        return view('finance::accounts.edit', [
            'account' => $chartAccount,
            'isTreasury' => $chartAccount->financialAccount()->exists(),
        ]);
    }

    public function update(UpdateChartAccountRequest $request, ChartAccount $chartAccount, RenameChartAccount $renameChartAccount): RedirectResponse
    {
        $renameChartAccount->handle($chartAccount, $request->validated('name_ar'));

        return redirect()->route('finance.accounts.index')->with('status', __('finance::accounts.messages.renamed'));
    }
}
