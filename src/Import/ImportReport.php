<?php
declare(strict_types=1);

namespace App\Import;

use App\Core\Db;
use App\Core\Money;

/** Aktarım raporu: ekranda, CSV ve Markdown olarak. */
final class ImportReport
{
    public const SEV = ['rejected' => 'Aktarılamadı', 'fixed' => 'Düzeltilerek aktarıldı', 'warning' => 'Aktarıldı, kontrol gerekli'];

    public static function latestRunId(): ?int
    {
        $id = Db::value('SELECT MAX(id) FROM import_runs WHERE finished_at IS NOT NULL');
        return $id ? (int) $id : null;
    }

    public static function run(int $id): ?array
    {
        $r = Db::one('SELECT * FROM import_runs WHERE id = ?', [$id]);
        if ($r) {
            $r['summary'] = json_decode((string) $r['summary'], true);
        }
        return $r;
    }

    public static function issues(int $runId, ?string $sheet = null, ?string $sev = null): array
    {
        $sql = 'SELECT * FROM import_issues WHERE run_id = ?';
        $p = [$runId];
        if ($sheet) {
            $sql .= ' AND sheet = ?';
            $p[] = $sheet;
        }
        if ($sev) {
            $sql .= ' AND severity = ?';
            $p[] = $sev;
        }
        return Db::all($sql . " ORDER BY sheet, row_no, FIELD(severity,'rejected','warning','fixed'), id", $p);
    }

