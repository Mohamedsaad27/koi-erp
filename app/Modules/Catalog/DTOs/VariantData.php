<?php

namespace App\Modules\Catalog\DTOs;

/**
 * Validated variant fields. Prices are decimal strings (two decimals at most).
 */
final readonly class VariantData
{
    public function __construct(
        public ?string $variantName,
        public ?string $barcode,
        public string $retailPrice,
        public string $wholesalePrice,
        public int $minimumStock,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $barcode = isset($validated['barcode']) ? trim((string) $validated['barcode']) : '';
        $variantName = isset($validated['variant_name']) ? trim((string) $validated['variant_name']) : '';

        return new self(
            variantName: $variantName === '' ? null : $variantName,
            barcode: $barcode === '' ? null : $barcode,
            retailPrice: (string) $validated['retail_price'],
            wholesalePrice: (string) $validated['wholesale_price'],
            minimumStock: (int) ($validated['minimum_stock'] ?? 0),
        );
    }
}
