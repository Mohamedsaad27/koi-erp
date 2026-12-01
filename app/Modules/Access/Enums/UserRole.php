<?php

namespace App\Modules\Access\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Operations = 'operations';

    public function label(): string
    {
        return __('access::users.roles.'.$this->value);
    }
}
