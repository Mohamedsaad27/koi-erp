<?php

namespace App\Modules\Customers\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Customers\Models\Customer;

/**
 * Customers are master data for any active staff member.
 */
class CustomerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive();
    }

    public function update(User $actor, Customer $customer): bool
    {
        return $actor->isActive();
    }

    public function changeStatus(User $actor, Customer $customer): bool
    {
        return $actor->isActive();
    }
}
