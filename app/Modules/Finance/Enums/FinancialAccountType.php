<?php

namespace App\Modules\Finance\Enums;

enum FinancialAccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Wallet = 'wallet';

    public function label(): string
    {
        return __('finance::financial_accounts.types.'.$this->value);
    }

    /**
     * Chart-of-accounts header under which this treasury account's own ledger account is created.
     */
    public function headerCode(): string
    {
        return match ($this) {
            self::Cash => '1100',
            self::Bank => '1200',
            self::Wallet => '1300',
        };
    }
}
