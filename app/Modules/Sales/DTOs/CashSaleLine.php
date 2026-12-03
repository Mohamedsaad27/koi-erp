<?php

namespace App\Modules\Sales\DTOs;

/**
 * One validated sale line: SKU, whole units, unit selling price and optional line
 * discount (decimal strings, at most two decimals).
 */
final readonly class CashSaleLine
{
    public function __construct(
        public string $sku,
        public int $quantity,
        public string $unitPrice,
        public string $discount = '0',
    ) {}
}
