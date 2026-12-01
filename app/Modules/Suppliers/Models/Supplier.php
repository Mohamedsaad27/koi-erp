<?php

namespace App\Modules\Suppliers\Models;

use App\Modules\Suppliers\Database\Factories\SupplierFactory;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property RecordStatus $status
 */
class Supplier extends Model implements HasAuditSnapshot
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'phone', 'address'];

    protected function casts(): array
    {
        return ['status' => RecordStatus::class];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Suppliers are archived, never deleted.'));
    }

    /**
     * @return HasMany<SupplierProduct, $this>
     */
    public function offers(): HasMany
    {
        return $this->hasMany(SupplierProduct::class);
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    public function auditSnapshot(): array
    {
        return ['name' => $this->name, 'phone' => $this->phone, 'status' => $this->status?->value];
    }

    protected static function newFactory(): SupplierFactory
    {
        return SupplierFactory::new();
    }
}
