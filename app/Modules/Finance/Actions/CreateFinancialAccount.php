<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Enums\AccountType;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Enums\NormalBalance;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Creates a treasury account together with its own postable ledger account
 * under the matching header (1100 cash, 1200 bank, 1300 wallet). Child codes
 * run from header+1 to header+99 (e.g. 1201..1299).
 */
class CreateFinancialAccount
{
    private const MAX_CHILDREN = 99;

    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(string $name, FinancialAccountType $type): FinancialAccount
    {
        return DB::transaction(function () use ($name, $type) {
            // Lock the header row so concurrent creations get distinct child codes.
            $header = ChartAccount::query()->where('code', $type->headerCode())->lockForUpdate()->first();

            if ($header === null) {
                throw new BusinessRuleException(__('finance::financial_accounts.errors.header_missing'), 'FINANCE_HEADER_MISSING');
            }

            $lastChildCode = ChartAccount::query()->where('parent_id', $header->id)->max('code');
            $nextCode = $lastChildCode === null ? (int) $header->code + 1 : (int) $lastChildCode + 1;

            if ($nextCode > (int) $header->code + self::MAX_CHILDREN) {
                throw new BusinessRuleException(__('finance::financial_accounts.errors.code_range_full'), 'FINANCE_CODE_RANGE_FULL');
            }

            $ledgerAccount = new ChartAccount;
            $ledgerAccount->code = (string) $nextCode;
            $ledgerAccount->name_ar = $name;
            $ledgerAccount->type = AccountType::Asset;
            $ledgerAccount->normal_balance = NormalBalance::Debit;
            $ledgerAccount->parent_id = $header->id;
            $ledgerAccount->posting_allowed = true;
            $ledgerAccount->is_system = false;
            $ledgerAccount->status = RecordStatus::Active;
            $ledgerAccount->save();

            $account = new FinancialAccount(['name' => $name]);
            $account->type = $type;
            $account->chart_account_id = $ledgerAccount->id;
            $account->status = RecordStatus::Active;
            $account->save();

            $this->audit->handle('financial_account.created', $account, after: $account->auditSnapshot() + ['code' => $ledgerAccount->code]);

            return $account;
        });
    }
}
