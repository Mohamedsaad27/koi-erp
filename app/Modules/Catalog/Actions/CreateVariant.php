<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Money\Decimal;
use App\Shared\Numbering\NextNumber;
use Illuminate\Support\Facades\DB;

/**
 * Adds a variant with a generated, gap-free SKU (KOI-000001). The SKU is unique
 * in the database and never changes afterwards.
 */
class CreateVariant
{
    public function __construct(
        private readonly NextNumber $nextNumber,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(Product $product, VariantData $data): ProductVariant
    {
        return DB::transaction(function () use ($product, $data) {
            $variant = new ProductVariant([
                'variant_name' => $data->variantName,
                'barcode' => $data->barcode,
                'retail_price' => Decimal::money($data->retailPrice),
                'wholesale_price' => Decimal::money($data->wholesalePrice),
                'minimum_stock' => $data->minimumStock,
            ]);
            $variant->product_id = $product->id;
            $variant->sku = $this->nextNumber->handle('sku', 'KOI-');
            $variant->status = RecordStatus::Active;
            $variant->save();

            $this->audit->handle('variant.created', $variant, after: $variant->auditSnapshot());

            return $variant;
        });
    }
}
