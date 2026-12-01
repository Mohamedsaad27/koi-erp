<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\UserRole;
use App\Modules\Access\Models\User;
use App\Shared\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    public function __construct(
        private readonly RecordAudit $audit,
        private readonly OwnerGuard $ownerGuard,
    ) {}

    public function handle(User $user, string $name, string $email, UserRole $role): User
    {
        return DB::transaction(function () use ($user, $name, $email, $role) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $before = $user->auditSnapshot();

            if ($user->isOwner() && $role !== UserRole::Owner) {
                $this->ownerGuard->ensureAnotherActiveOwnerExists($user);
            }

            $user->name = $name;
            $user->email = $email;
            $user->role = $role;

            if (! $user->isDirty()) {
                return $user;
            }

            $user->save();

            $this->audit->handle('user.updated', $user, $before, $user->auditSnapshot());

            return $user;
        });
    }
}
