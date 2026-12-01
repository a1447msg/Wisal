<?php

namespace App\Services;

/**
 * Saudi-first phone normalization. Returns digits in international form
 * (e.g. 966512345678). Non-Saudi international numbers are kept as digits.
 */
class Phone
{
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }
        // Convert Arabic-Indic and Persian digits to ASCII.
        $input = strtr($input, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $digits = preg_replace('/\D+/', '', $input);
        if ($digits === '' || $digits === null) {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (preg_match('/^05\d{8}$/', $digits)) {
            return '966' . substr($digits, 1);
        }
        if (preg_match('/^5\d{8}$/', $digits)) {
            return '966' . $digits;
        }
        if (preg_match('/^9665\d{8}$/', $digits)) {
            return $digits;
        }
        if (strlen($digits) >= 8 && strlen($digits) <= 15 && ! str_starts_with($digits, '0')) {
            return $digits; // other international numbers
        }

        return null;
    }

    public static function isValid(?string $input): bool
    {
        return self::normalize($input) !== null;
    }

    public static function display(?string $normalized): string
    {
        if (! $normalized) {
            return '';
        }
        if (preg_match('/^966(5\d{8})$/', $normalized, $m)) {
            return '0' . $m[1];
        }

        return '+' . $normalized;
    }
}
