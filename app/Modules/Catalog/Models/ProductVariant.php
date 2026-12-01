<?php

namespace App\Modules\Catalog\Models;

use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Sellable SKU. The SKU is generated on creation and never changes (BR-CAT-01).
 * Prices are list prices only; documents snapshot them (BR-CAT-06).
 *
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property string|null $barcode
 * @property string|null $variant_name
 * @property string $retail_price
 * @property string $wholesale_price
 * @property int $minimum_stock
 * @property RecordStatus $status
 * @property-read Product $product
 */
class ProductVariant extends Model implements HasAuditSnapshot
{
    /**
     * SKU and status are set only by Catalog actions.
     *
     * @var list<string>
     */
    protected $fillable = ['barcode', 'variant_name', 'retail_price', 'wholesale_price', 'minimum_stock'];

    protected function casts(): array
    {
        return [
            'retail_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'minimum_stock' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $variant) {
            if ($variant->isDirty('sku')) {
                throw new LogicException('A SKU never changes after creation.');
            }
        });
        static::deleting(fn () => throw new LogicException('Variants are archived, never deleted.'));
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Active variants of active products: the only ones offered in pickers.
     *
     * @param  Builder<ProductVariant>  $query
     */
    public function scopeSelectable(Builder $query): void
    {
        $query->where('status', RecordStatus::Active->value)
            ->whereHas('product', fn (Builder $product) => $product->where('status', RecordStatus::Active->value));
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    /**
     * Product name plus variant name when the product has several variants.
     */
    public function displayName(): string
    {
        $productName = $this->product?->name ?? '';

        return $this->variant_name ? $productName.' — '.$this->variant_name : $productName;
    }

    public function auditSnapshot(): array
    {
        return [
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'variant_name' => $this->variant_name,
            'retail_price' => $this->retail_price,
            'wholesale_price' => $this->wholesale_price,
            'minimum_stock' => $this->minimum_stock,
            'status' => $this->status?->value,
        ];
    }
}
