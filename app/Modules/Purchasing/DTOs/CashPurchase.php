<?php

namespace App\Modules\Purchasing\DTOs;

/**
 * Validated cash purchase input. The operation key (a UUID issued with the form)
 * makes a repeated submission return the original invoice. The shipping cost
 * is optional ('0' when the invoice has none).
 */
final readonly class CashPurchase
{
    /**
     * @param  list<CashPurchaseLine>  $lines
     */
    public function __construct(
        public string $operationKey,
        public int $supplierId,
        public string $supplierReference,
        public string $invoiceDate,
        public int $financialAccountId,
        public int $locationId,
        public array $lines,
        public ?string $notes = null,
        public string $shippingCost = '0',
    ) {}
}
