<?php

namespace App\Modules\Purchasing\DTOs;

/**
 * One validated purchase line: SKU, whole units, unit price and optional line
 * discount (decimal strings, at most two decimals).
 */
final readonly class CashPurchaseLine
{
    public function __construct(
        public string $sku,
        public int $quantity,
        public string $unitPrice,
        public string $discount = '0',
    ) {}
}
