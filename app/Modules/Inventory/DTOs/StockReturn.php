<?php

namespace App\Modules\Inventory\DTOs;

/**
 * Goods of one customer return document, received and inspected in one step
 * (owner decision 2026-12-03). The source is the return document itself, so a
 * later return of the same sale writes its own movements.
 */
final readonly class StockReturn
{
    /**
     * @param  list<StockReturnLine>  $lines  at most one saleable and one damaged line per variant
     */
    public function __construct(
        public int $warehouseId,
        public string $sourceType,
        public int $sourceId,
        public ?string $sourceReference,
        public string $businessDate,
        public string $reason,
        public array $lines,
    ) {}
}
