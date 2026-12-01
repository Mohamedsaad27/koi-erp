<?php

namespace App\Modules\Inventory\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Models\StockLocation;

/**
 * Stock locations are master data for any active staff member.
 */
class StockLocationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive();
    }

    public function update(User $actor, StockLocation $location): bool
    {
        return $actor->isActive();
    }

    public function changeStatus(User $actor, StockLocation $location): bool
    {
        return $actor->isActive();
    }
}
