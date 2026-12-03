<?php

namespace App\Modules\Sales\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;

/**
 * Operations staff and the owner have the same return permissions: accept
 * returns, write off damaged returns and pay refunds (owner decision
 * 2026-12-03). Every action is audited.
 */
class SalesReturnPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function view(User $actor, SalesReturn $return): bool
    {
        return $actor->isActive();
    }

    /**
     * Record a return against the given sold order.
     */
    public function create(User $actor, ?SalesOrder $order = null): bool
    {
        return $actor->isActive();
    }

    public function refund(User $actor, SalesReturn $return): bool
    {
        return $actor->isActive();
    }
}
