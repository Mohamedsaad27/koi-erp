<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\CategoryFactory;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Category tree limited to two levels (main → sub).
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property RecordStatus $status
 * @property-read Category|null $parent
 */
class Category extends Model implements HasAuditSnapshot
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name'];

    protected function casts(): array
    {
        return ['status' => RecordStatus::class];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Categories are archived, never deleted.'));
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<Category>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', RecordStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    /**
     * "Parent / Child" display path.
     */
    public function path(): string
    {
        return $this->parent ? $this->parent->name.' / '.$this->name : $this->name;
    }

    public function auditSnapshot(): array
    {
        return ['name' => $this->name, 'parent_id' => $this->parent_id, 'status' => $this->status?->value];
    }

    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }
}
