<?php

namespace App\Modules\Sales\Services;

use App\Modules\Sales\DTOs\CashSaleLine;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use Brick\Math\BigDecimal;

/**
 * Server-side line pricing shared by wholesale sales and COD orders:
 * total = quantity × unit price − discount, exact to two decimals (prices and
 * discounts carry at most two decimals). Nothing from the client is trusted.
 */
class SaleLinePricer
{
    /**
     * @param  list<mixed>  $lines
     * @param  string  $messages  translation prefix holding invalid_line and duplicate_variant
     * @return list<array{line: CashSaleLine, total: BigDecimal}>
     */
    public function price(array $lines, string $messages): array
    {
        $priced = [];
        $skus = [];

        foreach ($lines as $line) {
            $valid = $line instanceof CashSaleLine
                && $line->quantity > 0
                && Decimal::isValid($line->unitPrice, Decimal::MONEY_SCALE)
                && Decimal::isValid($line->discount, Decimal::MONEY_SCALE);

            if (! $valid) {
                throw new BusinessRuleException(__($messages.'.invalid_line'), 'SALE_INVALID_LINE');
            }

            $unitPrice = Decimal::of($line->unitPrice);
            $discount = Decimal::of($line->discount);
            $total = $unitPrice->multipliedBy($line->quantity)->minus($discount);

            if (! $unitPrice->isPositive() || $discount->isNegative() || ! $total->isPositive()) {
                throw new BusinessRuleException(__($messages.'.invalid_line'), 'SALE_INVALID_LINE');
            }

            $skus[] = mb_strtoupper(trim($line->sku));
            $priced[] = ['line' => $line, 'total' => $total];
        }

        if (count($skus) !== count(array_unique($skus))) {
            throw new BusinessRuleException(__($messages.'.duplicate_variant'), 'SALE_DUPLICATE_VARIANT');
        }

        return $priced;
    }
}
