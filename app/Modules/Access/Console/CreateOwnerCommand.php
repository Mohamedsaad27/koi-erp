<?php

namespace App\Modules\Access\Console;

use App\Modules\Access\Actions\CreateUser;
use App\Modules\Access\Enums\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Creates an owner account interactively. Used for the first owner on a fresh
 * install instead of seeding default credentials.
 */
class CreateOwnerCommand extends Command
{
    protected $signature = 'koi:create-owner';

    protected $description = 'Create an owner account (interactive; password is never passed as an argument)';

    public function handle(CreateUser $createUser): int
    {
        $data = [
            'name' => trim((string) $this->ask('الاسم')),
            'email' => mb_strtolower(trim((string) $this->ask('البريد الإلكتروني'))),
            'password' => (string) $this->secret('كلمة المرور'),
        ];
        $data['password_confirmation'] = (string) $this->secret('تأكيد كلمة المرور');

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = $createUser->handle(
            $data['name'],
            $data['email'],
            $data['password'],
            UserRole::Owner,
            reason: 'koi:create-owner',
        );

        $this->info("تم إنشاء حساب المالك: {$user->email}");

        return self::SUCCESS;
    }
}
