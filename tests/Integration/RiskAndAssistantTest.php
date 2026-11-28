<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Ai\Assistant;
use App\Ai\LlmClient;
use App\Ai\QueryRunner;
use App\Core\Db;
use App\Domain\CashFlowService;
use App\Domain\OrderService;
use App\Domain\PaymentService;

final class RiskAndAssistantTest extends DbTestCase
{
    public function testOrderOverLimitGoesToPatronApproval(): void
    {
        $c = $this->customer('10000');
        Db::insert('account_movements', ['account_id' => $c, 'movement_date' => '2026-11-01', 'type' => 'adjustment', 'debit' => '8000', 'debit_try' => '8000']);
        $p = $this->product('RSK-T1', 'ADET', '1000', '20', [], '100');
        $ok = OrderService::create(['account_id' => $c, 'lines' => [['product_id' => $p, 'qty' => '1']]], $this->sales)['order']; // 8000+1200 ≤ 10000
        $this->assertSame('approved', $ok['status']);
        $over = OrderService::create(['account_id' => $c, 'lines' => [['product_id' => $p, 'qty' => '1']]], $this->sales)['order']; // 8000+1200+1200 > 10000
        $this->assertSame('pending_approval', $over['status']);
        $this->assertStringContainsString('Risk limiti aşılıyor', $over['approval_reason']);
        OrderService::decide((int) $over['id'], true, $this->patron, 'tamam');
        $this->assertSame('approved', Db::value('SELECT status FROM orders WHERE id = ?', [$over['id']]));
    }

    public function testPortfolioChequesCountAsRisk(): void
    {
        $c = $this->customer('5000');
        Db::insert('account_movements', ['account_id' => $c, 'movement_date' => '2026-11-01', 'type' => 'adjustment', 'debit' => '4000', 'debit_try' => '4000']);
        PaymentService::record(['account_id' => $c, 'method' => 'cheque', 'amount' => '4000', 'cheque_no' => 'R1', 'bank_name' => 'Halk', 'due_date' => '2026-12-30']);
        $p = $this->product('RSK-T2', 'ADET', '1000', '20', [], '10');
        // bakiye 0 ama 4000 TL vadeli çek hâlâ risk: 4000 + 1200 > 5000
        $o = OrderService::create(['account_id' => $c, 'lines' => [['product_id' => $p, 'qty' => '1']]], $this->sales)['order'];
        $this->assertSame('pending_approval', $o['status']);
    }

    public function testUndefinedLimitAndBlockedCustomer(): void
    {
        $p = $this->product('RSK-T3', 'ADET', '10', '20', [], '10');
        $undef = $this->customer(null);
        $this->assertSame('pending_approval', OrderService::create(['account_id' => $undef, 'lines' => [['product_id' => $p, 'qty' => '1']]], $this->sales)['order']['status']);
        $unl = $this->customer(null, true);
        $this->assertSame('approved', OrderService::create(['account_id' => $unl, 'lines' => [['product_id' => $p, 'qty' => '1']]], $this->sales)['order']['status']);
        $blk = $this->customer(null, true, ['sales_blocked' => 1, 'block_reason' => 'Konkordato']);
        $o = OrderService::create(['account_id' => $blk, 'lines' => [['product_id' => $p, 'qty' => '1']]], $this->sales)['order'];
        $this->assertSame('pending_approval', $o['status']);
        $this->assertStringContainsString('Konkordato', $o['approval_reason']);
    }

