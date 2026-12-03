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
     * Selectable variants for the given SKUs, keyed by normalized SKU. Unknown or
     * archived SKUs are simply missing from the result.
     *
     * @param  list<string>  $skus
     * @return array<string, array{id: int, sku: string, name: string}>
     */
    public function selectableBySkus(array $skus): array
    {
        $normalized = array_values(array_unique(array_map(fn (string $sku) => mb_strtoupper(trim($sku)), $skus)));

        return ProductVariant::query()
            ->selectable()
            ->with('product:id,name')
            ->whereIn('sku', $normalized)
            ->get()
            ->mapWithKeys(fn (ProductVariant $variant) => [$variant->sku => $this->snapshot($variant)])
            ->all();
    }

    /**
     * Selectable variants for searchable pickers (bounded list): code, display
     * name and barcode, so staff can search by any of them.
     *
     * @return list<array{sku: string, name: string, barcode: string|null}>
     */
    public function selectableOptions(int $limit = 2000): array
    {
        return ProductVariant::query()
            ->selectable()
            ->with('product:id,name')
            ->orderBy('sku')
            ->limit($limit)
            ->get()
            ->map(fn (ProductVariant $variant) => [
                'sku' => $variant->sku,
                'name' => $variant->displayName(),
                'barcode' => $variant->barcode,
            ])
            ->values()
            ->all();
    }

    /**
     * Selectable variants for the wholesale sale picker: id, code, name, barcode
     * and the catalog wholesale price as the default selling price (bounded list).
     *
     * @return list<array{id: int, sku: string, name: string, barcode: string|null, price: string}>
     */
    public function wholesaleOptions(int $limit = 2000): array
    {
        return $this->pricedOptions('wholesale_price', $limit);
    }

    /**
     * Selectable variants for the COD order picker, with the catalog retail price
     * as the default selling price (bounded list).
     *
     * @return list<array{id: int, sku: string, name: string, barcode: string|null, price: string}>
     */
    public function retailOptions(int $limit = 2000): array
    {
        return $this->pricedOptions('retail_price', $limit);
    }

    /**
     * @param  'wholesale_price'|'retail_price'  $priceColumn
     * @return list<array{id: int, sku: string, name: string, barcode: string|null, price: string}>
     */
    private function pricedOptions(string $priceColumn, int $limit): array
    {
        return ProductVariant::query()
            ->selectable()
            ->with('product:id,name')
            ->orderBy('sku')
            ->limit($limit)
            ->get()
            ->map(fn (ProductVariant $variant) => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'name' => $variant->displayName(),
                'barcode' => $variant->barcode,
                'price' => (string) $variant->{$priceColumn},
            ])
            ->values()
            ->all();
    }

    /**
     * Id of any variant (also archived) with the given SKU, for searches.
     */
    public function idForSku(string $sku): ?int
    {
        $id = ProductVariant::query()->where('sku', mb_strtoupper(trim($sku)))->value('id');

        return $id === null ? null : (int) $id;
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
