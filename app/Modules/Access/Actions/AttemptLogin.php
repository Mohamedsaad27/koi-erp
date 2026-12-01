<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\UserStatus;
use App\Shared\Audit\RecordAudit;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Staff login: email + password, active accounts only, 5 failed attempts per
 * email+IP then a temporary lockout. Inactive accounts get the same generic
 * failure message as wrong credentials.
 */
class AttemptLogin
{
    public const MAX_ATTEMPTS = 5;

    public const LOCKOUT_SECONDS = 300;

    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(Request $request, string $email, string $password): void
    {
        $key = $this->throttleKey($email, $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));
            $this->audit->handle('auth.lockout', after: ['email' => $email]);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $credentials = [
            'email' => $email,
            'password' => $password,
            fn ($query) => $query->where('status', UserStatus::Active->value),
        ];

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
            $this->audit->handle('auth.login_failed', after: ['email' => $email]);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $this->audit->handle('auth.login', Auth::user());
    }

    private function throttleKey(string $email, ?string $ip): string
    {
        return 'login:'.Str::transliterate(Str::lower($email)).'|'.$ip;
    }
}
