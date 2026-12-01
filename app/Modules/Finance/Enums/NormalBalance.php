<?php

namespace App\Modules\Finance\Enums;

/**
 * Informational normal side of an account. Clearing accounts may carry either.
 */
enum NormalBalance: string
{
    case Debit = 'debit';
    case Credit = 'credit';
    case Either = 'either';

    public function label(): string
    {
        return __('finance::accounts.normal_balances.'.$this->value);
    }
}
