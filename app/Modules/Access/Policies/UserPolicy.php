<?php

namespace App\Modules\Access\Policies;

use App\Modules\Access\Models\User;

/**
 * Only active owners manage staff accounts. Business rules (last owner,
 * self-deactivation) are enforced in the Access actions.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function create(User $actor): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function update(User $actor, User $user): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function changeStatus(User $actor, User $user): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function resetPassword(User $actor, User $user): bool
    {
        return $this->isActiveOwner($actor);
    }

    private function isActiveOwner(User $actor): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }
}
