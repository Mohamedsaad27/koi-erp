<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\ChartAccount;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Changes only the Arabic display name of a chart account. Code and type are
 * not editable. Treasury ledger accounts are renamed through their financial account.
 */
class RenameChartAccount
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(ChartAccount $account, string $name): ChartAccount
    {
        return DB::transaction(function () use ($account, $name) {
            $account = ChartAccount::query()->lockForUpdate()->findOrFail($account->id);

            if ($account->financialAccount()->exists()) {
                throw new BusinessRuleException(__('finance::accounts.errors.rename_via_financial_account'), 'FINANCE_RENAME_VIA_TREASURY');
            }

            $before = $account->auditSnapshot();

            $account->name_ar = $name;
            $account->save();

            $this->audit->handle('chart_account.renamed', $account, before: $before, after: $account->auditSnapshot());

            return $account;
        });
    }
}
