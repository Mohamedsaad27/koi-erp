<?php

namespace App\Modules\Inventory\DTOs;

/**
 * Owned-stock receipt handed to ReceiveOwnedStock by the owning module. The source
 * reference identifies the business document; one variant appears at most once.
 */
final readonly class StockReceipt
{
    /**
     * @param  list<StockReceiptLine>  $lines
     */
    public function __construct(
        public int $locationId,
        public string $sourceType,
        public int $sourceId,
        public ?string $sourceReference,
        public string $businessDate,
        public array $lines,
    ) {}
}
