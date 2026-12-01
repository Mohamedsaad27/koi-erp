<?php

namespace App\Modules\Catalog\Models;

use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property int $id
 * @property int $brand_id
 * @property int $category_id
 * @property string $name
 * @property string|null $description
 * @property RecordStatus $status
 * @property-read Brand $brand
 * @property-read Category $category
 */
class Product extends Model implements HasAuditSnapshot
{
    /** @var list<string> */
    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['status' => RecordStatus::class];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Products are archived, never deleted.'));
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    public function auditSnapshot(): array
    {
        return [
            'name' => $this->name,
            'brand_id' => $this->brand_id,
            'category_id' => $this->category_id,
            'status' => $this->status?->value,
        ];
    }
}
