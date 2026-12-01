<?php

namespace App\Modules\Finance\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\FinancialAccount;

/**
 * Treasury accounts are owner-only (Phase 2 decision 8).
 */
class FinancialAccountPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function create(User $actor): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function update(User $actor, FinancialAccount $account): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function changeStatus(User $actor, FinancialAccount $account): bool
    {
        return $this->isActiveOwner($actor);
    }

    private function isActiveOwner(User $actor): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }
}
