<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Db;

/** Belge numaraları. Satır kilidiyle (SELECT ... FOR UPDATE) eşzamanlı isteklerde çakışma olmaz. */
final class Sequence
{
    public static function next(string $name, ?int $year = null): int
    {
        $year ??= (int) date('Y');
        return Db::transaction(function () use ($name, $year) {
            Db::exec('INSERT IGNORE INTO sequences (name, year, next_value) VALUES (?, ?, 1)', [$name, $year]);
            $v = (int) Db::value('SELECT next_value FROM sequences WHERE name = ? AND year = ? FOR UPDATE', [$name, $year]);
            Db::exec('UPDATE sequences SET next_value = next_value + 1 WHERE name = ? AND year = ?', [$name, $year]);
            return $v;
        });
    }

    /** SIP-2026-000123 */
    public static function doc(string $prefix, ?string $date = null): string
    {
        $y = (int) date('Y', $date ? strtotime($date) : time());
        return sprintf('%s-%d-%06d', $prefix, $y, self::next($prefix, $y));
    }

    /** GİB fatura numarası: 3 karakter seri + yıl + 9 haneli sıra = 16 karakter (DMR2026000000001) */
    public static function invoiceNo(string $serial, string $date): string
    {
        if (!preg_match('/^[A-Z0-9]{3}$/', $serial)) {
            throw new \InvalidArgumentException('Fatura serisi 3 karakter olmalı');
        }
        $y = (int) date('Y', strtotime($date));
        return sprintf('%s%d%09d', $serial, $y, self::next('INV-' . $serial, $y));
    }

    public static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
