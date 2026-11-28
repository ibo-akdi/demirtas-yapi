<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

/**
 * PDO sarmalayıcı. Tüm sorgular hazırlanmış ifade (prepared statement) ile çalışır:
 * kullanıcı girdisi asla SQL metnine birleştirilmez (SQL injection koruması).
 */
final class Db
{
    private static ?PDO $pdo = null;
    private static ?PDO $readOnly = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect(
                Env::get('DB_USER', 'root'),
                Env::get('DB_PASS', '')
            );
        }
        return self::$pdo;
    }

    /**
     * Yapay zekâ asistanı için yalnızca SELECT yetkili kullanıcıyla bağlantı.
     * DB_RO_USER tanımlı değilse ana bağlantı kullanılır ama sorgular yine de
     * READ ONLY transaction içinde çalışır (bkz. Ai\QueryRunner).
     */
    public static function readOnly(): PDO
    {
        if (self::$readOnly === null) {
            $u = Env::get('DB_RO_USER');
            self::$readOnly = $u ? self::connect($u, Env::get('DB_RO_PASS', '')) : self::pdo();
        }
        return self::$readOnly;
    }

    private static function connect(string $user, string $pass): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Env::get('DB_HOST', '127.0.0.1'),
            Env::get('DB_PORT', '3306'),
            Env::get('DB_NAME', 'demirtas')
        );
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => true, // DECIMAL'ler string gelsin; float'a dönüşmesin
        ]);
        $pdo->exec("SET time_zone = '+03:00', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
        return $pdo;
    }

    public static function setPdo(PDO $pdo): void
    {
        self::$pdo = $pdo;
        self::$readOnly = null;
    }

    public static function all(string $sql, array $params = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function exec(string $sql, array $params = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        foreach ($cols as $c) {
            self::assertIdentifier($c);
        }
        self::assertIdentifier($table);
        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $table,
            implode('`,`', $cols),
            implode(',', array_fill(0, count($cols), '?'))
        );
        self::exec($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams): int
    {
        self::assertIdentifier($table);
        $sets = [];
        foreach (array_keys($data) as $c) {
            self::assertIdentifier($c);
            $sets[] = "`$c` = ?";
        }
        $sql = sprintf('UPDATE `%s` SET %s WHERE %s', $table, implode(', ', $sets), $where);
        return self::exec($sql, [...array_values($data), ...$whereParams]);
    }

    /** İç içe çağrılabilen transaction. En dıştaki çağrı commit/rollback yapar. */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn();
        }
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function assertIdentifier(string $name): void
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException("Geçersiz tanımlayıcı: $name");
        }
    }
}
