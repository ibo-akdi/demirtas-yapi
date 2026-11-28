<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testParseAndRound(): void
    {
        $this->assertSame(123456, Money::toInt('1234.56', 2));
        $this->assertSame(123457, Money::toInt('1234.565', 2));
        $this->assertSame(-123457, Money::toInt('-1234.565', 2));
        $this->assertSame(100, Money::toInt(1, 2));
        $this->assertSame(30, Money::toInt(0.3, 2));
    }

    public function testFormatting(): void
    {
        $this->assertSame('1.234.567,89', Money::fmt('1234567.89'));
        $this->assertSame('-12,50', Money::fmt('-12.5'));
        $this->assertSame('12,5', Money::fmtQty('12.500'));
        $this->assertSame('100', Money::fmtQty('100.000'));
    }

    public function testDivRound(): void
    {
        $this->assertSame(3, Money::divRound(5, 2));
        $this->assertSame(-3, Money::divRound(-5, 2));
        $this->assertSame(2, Money::divRound(7, 3));
    }

    public function testNormalizeInput(): void
    {
        $this->assertSame('1234.5', Money::normalizeInput('1.234,5'));
        $this->assertSame('1234.5', Money::normalizeInput('1234,5'));
        $this->assertSame('1234.5', Money::normalizeInput('1,234.5'));
        $this->assertNull(Money::normalizeInput('abc'));
    }
}
