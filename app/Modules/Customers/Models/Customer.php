<?php

namespace App\Modules\Customers\Models;

use App\Modules\Customers\Database\Factories\CustomerFactory;
use App\Modules\Customers\Enums\CustomerType;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * @property int $id
 * @property CustomerType $type
 * @property string $name
 * @property string|null $normalized_phone
 * @property string|null $address
 * @property RecordStatus $status
 */
class Customer extends Model implements HasAuditSnapshot
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'address'];

    protected function casts(): array
    {
        return [
            'type' => CustomerType::class,
            'status' => RecordStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Customers are archived, never deleted.'));
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    /**
     * The phone is personal data: the audit records only whether it changed.
     */
    public function auditSnapshot(): array
    {
        return [
            'type' => $this->type?->value,
            'name' => $this->name,
            'has_phone' => $this->normalized_phone !== null,
            'status' => $this->status?->value,
        ];
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}
