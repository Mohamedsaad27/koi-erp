<?php

namespace App\Modules\Shipping\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Shipping\Models\Courier;

/**
 * Couriers are master data for any active staff member (owner decision
 * 2026-12-03: operations and owner share sales and shipping permissions).
 */
class CourierPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive();
    }

    public function update(User $actor, Courier $courier): bool
    {
        return $actor->isActive();
    }

    public function changeStatus(User $actor, Courier $courier): bool
    {
        return $actor->isActive();
    }
}
