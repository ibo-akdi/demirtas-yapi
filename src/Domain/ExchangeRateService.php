<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Db;
use App\Core\Money;
use App\Core\ValidationException;

/**
 * TCMB günlük kur servisi.
 *   Bugün        : https://www.tcmb.gov.tr/kurlar/today.xml
 *   Geçmiş tarih : https://www.tcmb.gov.tr/kurlar/YYYYMM/DDMMYYYY.xml
 * Hafta sonu / tatilde bülten yoktur (404): bir önceki iş gününün bülteni kullanılır.
 * Değerleme için döviz ALIŞ kuru kullanılır (VUK 280; ayar: settings.fx_rate_type).
 * Kurlar exchange_rates tablosuna önbelleğe alınır; günlük cron: php bin/fetch_rates.php
 */
final class ExchangeRateService
{
    private static $fetcher = null; // testlerde sahte HTTP için

    public static function setFetcher(?callable $f): void
    {
        self::$fetcher = $f;
    }

    /** Verilen tarih için kur (gerekirse TCMB'den çeker). */
    public static function rate(string $currency, string $date): string
    {
        if ($currency === 'TRY') {
            return '1';
        }
        $col = (Db::value("SELECT `value` FROM settings WHERE `key` = 'fx_rate_type'") ?: 'forex_buying') === 'forex_selling' ? 'forex_selling' : 'forex_buying';
        $r = Db::value("SELECT $col FROM exchange_rates WHERE currency = ? AND rate_date = ?", [$currency, $date]);
        if ($r) {
            return (string) $r;
        }
        try {
            self::fetch($date);
            $r = Db::value("SELECT $col FROM exchange_rates WHERE currency = ? AND rate_date = ?", [$currency, $date]);
            if ($r) {
                return (string) $r;
            }
        } catch (\Throwable $e) {
            error_log('TCMB kur alınamadı: ' . $e->getMessage());
        }
        // TCMB'ye ulaşılamazsa: o tarihten önceki en yakın kayıtlı kur (kullanıcı formda değiştirebilir)
        $r = Db::value("SELECT $col FROM exchange_rates WHERE currency = ? AND rate_date <= ? ORDER BY rate_date DESC LIMIT 1", [$currency, $date]);
        if ($r) {
            return (string) $r;
        }
        throw new ValidationException("$currency kuru bulunamadı (TCMB'ye ulaşılamadı). Kuru elle girin.");
    }

    /** Tarihin bültenini (yoksa önceki iş gününü) çekip kaydeder. */
    public static function fetch(string $date): array
    {
        $today = date('Y-m-d');
        $try = $date;
        for ($i = 0; $i < 10; $i++) {
            $url = $try === $today
                ? 'https://www.tcmb.gov.tr/kurlar/today.xml'
                : sprintf('https://www.tcmb.gov.tr/kurlar/%s/%s.xml', date('Ym', strtotime($try)), date('dmY', strtotime($try)));
            $xml = self::http($url);
            if ($xml !== null) {
                $rates = self::parse($xml);
                foreach ($rates['rates'] as $cur => $r) {
                    Db::exec('REPLACE INTO exchange_rates (rate_date, currency, forex_buying, forex_selling, bulletin_date) VALUES (?, ?, ?, ?, ?)',
                        [$date, $cur, $r['buying'], $r['selling'], $rates['date']]);
                }
                return $rates;
            }
            $try = date('Y-m-d', strtotime($try . ' -1 day'));
        }
        throw new \RuntimeException('TCMB bülteni bulunamadı');
    }

