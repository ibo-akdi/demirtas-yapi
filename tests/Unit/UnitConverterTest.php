<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\ValidationException;
use App\Domain\UnitConverter;
use PHPUnit\Framework\TestCase;

final class UnitConverterTest extends TestCase
{
    public function testCementBagToKg(): void
    {
        $c = new UnitConverter('TORBA', ['KG' => '0.02']); // 1 torba = 50 kg
        $this->assertSame('2.000', $c->toBase('100', 'KG'));          // 100 kg = 2 torba
        $this->assertSame('500.000', $c->fromBase('10', 'KG'));       // 10 torba = 500 kg
        $this->assertSame('6.2006', $c->priceFor('310.03', 'KG'));   // torba 310,03 → kg 6,2006
    }

    public function testRebarTonToKg(): void
    {
        $c = new UnitConverter('KG', ['TON' => '1000']);
        $this->assertSame('1500.000', $c->toBase('1.5', 'TON'));
        $this->assertSame('2.500', $c->fromBase('2500', 'TON'));
        $this->assertSame('29560.0000', $c->priceFor('29.56', 'TON'));     // kg 29,56 → ton 29.560
        $this->assertSame('24.5000', $c->basePriceFrom('24500', 'TON'));   // ton alış 24.500 → kg maliyet 24,50
    }

    public function testBaseUnitIsIdentity(): void
    {
        $c = new UnitConverter('ADET', []);
        $this->assertSame('7.000', $c->toBase('7', 'ADET'));
    }

    public function testUnknownUnitRejected(): void
    {
        $this->expectException(ValidationException::class);
        (new UnitConverter('KG', ['TON' => '1000']))->toBase('1', 'TORBA');
    }

    public function testOddBagWeight(): void
    {
        $c = new UnitConverter('TORBA', ['KG' => '0.02857143']); // 1 torba = 35 kg
        $this->assertSame('1.000', $c->toBase('35', 'KG'));
        $this->assertSame('20.000', $c->toBase('700', 'KG'));
    }
}
