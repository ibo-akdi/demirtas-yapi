# Demirtaş Yapı Market — Ön Muhasebe, Stok ve Saha Satış Sistemi

Sivas'taki hayali inşaat malzemesi toptancısı **Demirtaş Yapı Market** için cari hesap, stok (iki depo), sipariş → irsaliye → fatura → tahsilat, e-Fatura (UBL-TR 1.2) çıktısı, patron paneli, salt-okunur yapay zekâ asistanı ve çevrimdışı çalışan Android saha satış uygulaması.

> 72 saatlik aday projesidir. Demirtaş Yapı Market hayali bir firmadır.

| | |
|---|---|
| Canlı sistem | `https://<site>.alwaysdata.net` (kurulum: [docs/yayina-alma.md](docs/yayina-alma.md)) |
| Android APK | GitHub → **Releases** → `demirtas-saha.apk` (Actions ile otomatik derlenir) |
| Tanıtım sitesi | `site/` klasörü (GitHub Pages) |
| Veri aktarım raporu | [docs/aktarim-raporu.md](docs/aktarim-raporu.md) · sistemde **Sistem → Veri aktarımı** |
| Varsayımlar / müşteriye sorular | [docs/varsayimlar-ve-sorular.md](docs/varsayimlar-ve-sorular.md) |
| Yapay zekâ beyanı | [docs/yapay-zeka-beyani.md](docs/yapay-zeka-beyani.md) |

## Deneme kullanıcıları

Tüm kullanıcıların ilk parolası `.env` içindeki `DEMO_PASSWORD` (varsayılan `Demirtas2026!`). Canlıya alırken değiştirin.

| Rol | Kullanıcı | Görebildikleri |
|---|---|---|
| Patron | `patron` | Her şey + patron paneli, sipariş onayı, AI asistanı, işlem kaydı, kullanıcılar |
| Muhasebe | `muhasebe` | Cari, fatura (satış/alış), tahsilat/ödeme, çek, kur, yaşlandırma, nakit akışı, veri aktarımı |
| Depo | `depo` | Stok, ürünler, depo transferi, sayım, irsaliye (sevk) |
| Satışçı | `emre`, `mehmet`, `serkan`, `ahmet` | Yalnızca **kendi** müşterileri, sipariş girişi (liste fiyatını değiştiremez, iskonto verebilir), mobil uygulama |

Yetkiler tek bir matristen (`src/Core/Rbac.php`) okunur; menüde görünmeyen ekran URL ile de açılamaz (sunucu 403 döner ve işlem kaydına `forbidden` yazar).

## Kurulum (yerel)

Gereksinim: PHP 8.1+ (pdo_mysql, mbstring, zip, dom, curl), MySQL 8 veya MariaDB 10.6+. **Composer bağımlılığı yoktur** (yalnızca testler için PHPUnit).

```bash
cp .env.example .env              # DB bilgilerini girin
php bin/install.php               # şema + görünümler + deneme kullanıcıları
php bin/import.php                # eski Excel'i aktarır, docs/aktarim-raporu.md üretir
php bin/seed_demo.php             # (isteğe bağlı) Kasım 2026 demo hareketleri
php -S localhost:8080 -t public public/router.php
```

Testler: `composer install && vendor/bin/phpunit` (veya PHPUnit kurulamayan ortamda `php tests/shim/run.php`). Mobil: `cd mobile && npm install && npx expo start`.

## Modül durumu

