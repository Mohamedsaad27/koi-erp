<?php

namespace App\Shared\Support;

/**
 * Strict calendar-date (business date) validation for `Y-m-d` strings.
 * Never throws, unlike Carbon::createFromFormat on malformed input.
 */
final class CalendarDate
{
    public static function isValid(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /**
     * Today's business date in the display timezone (Africa/Cairo), as `Y-m-d`.
     */
    public static function today(): string
    {
        return now(config('app.display_timezone', 'Africa/Cairo'))->toDateString();
    }
}
