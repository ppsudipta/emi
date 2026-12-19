<?php
namespace App\Services;

use InvalidArgumentException;

final class InstallmentCalculator
{
    /** Split a non-negative decimal principal into exact cents. */
    public static function distribute(string $amount, int $months): array
    {
        if ($months < 1 || $months > 600 || !preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Invalid installment inputs');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $cents = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        $base = intdiv($cents, $months);
        $parts = array_fill(0, $months, $base);
        $parts[$months - 1] += $cents % $months;
        return array_map(static fn(int $value): string => sprintf('%d.%02d', intdiv($value, 100), $value % 100), $parts);
    }
}
