<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kesin ondalık aritmetik. bcmath'e bağımlı olmamak için tutarlar tamsayıya çevrilir:
 *   - para        : kuruş            (scale 2)
 *   - miktar      : binde birim      (scale 3)
 *   - birim fiyat : on binde TL      (scale 4)
 *   - oran (%)    : yüzde birim      (scale 2)  ör. 20.00 => 2000
 * Yuvarlama: yarım yukarı (sıfırdan uzağa) — Türkiye'deki fatura uygulamasıyla aynı.
 * Float hiçbir hesapta kullanılmaz.
 */
final class Money
{
    /** "1.234,56" / "1234.56" / 1234.56 / "-12" => scale'e göre tamsayı. */
    public static function toInt(string|int|float|null $value, int $scale): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_int($value)) {
            return $value * (10 ** $scale);
        }
        if (is_float($value)) {
            // Float yalnızca dış girdiden gelebilir; 10 haneye kadar güvenli string'e çevir.
            $value = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }
        $s = trim((string) $value);
        $neg = false;
        if ($s !== '' && ($s[0] === '-' || $s[0] === '+')) {
            $neg = $s[0] === '-';
            $s = substr($s, 1);
        }
        if (!preg_match('/^\d+(\.\d+)?$/', $s)) {
            throw new \InvalidArgumentException("Sayı değil: $value");
        }
        [$int, $frac] = array_pad(explode('.', $s, 2), 2, '');
        $digits = $frac . str_repeat('0', max(0, $scale + 1 - strlen($frac)));
        $keep = substr($digits, 0, $scale);
        $next = (int) ($digits[$scale] ?? '0');
        $n = (int) ($int . $keep);
        if ($next >= 5) {
            $n++;
        }
        return $neg ? -$n : $n;
    }

    /** Tamsayıyı scale'e göre "1234.56" string'ine çevirir (DB'ye yazmak için). */
    public static function toStr(int $value, int $scale): string
    {
        $neg = $value < 0;
        $abs = (string) abs($value);
        if ($scale === 0) {
            return ($neg ? '-' : '') . $abs;
        }
        $abs = str_pad($abs, $scale + 1, '0', STR_PAD_LEFT);
        $s = substr($abs, 0, -$scale) . '.' . substr($abs, -$scale);
        return ($neg ? '-' : '') . $s;
    }

    /** a / b, yarım yukarı yuvarlamalı tamsayı bölme. */
    public static function divRound(int $a, int $b): int
    {
        if ($b === 0) {
            throw new \DivisionByZeroError('Sıfıra bölme');
        }
        $neg = ($a < 0) !== ($b < 0);
        $a = abs($a);
        $b = abs($b);
        $q = intdiv($a, $b);
        $r = $a % $b;
        if ($r * 2 >= $b) {
            $q++;
        }
        return $neg ? -$q : $q;
    }

    /**
     * miktar(scale3) x birim fiyat(scale4) => kuruş.  qty*price ölçeği 7; kuruşa (2) inmek için 10^5'e böl.
     */
    public static function lineAmount(int $qtyMilli, int $price4): int
    {
        return self::divRound($qtyMilli * $price4, 100000);
    }

    /** kuruş x oran(scale2, %) => kuruş.  amount * rate / 10000 */
    public static function percent(int $amountKurus, int $rate2): int
    {
        return self::divRound($amountKurus * $rate2, 10000);
    }

    /** Ekranda Türkçe biçim: 1.234,56 */
    public static function fmt(string|int|float|null $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $i = self::toInt($value, $decimals);
        $s = self::toStr($i, $decimals);
        $neg = str_starts_with($s, '-');
        $s = ltrim($s, '-');
        [$int, $frac] = array_pad(explode('.', $s, 2), 2, '');
        $int = strrev(implode('.', str_split(strrev($int), 3)));
        return ($neg ? '-' : '') . $int . ($decimals > 0 ? ',' . $frac : '');
    }

    /** Miktar biçimi: gereksiz sıfırları atar (12,5 / 100 / 0,25). */
    public static function fmtQty(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $s = self::fmt($value, 3);
        if (str_contains($s, ',')) {
            $s = rtrim(rtrim($s, '0'), ',');
        }
        return $s;
    }

    /** Kullanıcı formundan gelen Türkçe/İngilizce sayıyı normalize eder: "1.234,5" => "1234.5" */
    public static function normalizeInput(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim(str_replace([' ', "\u{00A0}", '₺', 'TL'], '', $v));
        if ($v === '') {
            return null;
        }
        if (str_contains($v, ',') && str_contains($v, '.')) {
            $v = strrpos($v, ',') > strrpos($v, '.')
                ? str_replace(',', '.', str_replace('.', '', $v))
                : str_replace(',', '', $v);
        } elseif (str_contains($v, ',')) {
            $v = str_replace(',', '.', $v);
        }
        return preg_match('/^-?\d+(\.\d+)?$/', $v) ? $v : null;
    }
}
