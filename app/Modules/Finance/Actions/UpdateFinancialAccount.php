<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Shared\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;

/**
 * Renames a treasury account and its ledger account. Type and code never change.
 */
class UpdateFinancialAccount
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(FinancialAccount $account, string $name): FinancialAccount
    {
        return DB::transaction(function () use ($account, $name) {
            $account = FinancialAccount::query()->lockForUpdate()->findOrFail($account->id);
            $before = $account->auditSnapshot();

            $account->name = $name;
            $account->save();

            ChartAccount::query()->whereKey($account->chart_account_id)->firstOrFail()
                ->forceFill(['name_ar' => $name])->save();

            $this->audit->handle('financial_account.updated', $account, before: $before, after: $account->auditSnapshot());

            return $account;
        });
    }
}
