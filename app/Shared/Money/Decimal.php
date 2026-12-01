<?php

namespace App\Shared\Money;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Fixed-point decimal helpers on top of brick/math (ACCOUNTING_RULES.md §4).
 *
 * Amounts cross every boundary as decimal strings. Floats are never accepted:
 * they are rejected before any arithmetic happens.
 */
final class Decimal
{
    /** Posted EGP amounts: DECIMAL(18,2). */
    public const MONEY_SCALE = 2;

    /** Unit costs and intermediate persisted amounts: DECIMAL(18,4). */
    public const COST_SCALE = 4;

    /**
     * Parse an exact decimal value. Throws for floats, empty or non-numeric input.
     */
    public static function of(mixed $value): BigDecimal
    {
        if ($value instanceof BigDecimal) {
            return $value;
        }

        // Typed as mixed on purpose: a union type would silently coerce a float to a string.
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException('Decimal values must be strings or integers, never floats.');
        }

        if (is_string($value)) {
            $value = trim($value);

            if (preg_match('/^-?\d+(\.\d+)?$/', $value) !== 1) {
                throw new InvalidArgumentException('Not a plain decimal string.');
            }
        }

        try {
            return BigDecimal::of($value);
        } catch (MathException $e) {
            throw new InvalidArgumentException('Not a valid decimal value.', previous: $e);
        }
    }

    /**
     * True when the value parses and has at most the given number of decimals.
     */
    public static function isValid(mixed $value, int $maxScale): bool
    {
        if (! is_string($value) && ! is_int($value)) {
            return false;
        }

        try {
            return self::of($value)->getScale() <= $maxScale;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Round to 2 decimals with the configured policy and return a string.
     */
    public static function money(mixed $value): string
    {
        return self::of($value)->toScale(self::MONEY_SCALE, self::rounding())->toString();
    }

    /**
     * Round to 4 decimals with the configured policy and return a string.
     */
    public static function cost(mixed $value): string
    {
        return self::of($value)->toScale(self::COST_SCALE, self::rounding())->toString();
    }

    /**
     * Display format with thousands separators and two decimals, e.g. "1,250.00".
     * String-based, so large values never pass through a float.
     */
    public static function display(mixed $value): string
    {
        $money = self::money($value);
        $negative = str_starts_with($money, '-');
        [$integer, $fraction] = explode('.', ltrim($money, '-'));

        $grouped = ltrim(strrev(implode(',', str_split(strrev($integer), 3))), ',');

        return ($negative ? '-' : '').$grouped.'.'.$fraction;
    }

    /**
     * Exact sum of decimal values (no rounding).
     *
     * @param  iterable<mixed>  $values
     */
    public static function sum(iterable $values): BigDecimal
    {
        $total = BigDecimal::zero();

        foreach ($values as $value) {
            $total = $total->plus(self::of($value));
        }

        return $total;
    }

    /**
     * The configured rounding policy (config koi.money.rounding).
     */
    public static function rounding(): RoundingMode
    {
        return match (config('koi.money.rounding', 'half_up')) {
            'half_up' => RoundingMode::HalfUp,
            'half_even' => RoundingMode::HalfEven,
            'half_down' => RoundingMode::HalfDown,
            default => throw new InvalidArgumentException('Unsupported rounding policy.'),
        };
    }
}
