<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Shared\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;

class ActivateUser
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(User $user, ?string $reason = null): User
    {
        return DB::transaction(function () use ($user, $reason) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->isActive()) {
                return $user;
            }

            $before = $user->auditSnapshot();

            $user->status = UserStatus::Active;
            $user->deactivated_at = null;
            $user->save();

            $this->audit->handle('user.activated', $user, $before, $user->auditSnapshot(), $reason);

            return $user;
        });
    }
}