    public static function csv(int $runId): string
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF"); // Excel için UTF-8 BOM
        fputcsv($out, ['Sayfa', 'Excel Satır', 'Kod', 'Durum', 'Alan', 'Eski Değer', 'Yeni Değer', 'Gerekçe'], ';', '"', '');
        foreach (self::issues($runId) as $i) {
            fputcsv($out, [$i['sheet'], $i['row_no'], $i['record_key'], self::SEV[$i['severity']], $i['field'], $i['original_value'], $i['new_value'], $i['message']], ';', '"', '');
        }
        rewind($out);
        return stream_get_contents($out);
    }

    public static function markdown(int $runId): string
    {
        $run = self::run($runId);
        $s = $run['summary'];
        $md = "# Veri Aktarım Raporu\n\n";
        $md .= "- Kaynak dosya: `{$run['file_name']}` (SHA-256 `" . substr($run['file_sha256'], 0, 16) . "…`)\n";
        $md .= "- Çalıştırma: #{$runId}, {$run['started_at']}\n";
        $md .= "- Açılış tarihi: 31.12.2025 (Excel notu: \"Bakiyeler 31.12.2025 itibarıyladır\")\n\n";
        $md .= "## Özet\n\n| | Okunan satır | Yeni eklenen | Güncellenen | Birleştirilen | Aktarılamayan |\n|---|---:|---:|---:|---:|---:|\n";
        $md .= "| Cariler | {$s['accounts']['read']} | {$s['accounts']['inserted']} | {$s['accounts']['updated']} | {$s['accounts']['merged']} | {$s['accounts']['rejected']} |\n";
        $md .= "| Ürünler | {$s['products']['read']} | {$s['products']['inserted']} | {$s['products']['updated']} | – | {$s['products']['rejected']} |\n\n";
        $rej = (int) ($s['issue_counts']['Cariler']['rejected'] ?? 0) + (int) ($s['issue_counts']['Ürünler']['rejected'] ?? 0);
        $md .= "> Satır olarak aktarılamayan kayıt: **" . ($s['accounts']['rejected'] + $s['products']['rejected']) . "**. Değeri aktarılamayan alan: **$rej** (kayıt aktarıldı, ilgili alan boş/0 bırakıldı — aşağıda \"Aktarılamadı\" olarak listelenir).\n";
        $md .= "> Birleştirilen: aynı VKN'li mükerrer kayıtlar ana karta bağlandı; bakiyeleri ayrı açılış hareketi olarak korundu.\n";
        $md .= "> İkinci çalıştırmada \"Yeni eklenen\" 0 olur, kayıtlar güncellenir (tekrar çalıştırılabilir aktarım).\n\n";

        $md .= "## Bakiye mutabakatı (Excel toplamı = sistem toplamı)\n\n| Döviz | Excel borç | Sistem borç | Excel alacak | Sistem alacak | Sonuç |\n|---|---:|---:|---:|---:|---|\n";
        foreach ($s['reconciliation'] as $cur => $r) {
            $md .= "| $cur | " . Money::fmt($r['excel_debit']) . ' | ' . Money::fmt($r['system_debit']) . ' | ' . Money::fmt($r['excel_credit']) . ' | '
                . Money::fmt($r['system_credit']) . ' | ' . ($r['match'] ? '✅ tutuyor' : '❌ fark var') . " |\n";
        }
        $md .= "\nOkunamayan bakiyeler (\"?\") 0 alındığı için Excel toplamına da 0 olarak girer; aşağıda \"Aktarılamadı\" olarak listelenir.\n\n";

        $md .= "## Sorun dağılımı\n\n| Sayfa | Aktarılamadı | Düzeltilerek aktarıldı | Aktarıldı, kontrol gerekli |\n|---|---:|---:|---:|\n";
        foreach ($s['issue_counts'] as $sheet => $c) {
            $md .= "| $sheet | " . ($c['rejected'] ?? 0) . ' | ' . ($c['fixed'] ?? 0) . ' | ' . ($c['warning'] ?? 0) . " |\n";
        }
        $md .= "\n## Uygulanan kurallar\n\n" . self::rulesMarkdown() . "\n";

        foreach (['Cariler', 'Ürünler'] as $sheet) {
            $md .= "\n## $sheet — satır satır\n\n| Satır | Kod | Durum | Alan | Eski | Yeni | Gerekçe |\n|---:|---|---|---|---|---|---|\n";
            foreach (self::issues($runId, $sheet) as $i) {
                $esc = static fn($v) => str_replace(['|', "\n"], ['\\|', ' '], (string) $v);
                $md .= "| {$i['row_no']} | {$esc($i['record_key'])} | " . self::SEV[$i['severity']] . " | {$esc($i['field'])} | {$esc($i['original_value'])} | {$esc($i['new_value'])} | {$esc($i['message'])} |\n";
            }
        }
        return $md;
    }

    public static function rulesMarkdown(): string
    {
        return <<<MD
1. **Aynı VKN/TCKN + aynı tip = aynı tüzel kişi.** "(eski kayıt)", kodsuz veya 120.09 serisindeki kayıtlar ana karta birleştirildi; her birinin açılış bakiyesi ayrı açılış hareketi olarak eklendi (tutar kaybolmaz, kaynağı izlenebilir).
2. **VKN'siz benzer ünvanlar otomatik birleştirilmedi**, uyarı olarak listelendi (yanlış birleştirme, yanlış birleştirmemekten daha tehlikeli).
3. **Aynı cari/stok kodu farklı firmada/üründe** kullanılmışsa ilk kayıt kodu korur, diğerine serideki ilk boş kod verilir.
4. **VKN baştaki sıfırı Excel'de silinmiş** (9 hane) ise sıfır eklenip resmi kontrol algoritmasıyla doğrulandı. Algoritmadan geçmeyenler aktarıldı ama uyarı listesinde.
5. **Negatif bakiye** pozitif yapılıp B/A yönü çevrildi. **B/A boş ve bakiye var**: müşteride Borç, tedarikçide Alacak kabul edildi (teyit gerekli). Okunamayan bakiye ("?") 0 alındı ve "Aktarılamadı" olarak işaretlendi.
6. **Sayı biçimleri:** 1.234,56 / 1234.56 / ₺ / TL / "25 bin" / "12,500,00" (son virgül ondalık) tek biçime çevrildi.
7. **Tarihler:** gg.aa.yyyy, gg/aa/yy, yyyy-aa-gg; ikinci alan 12'den büyükse ABD biçimi (ay/gün) kabul edildi. Takvimde olmayan tarih (31.02.2025) ve "geçen yıl" gibi ifadeler boş bırakıldı.
8. **Not sütunu iş kuralına çevrildi:** Konkordato → satış blokesi; "Kapalı hesap / KAPANDI" → pasif (bakiye korunur); "Peşin çalış" → risk limiti 0, vade 0.
9. **Risk limiti:** "limitsiz" → sınırsız; boş → tanımsız (limit girilene kadar her sipariş patron onayına düşer).
10. **Satışçı adları** 4 kanonik ada eşlendi (E. Doğan / emre doğan / Emre → Emre Doğan …). Ayrılan "Hakan Bey" atanmadı.
11. **EUR cariler** EUR olarak açıldı; TL karşılığı TCMB 31.12.2025 döviz alış kuru 50,2859.
12. **Ürünler:** KDV %18 → %20 (10.07.2023 oran değişikliği). "KDV dahil" fiyatlar KDV ayrıştırılarak KDV hariç yapıldı. "sorulacak" gibi fiyatlar boş bırakıldı.
13. **Stok:** negatif, metin ("yok", "bitti", "sayılacak") ve sayılabilir birimde küsuratlı stoklar düzeltildi; bunlar "SAYIM GEREKLİ" uyarısıyla listelendi.
14. **Birim dönüşümü:** "1 torba = 50 kg" gibi ifadeler ürün birimine göre çevrim katsayısına dönüştürüldü; eksik torba çevrimleri ürün adından (… 25 kg) tamamlandı. Tüm KG ürünlerine TON (1000 kg) çevrimi eklendi.
15. **Barkod:** bilimsel gösterime bozulmuş barkodlar (8,60E+12) geri getirilemediği için boşaltıldı; mükerrer barkod ilk üründe tutuldu.
16. **Tedarikçi eşleştirme:** ürünlerdeki tedarikçi adı cari listesiyle eşleştirildi; birden çok adayla eşleşen veya bulunamayanlar bağlanmadı.
MD;
    }
}
