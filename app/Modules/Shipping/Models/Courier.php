<?php

namespace App\Modules\Shipping\Models;

use App\Modules\Shipping\Database\Factories\CourierFactory;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Courier company or delivery person used for COD orders.
 *
 * @property int $id
 * @property string $name
 * @property string|null $normalized_phone
 * @property string|null $notes
 * @property RecordStatus $status
 */
class Courier extends Model implements HasAuditSnapshot
{
    /** @use HasFactory<CourierFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'notes'];

    protected function casts(): array
    {
        return [
            'status' => RecordStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Couriers are archived, never deleted.'));
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    public function auditSnapshot(): array
    {
        return [
            'name' => $this->name,
            'has_phone' => $this->normalized_phone !== null,
            'status' => $this->status?->value,
        ];
    }

    protected static function newFactory(): CourierFactory
    {
        return CourierFactory::new();
    }
}
