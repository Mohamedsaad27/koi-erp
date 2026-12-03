<?php

namespace App\Modules\Inventory\DTOs;

/**
 * One variant entering owned stock: whole units and their total cost
 * (decimal string, at most four decimals).
 */
final readonly class StockReceiptLine
{
    public function __construct(
        public int $variantId,
        public int $quantity,
        public string $value,
    ) {}
}
