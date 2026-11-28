<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Db;
use App\Import\LegacyImporter;

/** Gerçek eski Excel dosyasıyla aktarım: mutabakat ve tekrar çalıştırılabilirlik. */
final class ImportTest extends DbTestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Emre Doğan', 'Mehmet Kaya', 'Serkan Öztürk', 'Ahmet Yılmaz'] as $i => $n) {
            Db::exec("INSERT IGNORE INTO users (username, password_hash, full_name, role) VALUES (?, 'x', ?, 'satisci')", ['sp' . $i, $n]);
        }
        $this->file = dirname(__DIR__, 2) . '/data/demirtas_eski_kayitlar.xlsx';
    }

    public function testImportIsIdempotentAndReconciles(): void
    {
        Db::exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (['stock_movements', 'product_units', 'products', 'account_movements', 'import_issues', 'import_runs'] as $t) {
            Db::exec("DELETE FROM $t");
        }
        Db::exec("DELETE FROM accounts WHERE legacy_key IS NOT NULL OR code NOT LIKE '%.99.%'");
        Db::exec('SET FOREIGN_KEY_CHECKS=1');

        $r1 = (new LegacyImporter())->run($this->file);
        $counts1 = [Db::value('SELECT COUNT(*) FROM accounts WHERE legacy_key IS NOT NULL'), Db::value('SELECT COUNT(*) FROM products WHERE legacy_key IS NOT NULL'),
                    Db::value("SELECT COUNT(*) FROM account_movements WHERE type='opening'"), Db::value("SELECT COUNT(*) FROM stock_movements WHERE type='opening'")];
        $this->assertSame(312, $r1['accounts']['read']);
        $this->assertSame(498, $r1['products']['read']);
        $this->assertGreaterThan(0, $r1['accounts']['merged']);
        $this->assertTrue($r1['reconciliation']['TRY']['match']);
        $this->assertTrue($r1['reconciliation']['EUR']['match']);
        // bağımsız hesapla (Python) doğrulanmış toplam
        $this->assertSame('24975064.68', $r1['reconciliation']['TRY']['system_debit']);

        $r2 = (new LegacyImporter())->run($this->file);
        $counts2 = [Db::value('SELECT COUNT(*) FROM accounts WHERE legacy_key IS NOT NULL'), Db::value('SELECT COUNT(*) FROM products WHERE legacy_key IS NOT NULL'),
                    Db::value("SELECT COUNT(*) FROM account_movements WHERE type='opening'"), Db::value("SELECT COUNT(*) FROM stock_movements WHERE type='opening'")];
        $this->assertSame($counts1, $counts2, 'İkinci çalıştırmada kayıt çoğalmamalı');
        $this->assertSame(0, $r2['accounts']['inserted']);
        $this->assertSame(0, $r2['products']['inserted']);
        $this->assertTrue($r2['reconciliation']['TRY']['match']);
    }

    public function testSpecificBusinessRules(): void
    {
        // Konkordato => blokeli ; peşin çalış => limit 0 ; VKN sıfırı geri gelmiş ; KDV %18 => %20 ; KDV dahil fiyat ayrıştırılmış
        $this->assertSame('1', (string) Db::value("SELECT sales_blocked FROM accounts WHERE code = '120.01.274'"));
        $this->assertSame('0.00', (string) Db::value("SELECT risk_limit FROM accounts WHERE code = '120.01.138'"));
        $this->assertSame('0371606023', Db::value("SELECT tax_number FROM accounts WHERE code = '120.01.137'"));
        $this->assertSame('20.00', (string) Db::value("SELECT vat_rate FROM products WHERE code = 'DMR-0016'"));
        $this->assertSame('27.8667', (string) Db::value("SELECT sale_price FROM products WHERE code = 'DMR-0004'")); // 33,44 / 1,20
        $this->assertSame('EUR', Db::value("SELECT currency FROM accounts WHERE code = '320.01.003'"));
        $this->assertSame('0.02000000', (string) Db::value("SELECT u.factor FROM product_units u JOIN products p ON p.id=u.product_id WHERE p.code='CMN-0001' AND u.unit='KG'"));
        $this->assertSame('1000.00000000', (string) Db::value("SELECT u.factor FROM product_units u JOIN products p ON p.id=u.product_id WHERE p.code='DMR-0001' AND u.unit='TON'"));
        $this->assertSame('0', (string) Db::value("SELECT COUNT(*) FROM stock_movements WHERE qty < 0"));
    }
}
