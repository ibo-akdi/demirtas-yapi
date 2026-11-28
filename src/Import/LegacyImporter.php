<?php
declare(strict_types=1);

namespace App\Import;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Money;
use App\Import\Normalizer as N;

/**
 * Eski Excel kayıtlarının (cariler + ürünler) sisteme aktarımı.
 *
 * Tekrar çalıştırılabilirlik (idempotency):
 *   - Her kaynak satır için deterministik bir "legacy_key" üretilir (cari kodu / VKN / ad).
 *   - Kayıtlar legacy_key ile bulunup GÜNCELLENİR; yoksa eklenir. Yeni kod yalnızca ilk aktarımda verilir.
 *   - Açılış hareketleri source_ref (UNIQUE) ile upsert edilir → ikinci çalıştırmada çoğalmaz.
 *   - Tüm aktarım tek transaction: hata olursa hiçbir şey yazılmaz.
 *
 * Her düzeltme / ret / uyarı import_issues tablosuna (aktarım raporu) yazılır.
 */
final class LegacyImporter
{
    public const OPENING_DATE = '2025-12-31';
    /** TCMB 31.12.2025 (bülten 2025/249) EUR döviz alış kuru — açılış bakiyelerinin TL karşılığı */
    public const OPENING_FX = ['EUR' => '50.2859', 'TRY' => '1'];

    private int $runId = 0;
    private array $issues = [];
    private array $stats = [];
    private array $salesUsers = [];
    private array $warehouses = [];

    public function run(string $path, ?int $userId = null): array
    {
        $reader = new XlsxReader($path);
        $cariRows = $reader->assoc('Cariler');
        $productRows = $reader->assoc('Ürünler');

        return Db::transaction(function () use ($path, $userId, $cariRows, $productRows) {
            $this->runId = Db::insert('import_runs', [
                'file_name' => basename($path),
                'file_sha256' => hash_file('sha256', $path),
                'run_by' => $userId,
            ]);
            $this->loadLookups();
            $this->stats = ['accounts' => ['read' => count($cariRows), 'inserted' => 0, 'updated' => 0, 'merged' => 0, 'rejected' => 0],
                            'products' => ['read' => count($productRows), 'inserted' => 0, 'updated' => 0, 'rejected' => 0]];
            $recon = $this->importAccounts($cariRows);
            $this->importProducts($productRows);
            $this->flushIssues();

            $summary = $this->stats + ['reconciliation' => $recon, 'issue_counts' => $this->issueCounts()];
            Db::update('import_runs', ['finished_at' => date('Y-m-d H:i:s'),
                'summary' => json_encode($summary, JSON_UNESCAPED_UNICODE)], 'id = ?', [$this->runId]);
            Audit::log('import', 'import_run', $this->runId, null, $summary, $userId);
            return ['run_id' => $this->runId] + $summary;
        });
    }

    // ================================================================== CARİLER

    private function importAccounts(array $rows): array
    {
        $recs = [];
        foreach ($rows as $no => $r) {
            $rec = $this->parseAccount($no, $r);
            if ($rec !== null) {
                $recs[$no] = $rec;
            }
        }

        // ---- aynı tip + aynı VKN => aynı tüzel kişi => tek cari altında birleştir
        $groups = [];
        foreach ($recs as $no => $rec) {
            $g = $rec['tax_number'] && $rec['tax_valid_len'] ? $rec['type'] . '|' . $rec['tax_number'] . '|' . $rec['currency'] : 'row|' . $no;
            $groups[$g][] = $no;
        }
        $primaryOf = [];
        foreach ($groups as $members) {
            usort($members, function ($a, $b) use ($recs) {
                $score = static fn($r) => ($r['code'] ? 4 : 0) + ($r['old_record'] ? 0 : 2) + ($r['old_series'] ? 0 : 1);
                return [$score($recs[$b]), $a] <=> [$score($recs[$a]), $b];
            });
            $p = $members[0];
            foreach ($members as $m) {
                $primaryOf[$m] = $p;
            }
        }

        // ---- kod çakışmaları (aynı kod, farklı firma)
        $codeSeen = [];
        foreach ($recs as $no => &$rec) {
            if ($primaryOf[$no] !== $no || !$rec['code']) {
                continue;
            }
            if (isset($codeSeen[$rec['code']])) {
                $this->issue('Cariler', $no, $rec['code'], 'fixed', 'Cari Kodu', $rec['code'], '(yeni kod)',
                    "Aynı kod satır {$codeSeen[$rec['code']]}'deki farklı bir firmada da kullanılmış (farklı VKN/ünvan). Bu kayda yeni kod verildi.");
                $rec['legacy_key'] = 'C:' . $rec['code'] . '|' . ($rec['tax_number'] ?: N::titleKey($rec['title']));
                $rec['code'] = null;
            } else {
                $codeSeen[$rec['code']] = $no;
                $rec['legacy_key'] = 'C:' . $rec['code'];
            }
        }
        unset($rec);
        foreach ($recs as $no => &$rec) {
            if (!isset($rec['legacy_key'])) {
                $rec['legacy_key'] = $rec['tax_number'] ? 'V:' . $rec['type'] . ':' . $rec['tax_number'] : 'T:' . $rec['type'] . ':' . N::titleKey($rec['title']);
            }
        }
        unset($rec);

        // ---- isim benzerliği (VKN'siz kayıtlar için yalnızca uyarı, otomatik birleştirme yok)
        $byTitle = [];
        foreach ($recs as $no => $rec) {
            if ($primaryOf[$no] === $no) {
                $byTitle[$rec['type'] . '|' . N::titleKey($rec['title'])][] = $no;
            }
        }
        foreach ($byTitle as $list) {
            if (count($list) > 1) {
                foreach (array_slice($list, 1) as $no) {
                    if (!$recs[$no]['tax_number'] || !$recs[$list[0]]['tax_number']) {
                        $this->issue('Cariler', $no, $recs[$no]['code'], 'warning', 'Ünvan', $recs[$no]['title'], null,
                            "Satır {$list[0]} ile ünvan çok benzer ama VKN eksik olduğu için otomatik birleştirilmedi. Muhasebe kontrol etmeli (olası mükerrer).");
                    }
                }
            }
        }

        // ---- yazma
        $nextCode = $this->nextCodeAllocator(array_column($recs, 'code'));
        $accountIdByRow = [];
        foreach ($recs as $no => $rec) {
            if ($primaryOf[$no] !== $no) {
                continue;
            }
            $merged = array_values(array_filter(array_keys($primaryOf), fn($m) => $primaryOf[$m] === $no && $m !== $no));
            $accountIdByRow[$no] = $this->upsertAccount($no, $rec, $merged, $recs, $nextCode);
        }

        // ---- açılış hareketleri (birleştirilen her satır ayrı hareket; izlenebilirlik için)
        $recon = [];
        foreach ($recs as $no => $rec) {
            $accId = $accountIdByRow[$primaryOf[$no]];
            $this->upsertOpening($accId, $no, $rec);
            $cur = $rec['currency'];
            $recon[$cur]['excel_debit'] = ($recon[$cur]['excel_debit'] ?? 0) + ($rec['side'] === 'debit' ? $rec['balance_int'] : 0);
            $recon[$cur]['excel_credit'] = ($recon[$cur]['excel_credit'] ?? 0) + ($rec['side'] === 'credit' ? $rec['balance_int'] : 0);
        }
        foreach ($recon as $cur => &$v) {
            $db = Db::one("SELECT COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c FROM account_movements WHERE type='opening' AND currency=?", [$cur]);
            $v = ['excel_debit' => Money::toStr($v['excel_debit'], 2), 'excel_credit' => Money::toStr($v['excel_credit'], 2),
                  'system_debit' => $db['d'], 'system_credit' => $db['c'],
                  'match' => Money::toInt($db['d'], 2) === $v['excel_debit'] && Money::toInt($db['c'], 2) === $v['excel_credit']];
        }
        return $recon;
    }

