<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Product;
use App\Shared\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;

class UpdateProduct
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(Product $product, int $brandId, int $categoryId, string $name, ?string $description): Product
    {
        return DB::transaction(function () use ($product, $brandId, $categoryId, $name, $description) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $before = $product->auditSnapshot();

            $product->fill(['name' => $name, 'description' => $description]);
            $product->brand_id = $brandId;
            $product->category_id = $categoryId;
            $product->save();

            $this->audit->handle('product.updated', $product, before: $before, after: $product->auditSnapshot());

            return $product;
        });
    }
}
