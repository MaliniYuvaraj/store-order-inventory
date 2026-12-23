<?php

namespace Tests\Unit;

use App\Services\CashChangeCalculator;
use Tests\TestCase;

class CashChangeCalculatorTest extends TestCase
{
    private function makeCalculator(): CashChangeCalculator
    {
        return new CashChangeCalculator;
    }

    public function test_it_calculates_exact_change_with_fractional_remainder(): void
    {
        $calculator = $this->makeCalculator();
        $result = $calculator->calculate('22.80');

        $this->assertSame('22.80', $result['total']);
        $this->assertSame(22, $result['whole_units']);
        $this->assertSame('0.80', $result['remainder']);
        $this->assertSame([
            ['denomination' => 20, 'count' => 1],
            ['denomination' => 2, 'count' => 1],
        ], $result['breakdown']);
        $this->assertStringContainsString('1×', $result['formatted']);
        $this->assertStringContainsString('0.80', $result['formatted']);
    }

    public function test_it_handles_zero_balance(): void
    {
        $calculator = $this->makeCalculator();
        $result = $calculator->calculate(0);

        $this->assertSame('0.00', $result['total']);
        $this->assertSame(0, $result['whole_units']);
        $this->assertSame('0.00', $result['remainder']);
        $this->assertSame([], $result['breakdown']);
    }

    public function test_it_uses_largest_denominations_first(): void
    {
        $calculator = $this->makeCalculator();
        $result = $calculator->calculate(2763);

        $this->assertSame([
            ['denomination' => 2000, 'count' => 1],
            ['denomination' => 500, 'count' => 1],
            ['denomination' => 200, 'count' => 1],
            ['denomination' => 50, 'count' => 1],
            ['denomination' => 10, 'count' => 1],
            ['denomination' => 2, 'count' => 1],
            ['denomination' => 1, 'count' => 1],
        ], $result['breakdown']);
        $this->assertSame('0.00', $result['remainder']);
    }
}
