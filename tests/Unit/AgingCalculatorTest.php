<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\AgingCalculator;
use PHPUnit\Framework\TestCase;

final class AgingCalculatorTest extends TestCase
{
    private function m(string $date, ?string $due, string $d, string $c): array
    {
        return ['movement_date' => $date, 'due_date' => $due, 'debit' => $d, 'credit' => $c];
    }

    public function testBucketsByDueDate(): void
    {
        $r = AgingCalculator::forAccount([
            $this->m('2026-11-20', '2026-12-20', '100', '0'),   // vadesi gelmemiş
            $this->m('2026-10-01', '2026-11-10', '200', '0'),   // 18 gün gecikmiş → 0–30
            $this->m('2026-09-01', '2026-10-10', '300', '0'),   // 49 gün → 31–60
            $this->m('2026-08-01', '2026-09-10', '400', '0'),   // 79 gün → 61–90
            $this->m('2026-06-01', '2026-07-01', '500', '0'),   // 150 gün → 90+
        ], '2026-11-28', 'due');
        $this->assertSame(['not_due' => '100.00', 'd0_30' => '200.00', 'd31_60' => '300.00', 'd61_90' => '400.00', 'd90p' => '500.00'], $r['buckets']);
        $this->assertSame('1500.00', $r['total']);
    }

    public function testFifoAppliesPaymentsToOldestFirst(): void
    {
        // 500 tahsilat önce en eski 500'lük kalemi kapatır; geriye yeni kalemler kalır
        $r = AgingCalculator::forAccount([
            $this->m('2026-06-01', '2026-07-01', '500', '0'),
            $this->m('2026-11-01', '2026-11-20', '200', '0'),
            $this->m('2026-11-25', null, '0', '500'),
        ], '2026-11-28', 'due');
        $this->assertSame('0.00', $r['buckets']['d90p']);
        $this->assertSame('200.00', $r['buckets']['d0_30']);
        $this->assertSame('200.00', $r['total']);
    }

    public function testPartialPaymentLeavesRemainderInOldestBucket(): void
    {
        $r = AgingCalculator::forAccount([
            $this->m('2026-06-01', '2026-07-01', '500', '0'),
            $this->m('2026-11-25', null, '0', '120.50'),
        ], '2026-11-28');
        $this->assertSame('379.50', $r['buckets']['d90p']);
    }

    public function testOverpaymentIsUnappliedCredit(): void
    {
        $r = AgingCalculator::forAccount([
            $this->m('2026-11-01', '2026-11-30', '100', '0'),
            $this->m('2026-11-02', null, '0', '150'),
        ], '2026-11-28');
        $this->assertSame('0.00', $r['total']);
        $this->assertSame('50.00', $r['unapplied_credit']);
    }

    public function testBoundaries(): void
    {
        $this->assertSame('not_due', AgingCalculator::bucketFor(-1));
        $this->assertSame('d0_30', AgingCalculator::bucketFor(0));
        $this->assertSame('d0_30', AgingCalculator::bucketFor(30));
        $this->assertSame('d31_60', AgingCalculator::bucketFor(31));
        $this->assertSame('d31_60', AgingCalculator::bucketFor(60));
        $this->assertSame('d61_90', AgingCalculator::bucketFor(61));
        $this->assertSame('d61_90', AgingCalculator::bucketFor(90));
        $this->assertSame('d90p', AgingCalculator::bucketFor(91));
        // belge tarihine göre modda negatif gün yoktur
        $this->assertSame('d0_30', AgingCalculator::bucketFor(-5, 'date'));
    }

    public function testDocumentDateBasis(): void
    {
        $r = AgingCalculator::forAccount([$this->m('2026-08-20', '2026-12-31', '100', '0')], '2026-11-28', 'date');
        $this->assertSame('100.00', $r['buckets']['d90p']); // 100 günlük belge, vadesi gelmemiş olsa da
    }
}
