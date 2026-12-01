<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\ProductVariant;
use App\Shared\Audit\RecordAudit;
use App\Shared\Money\Decimal;
use Illuminate\Support\Facades\DB;

/**
 * Updates variant details and list prices. The SKU is never changed; past
 * documents keep their own price snapshots (BR-CAT-06, BR-CAT-07).
 */
class UpdateVariant
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(ProductVariant $variant, VariantData $data): ProductVariant
    {
        return DB::transaction(function () use ($variant, $data) {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $before = $variant->auditSnapshot();

            $variant->fill([
                'variant_name' => $data->variantName,
                'barcode' => $data->barcode,
                'retail_price' => Decimal::money($data->retailPrice),
                'wholesale_price' => Decimal::money($data->wholesalePrice),
                'minimum_stock' => $data->minimumStock,
            ]);
            $variant->save();

            $this->audit->handle('variant.updated', $variant, before: $before, after: $variant->auditSnapshot());

            return $variant;
        });
    }
}
