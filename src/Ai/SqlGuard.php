<?php
declare(strict_types=1);

namespace App\Ai;

/**
 * Asistanın ürettiği SQL'i çalıştırmadan önce denetler. Katmanlardan yalnızca biridir:
 *   1) SqlGuard        : tek ifade, yalnızca SELECT/WITH, yasaklı anahtar kelime yok, yalnızca v_ai_* görünümleri
 *   2) QueryRunner     : START TRANSACTION READ ONLY + ROLLBACK (yazma denemesi veritabanında hata verir)
 *   3) DB_RO_USER      : yalnızca SELECT yetkili veritabanı kullanıcısı
 * Herhangi bir katman tek başına yazmayı engeller; üçü birlikte "hiçbir koşulda" şartını sağlar.
 */
final class SqlGuard
{
    public const ALLOWED_VIEWS = ['v_ai_satislar', 'v_ai_cari_bakiyeler', 'v_ai_cari_hareketler', 'v_ai_tahsilatlar',
        'v_ai_stok', 'v_ai_cekler', 'v_ai_siparisler'];

    private const FORBIDDEN = ['INSERT', 'UPDATE', 'DELETE', 'REPLACE', 'MERGE', 'UPSERT', 'DROP', 'ALTER', 'CREATE', 'TRUNCATE',
        'RENAME', 'GRANT', 'REVOKE', 'LOCK', 'UNLOCK', 'CALL', 'DO', 'HANDLER', 'LOAD', 'INTO', 'OUTFILE', 'DUMPFILE', 'SET',
        'PREPARE', 'EXECUTE', 'DEALLOCATE', 'SLEEP', 'BENCHMARK', 'GET_LOCK', 'RELEASE_LOCK', 'SHOW', 'DESCRIBE', 'DESC_TABLE',
        'EXPLAIN', 'USE', 'KILL', 'SHUTDOWN', 'LOAD_FILE', 'INFORMATION_SCHEMA', 'PERFORMANCE_SCHEMA', 'MYSQL', 'SYS',
        'COMMIT', 'ROLLBACK', 'SAVEPOINT', 'START', 'BEGIN', 'FLUSH', 'RESET', 'PURGE', 'INSTALL', 'UNINSTALL', 'ANALYZE',
        'OPTIMIZE', 'REPAIR', 'CHECKSUM', 'XA', 'SIGNAL', 'RESIGNAL', 'NEXTVAL', 'SETVAL'];

    /** @return string güvenli, LIMIT eklenmiş SQL ; ihlalde SqlGuardException */
    public static function check(string $sql, int $maxRows = 200): string
    {
        $sql = trim($sql);
        $sql = preg_replace('/;\s*$/', '', $sql);
        if ($sql === '' || strlen($sql) > 4000) {
            throw new SqlGuardException('Sorgu boş veya çok uzun.');
        }
        if (preg_match('/--|#|\/\*|\*\//', self::stripStrings($sql))) {
            throw new SqlGuardException('Sorguda yorum satırına izin verilmez.');
        }
        $bare = self::stripStrings($sql);
        if (str_contains($bare, ';')) {
            throw new SqlGuardException('Tek bir sorguya izin verilir.');
        }
        if (str_contains($bare, '@')) {
            throw new SqlGuardException('Değişken kullanımına izin verilmez.');
        }
        if (str_contains($bare, '`') || str_contains($bare, '"')) {
            throw new SqlGuardException('Tırnaklı tanımlayıcılara izin verilmez.');
        }
        if (!preg_match('/^\s*(SELECT|WITH)\b/i', $bare)) {
            throw new SqlGuardException('Yalnızca SELECT sorgularına izin verilir.');
        }
        $upper = strtoupper($bare);
        foreach (self::FORBIDDEN as $kw) {
            if (preg_match('/(?<![A-Z0-9_])' . preg_quote($kw, '/') . '(?![A-Z0-9_])/', $upper)) {
                throw new SqlGuardException("Yasaklı ifade: $kw");
            }
        }
        if (preg_match('/\bFOR\s+UPDATE\b|\bLOCK\s+IN\b|\bSHARE\s+MODE\b/i', $bare)) {
            throw new SqlGuardException('Kilitleme ifadesine izin verilmez.');
        }
        // tablo referansları: FROM / JOIN sonrası adlar beyaz listede olmalı (CTE adları hariç)
        preg_match_all('/\bWITH\s+(?:RECURSIVE\s+)?([a-z_][a-z0-9_]*)\s+AS\b|,\s*([a-z_][a-z0-9_]*)\s+AS\s*\(/i', $bare, $cte);
        $ctes = array_map('strtolower', array_filter(array_merge($cte[1], $cte[2])));
        preg_match_all('/\b(?:FROM|JOIN)\s+([a-z_][a-z0-9_.]*)/i', $bare, $m);
        if (!$m[1]) {
            throw new SqlGuardException('Sorgu bir görünümden okumalı.');
        }
        foreach ($m[1] as $t) {
            $t = strtolower($t);
            if (str_contains($t, '.')) {
                throw new SqlGuardException('Şema adıyla tablo erişimine izin verilmez.');
            }
            if (!in_array($t, self::ALLOWED_VIEWS, true) && !in_array($t, $ctes, true)) {
                throw new SqlGuardException("İzin verilmeyen tablo/görünüm: $t");
            }
        }
        // FROM (alt sorgu) dışındaki virgüllü tablo listeleri: "FROM v_ai_x, users"
        if (preg_match_all('/\bFROM\s+[a-z_][a-z0-9_]*(?:\s+[a-z_][a-z0-9_]*)?\s*,\s*([a-z_][a-z0-9_]*)/i', $bare, $mm)) {
            foreach ($mm[1] as $t) {
                if (!in_array(strtolower($t), self::ALLOWED_VIEWS, true) && !in_array(strtolower($t), $ctes, true)) {
                    throw new SqlGuardException("İzin verilmeyen tablo/görünüm: $t");
                }
            }
        }
        if (!preg_match('/\bLIMIT\s+\d+(\s*,\s*\d+)?\s*$/i', $bare)) {
            $sql .= ' LIMIT ' . $maxRows;
        }
        return $sql;
    }

    /** Tek tırnaklı string sabitlerini boşaltır (anahtar kelime taraması string içeriğini görmesin). */
    public static function stripStrings(string $sql): string
    {
        return preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'/s", "''", $sql);
    }
}
