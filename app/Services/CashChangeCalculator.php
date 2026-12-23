<?php

namespace App\Services;

class CashChangeCalculator
{
    /**
     * Break down a decimal balance amount into currency notes/coins (whole units)
     * plus any fractional remainder (paise/cents).
     *
     * @return array{
     *     total: string,
     *     whole_units: int,
     *     remainder: string,
     *     breakdown: array<int, array{denomination: int, count: int}>,
     *     formatted: string
     * }
     */
    public function calculate(float|string $balance): array
    {
        $symbol = (string) config('inventory.currency_symbol', '₹');
        $denominations = config('inventory.denominations', [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1]);
        rsort($denominations);

        $totalPaise = max(0, (int) round(((float) $balance) * 100, 0, PHP_ROUND_HALF_UP));
        $wholeUnits = intdiv($totalPaise, 100);
        $remainderPaise = $totalPaise % 100;

        $remaining = $wholeUnits;
        $breakdown = [];
        $parts = [];

        foreach ($denominations as $denomination) {
            if ($denomination <= 0 || $remaining < $denomination) {
                continue;
            }

            $count = intdiv($remaining, $denomination);
            $remaining -= $count * $denomination;

            $breakdown[] = [
                'denomination' => $denomination,
                'count' => $count,
            ];
            $parts[] = "{$count}×{$symbol}{$denomination}";
        }

        $remainderString = number_format($remainderPaise / 100, 2, '.', '');
        $formatted = $parts !== [] ? implode(' + ', $parts) : "{$symbol}0";

        if ($remainderPaise > 0) {
            $formatted .= " (+ {$symbol}{$remainderString} change)";
        }

        return [
            'total' => number_format($totalPaise / 100, 2, '.', ''),
            'whole_units' => $wholeUnits,
            'remainder' => $remainderString,
            'breakdown' => $breakdown,
            'formatted' => $formatted,
        ];
    }
}
