<?php

namespace App\Modules\Sales\DTOs;

use App\Modules\Sales\Enums\ReturnSettlement;

/**
 * Validated input for one sales return, received and inspected in one step.
 * Amounts are never taken from the client: they come from the sale snapshot.
 */
final readonly class SalesReturnEntry
{
    /**
     * @param  list<SalesReturnEntryLine>  $lines
     */
    public function __construct(
        public string $operationKey,
        public int $orderId,
        public string $returnDate,
        public ReturnSettlement $settlement,
        public ?int $financialAccountId,
        public string $reason,
        public array $lines,
    ) {}
}
