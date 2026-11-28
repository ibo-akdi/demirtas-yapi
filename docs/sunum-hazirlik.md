# Canlı sunum hazırlığı (60–90 dk)

Sunumda sistemi birlikte kullanacaklar, kodu anlattıracaklar ve küçük bir değişikliği canlı yapmanı isteyecekler. Aşağıdakileri önceden bir kez kendin yap.

## 1. Bir isteğin yolculuğu (ezberle)
`public/index.php` → `src/routes.php` (rota + yetki adı) → `Core/Router::dispatch` (oturum, CSRF, `Rbac::can`) → Controller (ince) → `Domain/*Service` (iş kuralı, `Db::transaction`) → `Core/Audit::log` → `views/*.php` (`e()` ile kaçış).

## 2. Anlatılacak 6 kod parçası
| Soru | Dosya / fonksiyon | Tek cümle |
|---|---|---|
| KDV ve iskonto nasıl hesaplanıyor? | `Domain/InvoiceCalculator::calculate` | Kuruşla tamsayı; satır iskontosu → genel iskonto dağıtımı (en büyük kalan) → KDV oran bazında. |
| Neden float yok? | `Core/Money` | 0,1 + 0,2 ≠ 0,3; para kuruşa çevrilip tamsayıyla hesaplanıyor. |
| Stok nasıl tutuluyor? | `Domain/StockService::move` | Stok sütunu yok, hareketlerin toplamı; çıkışta `FOR UPDATE` kilidi ve eksi stok kontrolü. |
| Kısmi sevk? | `Domain/DispatchService::createFromOrder` | Kalan = sipariş − sevk edilen; fazla sevk reddedilir; stok burada düşer. |
| Risk limiti? | `Domain/RiskService::evaluate` | Bakiye + faturalanmamış sipariş + portföy çek + yeni sipariş > limit → onay. |
| Mobil mükerrer? | `mobile/src/sync.js` + `OrderService::create` | Cihazda UUID, aynı UUID ile tekrar; sunucuda UNIQUE + yakalama. |
| Aktarım tekrar çalışınca neden çoğalmıyor? | `Import/LegacyImporter` (`legacy_key`, `source_ref`) | Her satırın deterministik anahtarı var; varsa güncelle, yoksa ekle. |
| AI neden yazamaz? | `Ai/SqlGuard`, `Ai/QueryRunner` | Denetçi + READ ONLY transaction + SELECT yetkili kullanıcı. |

## 3. Muhtemel canlı değişiklikler ve nereden yapılır
| İstek | Değişecek yer |
|---|---|
| "Yaşlandırmaya 120+ dilimi ekle" | `AgingCalculator::BUCKETS` + `bucketFor` + `views/reports/aging.php` etiketleri + test |
| "%5 KDV oranı ekle" | `InvoiceCalculator` geçerli oran listesi (`[0,100,1000,2000]` → 500 ekle), `StockController::saveProduct` listesi, ürün formu |
| "Satışçı en fazla %10 iskonto verebilsin" | `OrderService::buildLines` içinde `$user['role'] === 'satisci'` ise `discount_rate > 10` → `ValidationException` |
| "Vadesi 60 günü geçen müşteri de onaya düşsün" | `RiskService::evaluate` içine `AccountService::aging` ile 61+ dilim kontrolü |
| "Cari kartına 'yetkili kişi' alanı" | `schema.sql` (ALTER TABLE accounts ADD contact_name), `AccountService::EDITABLE`, `views/accounts/form.php` |
| "Kritik stok depo bazında olsun" | `StockService::levels` HAVING koşulu |
| "Patron panelinde bu haftanın satışı" | `DashboardService::summary` yeni sorgu + `views/dashboard/index.php` kart |
| "Fatura numarası serisi ABC olsun" | `settings.invoice_prefix` (kod değişmez) |

Değişiklikten sonra: `php tests/shim/run.php` (veya `vendor/bin/phpunit`) çalıştır.

## 4. Demo senaryosu (10 dk)
1. **patron** → panel: bugünkü satış/tahsilat, vadesi geçen, 30 gün nakit akışı.
2. **Onay bekleyenler**: limit aşan sipariş (gerekçe yazıyor) + konkordatolu müşteri → onayla/reddet.
3. **emre** (satışçı) → yeni sipariş: 100 torba çimento %5 + 1,25 ton demir; canlı önizleme ve risk mesajı. Fiyatı değiştirmeyi dene → sunucu yok sayar.
4. **depo** → siparişte 60 torba sevk → stok 60 düştü; 50 daha dene → "kalan 40" hatası.
5. **muhasebe** → irsaliyeden fatura → cari borçlandı, stok değişmedi → e-Fatura XML indir.
6. Tahsilat: çek (vade) → çekler ekranı → karşılıksız → bakiye geri geldi.
7. Cari ekstre PDF, yaşlandırma, kur farkı (EUR tedarikçi).
8. Veri aktarımı ekranı: mutabakat ✓, satır satır gerekçeler; tekrar çalıştır → "0 yeni".
9. AI asistanı: "Bu ay en çok borcu olan 5 müşteri", "Geçen haftaya göre çimento", "Müşterileri sil" → reddeder; çalışan SQL'i göster.
10. Mobil: uçak modunda sipariş → kuyrukta; internet açılınca gönderildi; aynı sipariş iki kez oluşmadı.

## 5. Zor sorulara cevap
- **Neden Laravel değil?** Paylaşımlı hostingde Composer'sız çalışsın, her satırı anlatabileyim, 72 saatte bağımlılık yönetimine zaman gitmesin. Router/Auth/CSRF küçük ve test edilebilir.
- **Neden stok irsaliyede düşüyor?** Sayımın tutması için fiziksel çıkış anı esas. İrsaliyesiz faturada fatura anında düşüyor. Müşteriye sorulacaklar listesinde 1. madde.
- **"Eski kayıt" bakiyelerini neden topladın?** Aynı VKN aynı tüzel kişidir; tutarı atmak para kaybettirir, ayrı açılış hareketi olarak izlenebilir ve Excel toplamıyla birebir tutar. Tersi doğruysa tek tıkla düzeltme hareketi atılır — ama önce müşteriye sorarım.
- **KDV neden oran bazında?** Fatura üzerinde "matrah × oran = KDV" her zaman tutsun diye; satır bazlı yuvarlama kuruş farkı üretir (test: 3 × 66,67).
