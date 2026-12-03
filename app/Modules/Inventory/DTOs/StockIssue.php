<?php

namespace App\Modules\Inventory\DTOs;

/**
 * Owned stock leaving a location for a business document (Phase 4A: cash sale).
 * One variant appears at most once; Inventory prices the issue at its moving
 * average, never the caller.
 */
final readonly class StockIssue
{
    /**
     * @param  list<StockIssueLine>  $lines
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
