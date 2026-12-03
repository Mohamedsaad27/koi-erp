<?php

namespace App\Modules\Finance\Queries;

use App\Modules\Finance\Models\FinancialAccount;
use App\Shared\Enums\RecordStatus;

/**
 * Public Finance boundary: treasury accounts (cash, bank, wallet) for other
 * modules' pickers and postings, without exposing Finance internals.
 */
class TreasuryOptions
{
    /**
     * Active treasury accounts, plus an optional current one even if archived.
     *
     * @return array<int, string>
     */
    public function selectable(?int $includeId = null): array
    {
        return FinancialAccount::query()
            ->where(fn ($query) => $query->where('status', RecordStatus::Active->value)->when($includeId, fn ($q) => $q->orWhere('id', $includeId)))
            ->orderBy('name')
            ->limit(200)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Ledger account of an active treasury account, or null when it cannot pay.
     */
    public function ledgerAccountId(int $financialAccountId): ?int
    {
        $account = FinancialAccount::query()
            ->whereKey($financialAccountId)
            ->where('status', RecordStatus::Active->value)
            ->first(['id', 'chart_account_id']);

        return $account?->chart_account_id;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function names(array $ids): array
    {
        return FinancialAccount::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