| # | Modül | Durum | Not |
|---|---|---|---|
| 01 | Roller, işlem kaydı, güvenlik | ✅ | 4 rol, sunucu tarafı yetki, audit log (eski/yeni değer), bcrypt, PDO prepared, `e()` kaçış + CSP, CSRF, oturum sabitleme ve kaba kuvvet koruması |
| 02 | Cari hesaplar | ✅ | Kart, hareket, PDF ekstre, yaşlandırma (0–30/31–60/61–90/90+, vade veya belge tarihine göre), risk limiti → patron onayı, EUR cari + TCMB kuru + kur farkı |
| 03 | Stok ve depolar | ✅ | İki depo, transfer, sayım, kritik stok, torba↔kg / ton↔kg, her değişiklik hareket; geçmiş tarihteki stok |
| 04 | Sipariş → İrsaliye → Fatura → Tahsilat | ✅ | Kısmi sevk, satır + genel iskonto, karışık KDV, fatura → cari borç, stok; nakit / havale / kart / çek (vade takibi, ciro, karşılıksız) |
| 05 | e-Fatura | ✅ | UBL-TR 1.2 XML (TEMELFATURA / EARSIVFATURA). UBL 2.1 XSD ile otomatik doğrulanır. İmza ve gönderim kapsam dışı |
| 06 | Eski veri aktarımı | ✅ | Tekrar çalıştırılabilir, satır satır rapor, Excel = sistem mutabakatı |
| 07 | Patron paneli | ✅ | Günlük satış/tahsilat, vadesi geçen, ürün kârlılığı, 30 günlük nakit akışı |
| 08 | Mobil saha satış | ✅ kod / ⏳ APK | Çevrimdışı kuyruk + idempotent gönderim. APK GitHub Actions'ta derlenir (bu geliştirme ortamında Android SDK indirilemedi) |
| 09 | Yapay zekâ asistanı | ✅ | Groq/Gemini (OpenAI uyumlu) + anahtar yoksa kural tabanlı mod; 3 katmanlı salt-okuma |
| 10 | Yayın, testler, doküman | ✅ testler / ⏳ yayın | 89 PHP testi + 2 mobil test, CI. Canlı yayın adımları dokümanda |

### Bitmeyen / bilerek kapsam dışı bırakılanlar
- **Fatura iptali / iade faturası** yok. Hatalı fatura için şimdilik ters kayıt (cari düzeltme) gerekir. Sıradaki iş.
- **Kasa ve banka hesapları** ayrı modül değil; tahsilatlar yönteme göre raporlanır.
- **e-Fatura imzalama ve GİB/entegratöre gönderim** brif gereği yok. XML imzasızdır; mali mühür entegratörde eklenir. GİB schematron'u ile doğrulama yapılmadı, yalnızca UBL 2.1 XSD.
- **Satışçı ziyaret planı, fiyat listeleri (müşteriye özel fiyat), kampanyalar** yok.
- **Sayfalama**: listeler 300–1000 kayıtla sınırlı (500 ürün / 300 cari için yeterli).
- **Mobil uygulamada** sipariş düzenleme/iptal yok (gönderilmeden önce silme de yok); yalnız giriş ve durum takibi.
- **Kullanıcı parolası sıfırlama** yalnızca patron tarafından; e-posta ile sıfırlama yok.

## Mimari kararlar

**Framework'süz PHP 8 + PDO.** Firma PHP+MySQL tercih ediyor ve paylaşımlı hostinge kurulacak; Composer gerektirmeyen, ~7 bin satırlık (şablonlar dahil), her satırı açıklanabilir bir kod tabanı seçtim. Katmanlar: `Core` (DB, router, oturum, yetki, audit, para) → `Domain` (iş kuralları, saf hesaplayıcılar) → `Controllers` (ince) → `views` (PHP şablonları).

**Para float ile hesaplanmaz.** `Money` tutarları tamsayıya çevirir (kuruş, binde-birim miktar, on-binde fiyat), yuvarlama yarım-yukarı. DB'de `DECIMAL`, PDO'dan string okunur.

**Hesap kuralları** (`src/Domain/InvoiceCalculator.php`):
1. Satır brüt = miktar × birim fiyat → kuruşa yuvarla
2. Satır iskontosu = brüt × % → yuvarla; net₁ = brüt − iskonto
3. Genel iskonto (oran veya tutar) KDV'den **önce** düşülür ve satırlara net₁ oranında dağıtılır (en büyük kalan yöntemi; kuruş kaybı olmaz)
4. **KDV oran bazında**: Σmatrah × oran bir kez yuvarlanır, sonra satırlara dağıtılır. (Satır satır yuvarlama 200,00 TL matrahta 39,99 TL KDV verebiliyordu; test bunu yakaladı.)

