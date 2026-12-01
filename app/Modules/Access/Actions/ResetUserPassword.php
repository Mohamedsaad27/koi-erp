<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\User;
use App\Shared\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;

/**
 * Owner sets a new password for a staff member. Existing sessions of that
 * user (other than the acting owner's own session) are revoked.
 */
class ResetUserPassword
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(User $actor, User $user, string $password): User
    {
        return DB::transaction(function () use ($actor, $user, $password) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            $user->password = $password;
            $user->setRememberToken(null);
            $user->save();

            if (config('session.driver') === 'database' && ! $actor->is($user)) {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            $this->audit->handle('user.password_reset', $user);

            return $user;
        });
    }
}
