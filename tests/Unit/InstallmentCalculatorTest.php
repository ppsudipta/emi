<?php
namespace Tests\Unit;

use App\Services\InstallmentCalculator;
use PHPUnit\Framework\TestCase;

class InstallmentCalculatorTest extends TestCase
{
    public function test_exact_decimal_distribution(): void
    {
        $this->assertSame(['33.33', '33.33', '33.34'], InstallmentCalculator::distribute('100.00', 3));
        $this->assertSame(['0.00', '0.00', '0.01'], InstallmentCalculator::distribute('0.01', 3));
        $this->assertSame(['1800.01'], InstallmentCalculator::distribute('1800.01', 1));
    }

    public function test_invalid_count_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        InstallmentCalculator::distribute('100.00', 0);
    }
}
