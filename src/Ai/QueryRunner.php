<?php
declare(strict_types=1);

namespace App\Ai;

use App\Core\Db;

/** Denetlenmiş SQL'i salt-okunur bağlantıda, READ ONLY transaction içinde çalıştırır ve geri alır. */
final class QueryRunner
{
    public static function run(string $sql, int $maxRows = 200): array
    {
        $safe = SqlGuard::check($sql, $maxRows);
        $pdo = Db::readOnly();
        foreach (['SET SESSION max_statement_time = 5', 'SET SESSION max_execution_time = 5000'] as $t) {
            try {
                $pdo->exec($t); // MariaDB / MySQL zaman aşımı (biri hata verir, sorun değil)
            } catch (\PDOException) {
            }
        }
        $pdo->exec('START TRANSACTION READ ONLY');
        try {
            $st = $pdo->query($safe);
            $rows = [];
            while (($r = $st->fetch(\PDO::FETCH_ASSOC)) !== false && count($rows) < $maxRows) {
                $rows[] = $r;
            }
            return ['sql' => $safe, 'rows' => $rows];
        } finally {
            $pdo->exec('ROLLBACK');
        }
    }
}
