<?php

namespace App\Modules\Finance\Enums;

enum JournalStatus: string
{
    case Draft = 'draft';
    case Posted = 'posted';

    public function label(): string
    {
        return __('finance::journals.statuses.'.$this->value);
    }
}
