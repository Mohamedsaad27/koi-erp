<?php

namespace App\Modules\Sales\DTOs;

/**
 * A website COD order entered manually by staff (Phase 4B). Lines use the same
 * shape as a cash sale line; every total is computed by RecordCodOrder.
 */
final readonly class CodOrder
{
    /**
     * @param  list<CashSaleLine>  $lines
     */
    public function __construct(
        public string $operationKey,
        public int $customerId,
        public string $orderDate,
        public string $customerPhone,
        public string $deliveryAddress,
        public int $locationId,
        public string $shippingFee,
        public array $lines,
        public ?string $notes = null,
    ) {}
}
