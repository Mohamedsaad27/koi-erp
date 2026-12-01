<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Product;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use Illuminate\Support\Facades\DB;

/**
 * Creates a product with its first (default) variant in one transaction,
 * so every product always has at least one SKU.
 */
class CreateProduct
{
    public function __construct(
        private readonly CreateVariant $createVariant,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(int $brandId, int $categoryId, string $name, ?string $description, VariantData $firstVariant): Product
    {
        return DB::transaction(function () use ($brandId, $categoryId, $name, $description, $firstVariant) {
            $product = new Product(['name' => $name, 'description' => $description]);
            $product->brand_id = $brandId;
            $product->category_id = $categoryId;
            $product->status = RecordStatus::Active;
            $product->save();

            $this->audit->handle('product.created', $product, after: $product->auditSnapshot());

            $this->createVariant->handle($product, $firstVariant);

            return $product->load('variants');
        });
    }
}
