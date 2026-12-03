<?php

namespace App\Modules\Inventory\DTOs;

/**
 * One variant leaving owned stock: whole units only; the cost is computed by
 * Inventory.
 */
final readonly class StockIssueLine
{
    public function __construct(
        public int $variantId,
        public int $quantity,
    ) {}
}
