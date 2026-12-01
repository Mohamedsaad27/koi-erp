<?php

namespace App\Modules\Finance\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\ChartAccount;

/**
 * Chart of accounts is owner-only (Phase 2 decision 8).
 */
class ChartAccountPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }

    public function update(User $actor, ChartAccount $account): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }
}
