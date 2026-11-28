<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\ValidationException;
use App\Domain\InvoiceCalculator;
use PHPUnit\Framework\TestCase;

/** KDV ve iskonto hesapları. Beklenen değerler elle (hesap makinesiyle) hesaplanmıştır. */
final class InvoiceCalculatorTest extends TestCase
{
    public function testSingleLineVat20(): void
    {
        $r = InvoiceCalculator::calculate([['qty' => '10', 'unit_price' => '310.03', 'vat_rate' => '20']]);
        $this->assertSame('3100.30', $r['gross_total']);
        $this->assertSame('620.06', $r['vat_total']);
        $this->assertSame('3720.36', $r['payable_total']);
    }

    public function testLineDiscount(): void
    {
        // 100 torba × 310,03 = 31.003,00 ; %5 = 1.550,15 ; matrah 29.452,85 ; KDV 5.890,57
        $r = InvoiceCalculator::calculate([['qty' => '100', 'unit_price' => '310.03', 'discount_rate' => '5', 'vat_rate' => '20']]);
        $this->assertSame('1550.15', $r['line_discount_total']);
        $this->assertSame('29452.85', $r['net_total']);
        $this->assertSame('5890.57', $r['vat_total']);
        $this->assertSame('35343.42', $r['payable_total']);
    }

    public function testMixedVatRatesOnSameInvoice(): void
    {
        $r = InvoiceCalculator::calculate([
            ['qty' => '2', 'unit_price' => '100', 'vat_rate' => '20'],   // 200 → 40
            ['qty' => '3', 'unit_price' => '50', 'vat_rate' => '10'],    // 150 → 15
            ['qty' => '10', 'unit_price' => '25', 'vat_rate' => '1'],    // 250 → 2,50
        ]);
        $this->assertSame(['20.00' => ['base' => '200.00', 'vat' => '40.00'], '10.00' => ['base' => '150.00', 'vat' => '15.00'], '1.00' => ['base' => '250.00', 'vat' => '2.50']], $r['vat_breakdown']);
        $this->assertSame('57.50', $r['vat_total']);
        $this->assertSame('657.50', $r['payable_total']);
    }

    public function testGeneralDiscountIsDeductedBeforeVatAndAllocatedByLine(): void
    {
        // Σnet₁ = 1000 (%20) + 500 (%10) = 1500 ; genel %10 = 150 → 100 / 50 dağılır
        $r = InvoiceCalculator::calculate([
            ['qty' => '1', 'unit_price' => '1000', 'vat_rate' => '20'],
            ['qty' => '1', 'unit_price' => '500', 'vat_rate' => '10'],
        ], 'rate', '10');
        $this->assertSame('150.00', $r['general_discount_total']);
        $this->assertSame('100.00', $r['lines'][0]['general_discount_share']);
        $this->assertSame('50.00', $r['lines'][1]['general_discount_share']);
        $this->assertSame('1350.00', $r['net_total']);
        $this->assertSame('225.00', $r['vat_total']); // 900×%20=180 + 450×%10=45
        $this->assertSame('1575.00', $r['payable_total']);
    }

    public function testLineAndGeneralDiscountTogether(): void
    {
        // satır: 100×310,03=31003 −%5 1550,15 = 29452,85 ; satır2: 1250 kg × 29,56 = 36950
        // Σ = 66402,85 ; genel %2 = 1328,06 → 589,06 / 739,00
        $r = InvoiceCalculator::calculate([
            ['qty' => '100', 'unit_price' => '310.03', 'discount_rate' => '5', 'vat_rate' => '20'],
            ['qty' => '1250', 'unit_price' => '29.56', 'discount_rate' => '0', 'vat_rate' => '20'],
        ], 'rate', '2');
        $this->assertSame('1328.06', $r['general_discount_total']);
        $this->assertSame('589.06', $r['lines'][0]['general_discount_share']);
        $this->assertSame('739.00', $r['lines'][1]['general_discount_share']);
        $this->assertSame('65074.79', $r['net_total']);
        $this->assertSame('13014.96', $r['vat_total']);
        $this->assertSame('78089.75', $r['payable_total']);
    }

    public function testAmountGeneralDiscountAllocationSumsExactly(): void
    {
        // üç eşit satıra 100,00 TL: 33,34 + 33,33 + 33,33 (kuruş kaybı yok)
        $lines = array_fill(0, 3, ['qty' => '1', 'unit_price' => '100', 'vat_rate' => '20']);
        $r = InvoiceCalculator::calculate($lines, 'amount', '100');
        $shares = array_column($r['lines'], 'general_discount_share');
        $this->assertSame(['33.34', '33.33', '33.33'], $shares);
        $this->assertSame('200.00', $r['net_total']);
        // satır satır yuvarlansaydı 13,33×3 = 39,99 olurdu; oran bazında 200 × %20 = 40,00
        $this->assertSame('40.00', $r['vat_total']);
        $this->assertSame('40.00', \App\Core\Money::toStr(array_sum(array_map(fn($l) => \App\Core\Money::toInt($l['vat_amount'], 2), $r['lines'])), 2));
    }

    public function testRoundingHalfUp(): void
    {
        // 3 × 0,125 = 0,375 → 0,38 (yarım yukarı) ; KDV %20 = 0,076 → 0,08
        $r = InvoiceCalculator::calculate([['qty' => '3', 'unit_price' => '0.125', 'vat_rate' => '20']]);
        $this->assertSame('0.38', $r['gross_total']);
        $this->assertSame('0.08', $r['vat_total']);
    }

    public function testFractionalQuantityKg(): void
    {
        // 12,5 kg × 31,79 = 397,375 → 397,38
        $r = InvoiceCalculator::calculate([['qty' => '12.5', 'unit_price' => '31.79', 'vat_rate' => '20']]);
        $this->assertSame('397.38', $r['gross_total']);
    }

    public function testFloatTrapNoBinaryError(): void
    {
        // float ile 0.1+0.2 hatası yaşanmaz: 3 × 0,10 + 3 × 0,20 = 0,90
        $r = InvoiceCalculator::calculate([['qty' => '3', 'unit_price' => '0.1', 'vat_rate' => '0'], ['qty' => '3', 'unit_price' => '0.2', 'vat_rate' => '0']]);
        $this->assertSame('0.90', $r['payable_total']);
    }

    public function testGeneralDiscountCannotExceedSubtotal(): void
    {
        $this->expectException(ValidationException::class);
        InvoiceCalculator::calculate([['qty' => '1', 'unit_price' => '10', 'vat_rate' => '20']], 'amount', '10.01');
    }

    public function testInvalidVatRateRejected(): void
    {
        $this->expectException(ValidationException::class);
        InvoiceCalculator::calculate([['qty' => '1', 'unit_price' => '10', 'vat_rate' => '18']]);
    }

    public function testZeroQuantityRejected(): void
    {
        $this->expectException(ValidationException::class);
        InvoiceCalculator::calculate([['qty' => '0', 'unit_price' => '10', 'vat_rate' => '20']]);
    }

    public function testAllocateLargestRemainder(): void
    {
        $this->assertSame([34, 33, 33], InvoiceCalculator::allocate(100, [1, 1, 1]));
        $this->assertSame([0, 0], InvoiceCalculator::allocate(0, [5, 5]));
        $this->assertSame(1001, array_sum(InvoiceCalculator::allocate(1001, [7, 13, 29, 51])));
    }
}