    private function parseAccount(int $no, array $r): ?array
    {
        $code = N::cleanText(isset($r['Cari Kodu']) ? (string) $r['Cari Kodu'] : null);
        if ($code !== null && !preg_match('/^\d{3}\.\d{2}\.\d{3}$/', $code)) {
            $this->issue('Cariler', $no, $code, 'fixed', 'Cari Kodu', $code, null, 'Kod biçimi hatalı; yeni kod verilecek.');
            $code = null;
        }
        $title = N::cleanText((string) ($r['Ünvan'] ?? ''));
        if ($title === null) {
            $this->issue('Cariler', $no, $code, 'rejected', 'Ünvan', null, null, 'Ünvan boş — satır aktarılmadı.');
            $this->stats['accounts']['rejected']++;
            return null;
        }
        if ($title !== ($r['Ünvan'] ?? '')) {
            $this->issue('Cariler', $no, $code, 'fixed', 'Ünvan', (string) $r['Ünvan'], $title, 'Fazla boşluklar temizlendi.');
        }
        $oldRecord = (bool) preg_match('/\(eski kay[ıi]t\)/iu', $title);

        $type = N::accountType($r['Tipi'] ?? null);
        $prefixType = $code ? (str_starts_with($code, '120') ? 'customer' : (str_starts_with($code, '320') ? 'supplier' : null)) : null;
        if ($type === null) {
            $type = $prefixType;
            if ($type === null) {
                $this->issue('Cariler', $no, $code, 'rejected', 'Tipi', (string) ($r['Tipi'] ?? ''), null, 'Cari tipi belirlenemedi — satır aktarılmadı.');
                $this->stats['accounts']['rejected']++;
                return null;
            }
            $this->issue('Cariler', $no, $code, 'fixed', 'Tipi', (string) ($r['Tipi'] ?? ''), $type, 'Tip boş; kod önekinden belirlendi.');
        } elseif ($prefixType && $prefixType !== $type) {
            $this->issue('Cariler', $no, $code, 'warning', 'Tipi', (string) $r['Tipi'], $type,
                "Kod öneki ({$code}) " . ($prefixType === 'customer' ? '120 = alıcılar' : '320 = satıcılar') . ' ama tip "' . $r['Tipi'] . '". Tip sütunu esas alındı.');
        }

        [$tax, $taxNote, $taxValid] = N::taxNumber($r['VKN / TCKN'] ?? null);
        if ($taxNote) {
            $sev = ($tax === null) ? 'warning' : ($taxValid ? 'fixed' : 'warning');
            if ($taxNote === 'VKN/TCKN boş') {
                $taxNote = 'VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı.';
            }
            $this->issue('Cariler', $no, $code, $sev, 'VKN / TCKN', (string) ($r['VKN / TCKN'] ?? ''), $tax, $taxNote);
        }

        [$phone, $pn] = N::phone(isset($r['Telefon']) ? (string) $r['Telefon'] : null);
        if ($pn) {
            $this->issue('Cariler', $no, $code, 'warning', 'Telefon', (string) $r['Telefon'], null, $pn);
        }
        [$email, $en] = N::email($r['E-posta'] ?? null);
        if ($en) {
            $this->issue('Cariler', $no, $code, 'warning', 'E-posta', (string) $r['E-posta'], null, $en);
        }
        [$city] = N::city($r['İl'] ?? null);
        if ($city && $city !== trim((string) $r['İl'])) {
            $this->issue('Cariler', $no, $code, 'fixed', 'İl', (string) $r['İl'], $city, 'İl adı standartlaştırıldı.');
        }

        // ---- bakiye
        $rawBal = $r['Açılış Bakiyesi'] ?? null;
        [$bal, $bn] = N::decimal($rawBal);
        if ($bn) {
            if ($bal === null) {
                $this->issue('Cariler', $no, $code, 'rejected', 'Açılış Bakiyesi', (string) $rawBal, '0',
                    "Bakiye okunamadı ('$rawBal'). Cari aktarıldı ama açılış bakiyesi 0 alındı — muhasebe gerçek bakiyeyi girmeli.");
            } else {
                $this->issue('Cariler', $no, $code, str_contains($bn, 'teyit') || str_contains($bn, 'Belirsiz') ? 'warning' : 'fixed', 'Açılış Bakiyesi', (string) $rawBal, $bal, $bn);
            }
        }
        $balText = null;
        if (is_string($rawBal) && preg_match('/\(([^)]*[a-zçğıöşü][^)]*)\)/iu', $rawBal, $bm)) {
            $balText = trim($bm[1]);
            $this->issue('Cariler', $no, $code, 'fixed', 'Açılış Bakiyesi', $rawBal, $bal, "Bakiye hücresindeki açıklama ('$balText') notlara taşındı.");
        }
        $balInt = Money::toInt($bal ?? '0', 2);
        $rawSide = $r['B/A'] ?? null;
        $side = N::side($rawSide);
        if ($balInt < 0) {
            $balInt = -$balInt;
            $newSide = ($side ?? ($type === 'customer' ? 'debit' : 'credit')) === 'debit' ? 'credit' : 'debit';
            $this->issue('Cariler', $no, $code, 'fixed', 'Açılış Bakiyesi', (string) $rawBal . ' / ' . (string) $rawSide,
                Money::toStr($balInt, 2) . ' ' . ($newSide === 'debit' ? 'B' : 'A'), 'Negatif bakiye: tutar pozitife çevrilip borç/alacak yönü ters çevrildi.');
            $side = $newSide;
        }
        if ($balInt > 0 && $side === null) {
            $side = $type === 'customer' ? 'debit' : 'credit';
            $this->issue('Cariler', $no, $code, 'warning', 'B/A', (string) ($rawSide ?? ''), $side === 'debit' ? 'B' : 'A',
                'B/A boş/belirsiz; ' . ($type === 'customer' ? 'müşteri olduğu için Borç' : 'tedarikçi olduğu için Alacak') . ' kabul edildi — teyit edilmeli.');
        }
        if ($balInt === 0) {
            $side = null;
        }

        [$cur, $cn] = N::currency(isset($r['Döviz']) ? (string) $r['Döviz'] : null);
        if ($cur === null) {
            $this->issue('Cariler', $no, $code, 'warning', 'Döviz', (string) $r['Döviz'], 'TRY', $cn . ' => TL kabul edildi');
            $cur = 'TRY';
        } elseif ($cn && $balInt > 0) {
            $this->issue('Cariler', $no, $code, 'fixed', 'Döviz', '', 'TRY', $cn);
        }
        if ($cur === 'EUR') {
            $this->issue('Cariler', $no, $code, 'warning', 'Döviz', (string) $r['Döviz'], 'EUR',
                'EUR cari. Brifte "bir tedarikçiyle Euro çalışıyoruz" denmiş ama Excel\'de 3 EUR cari var — müşteriye teyit sorulmalı. TL karşılığı TCMB 31.12.2025 döviz alış kuru (50,2859) ile hesaplandı.');
        }

        [$date, $dn] = N::date($r['Son İşlem Tarihi'] ?? null);
        if ($dn) {
            $this->issue('Cariler', $no, $code, $date ? 'fixed' : 'warning', 'Son İşlem Tarihi', (string) $r['Son İşlem Tarihi'], $date, $dn);
        }

        $riskLimit = null;
        $unlimited = false;
        $salesperson = null;
        if ($type === 'customer') {
            [$riskLimit, $unlimited, $rn] = N::riskLimit($r['Risk Limiti'] ?? null);
            if ($rn) {
                $this->issue('Cariler', $no, $code, 'fixed', 'Risk Limiti', (string) $r['Risk Limiti'], $riskLimit, $rn);
            }
            if ($riskLimit === null && !$unlimited) {
                $this->issue('Cariler', $no, $code, 'warning', 'Risk Limiti', '', null,
                    'Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer.');
            }
            [$salesperson, $sn] = N::salesperson($r['Satışçı'] ?? null);
            if ($sn) {
                $this->issue('Cariler', $no, $code, 'warning', 'Satışçı', (string) $r['Satışçı'], null, $sn);
            } elseif ($salesperson && $salesperson !== trim((string) $r['Satışçı'])) {
                $this->issue('Cariler', $no, $code, 'fixed', 'Satışçı', (string) $r['Satışçı'], $salesperson, 'Satışçı adı standartlaştırıldı.');
            }
        } elseif (!empty($r['Risk Limiti'])) {
            $this->issue('Cariler', $no, $code, 'warning', 'Risk Limiti', (string) $r['Risk Limiti'], null, 'Tedarikçide risk limiti anlamsız; aktarılmadı.');
        }

        // ---- not sütunundaki iş kuralları
        $note = N::cleanText(isset($r['Not']) ? (string) $r['Not'] : null);
        if ($balText) {
            $note = $note ? "$note | $balText" : $balText;
        }
        $blocked = false;
        $blockReason = null;
        $active = true;
        $termDays = 30;
        if ($note) {
            $f = N::fold($note);
            if (str_contains($f, 'KONKORDATO')) {
                $blocked = true;
                $blockReason = $note;
                $this->issue('Cariler', $no, $code, 'fixed', 'Not', $note, 'Satış blokeli',
                    'Konkordato notu: müşteri satışa kapatıldı (her sipariş patron onayına düşer, uyarı gösterilir).');
            }
            if (str_contains($f, 'KAPANDI') || str_contains($f, 'KAPALI HESAP')) {
                $active = false;
                $this->issue('Cariler', $no, $code, $balInt > 0 ? 'warning' : 'fixed', 'Not', $note, 'Pasif',
                    'Kapalı hesap: pasif olarak aktarıldı.' . ($balInt > 0 ? ' DİKKAT: kapalı denmesine rağmen ' . Money::fmt(Money::toStr($balInt, 2)) . ' bakiye var; bakiye silinmedi, muhasebe kontrol etmeli.' : ''));
            }
            if (str_contains($f, 'PESIN')) {
                $riskLimit = '0';
                $unlimited = false;
                $termDays = 0;
                $this->issue('Cariler', $no, $code, 'fixed', 'Not', $note, 'Risk limiti 0, vade 0',
                    '"Peşin çalış" notu: risk limiti 0 ve vade 0 gün yapıldı (açık hesap satış patron onayına düşer).');
            }
            if (str_contains($f, 'MUKERRER')) {
                $this->issue('Cariler', $no, $code, 'warning', 'Not', $note, null, '"mükerrer?" notu — aynı VKN\'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli.');
            }
        }

        return [
            'row' => $no,
            'code' => $code,
            'title' => $title,
            'type' => $type,
            'tax_number' => $tax,
            'tax_valid_len' => $tax !== null && in_array(strlen($tax), [10, 11], true),
            'tax_office' => N::cleanText(isset($r['Vergi Dairesi']) ? (string) $r['Vergi Dairesi'] : null),
            'phone' => $phone,
            'raw_phone' => $pn ? (string) $r['Telefon'] : null,
            'email' => $email,
            'city' => $city,
            'district' => N::cleanText(isset($r['İlçe']) ? (string) $r['İlçe'] : null),
            'currency' => $cur,
            'risk_limit' => $riskLimit,
            'risk_unlimited' => $unlimited ? 1 : 0,
            'payment_term_days' => $termDays,
            'salesperson' => $salesperson,
            'sales_blocked' => $blocked ? 1 : 0,
            'block_reason' => $blockReason,
            'is_active' => $active ? 1 : 0,
            'note' => $note,
            'balance_int' => $balInt,
            'side' => $side,
            'last_activity' => $date,
            'old_record' => $oldRecord,
            'old_series' => $code !== null && str_starts_with($code, '120.09'),
        ];
    }

