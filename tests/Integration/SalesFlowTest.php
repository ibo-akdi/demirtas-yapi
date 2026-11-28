<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Db;
use App\Core\ValidationException;
use App\Domain\DispatchService;
use App\Domain\InvoiceService;
use App\Domain\OrderService;
use App\Domain\PaymentService;
use App\Domain\ChequeService;
use App\Domain\Sequence;
use App\Domain\StockService;

/** Sipariş → kısmi irsaliye → fatura → tahsilat ; stok ve cari etkileri. */
final class SalesFlowTest extends DbTestCase
{
    public function testPartialShipmentInvoiceAndStock(): void
    {
        $c = $this->customer('1000000');
        $p = $this->product('CMN-T1', 'TORBA', '310.03', '20', ['KG' => '0.02'], '500');
        $o = OrderService::create(['account_id' => $c, 'lines' => [['product_id' => $p, 'unit' => 'TORBA', 'qty' => '100', 'discount_rate' => '5']]], $this->sales)['order'];
        $this->assertSame('approved', $o['status']);
        $line = Db::one('SELECT * FROM order_lines WHERE order_id = ?', [$o['id']]);

        // 60 torba bugün
        $d1 = DispatchService::createFromOrder((int) $o['id'], [$line['id'] => '60']);
        $this->assertSame('440.000', $this->stock($p));
        $this->assertSame('partially_shipped', Db::value('SELECT status FROM orders WHERE id = ?', [$o['id']]));

        // fazla sevk engellenir
        try {
            DispatchService::createFromOrder((int) $o['id'], [$line['id'] => '41']);
            $this->fail('Kalandan fazla sevk edilmemeli');
        } catch (ValidationException) {
        }

        // 40 torba sonra
        $d2 = DispatchService::createFromOrder((int) $o['id'], [$line['id'] => '40']);
        $this->assertSame('400.000', $this->stock($p));
        $this->assertSame('shipped', Db::value('SELECT status FROM orders WHERE id = ?', [$o['id']]));

        // ilk irsaliye faturası: 60 × 310,03 = 18.601,80 − %5 930,09 = 17.671,71 + KDV 3.534,34 = 21.206,05
        $i1 = InvoiceService::createSalesFromDispatches([$d1]);
        $inv = Db::one('SELECT * FROM invoices WHERE id = ?', [$i1]);
        $this->assertSame('21206.05', $inv['payable_total']);
        $this->assertSame('400.000', $this->stock($p), 'İrsaliyeden kesilen fatura stoğu ikinci kez düşürmemeli');
        $this->assertSame('21206.05', $this->balance($c), 'Fatura müşteriyi borçlandırmalı');
        $this->assertMatchesRegularExpression('/^TST\d{4}\d{9}$/', $inv['invoice_no']);

        // aynı irsaliye iki kez faturalanamaz
        $this->expectException(ValidationException::class);
        InvoiceService::createSalesFromDispatches([$d1]);
    }

    public function testDirectInvoiceDropsStockAndDebitsAccount(): void
    {
        $c = $this->customer('1000000');
        $p = $this->product('DMR-T1', 'KG', '29.56', '20', ['TON' => '1000'], '5000');
        $id = InvoiceService::createDirectSales($c, 1, [['product_id' => $p, 'unit' => 'TON', 'qty' => '1.5']], [], $this->patron);
        $this->assertSame('3500.000', $this->stock($p));      // 1,5 ton = 1500 kg düştü
        $inv = Db::one('SELECT * FROM invoices WHERE id = ?', [$id]);
        $this->assertSame('44340.00', $inv['net_total']);     // 1,5 × 29.560
        $this->assertSame('53208.00', $this->balance($c));
    }

    public function testNegativeStockPrevented(): void
    {
        $c = $this->customer('1000000');
        $p = $this->product('X-T1', 'ADET', '10', '20', [], '5');
        $this->expectException(ValidationException::class);
        InvoiceService::createDirectSales($c, 1, [['product_id' => $p, 'unit' => 'ADET', 'qty' => '6']], [], $this->patron);
    }

