<?php

namespace App\Support;

class MoneyFormatter
{
    public static function format(int $amountMinor, string $currencyCode = 'USD'): string
    {
        $amount = number_format($amountMinor / 100, 2);

        return strtoupper($currencyCode) === 'USD'
            ? "\${$amount}"
            : "{$amount} ".strtoupper($currencyCode);
    }
}