    private function upsertAccount(int $no, array $rec, array $mergedRows, array $recs, callable $nextCode): int
    {
        $notes = [];
        if ($rec['note']) {
            $notes[] = $rec['note'];
        }
        if ($rec['raw_phone']) {
            $notes[] = 'Eski telefon kaydı: ' . $rec['raw_phone'];
        }
        $legacyCodes = [];
        $rows = [$no];
        foreach ($mergedRows as $m) {
            $mr = $recs[$m];
            $rows[] = $m;
            if ($mr['code']) {
                $legacyCodes[] = $mr['code'];
            }
            $this->stats['accounts']['merged']++;
            $this->issue('Cariler', $m, $mr['code'], 'fixed', 'Cari', $mr['title'], 'Satır ' . $no . ' (' . ($rec['code'] ?? 'yeni kod') . ')',
                'Aynı VKN (' . $mr['tax_number'] . ') => aynı tüzel kişi. Bu kayıt satır ' . $no . ' altında birleştirildi; açılış bakiyesi ('
                . Money::fmt(Money::toStr($mr['balance_int'], 2)) . ' ' . ($mr['side'] === 'credit' ? 'A' : 'B') . ') ayrı açılış hareketi olarak eklendi.'
                . (N::titleKey($mr['title']) !== N::titleKey($rec['title']) ? ' Ünvanlar farklı: "' . $mr['title'] . '" / "' . $rec['title'] . '".' : ''));
            if ($mr['note'] && !in_array($mr['note'], $notes, true)) {
                $notes[] = $mr['note'];
            }
            foreach (['phone', 'email', 'tax_office', 'city', 'district'] as $f) {
                if (!$rec[$f] && $mr[$f]) {
                    $rec[$f] = $mr[$f];
                }
            }
            if ($mr['sales_blocked']) {
                $rec['sales_blocked'] = 1;
                $rec['block_reason'] = $mr['block_reason'];
            }
        }
        $data = [
            'title' => $rec['title'],
            'type' => $rec['type'],
            'tax_number' => $rec['tax_number'],
            'tax_office' => $rec['tax_office'],
            'phone' => $rec['phone'],
            'email' => $rec['email'],
            'city' => $rec['city'],
            'district' => $rec['district'],
            'currency' => $rec['currency'],
            'risk_limit' => $rec['risk_limit'],
            'risk_unlimited' => $rec['risk_unlimited'],
            'payment_term_days' => $rec['payment_term_days'],
            'salesperson_id' => $rec['salesperson'] ? ($this->salesUsers[$rec['salesperson']] ?? null) : null,
            'sales_blocked' => $rec['sales_blocked'],
            'block_reason' => $rec['block_reason'],
            'e_invoice_registered' => $rec['tax_number'] && strlen($rec['tax_number']) === 10 ? 1 : 0,
            'is_active' => $rec['is_active'],
            'notes' => $notes ? implode(' | ', $notes) : null,
            'legacy_rows' => implode(',', $rows),
            'legacy_codes' => $legacyCodes ? implode(',', $legacyCodes) : null,
            'last_legacy_activity' => $rec['last_activity'],
        ];
        $existing = Db::one('SELECT * FROM accounts WHERE legacy_key = ?', [$rec['legacy_key']]);
        if ($existing) {
            Db::update('accounts', $data, 'id = ?', [$existing['id']]);
            $this->stats['accounts']['updated']++;
            if ($rec['code'] === null || $rec['code'] !== $existing['code']) {
                $this->issue('Cariler', $no, $existing['code'], 'fixed', 'Cari Kodu', (string) ($rec['code'] ?? ''), $existing['code'],
                    'Kod boş/çakışıyordu; önceki aktarımda verilen kod korundu.');
            }
            return (int) $existing['id'];
        }
        $code = $rec['code'];
        if ($code === null) {
            $code = $nextCode($rec['type'] === 'customer' ? '120.01' : '320.01');
            $this->issue('Cariler', $no, $code, 'fixed', 'Cari Kodu', '', $code, 'Cari kodu boştu; yeni kod verildi.');
        } elseif (Db::value('SELECT id FROM accounts WHERE code = ?', [$code])) {
            $old = $code;
            $code = $nextCode($rec['type'] === 'customer' ? '120.01' : '320.01');
            $this->issue('Cariler', $no, $code, 'fixed', 'Cari Kodu', $old, $code, 'Kod sistemde başka bir kayıtta kullanılıyor; yeni kod verildi.');
        }
        $id = Db::insert('accounts', $data + ['code' => $code, 'legacy_key' => $rec['legacy_key']]);
        $this->stats['accounts']['inserted']++;
        return $id;
    }