**Stok bir sütun değil, hareketlerin toplamıdır** (`stock_movements`). "Hangi gün hangi depoda kaç adet vardı" = `SUM(qty) WHERE movement_at <= tarih`. Çıkışta ürün satırı `FOR UPDATE` ile kilitlenir, stok eksiye düşürülmez.

**Stok irsaliyede düşer.** Mal depodan fiziken irsaliyeyle çıkar; sayımın sistemle tutması için en doğru an budur. İrsaliyeden kesilen fatura stoğu ikinci kez düşürmez; **irsaliyesiz kesilen fatura stoğu fatura anında düşürür.** (Brifteki "fatura kesildiğinde stok düşmeli" ifadesinin yorumu — bkz. varsayımlar.)

**Birimler:** her ürünün bir temel birimi (stok birimi) ve `1 <birim> = katsayı × temel` alternatif birimleri vardır. Çimento: temel TORBA, KG = 0,02. Demir: temel KG, TON = 1000. Alışta ton fiyatı kg maliyetine çevrilir.

**Cari bakiye ve yaşlandırma:** borç/alacak hareketleri; yaşlandırma FIFO (tahsilat en eski borcu kapatır). Dövizli caride tutar hesabın dövizinde, TL karşılığı ayrı sütunda tutulur; kur farkı = kayıtlı TL − (döviz bakiye × güncel TCMB döviz alış).

**Risk = bakiye + faturalanmamış sipariş tutarı + portföydeki müşteri çekleri.** Vadesi gelmemiş çek henüz para değildir, karşılıksız çıkabilir. Risk + yeni sipariş > limit ise sipariş `pending_approval` olur; patron onaylamadan sevk edilemez. Limit tanımsız veya cari blokeli (konkordato) ise de onaya düşer.

**Mobil çevrimdışı ve mükerrer kayıt:** sipariş cihazda oluşturulduğu anda UUID alır; her yeniden denemede aynı UUID gönderilir; `orders.client_uuid` UNIQUE. Aynı UUID ikinci kez gelirse yeni kayıt açılmaz (200, `created:false`). Paralel 3 istekle test edildi: tek sipariş.

**Yapay zekâ asistanı hiçbir koşulda yazamaz:** (1) `SqlGuard`: tek ifade, yalnızca SELECT/WITH, yasaklı kelime yok, yalnızca `v_ai_*` görünümleri; (2) `START TRANSACTION READ ONLY` + ROLLBACK; (3) yalnızca SELECT yetkili `DB_RO_USER`. Asistan ham tablolara (ör. `users.password_hash`) erişemez. Ürettiği SQL ekranda gösterilir. LLM anahtarı yoksa sık sorular kural tabanlı cevaplanır.

**Aktarım tekrar çalıştırılabilir:** her Excel satırına deterministik bir `legacy_key` (kod / VKN / ad) verilir, kayıt varsa güncellenir; açılış hareketleri `source_ref` (UNIQUE) ile upsert edilir; tamamı tek transaction.

## Klasörler

```
bin/            install, import, seed_demo, fetch_rates (CLI)
database/       schema.sql, views.sql (AI / rapor görünümleri)
src/Core        Db, Router, Auth, Csrf, Rbac, Audit, Money
src/Domain      InvoiceCalculator, AgingCalculator, UnitConverter, Account/Risk/Stock/Order/Dispatch/Invoice/Payment/Cheque/ExchangeRate/CashFlow/Dashboard, UblInvoiceBuilder
src/Import      XlsxReader (bağımlılıksız), Normalizer, LegacyImporter, ImportReport
src/Ai          SqlGuard, QueryRunner, LlmClient, Assistant
public/         index.php (ön denetleyici), assets
views/          şablonlar
tests/          Unit + Integration (gerçek MySQL)
mobile/         Expo / React Native saha satış uygulaması
resources/      UBL 2.1 XSD (doğrulama için)
lib/tfpdf       PDF (LGPL) + DejaVu yazı tipi
site/           tanıtım sitesi (Harç)
```
