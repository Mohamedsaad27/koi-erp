<?php

namespace App\Modules\Access\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return __('access::users.statuses.'.$this->value);
    }
}