    private function upsertOpening(int $accountId, int $no, array $rec): void
    {
        $ref = 'OPEN:CARI:' . substr(sha1($rec['legacy_key'] . '#' . $no . '#' . $rec['title']), 0, 40);
        $amount = Money::toStr($rec['balance_int'], 2);
        $rate = self::OPENING_FX[$rec['currency']] ?? '1';
        $amountTry = Money::toStr(Money::divRound($rec['balance_int'] * Money::toInt($rate, 6), 1000000), 2);
        $existing = Db::one('SELECT id FROM account_movements WHERE source_ref = ?', [$ref]);
        if ($rec['balance_int'] === 0) {
            if ($existing) {
                Db::exec('DELETE FROM account_movements WHERE id = ?', [$existing['id']]);
            }
            return;
        }
        $data = [
            'account_id' => $accountId,
            'movement_date' => self::OPENING_DATE,
            'due_date' => self::OPENING_DATE,
            'type' => 'opening',
            'source_type' => 'import',
            'description' => 'Açılış bakiyesi (Excel satır ' . $no . ($rec['code'] ? ', ' . $rec['code'] : '') . ')',
            'currency' => $rec['currency'],
            'fx_rate' => $rate,
            'debit' => $rec['side'] === 'debit' ? $amount : '0',
            'credit' => $rec['side'] === 'credit' ? $amount : '0',
            'debit_try' => $rec['side'] === 'debit' ? $amountTry : '0',
            'credit_try' => $rec['side'] === 'credit' ? $amountTry : '0',
        ];
        if ($existing) {
            Db::update('account_movements', $data, 'id = ?', [$existing['id']]);
        } else {
            Db::insert('account_movements', $data + ['source_ref' => $ref]);
        }
    }