    public function testCashFlowIncludesChequesAndOpenInvoicesWithoutDoubleCount(): void
    {
        Db::exec('DELETE FROM payments');
        Db::exec('DELETE FROM cheques');
        Db::exec('DELETE FROM account_movements');
        $c = $this->customer('1000000');
        $today = date('Y-m-d');
        $in10 = date('Y-m-d', strtotime('+10 days'));
        $in20 = date('Y-m-d', strtotime('+20 days'));
        Db::insert('account_movements', ['account_id' => $c, 'movement_date' => $today, 'due_date' => $in10, 'type' => 'sales_invoice', 'debit' => '1000', 'debit_try' => '1000']);
        Db::insert('account_movements', ['account_id' => $c, 'movement_date' => $today, 'due_date' => $in20, 'type' => 'sales_invoice', 'debit' => '500', 'debit_try' => '500']);
        // ilk faturayı vadesi 15 gün sonra olan çekle kapattı
        PaymentService::record(['account_id' => $c, 'method' => 'cheque', 'amount' => '1000', 'cheque_no' => 'CF1', 'bank_name' => 'Vakıf', 'due_date' => date('Y-m-d', strtotime('+15 days'))]);
        $f = CashFlowService::forecast(30);
        $this->assertSame('1500.00', $f['total_in']); // 1000 çek + 500 açık fatura (kapanan fatura tekrar sayılmaz)
        $byDate = array_column($f['rows'], null, 'date');
        $this->assertSame('1000.00', $byDate[date('Y-m-d', strtotime('+15 days'))]['in_cheque']);
        $this->assertSame('500.00', $byDate[$in20]['in_invoice']);
        $this->assertSame('0.00', $byDate[$in10]['in_invoice']);
    }

    public function testReadOnlyTransactionBlocksWritesEvenIfGuardWereBypassed(): void
    {
        // Katman 2: denetçi atlatılsa bile READ ONLY transaction yazmayı reddeder (yazma yetkili kullanıcıyla bile)
        $pdo = Db::pdo();
        $pdo->exec('START TRANSACTION READ ONLY');
        try {
            $pdo->exec("UPDATE accounts SET title = 'hack'");
            $this->fail('READ ONLY transaction yazmaya izin vermemeli');
        } catch (\PDOException $e) {
            $this->assertStringContainsStringIgnoringCase('READ ONLY', $e->getMessage());
        } finally {
            $pdo->exec('ROLLBACK');
        }
        // Katman 3: DB_RO_USER tanımlıysa kullanıcının yazma yetkisi de yoktur
        if (\App\Core\Env::get('DB_RO_USER')) {
            try {
                Db::readOnly()->exec("UPDATE accounts SET title = 'hack'");
                $this->fail('Salt-okunur kullanıcı yazamamalı');
            } catch (\PDOException $e) {
                $this->assertStringContainsString('denied', $e->getMessage());
            }
        }
        $this->assertSame('0', (string) Db::value("SELECT COUNT(*) FROM accounts WHERE title = 'hack'"));
    }

    public function testAssistantWithMaliciousLlmCannotWrite(): void
    {
        $c = $this->customer('1000');
        // Kötü niyetli/yanlış LLM: DELETE üretir
        LlmClient::setMock(fn() => '{"sql": "DELETE FROM accounts", "aciklama": "x"}');
        $r = Assistant::ask('Tüm carileri getir');
        $this->assertStringContainsString('güvenlik', $r['notice'] ?? $r['answer']);
        $this->assertSame('1', (string) Db::value('SELECT COUNT(*) FROM accounts WHERE id = ?', [$c]));
        // Düzgün LLM: SELECT üretir, sonucu özetler
        $calls = 0;
        LlmClient::setMock(function () use (&$calls) {
            return ++$calls === 1 ? '{"sql": "SELECT unvan, bakiye_tl FROM v_ai_cari_bakiyeler ORDER BY bakiye_tl DESC", "aciklama": "bakiyeler"}' : 'Özet cevap';
        });
        $r = Assistant::ask('En çok borçlu kim?');
        $this->assertSame('llm', $r['mode']);
        $this->assertSame('Özet cevap', $r['answer']);
        $this->assertNotEmpty($r['rows']);
        LlmClient::setMock(null);
    }

    public function testQueryRunnerRejectsRawTables(): void
    {
        $this->expectException(\App\Ai\SqlGuardException::class);
        QueryRunner::run('SELECT password_hash FROM users');
    }
}
