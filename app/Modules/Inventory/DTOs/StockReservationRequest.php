<?php

namespace App\Modules\Inventory\DTOs;

/**
 * Units to hold for one source document at one location, all or nothing.
 */
final readonly class StockReservationRequest
{
    /**
     * @param  list<StockIssueLine>  $lines
     */
    public function __construct(
        public int $locationId,
        public string $sourceType,
        public int $sourceId,
        public string $sourceReference,
        public array $lines,
    ) {}
}
