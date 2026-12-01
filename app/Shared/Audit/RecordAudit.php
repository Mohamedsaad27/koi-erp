<?php

namespace App\Shared\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes one append-only audit record. Call it inside the same database
 * transaction as the change it describes so both commit or roll back together.
 */
class RecordAudit
{
    /**
     * Attributes that must never be written to the audit trail.
     *
     * @var list<string>
     */
    public const REDACTED = ['password', 'password_confirmation', 'current_password', 'remember_token'];

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function handle(
        string $action,
        ?Model $target = null,
        array $before = [],
        array $after = [],
        ?string $reason = null,
        ?int $actorId = null,
    ): AuditLog {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::create([
            'actor_id' => $actorId ?? Auth::id(),
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
            'safe_before' => $this->sanitize($before),
            'safe_after' => $this->sanitize($after),
            'reason' => $reason !== null ? Str::limit($reason, 500, '') : null,
            'ip' => $request?->ip(),
            'request_id' => $request ? $this->requestId($request) : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>|null
     */
    private function sanitize(array $values): ?array
    {
        $values = Arr::except($values, self::REDACTED);

        return $values === [] ? null : $values;
    }

    private function requestId(Request $request): string
    {
        if (! $request->attributes->has('request_id')) {
            $request->attributes->set(
                'request_id',
                Str::limit((string) ($request->headers->get('X-Request-Id') ?: Str::uuid()), 64, ''),
            );
        }

        return $request->attributes->get('request_id');
    }
}