    // ================================================================== ÜRÜNLER

    private function importProducts(array $rows): void
    {
        $recs = [];
        foreach ($rows as $no => $r) {
            $rec = $this->parseProduct($no, $r);
            if ($rec) {
                $recs[$no] = $rec;
            }
        }
        // kod çakışması
        $seen = [];
        foreach ($recs as $no => &$rec) {
            if ($rec['code'] && isset($seen[$rec['code']])) {
                $this->issue('Ürünler', $no, $rec['code'], 'fixed', 'Stok Kodu', $rec['code'], '(yeni kod)',
                    "Aynı stok kodu satır {$seen[$rec['code']]}'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi.");
                $rec['legacy_key'] = 'P:' . $rec['code'] . '|' . ($rec['barcode'] ?: N::titleKey($rec['name']));
                $rec['code'] = null;
            } elseif ($rec['code']) {
                $seen[$rec['code']] = $no;
                $rec['legacy_key'] = 'P:' . $rec['code'];
            } else {
                $rec['legacy_key'] = $rec['barcode'] ? 'PB:' . $rec['barcode'] : 'PN:' . N::titleKey($rec['name']);
            }
        }
        unset($rec);
        // barkod çakışması: ilk ürün tutar, diğerleri boşaltılır
        $bc = [];
        foreach ($recs as $no => &$rec) {
            if (!$rec['barcode']) {
                continue;
            }
            if (isset($bc[$rec['barcode']])) {
                $this->issue('Ürünler', $no, $rec['code'], 'fixed', 'Barkod', $rec['barcode'], null,
                    "Barkod satır {$bc[$rec['barcode']]}'deki ürünle aynı; barkod tekil olmalı, bu üründe boş bırakıldı.");
                $rec['barcode'] = null;
            } else {
                $bc[$rec['barcode']] = $no;
            }
        }
        unset($rec);

        $nextCode = $this->productCodeAllocator(array_filter(array_column($recs, 'code')));
        $suppliers = $this->supplierIndex();
        foreach ($recs as $no => $rec) {
            $supplierId = $this->matchSupplier($no, $rec, $suppliers);
            $data = [
                'name' => $rec['name'],
                'category' => $rec['category'],
                'base_unit' => $rec['unit'],
                'purchase_price' => $rec['purchase_price'],
                'sale_price' => $rec['sale_price'],
                'vat_rate' => $rec['vat'],
                'critical_stock' => $rec['critical'],
                'barcode' => $rec['barcode'],
                'supplier_id' => $supplierId,
                'is_active' => $rec['active'],
                'legacy_row' => $no,
            ];
            $existing = Db::one('SELECT id, code, avg_cost FROM products WHERE legacy_key = ?', [$rec['legacy_key']]);
            if ($existing) {
                Db::update('products', $data, 'id = ?', [$existing['id']]);
                $pid = (int) $existing['id'];
                $this->stats['products']['updated']++;
                if (!$rec['code']) {
                    $this->issue('Ürünler', $no, $existing['code'], 'fixed', 'Stok Kodu', '', $existing['code'], 'Stok kodu boş/çakışıyordu; önceki aktarımda verilen kod korundu.');
                }
            } else {
                $code = $rec['code'] ?? $nextCode($rec['prefix']);
                if (!$rec['code']) {
                    $this->issue('Ürünler', $no, $code, 'fixed', 'Stok Kodu', '', $code, 'Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi.');
                }
                $pid = Db::insert('products', $data + ['code' => $code, 'legacy_key' => $rec['legacy_key'], 'avg_cost' => $rec['purchase_price']]);
                $this->stats['products']['inserted']++;
            }
            // birimler (idempotent: sil-yaz; birim tablosu sadece ürünün ana verisidir)
            Db::exec('DELETE FROM product_units WHERE product_id = ?', [$pid]);
            foreach ($rec['units'] as $u => $f) {
                Db::insert('product_units', ['product_id' => $pid, 'unit' => $u, 'factor' => $f]);
            }
            // açılış stokları
            foreach ($rec['stock'] as $whCode => $q) {
                $ref = 'OPEN:STK:' . substr(sha1($rec['legacy_key']), 0, 40) . ':' . $whCode;
                $ex = Db::one('SELECT id FROM stock_movements WHERE source_ref = ?', [$ref]);
                if (Money::toInt($q, 3) === 0) {
                    if ($ex) {
                        Db::exec('DELETE FROM stock_movements WHERE id = ?', [$ex['id']]);
                    }
                    continue;
                }
                $d = ['product_id' => $pid, 'warehouse_id' => $this->warehouses[$whCode], 'movement_at' => self::OPENING_DATE . ' 23:59:00',
                      'qty' => $q, 'type' => 'opening', 'unit_cost' => $rec['purchase_price'], 'source_type' => 'import',
                      'note' => 'Açılış stoğu (Excel satır ' . $no . ')'];
                if ($ex) {
                    Db::update('stock_movements', $d, 'id = ?', [$ex['id']]);
                } else {
                    Db::insert('stock_movements', $d + ['source_ref' => $ref]);
                }
            }
        }
    }

