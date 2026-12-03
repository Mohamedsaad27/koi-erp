<?php

namespace App\Modules\Sales\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Sales\Models\SalesOrder;

/**
 * Operations staff and the owner have the same sales permissions: record, view,
 * print and cancel sales (owner decision 2026-12-03). Every action is audited.
 */
class SalesOrderPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function view(User $actor, SalesOrder $order): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive();
    }

    public function confirm(User $actor, SalesOrder $order): bool
    {
        return $actor->isActive();
    }

    public function cancel(User $actor, SalesOrder $order): bool
    {
        return $actor->isActive();
    }
}
