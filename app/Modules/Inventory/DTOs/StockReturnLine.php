<?php

namespace App\Modules\Inventory\DTOs;

/**
 * One variant coming back from a customer: whole units at the cost they left
 * stock with (supplied by the selling module from its sale snapshot, AR-VAL-07).
 * Saleable units re-enter the warehouse; damaged units are written off.
 */
final readonly class StockReturnLine
{
    public function __construct(
        public int $variantId,
        public int $quantity,
        public string $value,
        public bool $damaged,
    ) {}
}