    private function parseProduct(int $no, array $r): ?array
    {
        $code = N::cleanText(isset($r['Stok Kodu']) ? (string) $r['Stok Kodu'] : null);
        if ($code !== null && !preg_match('/^[A-Z]{3}-\d{4}$/', $code)) {
            $this->issue('Ürünler', $no, $code, 'fixed', 'Stok Kodu', $code, null, 'Kod biçimi hatalı; yeni kod verilecek.');
            $code = null;
        }
        $name = N::cleanText((string) ($r['Ürün Adı'] ?? ''));
        if ($name === null) {
            $this->issue('Ürünler', $no, $code, 'rejected', 'Ürün Adı', null, null, 'Ürün adı boş — aktarılmadı.');
            $this->stats['products']['rejected']++;
            return null;
        }
        if ($name !== $r['Ürün Adı']) {
            $this->issue('Ürünler', $no, $code, 'fixed', 'Ürün Adı', (string) $r['Ürün Adı'], $name, 'Fazla boşluklar temizlendi.');
        }
        $active = 1;
        if (preg_match('/\(\s*KULLANMA.*?\)/iu', $name)) {
            $active = 0;
            $this->issue('Ürünler', $no, $code, 'fixed', 'Ürün Adı', $name, 'Pasif', 'Adında "KULLANMA - SATIŞTAN KALKTI" yazıyor; ürün pasif aktarıldı (satışta görünmez).');
        }
        [$cat, $prefix] = N::category($r['Kategori'] ?? null);
        if ($cat !== trim((string) $r['Kategori'])) {
            $this->issue('Ürünler', $no, $code, 'fixed', 'Kategori', (string) $r['Kategori'], $cat, 'Kategori yazımı standartlaştırıldı.');
        }
        [$unit, $un] = N::unit($r['Birim'] ?? null);
        if (!$unit) {
            $this->issue('Ürünler', $no, $code, 'rejected', 'Birim', (string) $r['Birim'], null, $un . ' — ürün aktarılmadı.');
            $this->stats['products']['rejected']++;
            return null;
        }
        if ($unit !== trim((string) $r['Birim'])) {
            $this->issue('Ürünler', $no, $code, 'fixed', 'Birim', (string) $r['Birim'], $unit, 'Birim kodu standartlaştırıldı.');
        }

        [$vat, $vn] = N::vat($r['KDV'] ?? null);
        if (!$vat) {
            $this->issue('Ürünler', $no, $code, 'rejected', 'KDV', (string) $r['KDV'], null, $vn . ' — ürün aktarılmadı.');
            $this->stats['products']['rejected']++;
            return null;
        }
        if ($vn) {
            $this->issue('Ürünler', $no, $code, 'fixed', 'KDV', (string) $r['KDV'], "%$vat", $vn);
        }

        $prices = [];
        foreach (['Alış Fiyatı' => 'purchase', 'Satış Fiyatı' => 'sale'] as $col => $k) {
            $raw = $r[$col] ?? null;
            [$p, $pn, $inc] = N::decimal($raw);
            if ($p !== null && $pn) {
                $this->issue('Ürünler', $no, $code, 'warning', $col, (string) $raw, $p, $pn);
            }
            if ($p === null) {
                $this->issue('Ürünler', $no, $code, 'warning', $col, (string) ($raw ?? ''), null,
                    $k === 'sale' ? 'Satış fiyatı yok/okunamadı ("' . ($raw ?? 'boş') . '"). Ürün aktarıldı; fiyat girilene kadar satışta fiyat elle yazılmalı.'
                                  : 'Alış fiyatı yok; ürün kârlılığı hesaplanamaz.');
            } elseif ($inc) {
                $ex = Money::toStr(Money::divRound(Money::toInt($p, 4) * 10000, 10000 + (int) $vat * 100), 4);
                $this->issue('Ürünler', $no, $code, 'fixed', $col, (string) $raw, $ex, "KDV dahil fiyat %$vat KDV ayrıştırılarak KDV hariç fiyata çevrildi.");
                $p = $ex;
            } elseif (is_string($raw) && preg_match('/[^\d.,\s]/u', str_replace(['₺', 'TL'], '', $raw))) {
                $this->issue('Ürünler', $no, $code, 'fixed', $col, (string) $raw, $p, 'Fiyattaki metin ifadesi temizlendi (KDV hariç kabul).');
            }
            $prices[$k] = $p;
        }
        if ($prices['purchase'] && $prices['sale'] && Money::toInt($prices['sale'], 4) <= Money::toInt($prices['purchase'], 4)) {
            $this->issue('Ürünler', $no, $code, 'warning', 'Satış Fiyatı', $prices['sale'], null,
                'Satış fiyatı alış fiyatının altında/eşit (alış ' . $prices['purchase'] . '). Veri hatası olabilir; aktarıldı, kontrol edilmeli.');
        }

        // ---- birimler
        $units = [];
        $conv = $r['Birim Çevrim'] ?? null;
        $c = N::conversion($conv);
        if ($conv && !$c) {
            $this->issue('Ürünler', $no, $code, 'fixed', 'Birim Çevrim', (string) $conv, null, 'Çevrim ifadesi anlaşılamadı; mümkünse ürün adından çıkarıldı.');
        }
        if ($c) {
            [$a, $n, $b] = $c;
            if ($a === $unit) {
                $units[$b] = Money::toStr(Money::divRound(10 ** 16, Money::toInt($n, 8)), 8); // 1 b = 1/n a
            } elseif ($b === $unit) {
                $units[$a] = Money::toStr(Money::toInt($n, 8), 8);
            } else {
                $this->issue('Ürünler', $no, $code, 'warning', 'Birim Çevrim', (string) $conv, null, "Çevrim ($a/$b) ürünün birimi ($unit) ile ilişkili değil; kullanılmadı.");
            }
        }
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*kg\b/iu', $name, $m) && in_array($unit, ['TORBA', 'KOVA', 'RULO', 'PAKET', 'ADET'], true)) {
            $kg = str_replace(',', '.', $m[1]);
            $factor = Money::toStr(Money::divRound(10 ** 16, Money::toInt($kg, 8)), 8);
            if (!isset($units['KG']) && $unit === 'TORBA') {
                $units['KG'] = $factor;
                $this->issue('Ürünler', $no, $code, 'fixed', 'Birim Çevrim', (string) ($conv ?? ''), "1 torba = $kg kg", 'Torba ↔ kg çevrimi eksikti; ürün adından tamamlandı.');
            } elseif (isset($units['KG']) && $units['KG'] !== $factor) {
                $this->issue('Ürünler', $no, $code, 'warning', 'Birim Çevrim', (string) $conv, null, "Ürün adında $kg kg yazıyor ama çevrim farklı; çevrim esas alındı.");
            }
        }
        if ($unit === 'KG' && !isset($units['TON'])) {
            $units['TON'] = '1000.00000000';
        }
        if ($unit === 'TON' && !isset($units['KG'])) {
            $units['KG'] = '0.00100000';
        }

