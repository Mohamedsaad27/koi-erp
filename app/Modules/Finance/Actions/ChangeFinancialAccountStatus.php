<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use Illuminate\Support\Facades\DB;

/**
 * Archives or restores a treasury account. Its ledger account follows, so an
 * archived treasury account cannot receive new postings. History is kept.
 */
class ChangeFinancialAccountStatus
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(FinancialAccount $account, RecordStatus $status, ?string $reason = null): FinancialAccount
    {
        return DB::transaction(function () use ($account, $status, $reason) {
            $account = FinancialAccount::query()->lockForUpdate()->findOrFail($account->id);

            if ($account->status === $status) {
                return $account;
            }

            $before = $account->auditSnapshot();

            $account->status = $status;
            $account->save();

            // Exclusive lock waits for in-flight postings that hold a shared lock on this account.
            $ledgerAccount = ChartAccount::query()->lockForUpdate()->findOrFail($account->chart_account_id);
            $ledgerAccount->status = $status;
            $ledgerAccount->save();

            $this->audit->handle(
                $status === RecordStatus::Archived ? 'financial_account.archived' : 'financial_account.restored',
                $account,
                before: $before,
                after: $account->auditSnapshot(),
                reason: $reason,
            );

            return $account;
        });
    }
}
