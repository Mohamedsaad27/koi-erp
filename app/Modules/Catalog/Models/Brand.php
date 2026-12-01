<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\BrandFactory;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property RecordStatus $status
 */
class Brand extends Model implements HasAuditSnapshot
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name'];

    protected function casts(): array
    {
        return ['status' => RecordStatus::class];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Brands are archived, never deleted.'));
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<Brand>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', RecordStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    public function auditSnapshot(): array
    {
        return ['name' => $this->name, 'status' => $this->status?->value];
    }

    protected static function newFactory(): BrandFactory
    {
        return BrandFactory::new();
    }
}