        // ---- stoklar
        $stock = [];
        foreach (['Merkez Depo' => 'MRK', 'OSB Depo' => 'OSB'] as $col => $wh) {
            $raw = $r[$col] ?? null;
            [$q] = N::decimal($raw);
            $f = N::fold((string) $raw);
            if ($q === null) {
                $msg = in_array($f, ['YOK', 'BITTI'], true) ? "'$raw' => 0" : "'$raw' sayı değil => 0 alındı; SAYIM GEREKLİ";
                $this->issue('Ürünler', $no, $code, in_array($f, ['YOK', 'BITTI'], true) ? 'fixed' : 'warning', $col, (string) $raw, '0', $msg);
                $q = '0';
            }
            $qi = Money::toInt($q, 3);
            if ($qi < 0) {
                $this->issue('Ürünler', $no, $code, 'warning', $col, (string) $raw, '0', 'Negatif stok fiziken mümkün değil; 0 alındı. SAYIM GEREKLİ.');
                $qi = 0;
            }
            $countable = in_array($unit, ['ADET', 'KOVA', 'KUTU', 'TORBA', 'PAKET', 'RULO'], true);
            if ($countable && $qi % 1000 !== 0) {
                $fl = intdiv($qi, 1000) * 1000;
                $this->issue('Ürünler', $no, $code, 'warning', $col, (string) $raw, Money::toStr($fl, 3),
                    "Sayılabilir birimde ($unit) küsuratlı stok; aşağı yuvarlandı. SAYIM GEREKLİ.");
                $qi = $fl;
            }
            $stock[$wh] = Money::toStr($qi, 3);
        }

        // ---- kritik stok, barkod
        [$crit] = N::decimal($r['Kritik Stok'] ?? null);
        $barcode = N::cleanText(isset($r['Barkod']) ? (string) $r['Barkod'] : null);
        if ($barcode !== null && preg_match('/E\+/i', $barcode)) {
            $this->issue('Ürünler', $no, $code, 'fixed', 'Barkod', $barcode, null, 'Barkod Excel\'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı.');
            $barcode = null;
        } elseif ($barcode !== null && !N::validEan13($barcode)) {
            $this->issue('Ürünler', $no, $code, 'warning', 'Barkod', $barcode, $barcode, 'EAN-13 kontrol hanesi tutmuyor; aktarıldı, kontrol edilmeli.');
        }

