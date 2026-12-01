<?php

namespace App\Modules\Finance\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\JournalEntry;

/**
 * Journals are read-only in the UI and visible to the owner only.
 */
class JournalEntryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }

    public function view(User $actor, JournalEntry $entry): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }
}
