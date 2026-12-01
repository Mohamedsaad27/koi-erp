<?php

namespace App\Shared\Support;

/**
 * Normalizes Egyptian mobile numbers to the local form 01XXXXXXXXX
 * (prefixes 010, 011, 012, 015). Accepts +20 / 0020 / 20 prefixes, spaces,
 * dashes, parentheses and Arabic-Indic digits.
 */
final class EgyptianPhone
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $digits = preg_replace('/[\s\-().]/u', '', $digits) ?? '';

        if (str_starts_with($digits, '+20')) {
            $digits = '0'.substr($digits, 3);
        } elseif (str_starts_with($digits, '0020')) {
            $digits = '0'.substr($digits, 4);
        } elseif (preg_match('/^20(1[0125]\d{8})$/', $digits, $match) === 1) {
            $digits = '0'.$match[1];
        }

        return preg_match('/^01[0125]\d{8}$/', $digits) === 1 ? $digits : null;
    }
}
