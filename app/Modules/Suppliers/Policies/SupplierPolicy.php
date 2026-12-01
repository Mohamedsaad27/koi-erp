<?php

namespace App\Modules\Suppliers\Policies;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Suppliers and offers are master data for any active staff member.
 * Quoted costs and their history are owner-only (Phase 2 decision 8).
 */
class SupplierPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive();
    }

    public function update(User $actor, Model $record): bool
    {
        return $actor->isActive();
    }

    public function changeStatus(User $actor, Model $record): bool
    {
        return $actor->isActive();
    }

    public function manageCosts(User $actor): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }
}
