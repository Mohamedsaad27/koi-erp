<?php

namespace App\Shared\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Timestamps are stored in UTC and shown to staff in the display timezone
 * (config app.display_timezone, Africa/Cairo) as DD/MM/YYYY.
 */
final class DisplayTime
{
    public static function dateTime(?DateTimeInterface $value): string
    {
        return self::format($value, 'd/m/Y H:i');
    }

    public static function date(?DateTimeInterface $value): string
    {
        return self::format($value, 'd/m/Y');
    }

    /**
     * Calendar dates (business dates) have no time zone; format without conversion.
     */
    public static function calendarDate(?DateTimeInterface $value): string
    {
        return $value === null ? '—' : $value->format('d/m/Y');
    }

    private static function format(?DateTimeInterface $value, string $pattern): string
    {
        if ($value === null) {
            return '—';
        }

        return Carbon::instance($value)
            ->setTimezone(config('app.display_timezone', 'Africa/Cairo'))
            ->format($pattern);
    }
}