    /** TCMB XML'ini ayrıştırır. @return array{date:string,rates:array<string,array{buying:string,selling:string}>} */
    public static function parse(string $xml): array
    {
        $x = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
        if ($x === false) {
            throw new \RuntimeException('TCMB XML okunamadı');
        }
        $d = \DateTime::createFromFormat('m/d/Y', (string) $x['Date']);
        $out = ['date' => $d ? $d->format('Y-m-d') : null, 'rates' => []];
        foreach ($x->Currency as $c) {
            $code = (string) $c['CurrencyCode'];
            $unit = max(1, (int) $c->Unit);
            $b = trim((string) $c->ForexBuying);
            $s = trim((string) $c->ForexSelling);
            if (!in_array($code, ['EUR', 'USD', 'GBP', 'CHF'], true) || $b === '' || $s === '') {
                continue;
            }
            $out['rates'][$code] = [
                'buying' => Money::toStr(intdiv(Money::toInt($b, 6), $unit), 6),
                'selling' => Money::toStr(intdiv(Money::toInt($s, 6), $unit), 6),
            ];
        }
        return $out;
    }

    private static function http(string $url): ?string
    {
        if (self::$fetcher) {
            return (self::$fetcher)($url);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'DemirtasYapi/1.0']);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($code === 200 && is_string($body) && str_contains($body, 'Tarih_Date')) ? $body : null;
    }

    public static function latest(string $currency = 'EUR'): ?array
    {
        return Db::one('SELECT * FROM exchange_rates WHERE currency = ? ORDER BY rate_date DESC LIMIT 1', [$currency]);
    }

    /**
     * Dövizli cariler için kur farkı raporu.
     *   Döviz bakiyesi × güncel kur  −  kayıtlı TL karşılıkları toplamı  =  kur farkı
     * Pozitif sonuç (tedarikçide): borcumuzun TL değeri arttı => kur farkı gideri (zarar).
     */
    public static function fxReport(?string $date = null): array
    {
        $date ??= date('Y-m-d');
        $rows = [];
        foreach (Db::all("SELECT id, code, title, type, currency FROM accounts WHERE currency <> 'TRY' ORDER BY title") as $a) {
            $b = Db::one('SELECT COALESCE(SUM(debit-credit),0) fx, COALESCE(SUM(debit_try-credit_try),0) t FROM account_movements WHERE account_id = ?', [$a['id']]);
            try {
                $rate = self::rate($a['currency'], $date);
            } catch (\Throwable) {
                $rate = null;
            }
            $current = $rate ? Money::divRound(Money::toInt($b['fx'], 2) * Money::toInt($rate, 6), 1000000) : null;
            $booked = Money::toInt($b['t'], 2);
            $rows[] = $a + [
                'balance_fx' => $b['fx'], 'booked_try' => $b['t'], 'rate' => $rate,
                'current_try' => $current === null ? null : Money::toStr($current, 2),
                // bakiye negatif (bizim borcumuz) iken TL değeri daha da negatifleştiyse zarar
                'fx_diff' => $current === null ? null : Money::toStr($booked - $current, 2),
            ];
        }
        return $rows;
    }

    /** Kur farkını TL olarak cariye işler (döviz bakiyesi değişmez, TL karşılığı güncel kura eşitlenir). */
    public static function postFxDifference(int $accountId, string $date): ?int
    {
        foreach (self::fxReport($date) as $r) {
            if ((int) $r['id'] !== $accountId || $r['fx_diff'] === null) {
                continue;
            }
            $diff = Money::toInt($r['fx_diff'], 2);
            if ($diff === 0) {
                return null;
            }
            // booked - current > 0  => TL karşılığı fazla => alacak yaz (bizim borcumuz artar)
            return AccountService::post([
                'account_id' => $accountId, 'movement_date' => $date, 'due_date' => $date, 'type' => 'fx_diff',
                'source_type' => 'fx', 'description' => 'Kur farkı (değerleme, kur ' . $r['rate'] . ')',
                'currency' => $r['currency'], 'fx_rate' => $r['rate'], 'debit' => '0', 'credit' => '0',
                'debit_try' => $diff < 0 ? Money::toStr(-$diff, 2) : '0',
                'credit_try' => $diff > 0 ? Money::toStr($diff, 2) : '0',
            ]);
        }
        return null;
    }
}
