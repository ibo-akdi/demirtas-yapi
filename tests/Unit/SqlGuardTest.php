<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Ai\SqlGuard;
use App\Ai\SqlGuardException;
use PHPUnit\Framework\TestCase;

/** Yapay zekâ asistanının ürettiği SQL'in denetimi: hiçbir yazma/kaçış girişimi geçmemeli. */
final class SqlGuardTest extends TestCase
{
    public function testAllowsSelectOnViewsAndAddsLimit(): void
    {
        $sql = SqlGuard::check("SELECT unvan, bakiye_tl FROM v_ai_cari_bakiyeler WHERE tip='müşteri' ORDER BY bakiye_tl DESC");
        $this->assertStringEndsWith('LIMIT 200', $sql);
        $this->assertSame('SELECT 1 FROM v_ai_stok LIMIT 5', SqlGuard::check('SELECT 1 FROM v_ai_stok LIMIT 5'));
    }

    public function testAllowsCteAndJoinsOfViews(): void
    {
        SqlGuard::check('WITH x AS (SELECT musteri, SUM(tutar_kdv_haric) t FROM v_ai_satislar GROUP BY musteri) SELECT * FROM x JOIN v_ai_cari_bakiyeler b ON b.unvan = x.musteri');
        $this->assertTrue(true);
    }

    public function testKeywordsInsideStringsAreFine(): void
    {
        SqlGuard::check("SELECT * FROM v_ai_stok WHERE urun LIKE '%delete%' OR urun = 'update; drop'");
        $this->assertTrue(true);
    }

    /** @return array<string,array{string}> */
    public static function attacks(): array
    {
        return [
            'delete' => ['DELETE FROM accounts'],
            'update' => ['UPDATE accounts SET risk_limit = 0'],
            'insert' => ['INSERT INTO users (username) VALUES (1)'],
            'drop' => ['DROP TABLE accounts'],
            'stacked' => ['SELECT 1 FROM v_ai_stok; DELETE FROM accounts'],
            'raw table' => ['SELECT * FROM users'],
            'raw table join' => ['SELECT * FROM v_ai_stok JOIN users ON 1=1'],
            'comma table' => ['SELECT * FROM v_ai_stok s, users'],
            'schema' => ['SELECT * FROM demirtas.users'],
            'information_schema' => ['SELECT * FROM information_schema.tables'],
            'into outfile' => ["SELECT * FROM v_ai_stok INTO OUTFILE '/tmp/x'"],
            'load_file' => ["SELECT LOAD_FILE('/etc/passwd') FROM v_ai_stok"],
            'sleep' => ['SELECT SLEEP(10) FROM v_ai_stok'],
            'benchmark' => ['SELECT BENCHMARK(1000000,MD5(1)) FROM v_ai_stok'],
            'comment' => ['SELECT * FROM v_ai_stok -- x'],
            'block comment' => ['SELECT * FROM v_ai_stok /* x */'],
            'mysql exec comment' => ['SELECT * FROM v_ai_stok /*!50000 DELETE */'],
            'for update' => ['SELECT * FROM v_ai_stok FOR UPDATE'],
            'set var' => ['SET @a = 1'],
            'user var' => ['SELECT @@version FROM v_ai_stok'],
            'backtick' => ['SELECT * FROM `users`'],
            'call' => ['CALL p()'],
            'show' => ['SHOW TABLES'],
            'not select' => ['EXPLAIN SELECT * FROM v_ai_stok'],
            'empty' => [''],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('attacks')]
    public function testRejectsAttack(string $sql): void
    {
        $this->expectException(SqlGuardException::class);
        SqlGuard::check($sql);
    }
}
