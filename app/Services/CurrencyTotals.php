<?php

namespace App\Services;

use Brick\Math\BigInteger;

class CurrencyTotals
{
    private array $totals = [];

    public function add(string $currency, int $minor): void
    {
        $this->totals[$currency] = ($this->totals[$currency] ?? BigInteger::zero())->plus($minor);
    }

    public function amounts(): array
    {
        $totals = $this->totals;
        ksort($totals);

        return array_map(function (BigInteger $minor): string {
            [$whole, $fraction] = $minor->quotientAndRemainder(100);

            return $whole.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
        }, $totals);
    }
}
