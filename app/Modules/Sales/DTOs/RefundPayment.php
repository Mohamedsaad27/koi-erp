<?php

namespace App\Modules\Sales\DTOs;

/**
 * Validated input for paying (part of) the refund owed on a sales return.
 */
final readonly class RefundPayment
{
    public function __construct(
        public string $operationKey,
        public int $returnId,
        public string $refundDate,
        public int $financialAccountId,
        public string $amount,
        public ?string $notes = null,
    ) {}
}
