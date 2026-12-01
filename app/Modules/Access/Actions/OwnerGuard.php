<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\UserRole;
use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Shared\Exceptions\BusinessRuleException;

/**
 * The system must always keep at least one active owner.
 * Call inside a transaction: owner rows are locked while counting.
 */
class OwnerGuard
{
    public function ensureAnotherActiveOwnerExists(User $user): void
    {
        $otherActiveOwners = User::query()
            ->where('role', UserRole::Owner->value)
            ->where('status', UserStatus::Active->value)
            ->whereKeyNot($user->id)
            ->lockForUpdate()
            ->count();

        if ($otherActiveOwners === 0) {
            throw new BusinessRuleException(__('access::users.errors.last_owner'), 'LAST_ACTIVE_OWNER');
        }
    }
}