    public function testPurchaseInTonsIncreasesKgAndAverageCost(): void
    {
        $s = $this->supplier();
        $p = $this->product('DMR-T2', 'KG', '30', '20', ['TON' => '1000'], '1000'); // 1000 kg @ maliyet 1
        InvoiceService::createPurchase($s, 1, [['product_id' => $p, 'unit' => 'TON', 'qty' => '2', 'unit_price' => '24500']], ['invoice_date' => '2026-11-03']);
        $this->assertSame('3000.000', $this->stock($p));
        // (1000×1 + 2000×24,5) / 3000 = 16,6667
        $this->assertSame('16.6667', Db::value('SELECT avg_cost FROM products WHERE id = ?', [$p]));
        $this->assertSame('-58800.00', $this->balance($s)); // 49.000 + %20 KDV, tedarikçi alacaklı
    }

    public function testTransferAndHistoricalStock(): void
    {
        $p = $this->product('TRF-T1', 'TORBA', '10', '20', [], '100');
        StockService::transfer($p, 1, 2, '30', 'TORBA');
        $this->assertSame('70.000', $this->stock($p, 1));
        $this->assertSame('30.000', $this->stock($p, 2));
        $this->assertSame('100.000', StockService::qty($p, 1, '2025-12-31')); // geriye dönük: açılış günü sonu
        $this->assertSame('0.000', StockService::qty($p, 2, '2025-12-31'));
        $diff = StockService::count($p, 2, '28', 'TORBA');
        $this->assertSame('-2.000', $diff);
        $this->assertSame('28.000', $this->stock($p, 2));
    }

    public function testCollectionsAndBouncedCheque(): void
    {
        $c = $this->customer('1000000');
        Db::insert('account_movements', ['account_id' => $c, 'movement_date' => '2026-11-01', 'type' => 'adjustment', 'debit' => '1000', 'debit_try' => '1000']);
        PaymentService::record(['account_id' => $c, 'method' => 'cash', 'amount' => '200']);
        PaymentService::record(['account_id' => $c, 'method' => 'card', 'amount' => '100']);
        PaymentService::record(['account_id' => $c, 'method' => 'transfer', 'amount' => '150']);
        $pid = PaymentService::record(['account_id' => $c, 'method' => 'cheque', 'amount' => '300', 'cheque_no' => 'T1', 'bank_name' => 'Ziraat', 'due_date' => '2026-12-15']);
        $this->assertSame('250.00', $this->balance($c));
        $chq = (int) Db::value('SELECT cheque_id FROM payments WHERE id = ?', [$pid]);
        ChequeService::setStatus($chq, 'bounced');
        $this->assertSame('550.00', $this->balance($c), 'Karşılıksız çek borcu geri getirmeli');
    }

    public function testIdempotentMobileOrder(): void
    {
        $c = $this->customer('1000000');
        $p = $this->product('IDM-T1', 'ADET', '10', '20', [], '100');
        $uuid = Sequence::uuid();
        $in = ['account_id' => $c, 'lines' => [['product_id' => $p, 'unit' => 'ADET', 'qty' => '1']]];
        $a = OrderService::create($in, $this->sales, 'mobile', $uuid);
        $b = OrderService::create($in, $this->sales, 'mobile', $uuid);
        $this->assertTrue($a['created']);
        $this->assertFalse($b['created']);
        $this->assertSame($a['order']['id'], $b['order']['id']);
        $this->assertSame('1', (string) Db::value('SELECT COUNT(*) FROM orders WHERE client_uuid = ?', [$uuid]));
    }

    public function testSalespersonCannotSeeOthersCustomers(): void
    {
        $c = $this->customer('1000000');
        Db::update('accounts', ['salesperson_id' => Db::value("SELECT id FROM users WHERE username='mehmet'")], 'id = ?', [$c]);
        $p = $this->product('VIS-T1', 'ADET', '10');
        $this->expectException(\App\Core\HttpException::class);
        OrderService::create(['account_id' => $c, 'lines' => [['product_id' => $p, 'qty' => '1']]], $this->sales);
    }

    public function testSalespersonCannotOverridePrice(): void
    {
        $c = $this->customer('1000000');
        $p = $this->product('PRC-T1', 'ADET', '100', '20', [], '10');
        $o = OrderService::create(['account_id' => $c, 'lines' => [['product_id' => $p, 'qty' => '1', 'unit_price' => '1']]], $this->sales)['order'];
        $this->assertSame('120.00', $o['grand_total']);
    }
}
