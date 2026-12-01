<?php

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\ProductVariant;

/**
 * Public Catalog boundary for other modules: look up a selectable SKU
 * (active variant of an active product) without touching Catalog internals.
 */
class FindVariant
{
    /**
     * @return array{id: int, sku: string, name: string}|null
     */
    public function bySku(string $sku): ?array
    {
        $variant = ProductVariant::query()
            ->selectable()
            ->with('product:id,name')
            ->where('sku', mb_strtoupper(trim($sku)))
            ->first();

        return $variant ? $this->snapshot($variant) : null;
    }

    /**
     * Snapshot of any variant (also archived), for displaying existing references.
     *
     * @return array{id: int, sku: string, name: string}|null
     */
    public function byId(int $id): ?array
    {
        $variant = ProductVariant::query()->with('product:id,name')->find($id);

        return $variant ? $this->snapshot($variant) : null;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{id: int, sku: string, name: string}>
     */
    public function byIds(array $ids): array
    {
        return ProductVariant::query()
            ->with('product:id,name')
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (ProductVariant $variant) => [$variant->id => $this->snapshot($variant)])
            ->all();
    }

    /**
     * @return array{id: int, sku: string, name: string}
     */
    private function snapshot(ProductVariant $variant): array
    {
        return ['id' => $variant->id, 'sku' => $variant->sku, 'name' => $variant->displayName()];
    }
}
