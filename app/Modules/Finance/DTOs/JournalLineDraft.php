<?php

namespace App\Modules\Finance\DTOs;

/**
 * One journal line to post. Amounts are decimal strings with at most two
 * decimals; exactly one of debit/credit is positive (AR-LED-02).
 */
final readonly class JournalLineDraft
{
    public function __construct(
        public int $accountId,
        public string $debit = '0',
        public string $credit = '0',
        public ?string $description = null,
        public ?int $supplierId = null,
        public ?int $courierId = null,
        public ?int $customerId = null,
        public ?int $orderId = null,
    ) {}

    public static function debit(int $accountId, string $amount, ?string $description = null): self
    {
        return new self($accountId, debit: $amount, description: $description);
    }

    public static function credit(int $accountId, string $amount, ?string $description = null): self
    {
        return new self($accountId, credit: $amount, description: $description);
    }
}
