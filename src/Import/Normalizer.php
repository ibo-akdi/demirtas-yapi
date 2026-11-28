<?php
declare(strict_types=1);

namespace App\Import;

/**
 * Eski Excel verisini temizleyen saf fonksiyonlar. Her fonksiyon [değer, not] döndürür;
 * not null değilse değer düzeltilmiştir ve aktarım raporuna yazılır.
 */
final class Normalizer
{
    public const CITIES = ['Sivas', 'Tokat', 'Yozgat', 'Malatya', 'Erzincan', 'Kayseri', 'Ankara', 'İstanbul',
        'Erzurum', 'Elazığ', 'Kırşehir', 'Kahramanmaraş', 'Giresun', 'Ordu', 'Samsun', 'Amasya', 'Çorum'];

    public const SALESPEOPLE = [
        'emre'   => 'Emre Doğan',
        'mehmet' => 'Mehmet Kaya',
        'serkan' => 'Serkan Öztürk',
        'ahmet'  => 'Ahmet Yılmaz',
    ];

    public const CATEGORIES = [
        'CIMENTO' => ['Çimento', 'CMN'],
        'HARC VE YAPISTIRICI' => ['Harç ve Yapıştırıcı', 'HRC'],
        'INSAAT DEMIRI' => ['İnşaat Demiri', 'DMR'],
        'DUVAR MALZEMESI' => ['Duvar Malzemesi', 'DVR'],
        'BOYA' => ['Boya', 'BOY'],
        'YALITIM' => ['Yalıtım', 'YLT'],
        'SERAMIK' => ['Seramik', 'SRM'],
        'TESISAT' => ['Tesisat', 'TSS'],
        'ELEKTRIK' => ['Elektrik', 'ELK'],
        'HIRDAVAT' => ['Hırdavat', 'HRD'],
        'AGREGA' => ['Agrega', 'AGR'],
        'KERESTE VE HURDA' => ['Kereste ve Hurda', 'KRS'],
    ];

    public const UNITS = [
        'ADET' => 'ADET', 'AD' => 'ADET', 'ADT' => 'ADET', 'AD.' => 'ADET',
        'KOVA' => 'KOVA',
        'MT' => 'M', 'METRE' => 'M', 'M' => 'M',
        'KUTU' => 'KUTU', 'KT' => 'KUTU',
        'TORBA' => 'TORBA', 'TRB' => 'TORBA',
        'M2' => 'M2', 'M²' => 'M2', 'METREKARE' => 'M2',
        'KG' => 'KG', 'KILO' => 'KG',
        'PK' => 'PAKET', 'PAKET' => 'PAKET',
        'RULO' => 'RULO', 'TON' => 'TON', 'MAKARA' => 'MAKARA', 'BOY' => 'BOY',
    ];

