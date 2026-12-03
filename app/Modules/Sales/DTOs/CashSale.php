<?php

namespace App\Modules\Sales\DTOs;

/**
 * Validated wholesale cash sale input. The operation key (a UUID issued with the
 * form) makes a repeated submission return the original sale.
 */
final readonly class CashSale
{
    /**
     * @param  list<CashSaleLine>  $lines
     */
    public function __construct(
        public string $operationKey,
        public int $customerId,
        public string $saleDate,
        public int $financialAccountId,
        public int $locationId,
        public array $lines,
        public ?string $notes = null,
    ) {}
}
