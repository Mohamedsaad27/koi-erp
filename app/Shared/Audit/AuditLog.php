<?php

namespace App\Shared\Audit;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Append-only audit record. Rows are never updated or deleted.
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string $action
 * @property string|null $target_type
 * @property int|null $target_id
 * @property array<string, mixed>|null $safe_before
 * @property array<string, mixed>|null $safe_after
 * @property string|null $reason
 * @property string|null $ip
 * @property string|null $request_id
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audit_logs';

    protected $fillable = [
        'actor_id',
        'action',
        'target_type',
        'target_id',
        'safe_before',
        'safe_after',
        'reason',
        'ip',
        'request_id',
    ];

    protected function casts(): array
    {
        return [
            'safe_before' => 'array',
            'safe_after' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit logs are append-only and cannot be updated.'));
        static::deleting(fn () => throw new LogicException('Audit logs are append-only and cannot be deleted.'));
    }
}
