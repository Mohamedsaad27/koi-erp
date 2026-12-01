<?php

namespace App\Modules\Customers\Enums;

enum CustomerType: string
{
    case Individual = 'individual';
    case Pharmacy = 'pharmacy';

    public function label(): string
    {
        return __('customers::customers.types.'.$this->value);
    }
}