    /** Türkçe karakterleri katlayıp büyük harfe çevirir: "i̇nşaat demiri" => "INSAAT DEMIRI" */
    public static function fold(string $s): string
    {
        $s = str_replace("\u{0307}", '', $s); // birleşik nokta (i̇)
        $s = strtr($s, ['ç' => 'c', 'Ç' => 'C', 'ğ' => 'g', 'Ğ' => 'G', 'ı' => 'i', 'İ' => 'I', 'ö' => 'o', 'Ö' => 'O',
            'ş' => 's', 'Ş' => 'S', 'ü' => 'u', 'Ü' => 'U', 'â' => 'a', 'Â' => 'A', 'î' => 'i', 'û' => 'u']);
        $s = strtoupper($s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    public static function cleanText(?string $s): ?string
    {
        if ($s === null) {
            return null;
        }
        $s = trim(preg_replace('/\s+/u', ' ', $s));
        return $s === '' ? null : $s;
    }

    /**
     * Sayı ayrıştırma. Türkçe (1.234,56), İngilizce (1234.56), ₺/TL ekleri, "25 bin",
     * "KDV dahil" / "+ KDV" / "(kdv hariç)" ifadeleri.
     * @return array{0:?string,1:?string,2:bool} [değer, not, kdvDahilMi]
     */
    public static function decimal(mixed $raw): array
    {
        if ($raw === null) {
            return [null, null, false];
        }
        if (is_int($raw) || is_float($raw)) {
            return [self::numStr((string) $raw), null, false];
        }
        $orig = (string) $raw;
        $s = trim($orig);
        if ($s === '' || $s === '-') {
            return [null, null, false];
        }
        $note = null;
        $vatIncluded = false;
        $f = self::fold($s);
        if (str_contains($f, 'KDV DAHIL')) {
            $vatIncluded = true;
        }
        if (preg_match('/\b(YAKLASIK|TAHMINI|CIRCA)\b|~/', $f)) {
            return [null, "Yaklaşık değer ('$orig') kesin muhasebe kaydı olamaz", false];
        }
        $mult = 1;
        if (preg_match('/\bBIN\b/', $f)) {
            $mult = 1000;
        }
        $num = preg_replace('/[^0-9,.\-]/', '', $s);
        if ($num === '' || $num === '-' ) {
            return [null, "Sayıya çevrilemedi: '$orig'", false];
        }
        $neg = str_starts_with($num, '-');
        $num = ltrim($num, '-');
        $commas = substr_count($num, ',');
        $dots = substr_count($num, '.');
        if ($commas > 1 && $dots === 0) {
            // "12,500,00" : son virgül ondalık, diğerleri binlik kabul edilir
            $last = strrpos($num, ',');
            $num = str_replace(',', '', substr($num, 0, $last)) . '.' . substr($num, $last + 1);
            $note = "Belirsiz sayı biçimi '$orig' => son virgül ondalık ayracı kabul edildi";
        } elseif ($commas && $dots) {
            $num = strrpos($num, ',') > strrpos($num, '.')
                ? str_replace(',', '.', str_replace('.', '', $num))   // 1.234,56
                : str_replace(',', '', $num);                          // 1,234.56
        } elseif ($commas === 1) {
            $num = str_replace(',', '.', $num);                       // 1234,56
        } elseif ($dots > 1) {
            $last = strrpos($num, '.');
            if (strlen($num) - $last - 1 === 3) {
                $num = str_replace('.', '', $num);                    // 1.234.567 : hepsi binlik
            } else {
                // "1.250.50" : son nokta ondalık ayracı olmalı (virgül yerine nokta yazılmış)
                $num = str_replace('.', '', substr($num, 0, $last)) . '.' . substr($num, $last + 1);
                $note = "Belirsiz sayı biçimi '$orig' => son nokta ondalık ayracı kabul edildi";
            }
        } elseif ($dots === 1 && preg_match('/^\d{1,3}\.\d{3}$/', $num)) {
            // "200.000" / "123.100" : Türkçe binlik ayraç kabul edilir (para alanlarında 3 ondalık kullanılmaz)
            if (!str_ends_with($num, '000')) {
                $note = "Belirsiz sayı '$orig' => Türkçe binlik ayraç kabul edildi (" . str_replace('.', '', $num) . '); teyit edilmeli';
            }
            $num = str_replace('.', '', $num);
        }
        if (!preg_match('/^\d+(\.\d+)?$/', $num)) {
            return [null, "Sayıya çevrilemedi: '$orig'", false];
        }
        $val = self::numStr($num);
        if ($mult !== 1) {
            $val = self::numStr(\App\Core\Money::toStr(\App\Core\Money::toInt($val, 4) * $mult, 4));
        }
        if ($neg) {
            $val = '-' . $val;
        }
        return [$val, $note, $vatIncluded];
    }

    private static function numStr(string $n): string
    {
        if (str_contains($n, 'E') || str_contains($n, 'e')) {
            $n = sprintf('%.6F', (float) $n);
        }
        if (str_contains($n, '.')) {
            $n = rtrim(rtrim($n, '0'), '.');
        }
        return $n === '' ? '0' : $n;
    }

    /** "%20" / "20" / 20 / "0,20" / "%18" => [oran, not] — 18/8 eski oranlar 20/10'a güncellenir. */
    public static function vat(mixed $raw): array
    {
        [$v] = self::decimal(is_string($raw) ? str_replace('%', '', $raw) : $raw);
        if ($v === null) {
            return [null, "KDV oranı okunamadı: '" . (string) $raw . "'"];
        }
        $rate = \App\Core\Money::toInt($v, 4);
        if ($rate > 0 && $rate < 10000) { // 0,20 => %20
            $rate *= 100;
        }
        $pct = intdiv($rate, 10000);
        $note = null;
        if ($pct === 18) {
            $pct = 20;
            $note = "KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı";
        } elseif ($pct === 8) {
            $pct = 10;
            $note = "KDV %8 eski oran => %10 yapıldı";
        }
        if (!in_array($pct, [0, 1, 10, 20], true)) {
            return [null, "Geçersiz KDV oranı: '" . (string) $raw . "'"];
        }
        return [(string) $pct, $note];
    }

    /** Tarih: Excel tarihi, dd.mm.yyyy, d.m.yyyy, dd/mm/yy, dd-mm-yyyy, yyyy-mm-dd */
    public static function date(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [null, null];
        }
        $s = trim((string) $raw);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? ["$m[1]-$m[2]-$m[3]", null] : [null, "Geçersiz tarih '$s'"];
        }
        if (preg_match('#^(\d{1,2})[./-](\d{1,2})[./-](\d{2}|\d{4})$#', $s, $m)) {
            $y = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $note = strlen($m[3]) === 2 ? "İki haneli yıl '$s' => $y" : null;
            if ($mo > 12 && $d <= 12) {
                // 10/13/2025 : ay/gün (ABD) biçimi — ikinci alan 12'den büyük olduğu için kesin
                [$d, $mo] = [$mo, $d];
                $note = "ABD biçimli tarih (ay/gün) '$s' => gün/ay olarak düzeltildi";
            }
            if (!checkdate($mo, $d, $y)) {
                return [null, "Geçersiz tarih '$s' (takvimde yok) — boş bırakıldı"];
            }
            return [sprintf('%04d-%02d-%02d', $y, $mo, $d), $note];
        }
        return [null, "Tarih biçimi tanınmadı '$s' — boş bırakıldı"];
    }

