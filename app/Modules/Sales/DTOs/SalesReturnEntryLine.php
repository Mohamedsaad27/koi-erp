<?php

namespace App\Modules\Sales\DTOs;

/**
 * Units of one original sales line coming back, split by inspection result.
 */
final readonly class SalesReturnEntryLine
{
    public function __construct(
        public int $salesItemId,
        public int $saleableQuantity,
        public int $damagedQuantity,
        public ?string $damageReason = null,
    ) {}
}
