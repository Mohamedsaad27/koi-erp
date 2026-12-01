<?php

namespace App\Modules\Finance\Enums;

enum AccountType: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Equity = 'equity';
    case Revenue = 'revenue';
    case Expense = 'expense';

    public function label(): string
    {
        return __('finance::accounts.types.'.$this->value);
    }
}