        return [
            'row' => $no, 'code' => $code, 'name' => $name, 'category' => $cat, 'prefix' => $prefix, 'unit' => $unit,
            'units' => $units, 'vat' => $vat, 'purchase_price' => $prices['purchase'], 'sale_price' => $prices['sale'],
            'stock' => $stock, 'critical' => $crit, 'barcode' => $barcode, 'active' => $active,
            'supplier_raw' => N::cleanText(isset($r['Tedarikçi']) ? (string) $r['Tedarikçi'] : null),
        ];
    }

    private function supplierIndex(): array
    {
        $idx = ['full' => [], 'all' => []];
        foreach (Db::all("SELECT id, title, type FROM accounts") as $a) {
            $k = N::titleKey($a['title']);
            $idx['full'][$k][] = $a;
            $idx['all'][] = ['key' => $k, 'row' => $a];
        }
        return $idx;
    }

    private function matchSupplier(int $no, array $rec, array $idx): ?int
    {
        $raw = $rec['supplier_raw'];
        if (!$raw) {
            return null;
        }
        $k = N::titleKey($raw);
        $cands = $idx['full'][$k] ?? [];
        if (!$cands) {
            // ön ek eşleşmesi: "Kaplan Elektrik" => "KAPLAN ELEKTRIK TIC LTD STI"
            foreach ($idx['all'] as $a) {
                if ($k !== '' && (str_starts_with($a['key'], $k . ' ') || $a['key'] === $k)) {
                    $cands[] = $a['row'];
                }
            }
        }
        $sup = array_values(array_filter($cands, static fn($c) => $c['type'] === 'supplier'));
        $use = $sup ?: $cands;
        $ids = array_unique(array_column($use, 'id'));
        if (count($ids) === 1) {
            if (!$sup) {
                $this->issue('Ürünler', $no, $rec['code'], 'warning', 'Tedarikçi', $raw, $use[0]['title'], 'Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli.');
            }
            return (int) $ids[0];
        }
        $this->issue('Ürünler', $no, $rec['code'], 'warning', 'Tedarikçi', $raw, null,
            count($ids) > 1 ? 'Tedarikçi adı birden çok cariyle eşleşiyor (' . count($ids) . ' aday); bağlanmadı, ürün kartından seçilmeli.'
                            : 'Tedarikçi cari listesinde bulunamadı; bağlanmadı.');
        return null;
    }

    // ================================================================== yardımcılar

    private function nextCodeAllocator(array $fileCodes): callable
    {
        $max = [];
        foreach (array_merge(array_filter($fileCodes), Db::all('SELECT code FROM accounts') ? array_column(Db::all('SELECT code FROM accounts'), 'code') : []) as $c) {
            if (preg_match('/^(\d{3}\.\d{2})\.(\d{3})$/', $c, $m)) {
                $max[$m[1]] = max($max[$m[1]] ?? 0, (int) $m[2]);
            }
        }
        return static function (string $prefix) use (&$max): string {
            $max[$prefix] = ($max[$prefix] ?? 0) + 1;
            return sprintf('%s.%03d', $prefix, $max[$prefix]);
        };
    }

    private function productCodeAllocator(array $fileCodes): callable
    {
        $max = [];
        foreach (array_merge($fileCodes, array_column(Db::all('SELECT code FROM products'), 'code')) as $c) {
            if (preg_match('/^([A-Z]{3})-(\d{4})$/', $c, $m)) {
                $max[$m[1]] = max($max[$m[1]] ?? 0, (int) $m[2]);
            }
        }
        return static function (string $prefix) use (&$max): string {
            $max[$prefix] = ($max[$prefix] ?? 0) + 1;
            return sprintf('%s-%04d', $prefix, $max[$prefix]);
        };
    }

    private function loadLookups(): void
    {
        foreach (Db::all("SELECT id, full_name FROM users WHERE role = 'satisci'") as $u) {
            $this->salesUsers[$u['full_name']] = (int) $u['id'];
        }
        foreach (['MRK' => 'Merkez Depo', 'OSB' => 'Organize Sanayi Depo'] as $c => $n) {
            Db::exec('INSERT IGNORE INTO warehouses (code, name) VALUES (?, ?)', [$c, $n]);
        }
        foreach (Db::all('SELECT id, code FROM warehouses') as $w) {
            $this->warehouses[$w['code']] = (int) $w['id'];
        }
    }

    private function issue(string $sheet, int $row, ?string $key, string $sev, ?string $field, ?string $orig, ?string $new, string $msg): void
    {
        $this->issues[] = [
            'run_id' => $this->runId, 'sheet' => $sheet, 'row_no' => $row, 'record_key' => $key, 'severity' => $sev,
            'field' => $field, 'original_value' => $orig === null ? null : mb_substr($orig, 0, 255),
            'new_value' => $new === null ? null : mb_substr($new, 0, 255), 'message' => mb_substr($msg, 0, 500),
        ];
    }

    private function flushIssues(): void
    {
        foreach (array_chunk($this->issues, 200) as $chunk) {
            $cols = array_keys($chunk[0]);
            $place = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
            $sql = 'INSERT INTO import_issues (' . implode(',', $cols) . ') VALUES ' . implode(',', array_fill(0, count($chunk), $place));
            Db::exec($sql, array_merge(...array_map('array_values', $chunk)));
        }
    }

    private function issueCounts(): array
    {
        $c = [];
        foreach ($this->issues as $i) {
            $c[$i['sheet']][$i['severity']] = ($c[$i['sheet']][$i['severity']] ?? 0) + 1;
        }
        return $c;
    }
}