    public static function accountType(?string $raw): ?string
    {
        $f = self::fold((string) $raw);
        return match (true) {
            in_array($f, ['M', 'MUSTERI'], true) => 'customer',
            in_array($f, ['T', 'TEDARIKCI'], true) => 'supplier',
            default => null,
        };
    }

    /** B/A => 'debit' | 'credit' | null */
    public static function side(?string $raw): ?string
    {
        $f = self::fold((string) $raw);
        return match (true) {
            in_array($f, ['B', 'BORC', 'BORCLU'], true) => 'debit',
            in_array($f, ['A', 'ALACAK', 'ALACAKLI'], true) => 'credit',
            default => null,
        };
    }

    public static function currency(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return ['TRY', 'Döviz boş => TL kabul edildi'];
        }
        $f = self::fold($raw);
        return match (true) {
            in_array($f, ['TL', 'TRY', '₺'], true) => ['TRY', null],
            in_array($f, ['EUR', 'EURO', '€'], true) => ['EUR', null],
            in_array($f, ['USD', '$', 'DOLAR'], true) => ['USD', null],
            default => [null, "Tanınmayan döviz '$raw'"],
        };
    }

    public static function city(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [null, null];
        }
        $f = self::fold($raw);
        if ($f === 'SIVAS' || $f === 'SIVAS') {
            $f = 'SIVAS';
        }
        foreach (self::CITIES as $c) {
            if (self::fold($c) === $f) {
                return [$c, $c === trim($raw) ? null : null];
            }
        }
        return [mb_convert_case(trim($raw), MB_CASE_TITLE, 'UTF-8'), null];
    }

    /** Telefon => +90XXXXXXXXXX ; 10 haneye tamamlanamıyorsa null + not */
    public static function phone(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [null, null];
        }
        $d = preg_replace('/\D/', '', $raw);
        if (str_starts_with($d, '90') && strlen($d) === 12) {
            $d = substr($d, 2);
        }
        if (str_starts_with($d, '0')) {
            $d = substr($d, 1);
        }
        if (strlen($d) !== 10) {
            return [null, "Eksik/hatalı telefon '$raw' aktarılmadı (notlara yazıldı)"];
        }
        return ['+90' . $d, null];
    }

    public static function email(?string $raw): array
    {
        $s = self::cleanText($raw);
        if ($s === null || $s === '-') {
            return [null, null];
        }
        $s = mb_strtolower($s);
        if (!filter_var($s, FILTER_VALIDATE_EMAIL)) {
            return [null, "Geçersiz e-posta '$raw' aktarılmadı"];
        }
        return [$s, null];
    }

    /**
     * VKN (10 hane) / TCKN (11 hane). Excel'in sildiği baştaki sıfırlar geri eklenir ve
     * resmi kontrol algoritmasıyla doğrulanır. [değer, not, geçerliMi]
     */
    public static function taxNumber(mixed $raw): array
    {
        if ($raw === null || trim((string) $raw) === '') {
            return [null, 'VKN/TCKN boş', false];
        }
        $s = preg_replace('/\D/', '', (string) $raw);
        $note = null;
        if (strlen($s) < 10 && strlen($s) >= 7) {
            $padded = str_pad($s, 10, '0', STR_PAD_LEFT);
            if (self::validVkn($padded)) {
                return [$padded, "VKN '$raw' => '$padded' (Excel baştaki sıfırı silmiş; algoritma doğrulandı)", true];
            }
            return [$padded, "VKN '$raw' 10 haneye tamamlandı ama kontrol hanesi tutmuyor — doğrulanmalı", false];
        }
        if (trim((string) $raw) !== $s) {
            $note = "Boşluk/işaret temizlendi '$raw'";
        }
        if (strlen($s) === 10) {
            return self::validVkn($s) ? [$s, $note, true] : [$s, 'VKN kontrol hanesi tutmuyor — doğrulanmalı', false];
        }
        if (strlen($s) === 11) {
            return self::validTckn($s) ? [$s, $note, true] : [$s, 'TCKN kontrol hanesi tutmuyor — doğrulanmalı', false];
        }
        return [null, "VKN/TCKN uzunluğu hatalı '$raw'", false];
    }

    public static function validVkn(string $v): bool
    {
        if (!preg_match('/^\d{10}$/', $v)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $t = ((int) $v[$i] + (9 - $i)) % 10;
            if ($t === 0) {
                continue;
            }
            $r = ($t * (2 ** (9 - $i))) % 9;
            $sum += $r === 0 ? 9 : $r;
        }
        return (10 - $sum % 10) % 10 === (int) $v[9];
    }

    public static function validTckn(string $v): bool
    {
        if (!preg_match('/^[1-9]\d{10}$/', $v)) {
            return false;
        }
        $d = array_map('intval', str_split($v));
        $odd = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
        $even = $d[1] + $d[3] + $d[5] + $d[7];
        $d10 = (($odd * 7 - $even) % 10 + 10) % 10;
        return $d10 === $d[9] && array_sum(array_slice($d, 0, 10)) % 10 === $d[10];
    }

    /** Risk limiti: "limitsiz" => unlimited ; "25 bin", "75.000 TL", "150.000,00" ... */
    public static function riskLimit(mixed $raw): array
    {
        if ($raw === null || trim((string) $raw) === '') {
            return [null, false, null];
        }
        if (self::fold((string) $raw) === 'LIMITSIZ') {
            return [null, true, null];
        }
        [$v, $note] = self::decimal($raw);
        return [$v, false, $note];
    }

    /** Satışçı adı varyantları => kanonik ad. ['Emre Doğan', not] */
    public static function salesperson(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [null, null];
        }
        $f = self::fold($raw);
        if (str_contains($f, 'AYRILDI')) {
            return [null, "Satışçı '$raw' firmadan ayrılmış => atanmadı, yeniden atanmalı"];
        }
        $first = strtolower(preg_split('/[\s.]+/', $f)[0] ?? '');
        if ($first === 'e' && str_contains($f, 'DOGAN')) {
            $first = 'emre';
        }
        if (isset(self::SALESPEOPLE[$first])) {
            $canon = self::SALESPEOPLE[$first];
            return [$canon, $canon === trim($raw) ? null : null];
        }
        return [null, "Tanınmayan satışçı '$raw'"];
    }

    public static function unit(?string $raw): array
    {
        $f = self::fold((string) $raw);
        $f = str_replace('²', '2', $f);
        $u = self::UNITS[$f] ?? self::UNITS[rtrim($f, '.')] ?? null;
        return $u ? [$u, null] : [null, "Tanınmayan birim '$raw'"];
    }

    public static function category(?string $raw): array
    {
        $f = self::fold((string) $raw);
        if (isset(self::CATEGORIES[$f])) {
            return [self::CATEGORIES[$f][0], self::CATEGORIES[$f][1]];
        }
        return [self::cleanText($raw) ?? 'Diğer', 'DGR'];
    }

    /**
     * "1 torba = 50 kg" => ['TORBA', '50', 'KG'] ; tanınmazsa null.
     */
    public static function conversion(?string $raw): ?array
    {
        if ($raw === null) {
            return null;
        }
        if (!preg_match('/^\s*1\s+([^\s=]+)\s*=\s*([\d.,]+)\s*([^\s]+)\s*$/u', $raw, $m)) {
            return null;
        }
        [$a] = self::unit($m[1]);
        [$b] = self::unit($m[3]);
        [$n] = self::decimal($m[2]);
        if (!$a || !$b || !$n) {
            return null;
        }
        return [$a, $n, $b];
    }

    /** EAN-13 kontrol hanesi */
    public static function validEan13(string $s): bool
    {
        if (!preg_match('/^\d{13}$/', $s)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $s[$i] * ($i % 2 === 0 ? 1 : 3);
        }
        return (10 - $sum % 10) % 10 === (int) $s[12];
    }

    /** Firma adını eşleştirme için sadeleştirir (hukuki ekler atılır). */
    public static function titleKey(string $t): string
    {
        $f = self::fold($t);
        $f = preg_replace('/\(.*?\)/', ' ', $f);
        $f = preg_replace('/[^A-Z0-9 ]/', ' ', $f);
        $stop = ['LTD', 'STI', 'A', 'S', 'AS', 'SAN', 'TIC', 'VE', 'ESKI', 'KAYIT'];
        $parts = array_filter(explode(' ', $f), static fn($p) => $p !== '' && !in_array($p, $stop, true));
        return implode(' ', $parts);
    }
}
