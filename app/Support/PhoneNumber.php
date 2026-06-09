<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalise a phone number to bare international digits (no +, no spaces).
     * A leading 0 is replaced with the default country code (62 = Indonesia).
     *
     *   08123456789  -> 628123456789
     *   +62 812-3456 -> 62812345
     *   62812345678  -> 62812345678
     */
    public static function normalize(string $number, ?string $countryCode = null): string
    {
        $cc = $countryCode ?: (string) config('gateway.default_country_code', '62');
        $digits = preg_replace('/[^0-9]/', '', $number) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            $digits = $cc.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Split a free-form list of targets (comma / semicolon / newline separated)
     * into an array of normalised numbers, de-duplicated and non-empty.
     *
     * @return string[]
     */
    public static function parseList(string $raw, ?string $countryCode = null): array
    {
        $parts = preg_split('/[\s,;]+/', trim($raw)) ?: [];

        $numbers = [];
        foreach ($parts as $part) {
            $n = static::normalize($part, $countryCode);
            if ($n !== '') {
                $numbers[$n] = $n; // dedupe by value
            }
        }

        return array_values($numbers);
    }
}
