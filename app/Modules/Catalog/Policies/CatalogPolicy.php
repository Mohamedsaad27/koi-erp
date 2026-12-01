<?php

namespace App\Modules\Catalog\Policies;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Catalog master data (brands, categories, products, variants) is managed by
 * any active staff member, owner or operations (Phase 2 decision 8).
 */
class CatalogPolicy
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
}
