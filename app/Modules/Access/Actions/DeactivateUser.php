<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Deactivation takes effect immediately: the user's database sessions are
 * removed, and EnsureUserIsActive logs out any remaining session on its next request.
 */
class DeactivateUser
{
    public function __construct(
        private readonly RecordAudit $audit,
        private readonly OwnerGuard $ownerGuard,
    ) {}

    public function handle(User $actor, User $user, string $reason): User
    {
        if ($actor->is($user)) {
            throw new BusinessRuleException(__('access::users.errors.self_deactivation'), 'SELF_DEACTIVATION');
        }

        return DB::transaction(function () use ($user, $reason) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $user->isActive()) {
                return $user;
            }

            if ($user->isOwner()) {
                $this->ownerGuard->ensureAnotherActiveOwnerExists($user);
            }

            $before = $user->auditSnapshot();

            $user->status = UserStatus::Inactive;
            $user->deactivated_at = now();
            $user->setRememberToken(null);
            $user->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            $this->audit->handle('user.deactivated', $user, $before, $user->auditSnapshot(), $reason);

            return $user;
        });
    }
}
