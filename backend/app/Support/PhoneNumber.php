<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalizes user-entered phone strings to E.164 format.
     * Supports 10-digit local numbers for the configured country (default US -> +1).
     * Invalid short strings are returned without a leading '+' so E.164 validation rejects them.
     */
    public static function normalize(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        // Preserve explicit international prefix if user supplied one
        if (str_starts_with($trimmed, '+')) {
            $digits = preg_replace('/\D+/', '', substr($trimmed, 1)) ?? '';

            return $digits !== '' ? '+'.$digits : '';
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ($digits === '') {
            return $trimmed;
        }

        $country = strtoupper((string) config('barberflow.country', 'US'));

        if ($country === 'US' || $country === 'CA') {
            if (strlen($digits) === 10) {
                return '+1'.$digits;
            }
            if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
                return '+'.$digits;
            }
        }

        return $digits;
    }

    public static function validationMessage(): string
    {
        return 'Enter a valid mobile phone number (for example 8887779990 or +15551234567).';
    }
}
