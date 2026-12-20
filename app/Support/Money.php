<?php

namespace App\Support;

/** Amounts are kept in minor units (sen, cents), like Hub. Shown as "RM 1,234.00". */
final class Money
{
    private const SYMBOLS = ['MYR' => 'RM', 'USD' => 'USD', 'SGD' => 'S$', 'PHP' => '₱', 'INR' => '₹', 'GBP' => '£', 'EUR' => '€'];

    public static function format(int $minor, string $currency = 'MYR'): string
    {
        $currency = strtoupper($currency);

        return (self::SYMBOLS[$currency] ?? $currency).' '.number_format($minor / 100, 2);
    }
}
