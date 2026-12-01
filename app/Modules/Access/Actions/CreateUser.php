<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\UserRole;
use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Shared\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(string $name, string $email, string $password, UserRole $role, ?string $reason = null): User
    {
        return DB::transaction(function () use ($name, $email, $password, $role, $reason) {
            $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->role = $role;
            $user->status = UserStatus::Active;
            $user->email_verified_at = now();
            $user->save();

            $this->audit->handle('user.created', $user, after: $user->auditSnapshot(), reason: $reason);

            return $user;
        });
    }
}
