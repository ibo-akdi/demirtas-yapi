# Veri Aktarım Raporu

- Kaynak dosya: `demirtas_eski_kayitlar.xlsx` (SHA-256 `3b98024832c7d2e1…`)
- Çalıştırma: #1, 2026-12-08 15:05:19
- Açılış tarihi: 31.12.2025 (Excel notu: "Bakiyeler 31.12.2025 itibarıyladır")

## Özet

| | Okunan satır | Yeni eklenen | Güncellenen | Birleştirilen | Aktarılamayan |
|---|---:|---:|---:|---:|---:|
| Cariler | 312 | 295 | 0 | 17 | 0 |
| Ürünler | 498 | 498 | 0 | – | 0 |

> Satır olarak aktarılamayan kayıt: **0**. Değeri aktarılamayan alan: **3** (kayıt aktarıldı, ilgili alan boş/0 bırakıldı — aşağıda "Aktarılamadı" olarak listelenir).
> Birleştirilen: aynı VKN'li mükerrer kayıtlar ana karta bağlandı; bakiyeleri ayrı açılış hareketi olarak korundu.
> İkinci çalıştırmada "Yeni eklenen" 0 olur, kayıtlar güncellenir (tekrar çalıştırılabilir aktarım).

## Bakiye mutabakatı (Excel toplamı = sistem toplamı)

| Döviz | Excel borç | Sistem borç | Excel alacak | Sistem alacak | Sonuç |
|---|---:|---:|---:|---:|---|
| TRY | 24.975.064,68 | 24.975.064,68 | 3.485.395,79 | 3.485.395,79 | ✅ tutuyor |
| EUR | 0,00 | 0,00 | 10.663,45 | 10.663,45 | ✅ tutuyor |

Okunamayan bakiyeler ("?") 0 alındığı için Excel toplamına da 0 olarak girer; aşağıda "Aktarılamadı" olarak listelenir.

## Sorun dağılımı

| Sayfa | Aktarılamadı | Düzeltilerek aktarıldı | Aktarıldı, kontrol gerekli |
|---|---:|---:|---:|
| Cariler | 3 | 491 | 101 |
| Ürünler | 0 | 630 | 100 |

## Uygulanan kurallar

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

## Cariler — satır satır

| Satır | Kod | Durum | Alan | Eski | Yeni | Gerekçe |
|---:|---|---|---|---|---|---|
| 2 | 120.01.068 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 3 | 320.01.029 | Aktarıldı, kontrol gerekli | E-posta | muhasebe@@yapi.com |  | Geçersiz e-posta 'muhasebe@@yapi.com' aktarılmadı |
| 4 | 120.01.137 | Düzeltilerek aktarıldı | VKN / TCKN | 371606023 | 0371606023 | VKN '371606023' => '0371606023' (Excel baştaki sıfırı silmiş; algoritma doğrulandı) |
| 4 | 120.01.137 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 4 | 120.01.137 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 5 | 120.01.111 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 17/10/25 | 2025-10-17 | İki haneli yıl '17/10/25' => 2025 |
| 5 | 120.01.111 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 6 | 320.01.009 | Aktarıldı, kontrol gerekli | VKN / TCKN | 3089677287 | 3089677287 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 6 | 320.01.009 | Düzeltilerek aktarıldı | İl | KAYSERI | Kayseri | İl adı standartlaştırıldı. |
| 7 | 320.01.031 | Düzeltilerek aktarıldı | Ünvan | Duman Taahhüt A.Ş.   | Duman Taahhüt A.Ş. | Fazla boşluklar temizlendi. |
| 7 | 320.01.031 | Düzeltilerek aktarıldı | VKN / TCKN | 803304836 | 0803304836 | VKN '803304836' => '0803304836' (Excel baştaki sıfırı silmiş; algoritma doğrulandı) |
| 7 | 320.01.031 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 8 | 120.01.270 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 8 | 120.01.270 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 9 | 120.01.099 | Aktarıldı, kontrol gerekli | VKN / TCKN | 98456657262 | 98456657262 | TCKN kontrol hanesi tutmuyor — doğrulanmalı |
| 9 | 120.01.099 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 10 | 120.01.091 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 11 | 120.01.223 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 11 | 120.01.223 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 12 | 120.01.067 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 12 | 120.01.067 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 13 | 320.01.003 | Aktarıldı, kontrol gerekli | Döviz | € | EUR | EUR cari. Brifte "bir tedarikçiyle Euro çalışıyoruz" denmiş ama Excel'de 3 EUR cari var — müşteriye teyit sorulmalı. TL karşılığı TCMB 31.12.2025 döviz alış kuru (50,2859) ile hesaplandı. |
| 13 | 320.01.003 | Düzeltilerek aktarıldı | İl | MALATYA | Malatya | İl adı standartlaştırıldı. |
| 14 | 120.01.219 | Düzeltilerek aktarıldı | İl | erzincan | Erzincan | İl adı standartlaştırıldı. |
| 15 | 120.01.035 | Aktarıldı, kontrol gerekli | VKN / TCKN | 570098620 | 0570098620 | VKN '570098620' 10 haneye tamamlandı ama kontrol hanesi tutmuyor — doğrulanmalı |
| 15 | 120.01.035 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 15 | 120.01.035 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 16 | 120.01.241 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 17 | 320.01.019 | Düzeltilerek aktarıldı | Ünvan | Özkan Elektrik Tic. Ltd. Şti.   | Özkan Elektrik Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 18 |  | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 18 |  | Düzeltilerek aktarıldı | Cari | Kaya Nalbur (eski kayıt) | Satır 305 (320.01.020) | Aynı VKN (2887035865) => aynı tüzel kişi. Bu kayıt satır 305 altında birleştirildi; açılış bakiyesi (2.601,30 A) ayrı açılış hareketi olarak eklendi. |
| 19 | 120.01.273 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 19 | 120.01.273 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 19 | 120.01.273 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 20 | 120.01.274 | Düzeltilerek aktarıldı | İl | MALATYA | Malatya | İl adı standartlaştırıldı. |
| 20 | 120.01.274 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 20 | 120.01.274 | Düzeltilerek aktarıldı | Not | Konkordato ilan etti, mal verme! | Satış blokeli | Konkordato notu: müşteri satışa kapatıldı (her sipariş patron onayına düşer, uyarı gösterilir). |
| 21 | 120.01.262 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 22 |  | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 22 | 120.01.291 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.291 | Cari kodu boştu; yeni kod verildi. |
| 23 | 120.01.244 | Aktarıldı, kontrol gerekli | VKN / TCKN | 1125532392 | 1125532392 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 23 | 120.01.244 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 23 | 120.01.244 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 23 | 120.01.244 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 24 | 120.01.124 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 24 | 120.01.124 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 25 | 120.01.176 | Aktarıldı, kontrol gerekli | VKN / TCKN | 5034318483 | 5034318483 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 25 | 120.01.176 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 26 | 120.01.173 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 27 | 120.01.247 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 27 | 120.01.247 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 27 | 120.01.247 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 28 | 120.01.087 | Düzeltilerek aktarıldı | Ünvan | Doğan İnşaat Tic. Ltd. Şti.   | Doğan İnşaat Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 28 | 120.01.087 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 29 | 120.01.186 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 30 | 320.01.021 | Düzeltilerek aktarıldı | Ünvan | Coşkun  Mimarlık Ltd. Şti. | Coşkun Mimarlık Ltd. Şti. | Fazla boşluklar temizlendi. |
| 30 | 320.01.021 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 32 | 120.01.283 | Aktarıldı, kontrol gerekli | Son İşlem Tarihi | 31.02.2025 |  | Geçersiz tarih '31.02.2025' (takvimde yok) — boş bırakıldı |
| 32 | 120.01.283 | Düzeltilerek aktarıldı | Ünvan | Murat  Keskin - Keskin Nalbur | Murat Keskin - Keskin Nalbur | Fazla boşluklar temizlendi. |
| 32 | 120.01.283 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 32 | 120.01.283 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 34 | 120.01.236 | Düzeltilerek aktarıldı | Ünvan | Ömer Sevim - Sevim Tesisat   | Ömer Sevim - Sevim Tesisat | Fazla boşluklar temizlendi. |
| 34 | 120.01.236 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 36 | 120.01.113 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 37 | 120.01.183 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 38 | 120.01.112 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 38 | 120.01.112 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 39 | 120.01.069 | Düzeltilerek aktarıldı | Ünvan | Şahin  Mimarlık San. ve Tic. A.Ş. | Şahin Mimarlık San. ve Tic. A.Ş. | Fazla boşluklar temizlendi. |
| 40 | 120.01.207 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 41 | 120.01.128 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 41 | 120.01.128 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 31/10/25 | 2025-10-31 | İki haneli yıl '31/10/25' => 2025 |
| 41 | 120.01.128 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 42 | 120.01.265 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 43 | 120.01.132 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 44 | 120.01.204 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 45 | 120.01.122 | Aktarıldı, kontrol gerekli | Son İşlem Tarihi | geçen yıl |  | Tarih biçimi tanınmadı 'geçen yıl' — boş bırakıldı |
| 47 |  | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 47 |  | Aktarıldı, kontrol gerekli | Ünvan | Uysal İzolasyon Ltd. |  | Satır 27 ile ünvan çok benzer ama VKN eksik olduğu için otomatik birleştirilmedi. Muhasebe kontrol etmeli (olası mükerrer). |
| 47 |  | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 47 |  | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 47 |  | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 47 | 120.01.292 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.292 | Cari kodu boştu; yeni kod verildi. |
| 48 | 120.09.721 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 48 | 120.09.721 | Aktarıldı, kontrol gerekli | B/A |  | B | B/A boş/belirsiz; müşteri olduğu için Borç kabul edildi — teyit edilmeli. |
| 48 | 120.09.721 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 49 | 320.01.008 | Aktarıldı, kontrol gerekli | VKN / TCKN | 7774321537 | 7774321537 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 49 | 320.01.008 | Düzeltilerek aktarıldı | İl | erzincan | Erzincan | İl adı standartlaştırıldı. |
| 50 |  | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 50 |  | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 50 |  | Düzeltilerek aktarıldı | Cari | Ünal Mimarlık (eski kayıt) | Satır 53 (120.01.215) | Aynı VKN (7227926943) => aynı tüzel kişi. Bu kayıt satır 53 altında birleştirildi; açılış bakiyesi (1.663,54 B) ayrı açılış hareketi olarak eklendi. |
| 51 | 120.01.043 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 51 | 120.01.043 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 52 | 120.01.107 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 10/10/25 | 2025-10-10 | İki haneli yıl '10/10/25' => 2025 |
| 53 | 120.01.215 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 53 | 120.01.215 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 54 |  | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 54 |  | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 54 |  | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 54 |  | Düzeltilerek aktarıldı | Cari | Kılıç Tesisat (eski kayıt) | Satır 186 (120.01.260) | Aynı VKN (4233791838) => aynı tüzel kişi. Bu kayıt satır 186 altında birleştirildi; açılış bakiyesi (18.924,86 B) ayrı açılış hareketi olarak eklendi. |
| 55 | 320.01.028 | Düzeltilerek aktarıldı | VKN / TCKN | 45614943 | 0045614943 | VKN '45614943' => '0045614943' (Excel baştaki sıfırı silmiş; algoritma doğrulandı) |
| 55 | 320.01.028 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 56 |  | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 56 | 120.01.293 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.293 | Cari kodu boştu; yeni kod verildi. |
| 57 | 120.01.162 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 58 | 120.01.086 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 58 | 120.01.086 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 59 | 120.01.082 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 59 | 120.01.082 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 60 | 320.01.006 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 62 | 120.01.261 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 63 | 120.01.163 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 63 | 120.01.163 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 64 | 320.01.035 | Düzeltilerek aktarıldı | Cari Kodu |  | 320.01.035 | Cari kodu boştu; yeni kod verildi. |
| 67 | 120.01.217 | Aktarıldı, kontrol gerekli | E-posta | muhasebe@@yapi.com |  | Geçersiz e-posta 'muhasebe@@yapi.com' aktarılmadı |
| 67 | 120.01.217 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 68 | 120.01.074 | Aktarıldı, kontrol gerekli | Satışçı | Hakan Bey (ayrıldı) |  | Satışçı 'Hakan Bey (ayrıldı)' firmadan ayrılmış => atanmadı, yeniden atanmalı |
| 68 | 120.01.074 | Düzeltilerek aktarıldı | Ünvan | Gündoğdu  Nalbur A.Ş. | Gündoğdu Nalbur A.Ş. | Fazla boşluklar temizlendi. |
| 68 | 120.01.074 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 69 | 120.01.114 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 10/13/2025 | 2025-10-13 | ABD biçimli tarih (ay/gün) '10/13/2025' => gün/ay olarak düzeltildi |
| 70 | 120.01.239 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 70 | 120.01.239 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 71 | 120.01.084 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 72 | 120.01.165 | Düzeltilerek aktarıldı | Ünvan | Uysal İzolasyon San. ve Tic. A.Ş.   | Uysal İzolasyon San. ve Tic. A.Ş. | Fazla boşluklar temizlendi. |
| 72 | 120.01.165 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 73 | 120.01.251 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 18/11/25 | 2025-11-18 | İki haneli yıl '18/11/25' => 2025 |
| 74 | 120.01.155 | Aktarıldı, kontrol gerekli | Ünvan | Kaplan Hırdavat Tic. Ltd. Şti. |  | Satır 48 ile ünvan çok benzer ama VKN eksik olduğu için otomatik birleştirilmedi. Muhasebe kontrol etmeli (olası mükerrer). |
| 74 | 120.01.155 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 75 | 120.01.166 | Aktarıldı, kontrol gerekli | Açılış Bakiyesi | 4.500 (ödeme sözü var) | 4500 | Belirsiz sayı '4.500 (ödeme sözü var)' => Türkçe binlik ayraç kabul edildi (4500); teyit edilmeli |
| 75 | 120.01.166 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 75 | 120.01.166 | Düzeltilerek aktarıldı | Açılış Bakiyesi | 4.500 (ödeme sözü var) | 4500 | Bakiye hücresindeki açıklama ('ödeme sözü var') notlara taşındı. |
| 76 | 120.01.189 | Düzeltilerek aktarıldı | Ünvan | Akbulut Gayrimenkul San. ve Tic. A.Ş.   | Akbulut Gayrimenkul San. ve Tic. A.Ş. | Fazla boşluklar temizlendi. |
| 76 | 120.01.189 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 77 | 120.09.799 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 77 | 120.09.799 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 77 | 120.09.799 | Düzeltilerek aktarıldı | Cari | Karakaya İzolasyon | Satır 125 (120.01.045) | Aynı VKN (2426302519) => aynı tüzel kişi. Bu kayıt satır 125 altında birleştirildi; açılış bakiyesi (21.537,96 B) ayrı açılış hareketi olarak eklendi. |
| 78 | 120.01.203 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 78 | 120.01.203 | Düzeltilerek aktarıldı | Ünvan | Doğan  İzolasyon Ltd. Şti. | Doğan İzolasyon Ltd. Şti. | Fazla boşluklar temizlendi. |
| 78 | 120.01.203 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 78 | 120.01.203 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 79 | 320.01.025 | Düzeltilerek aktarıldı | Ünvan | Recep  Yıldız - Yıldız Nalbur | Recep Yıldız - Yıldız Nalbur | Fazla boşluklar temizlendi. |
| 81 | 120.01.044 | Aktarıldı, kontrol gerekli | Açılış Bakiyesi | 123.100 | 123100 | Belirsiz sayı '123.100' => Türkçe binlik ayraç kabul edildi (123100); teyit edilmeli |
| 81 | 120.01.044 | Düzeltilerek aktarıldı | Ünvan | Kemal Ünal - Ünal İnşaat   | Kemal Ünal - Ünal İnşaat | Fazla boşluklar temizlendi. |
| 81 | 120.01.044 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 82 | 320.01.011 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 83 | 120.01.280 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 83 | 120.01.280 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 28/11/25 | 2025-11-28 | İki haneli yıl '28/11/25' => 2025 |
| 83 | 120.01.280 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 84 | 120.01.089 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 85 | 120.01.040 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 85 | 120.01.040 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 86 | 120.01.172 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 86 | 120.01.172 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 87 | 120.01.227 | Düzeltilerek aktarıldı | Ünvan | Erkan Gündoğdu - Gündoğdu İnşaat   | Erkan Gündoğdu - Gündoğdu İnşaat | Fazla boşluklar temizlendi. |
| 87 | 120.01.227 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 12/13/2025 | 2025-12-13 | ABD biçimli tarih (ay/gün) '12/13/2025' => gün/ay olarak düzeltildi |
| 87 | 120.01.227 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 88 | 120.01.145 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 89 | 120.01.178 | Aktarılamadı | Açılış Bakiyesi | ? | 0 | Bakiye okunamadı ('?'). Cari aktarıldı ama açılış bakiyesi 0 alındı — muhasebe gerçek bakiyeyi girmeli. |
| 89 | 120.01.178 | Düzeltilerek aktarıldı | İl | TOKAT | Tokat | İl adı standartlaştırıldı. |
| 89 | 120.01.178 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 90 | 120.01.213 | Aktarıldı, kontrol gerekli | VKN / TCKN | 345464695 | 0345464695 | VKN '345464695' 10 haneye tamamlandı ama kontrol hanesi tutmuyor — doğrulanmalı |
| 90 | 120.01.213 | Düzeltilerek aktarıldı | İl | YOZGAT | Yozgat | İl adı standartlaştırıldı. |
| 91 | 120.01.230 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 92 | 120.01.154 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 93 | 120.01.037 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 93 | 120.01.037 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 95 | 320.01.034 | Düzeltilerek aktarıldı | Ünvan | Şimşek Taahhüt San. Tic. Ltd. Şti.   | Şimşek Taahhüt San. Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 95 | 320.01.034 | Düzeltilerek aktarıldı | İl | KAYSERI | Kayseri | İl adı standartlaştırıldı. |
| 97 | 320.01.024 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 98 |  | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 98 |  | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 98 |  | Düzeltilerek aktarıldı | Cari | DEMIR MIMARLIK LTD STI | Satır 203 (120.01.058) | Aynı VKN (7359913565) => aynı tüzel kişi. Bu kayıt satır 203 altında birleştirildi; açılış bakiyesi (18.476,86 B) ayrı açılış hareketi olarak eklendi. |
| 99 | 120.01.267 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 12/13/2025 | 2025-12-13 | ABD biçimli tarih (ay/gün) '12/13/2025' => gün/ay olarak düzeltildi |
| 100 | 120.01.287 | Düzeltilerek aktarıldı | Ünvan | Yusuf  Aydın - Aydın Nalbur | Yusuf Aydın - Aydın Nalbur | Fazla boşluklar temizlendi. |
| 100 | 120.01.287 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 101 | 120.01.131 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 101 | 120.01.131 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 102 | 120.01.118 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 102 | 120.01.118 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 103 | 120.01.276 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 103 | 120.01.276 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 106 | 320.01.015 | Aktarıldı, kontrol gerekli | VKN / TCKN | 45255592656 | 45255592656 | TCKN kontrol hanesi tutmuyor — doğrulanmalı |
| 106 | 320.01.015 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 13/12/25 | 2025-12-13 | İki haneli yıl '13/12/25' => 2025 |
| 107 | 120.01.253 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 108 | 120.01.168 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 109 | 120.01.174 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 110 | 120.01.169 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 110 | 120.01.169 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 111 | 320.01.003 | Düzeltilerek aktarıldı | Cari Kodu | 320.01.003 | (yeni kod) | Aynı kod satır 13'deki farklı bir firmada da kullanılmış (farklı VKN/ünvan). Bu kayda yeni kod verildi. |
| 111 | 320.01.036 | Düzeltilerek aktarıldı | Cari Kodu |  | 320.01.036 | Cari kodu boştu; yeni kod verildi. |
| 112 | 120.01.288 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 113 | 120.01.081 | Aktarıldı, kontrol gerekli | Açılış Bakiyesi | 12,500,00 | 12500 | Belirsiz sayı biçimi '12,500,00' => son virgül ondalık ayracı kabul edildi |
| 113 | 120.01.081 | Aktarıldı, kontrol gerekli | B/A | - | B | B/A boş/belirsiz; müşteri olduğu için Borç kabul edildi — teyit edilmeli. |
| 113 | 120.01.081 | Düzeltilerek aktarıldı | Ünvan | Özdemir  Seramik San. ve Tic. A.Ş. | Özdemir Seramik San. ve Tic. A.Ş. | Fazla boşluklar temizlendi. |
| 113 | 120.01.081 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 114 | 120.01.073 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 114 | 120.01.073 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 115 | 120.01.041 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 115 | 120.01.041 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 116 | 120.01.290 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 116 | 120.01.290 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 117 | 120.01.257 | Aktarılamadı | Açılış Bakiyesi | yaklaşık 15 bin | 0 | Bakiye okunamadı ('yaklaşık 15 bin'). Cari aktarıldı ama açılış bakiyesi 0 alındı — muhasebe gerçek bakiyeyi girmeli. |
| 117 | 120.01.257 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 117 | 120.01.257 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 119 | 120.01.179 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 119 | 120.01.179 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 6/12/25 | 2025-12-06 | İki haneli yıl '6/12/25' => 2025 |
| 119 | 120.01.179 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 120 | 120.01.071 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 122 | 120.01.135 | Aktarıldı, kontrol gerekli | E-posta | info.kaya.com |  | Geçersiz e-posta 'info.kaya.com' aktarılmadı |
| 122 | 120.01.135 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 122 | 120.01.135 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 123 |  | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 123 |  | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 123 | 120.01.294 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.294 | Cari kodu boştu; yeni kod verildi. |
| 124 |  | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 124 |  | Düzeltilerek aktarıldı | Cari | Erdoğan Elektrik (eski kayıt) | Satır 230 (320.01.022) | Aynı VKN (7178770639) => aynı tüzel kişi. Bu kayıt satır 230 altında birleştirildi; açılış bakiyesi (21.413,07 A) ayrı açılış hareketi olarak eklendi. |
| 125 | 120.01.045 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 125 | 120.01.045 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 8/12/24 | 2024-12-08 | İki haneli yıl '8/12/24' => 2024 |
| 125 | 120.01.045 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 126 | 120.01.200 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 127 | 120.01.247 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 127 | 120.01.247 | Düzeltilerek aktarıldı | Cari Kodu | 120.01.247 | (yeni kod) | Aynı kod satır 27'deki farklı bir firmada da kullanılmış (farklı VKN/ünvan). Bu kayda yeni kod verildi. |
| 127 | 120.01.295 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.295 | Cari kodu boştu; yeni kod verildi. |
| 128 | 120.01.057 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 130 | 120.01.061 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 130 | 120.01.061 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 131 | 120.01.190 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 131 | 120.01.190 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 132 | 120.01.238 | Aktarıldı, kontrol gerekli | VKN / TCKN | 4071683522 | 4071683522 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 133 | 120.01.232 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 31/5/25 | 2025-05-31 | İki haneli yıl '31/5/25' => 2025 |
| 134 | 120.01.130 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 134 | 120.01.130 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 135 | 120.01.147 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 135 | 120.01.147 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 135 | 120.01.147 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 136 | 120.01.046 | Aktarıldı, kontrol gerekli | Telefon | 05554433 |  | Eksik/hatalı telefon '05554433' aktarılmadı (notlara yazıldı) |
| 136 | 120.01.046 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 137 | 120.01.138 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 137 | 120.01.138 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 137 | 120.01.138 | Düzeltilerek aktarıldı | Not | Peşin çalış | Risk limiti 0, vade 0 | "Peşin çalış" notu: risk limiti 0 ve vade 0 gün yapıldı (açık hesap satış patron onayına düşer). |
| 138 | 120.01.167 | Düzeltilerek aktarıldı | İl | tokat | Tokat | İl adı standartlaştırıldı. |
| 139 | 120.01.188 | Aktarıldı, kontrol gerekli | VKN / TCKN | 806393716 | 0806393716 | VKN '806393716' 10 haneye tamamlandı ama kontrol hanesi tutmuyor — doğrulanmalı |
| 139 | 120.01.188 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 140 | 120.01.277 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 140 | 120.01.277 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 141 | 120.01.151 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 141 | 120.01.151 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 141 | 120.01.151 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 142 | 120.01.164 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 143 | 120.01.187 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 143 | 120.01.187 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 143 | 120.01.187 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 144 | 120.01.096 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 145 | 320.01.023 | Aktarıldı, kontrol gerekli | Telefon | 0532 41 |  | Eksik/hatalı telefon '0532 41' aktarılmadı (notlara yazıldı) |
| 145 | 320.01.023 | Aktarıldı, kontrol gerekli | Döviz | EUR | EUR | EUR cari. Brifte "bir tedarikçiyle Euro çalışıyoruz" denmiş ama Excel'de 3 EUR cari var — müşteriye teyit sorulmalı. TL karşılığı TCMB 31.12.2025 döviz alış kuru (50,2859) ile hesaplandı. |
| 146 | 120.01.077 | Aktarıldı, kontrol gerekli | Telefon | 53212 |  | Eksik/hatalı telefon '53212' aktarılmadı (notlara yazıldı) |
| 146 | 120.01.077 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 146 | 120.01.077 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 147 | 120.01.225 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 148 | 120.01.136 | Düzeltilerek aktarıldı | Ünvan | Erkan Yıldız - Yıldız Nalbur   | Erkan Yıldız - Yıldız Nalbur | Fazla boşluklar temizlendi. |
| 148 | 120.01.136 | Düzeltilerek aktarıldı | Açılış Bakiyesi | -18.390,45 / B | 18390.45 A | Negatif bakiye: tutar pozitife çevrilip borç/alacak yönü ters çevrildi. |
| 148 | 120.01.136 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 149 |  | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 149 |  | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 149 | 320.01.037 | Düzeltilerek aktarıldı | Cari Kodu |  | 320.01.037 | Cari kodu boştu; yeni kod verildi. |
| 150 | 120.01.105 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 150 | 120.01.105 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 151 | 120.01.090 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 151 | 120.01.090 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 152 | 120.01.083 | Düzeltilerek aktarıldı | İl | ERZINCAN | Erzincan | İl adı standartlaştırıldı. |
| 152 | 120.01.083 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 153 | 120.01.066 | Aktarıldı, kontrol gerekli | Telefon | 05554433 |  | Eksik/hatalı telefon '05554433' aktarılmadı (notlara yazıldı) |
| 153 | 120.01.066 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 153 | 120.01.066 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 153 | 120.01.066 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 154 | 120.01.221 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 154 | 120.01.221 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 155 | 120.01.266 | Aktarıldı, kontrol gerekli | VKN / TCKN | 48434727271 | 48434727271 | TCKN kontrol hanesi tutmuyor — doğrulanmalı |
| 155 | 120.01.266 | Düzeltilerek aktarıldı | Ünvan | Ramazan Duman - Duman Elektrik   | Ramazan Duman - Duman Elektrik | Fazla boşluklar temizlendi. |
| 156 | 120.01.194 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 156 | 120.01.194 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 157 | 120.01.119 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 158 | 120.01.157 | Aktarıldı, kontrol gerekli | Not | KAPANDI - kullanma | Pasif | Kapalı hesap: pasif olarak aktarıldı. DİKKAT: kapalı denmesine rağmen 31.287,59 bakiye var; bakiye silinmedi, muhasebe kontrol etmeli. |
| 158 | 120.01.157 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 158 | 120.01.157 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 159 | 120.01.123 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 31/10/25 | 2025-10-31 | İki haneli yıl '31/10/25' => 2025 |
| 159 | 120.01.123 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 160 | 120.01.201 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 161 | 120.01.106 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 163 | 120.09.661 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 163 | 120.09.661 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 2/6/25 | 2025-06-02 | İki haneli yıl '2/6/25' => 2025 |
| 163 | 120.09.661 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 163 | 120.09.661 | Düzeltilerek aktarıldı | Cari | Sarı Seramik | Satır 210 (120.01.097) | Aynı VKN (4679421752) => aynı tüzel kişi. Bu kayıt satır 210 altında birleştirildi; açılış bakiyesi (5.931,30 B) ayrı açılış hareketi olarak eklendi. |
| 164 | 120.01.117 | Düzeltilerek aktarıldı | İl | MALATYA | Malatya | İl adı standartlaştırıldı. |
| 164 | 120.01.117 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 14/12/25 | 2025-12-14 | İki haneli yıl '14/12/25' => 2025 |
| 164 | 120.01.117 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 165 |  | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 165 |  | Aktarıldı, kontrol gerekli | B/A | - | B | B/A boş/belirsiz; müşteri olduğu için Borç kabul edildi — teyit edilmeli. |
| 165 |  | Aktarıldı, kontrol gerekli | Ünvan | YILDIZ SERAMIK LTD STI |  | Satır 40 ile ünvan çok benzer ama VKN eksik olduğu için otomatik birleştirilmedi. Muhasebe kontrol etmeli (olası mükerrer). |
| 165 |  | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 165 |  | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 165 |  | Düzeltilerek aktarıldı | Son İşlem Tarihi | 5/9/24 | 2024-09-05 | İki haneli yıl '5/9/24' => 2024 |
| 165 | 120.01.296 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.296 | Cari kodu boştu; yeni kod verildi. |
| 166 | 120.01.116 | Aktarıldı, kontrol gerekli | VKN / TCKN | 9424786424 | 9424786424 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 166 | 120.01.116 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 166 | 120.01.116 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 167 | 120.01.144 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 13/12/25 | 2025-12-13 | İki haneli yıl '13/12/25' => 2025 |
| 167 | 120.01.144 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 168 | 120.01.152 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 169 | 120.01.177 | Düzeltilerek aktarıldı | Ünvan | Aslan  Mimarlık San. Tic. Ltd. Şti. | Aslan Mimarlık San. Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 169 | 120.01.177 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 2/11/25 | 2025-11-02 | İki haneli yıl '2/11/25' => 2025 |
| 169 | 120.01.177 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 170 | 120.01.049 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 170 | 120.01.049 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 171 | 120.01.065 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 171 | 120.01.065 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 171 | 120.01.065 | Düzeltilerek aktarıldı | Not | Konkordato ilan etti, mal verme! | Satış blokeli | Konkordato notu: müşteri satışa kapatıldı (her sipariş patron onayına düşer, uyarı gösterilir). |
| 172 | 120.01.193 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 172 | 120.01.193 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 172 | 120.01.193 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 173 | 120.01.150 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 173 | 120.01.150 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 20/12/25 | 2025-12-20 | İki haneli yıl '20/12/25' => 2025 |
| 173 | 120.01.150 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 174 | 120.01.252 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 174 | 120.01.252 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 12/1/25 | 2025-01-12 | İki haneli yıl '12/1/25' => 2025 |
| 174 | 120.01.252 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 175 | 120.01.272 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 175 | 120.01.272 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 176 | 120.01.143 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 176 | 120.01.143 | Düzeltilerek aktarıldı | Açılış Bakiyesi | -82.000,00 / B | 82000.00 A | Negatif bakiye: tutar pozitife çevrilip borç/alacak yönü ters çevrildi. |
| 177 | 120.01.185 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 177 | 120.01.185 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 178 | 120.01.195 | Düzeltilerek aktarıldı | Ünvan | Karakaya Tesisat San. Tic. Ltd. Şti.   | Karakaya Tesisat San. Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 178 | 120.01.195 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 178 | 120.01.195 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 178 | 120.01.195 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 179 | 120.01.039 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 180 | 120.01.062 | Aktarıldı, kontrol gerekli | VKN / TCKN | 8677312817 | 8677312817 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 180 | 120.01.062 | Düzeltilerek aktarıldı | İl | malatya | Malatya | İl adı standartlaştırıldı. |
| 180 | 120.01.062 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 181 | 120.01.197 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 182 | 120.01.101 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 183 | 120.01.206 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 184 | 120.01.048 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 185 | 120.01.110 | Aktarıldı, kontrol gerekli | VKN / TCKN | 50328942143 | 50328942143 | TCKN kontrol hanesi tutmuyor — doğrulanmalı |
| 185 | 120.01.110 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 185 | 120.01.110 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 24/10/25 | 2025-10-24 | İki haneli yıl '24/10/25' => 2025 |
| 185 | 120.01.110 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 186 | 120.01.260 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 186 | 120.01.260 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 187 | 120.01.109 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 187 | 120.01.109 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 188 | 120.01.248 | Aktarıldı, kontrol gerekli | Son İşlem Tarihi | 31.02.2025 |  | Geçersiz tarih '31.02.2025' (takvimde yok) — boş bırakıldı |
| 188 | 120.01.248 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 189 | 120.01.094 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 189 | 120.01.094 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 190 | 120.01.075 | Düzeltilerek aktarıldı | İl | malatya | Malatya | İl adı standartlaştırıldı. |
| 190 | 120.01.075 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 192 | 120.01.080 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 193 | 120.01.088 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 4/9/25 | 2025-09-04 | İki haneli yıl '4/9/25' => 2025 |
| 193 | 120.01.088 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 194 | 120.01.214 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 195 | 120.01.254 | Aktarıldı, kontrol gerekli | VKN / TCKN | 8775735344 | 8775735344 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 195 | 120.01.254 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 195 | 120.01.254 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 196 | 120.01.072 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 196 | 120.01.072 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 13/5/25 | 2025-05-13 | İki haneli yıl '13/5/25' => 2025 |
| 196 | 120.01.072 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 197 | 120.01.278 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 197 | 120.01.278 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 199 | 120.01.205 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 200 | 320.01.027 | Düzeltilerek aktarıldı | Ünvan | Aydın Mimarlık Tic. Ltd. Şti.   | Aydın Mimarlık Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 200 | 320.01.027 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 201 | 120.09.200 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 201 | 120.09.200 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 202 | 120.01.275 | Aktarıldı, kontrol gerekli | Telefon | 0346 22 |  | Eksik/hatalı telefon '0346 22' aktarılmadı (notlara yazıldı) |
| 202 | 120.01.275 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 203 | 120.01.058 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 203 | 120.01.058 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 204 | 120.01.148 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 205 | 120.01.059 | Düzeltilerek aktarıldı | Ünvan | Halil Bozkurt - Bozkurt İnşaat   | Halil Bozkurt - Bozkurt İnşaat | Fazla boşluklar temizlendi. |
| 205 | 120.01.059 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 206 | 120.01.050 | Düzeltilerek aktarıldı | Ünvan | Doğan Seramik A.Ş.   | Doğan Seramik A.Ş. | Fazla boşluklar temizlendi. |
| 206 | 120.01.050 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 207 |  | Düzeltilerek aktarıldı | Cari | KARA YAPI MALZEMELERI | Satır 273 (320.01.017) | Aynı VKN (7740740459) => aynı tüzel kişi. Bu kayıt satır 273 altında birleştirildi; açılış bakiyesi (18.313,60 A) ayrı açılış hareketi olarak eklendi. |
| 208 | 120.01.289 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 209 | 120.01.076 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 209 | 120.01.076 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 210 | 120.01.097 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 210 | 120.01.097 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 31/10/25 | 2025-10-31 | İki haneli yıl '31/10/25' => 2025 |
| 210 | 120.01.097 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 211 | 120.01.047 | Aktarıldı, kontrol gerekli | Ünvan | Kaplan Hırdavat San. ve Tic. A.Ş. |  | Satır 48 ile ünvan çok benzer ama VKN eksik olduğu için otomatik birleştirilmedi. Muhasebe kontrol etmeli (olası mükerrer). |
| 211 | 120.01.047 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 211 | 120.01.047 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 212 | 120.01.249 | Aktarıldı, kontrol gerekli | VKN / TCKN | 7257930511 | 7257930511 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 212 | 120.01.249 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 212 | 120.01.249 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 213 | 120.01.202 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 213 | 120.01.202 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 213 | 120.01.202 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 1/3/25 | 2025-03-01 | İki haneli yıl '1/3/25' => 2025 |
| 213 | 120.01.202 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 214 | 120.01.121 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 214 | 120.01.121 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 215 | 120.01.220 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 215 | 120.01.220 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 216 | 320.01.002 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 216 | 320.01.002 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 16/11/25 | 2025-11-16 | İki haneli yıl '16/11/25' => 2025 |
| 217 | 120.01.233 | Düzeltilerek aktarıldı | Ünvan | Yusuf Bulut - Bulut Nalbur   | Yusuf Bulut - Bulut Nalbur | Fazla boşluklar temizlendi. |
| 217 | 120.01.233 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 217 | 120.01.233 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 217 | 120.01.233 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 22/12/25 | 2025-12-22 | İki haneli yıl '22/12/25' => 2025 |
| 217 | 120.01.233 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 218 | 120.01.180 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 218 | 120.01.180 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 219 | 120.01.038 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 219 | 120.01.038 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 12/11/25 | 2025-11-12 | İki haneli yıl '12/11/25' => 2025 |
| 219 | 120.01.038 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 220 | 120.01.228 | Aktarıldı, kontrol gerekli | VKN / TCKN | 2045910346 | 2045910346 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 220 | 120.01.228 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 220 | 120.01.228 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 220 | 120.01.228 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 221 | 120.01.134 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 222 |  | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 222 |  | Düzeltilerek aktarıldı | Cari | DOGAN YAPI MARKET LTD STI | Satır 121 (120.01.100) | Aynı VKN (6769870447) => aynı tüzel kişi. Bu kayıt satır 121 altında birleştirildi; açılış bakiyesi (14.259,33 B) ayrı açılış hareketi olarak eklendi. |
| 224 |  | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 224 |  | Düzeltilerek aktarıldı | Cari | Koç Seramik Ltd. | Satır 26 (120.01.173) | Aynı VKN (8223853172) => aynı tüzel kişi. Bu kayıt satır 26 altında birleştirildi; açılış bakiyesi (27.724,17 B) ayrı açılış hareketi olarak eklendi. |
| 225 | 120.01.184 | Aktarıldı, kontrol gerekli | VKN / TCKN | 9755721172 | 9755721172 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 225 | 120.01.184 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 225 | 120.01.184 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 226 | 120.01.036 | Aktarıldı, kontrol gerekli | Not | kapalı hesap | Pasif | Kapalı hesap: pasif olarak aktarıldı. DİKKAT: kapalı denmesine rağmen 233.054,81 bakiye var; bakiye silinmedi, muhasebe kontrol etmeli. |
| 226 | 120.01.036 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 226 | 120.01.036 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 227 | 120.01.170 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 227 | 120.01.170 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 228 | 320.01.012 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 229 |  | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 229 |  | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 229 |  | Düzeltilerek aktarıldı | Cari | Bozkurt Yapı Ltd. | Satır 110 (120.01.169) | Aynı VKN (6462515480) => aynı tüzel kişi. Bu kayıt satır 110 altında birleştirildi; açılış bakiyesi (1.006,57 B) ayrı açılış hareketi olarak eklendi. |
| 230 | 320.01.022 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 231 | 120.01.051 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 231 | 120.01.051 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 231 | 120.01.051 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 12/18/2025 | 2025-12-18 | ABD biçimli tarih (ay/gün) '12/18/2025' => gün/ay olarak düzeltildi |
| 231 | 120.01.051 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 232 | 120.01.064 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 233 | 120.01.156 | Aktarıldı, kontrol gerekli | Ünvan | Erdoğan Hırdavat Tic. Ltd. Şti. |  | Satır 201 ile ünvan çok benzer ama VKN eksik olduğu için otomatik birleştirilmedi. Muhasebe kontrol etmeli (olası mükerrer). |
| 233 | 120.01.156 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 234 | 120.01.108 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 234 | 120.01.108 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 235 | 120.01.216 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 235 | 120.01.216 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 235 | 120.01.216 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 236 | 120.01.055 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 237 | 120.01.079 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 238 | 120.01.085 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 238 | 120.01.085 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 239 | 120.01.139 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 239 | 120.01.139 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 240 | 120.01.160 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 240 | 120.01.160 | Düzeltilerek aktarıldı | Satışçı | Ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 241 | 120.01.192 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 242 | 120.01.234 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 244 | 120.01.153 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 245 | 120.01.171 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 245 | 120.01.171 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 245 | 120.01.171 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 29/12/25 | 2025-12-29 | İki haneli yıl '29/12/25' => 2025 |
| 245 | 120.01.171 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 246 | 320.01.014 | Aktarıldı, kontrol gerekli | Ünvan | Çelik Tesisat Tic. Ltd. Şti. |  | Satır 149 ile ünvan çok benzer ama VKN eksik olduğu için otomatik birleştirilmedi. Muhasebe kontrol etmeli (olası mükerrer). |
| 247 | 120.01.226 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 247 | 120.01.226 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 247 | 120.01.226 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 14/11/25 | 2025-11-14 | İki haneli yıl '14/11/25' => 2025 |
| 247 | 120.01.226 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 248 | 120.01.146 | Aktarıldı, kontrol gerekli | VKN / TCKN |  |  | VKN/TCKN boş — e-Fatura kesilemez, tamamlanmalı. |
| 248 | 120.01.146 | Aktarıldı, kontrol gerekli | Açılış Bakiyesi | 197.700 | 197700 | Belirsiz sayı '197.700' => Türkçe binlik ayraç kabul edildi (197700); teyit edilmeli |
| 248 | 120.01.146 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 248 | 120.01.146 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 249 | 120.01.198 | Düzeltilerek aktarıldı | İl | erzincan | Erzincan | İl adı standartlaştırıldı. |
| 249 | 120.01.198 | Düzeltilerek aktarıldı | Satışçı | ahmet | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 250 | 120.01.282 | Aktarıldı, kontrol gerekli | VKN / TCKN | 1301368179 | 1301368179 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 250 | 120.01.282 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 250 | 120.01.282 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 251 | 120.01.104 | Aktarıldı, kontrol gerekli | E-posta | muhasebe@@yapi.com |  | Geçersiz e-posta 'muhasebe@@yapi.com' aktarılmadı |
| 251 | 120.01.104 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 253 |  | Düzeltilerek aktarıldı | İl | MALATYA | Malatya | İl adı standartlaştırıldı. |
| 253 |  | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 253 |  | Düzeltilerek aktarıldı | Cari | Bayram Tesisat Ltd. | Satır 164 (120.01.117) | Aynı VKN (6591865184) => aynı tüzel kişi. Bu kayıt satır 164 altında birleştirildi; açılış bakiyesi (25.351,09 B) ayrı açılış hareketi olarak eklendi. |
| 254 | 120.01.095 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 254 | 120.01.095 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 255 | 120.01.258 | Düzeltilerek aktarıldı | Ünvan | Ergün  Yapı Market A.Ş. | Ergün Yapı Market A.Ş. | Fazla boşluklar temizlendi. |
| 255 | 120.01.258 | Düzeltilerek aktarıldı | VKN / TCKN | 702075027 | 0702075027 | VKN '702075027' => '0702075027' (Excel baştaki sıfırı silmiş; algoritma doğrulandı) |
| 256 | 120.01.102 | Aktarıldı, kontrol gerekli | Telefon | 0346 22 |  | Eksik/hatalı telefon '0346 22' aktarılmadı (notlara yazıldı) |
| 256 | 120.01.102 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 256 | 120.01.102 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 257 | 120.01.279 | Düzeltilerek aktarıldı | Ünvan | Akbulut  Seramik Ltd. Şti. | Akbulut Seramik Ltd. Şti. | Fazla boşluklar temizlendi. |
| 257 | 120.01.279 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 258 |  | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 258 | 120.01.297 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.297 | Cari kodu boştu; yeni kod verildi. |
| 259 |  | Aktarıldı, kontrol gerekli | B/A | - | B | B/A boş/belirsiz; müşteri olduğu için Borç kabul edildi — teyit edilmeli. |
| 259 |  | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 259 |  | Düzeltilerek aktarıldı | Son İşlem Tarihi | 12/1/24 | 2024-01-12 | İki haneli yıl '12/1/24' => 2024 |
| 259 |  | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 259 |  | Düzeltilerek aktarıldı | Cari | AKBULUT TAAHHÜT | Satır 147 (120.01.225) | Aynı VKN (3337105460) => aynı tüzel kişi. Bu kayıt satır 147 altında birleştirildi; açılış bakiyesi (11.913,43 B) ayrı açılış hareketi olarak eklendi. |
| 260 | 120.01.120 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 261 | 120.01.098 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 261 | 120.01.098 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 26/12/25 | 2025-12-26 | İki haneli yıl '26/12/25' => 2025 |
| 262 | 120.01.093 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 262 | 120.01.093 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 263 |  | Düzeltilerek aktarıldı | Cari | BASARAN TAAHHÜT LTD STI | Satır 65 (120.01.196) | Aynı VKN (1304021325) => aynı tüzel kişi. Bu kayıt satır 65 altında birleştirildi; açılış bakiyesi (16.612,19 B) ayrı açılış hareketi olarak eklendi. |
| 264 | 120.01.159 | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 265 | 120.01.259 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 266 | 120.01.237 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 267 | 120.01.235 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 267 | 120.01.235 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 268 | 120.01.255 | Aktarıldı, kontrol gerekli | Açılış Bakiyesi | 1.250.50 | 1250.5 | Belirsiz sayı biçimi '1.250.50' => son nokta ondalık ayracı kabul edildi |
| 268 | 120.01.255 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 268 | 120.01.255 | Düzeltilerek aktarıldı | Satışçı | Mehmet K. | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 272 |  | Aktarıldı, kontrol gerekli | B/A | - | B | B/A boş/belirsiz; müşteri olduğu için Borç kabul edildi — teyit edilmeli. |
| 272 |  | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 272 |  | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 272 |  | Düzeltilerek aktarıldı | Cari | ATEŞ MIMARLIK | Satır 168 (120.01.152) | Aynı VKN (2042051231) => aynı tüzel kişi. Bu kayıt satır 168 altında birleştirildi; açılış bakiyesi (5.913,48 B) ayrı açılış hareketi olarak eklendi. |
| 273 | 320.01.017 | Düzeltilerek aktarıldı | Ünvan | Kara Yapı Malzemeleri San. Tic. Ltd. Şti.   | Kara Yapı Malzemeleri San. Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 274 | 120.01.269 | Aktarıldı, kontrol gerekli | Telefon | 0346 22 |  | Eksik/hatalı telefon '0346 22' aktarılmadı (notlara yazıldı) |
| 274 | 120.01.269 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 274 | 120.01.269 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 275 | 120.09.666 | Aktarıldı, kontrol gerekli | Tipi | tedarikci | supplier | Kod öneki (120.09.666) 120 = alıcılar ama tip "tedarikci". Tip sütunu esas alındı. |
| 275 | 120.09.666 | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 275 | 120.09.666 | Düzeltilerek aktarıldı | Cari | ASLAN HIRDAVAT LTD STI | Satır 129 (320.01.004) | Aynı VKN (1786488689) => aynı tüzel kişi. Bu kayıt satır 129 altında birleştirildi; açılış bakiyesi (10.136,26 A) ayrı açılış hareketi olarak eklendi. |
| 276 | 120.01.256 | Aktarıldı, kontrol gerekli | Satışçı | Hakan Bey (ayrıldı) |  | Satışçı 'Hakan Bey (ayrıldı)' firmadan ayrılmış => atanmadı, yeniden atanmalı |
| 277 | 120.01.161 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 278 | 120.01.218 | Düzeltilerek aktarıldı | Ünvan | Demir Yapı Market Tic. Ltd. Şti.   | Demir Yapı Market Tic. Ltd. Şti. | Fazla boşluklar temizlendi. |
| 278 | 120.01.218 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 279 | 120.01.127 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 280 |  | Düzeltilerek aktarıldı | Ünvan | Tekin  Gayrimenkul A.Ş. | Tekin Gayrimenkul A.Ş. | Fazla boşluklar temizlendi. |
| 280 |  | Düzeltilerek aktarıldı | İl | tokat | Tokat | İl adı standartlaştırıldı. |
| 280 |  | Düzeltilerek aktarıldı | Satışçı | AHMET YILMAZ | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 280 | 120.01.298 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.298 | Cari kodu boştu; yeni kod verildi. |
| 281 | 120.01.042 | Düzeltilerek aktarıldı | İl | ERZINCAN | Erzincan | İl adı standartlaştırıldı. |
| 281 | 120.01.042 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 18/12/25 | 2025-12-18 | İki haneli yıl '18/12/25' => 2025 |
| 282 | 120.01.199 | Düzeltilerek aktarıldı | Ünvan | Halil Koç - Koç Hırdavat   | Halil Koç - Koç Hırdavat | Fazla boşluklar temizlendi. |
| 282 | 120.01.199 | Düzeltilerek aktarıldı | Satışçı | Ahmet Y. | Ahmet Yılmaz | Satışçı adı standartlaştırıldı. |
| 282 | 120.01.199 | Düzeltilerek aktarıldı | Cari Kodu | 120.01.199 | (yeni kod) | Aynı kod satır 80'deki farklı bir firmada da kullanılmış (farklı VKN/ünvan). Bu kayda yeni kod verildi. |
| 282 | 120.01.299 | Düzeltilerek aktarıldı | Cari Kodu |  | 120.01.299 | Cari kodu boştu; yeni kod verildi. |
| 283 | 120.01.268 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 283 | 120.01.268 | Düzeltilerek aktarıldı | İl | ERZINCAN | Erzincan | İl adı standartlaştırıldı. |
| 283 | 120.01.268 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 25/8/25 | 2025-08-25 | İki haneli yıl '25/8/25' => 2025 |
| 283 | 120.01.268 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 284 | 120.01.271 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 285 | 120.01.222 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 285 | 120.01.222 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 286 | 120.01.129 | Düzeltilerek aktarıldı | Açılış Bakiyesi | -20.306,53 / B | 20306.53 A | Negatif bakiye: tutar pozitife çevrilip borç/alacak yönü ters çevrildi. |
| 286 | 120.01.129 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 287 | 120.01.078 | Aktarıldı, kontrol gerekli | Açılış Bakiyesi | 91.200 | 91200 | Belirsiz sayı '91.200' => Türkçe binlik ayraç kabul edildi (91200); teyit edilmeli |
| 287 | 120.01.078 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 288 | 120.01.243 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 288 | 120.01.243 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 289 | 120.01.229 | Düzeltilerek aktarıldı | İl | KAYSERI | Kayseri | İl adı standartlaştırıldı. |
| 289 | 120.01.229 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 290 | 120.01.056 | Aktarılamadı | Açılış Bakiyesi | ? | 0 | Bakiye okunamadı ('?'). Cari aktarıldı ama açılış bakiyesi 0 alındı — muhasebe gerçek bakiyeyi girmeli. |
| 290 | 120.01.056 | Düzeltilerek aktarıldı | Satışçı | Emre | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 291 | 120.01.060 | Aktarıldı, kontrol gerekli | VKN / TCKN | 8619874161 | 8619874161 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 291 | 120.01.060 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 291 | 120.01.060 | Düzeltilerek aktarıldı | Satışçı | emre doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 292 | 120.01.133 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 294 |  | Aktarıldı, kontrol gerekli | B/A |  | B | B/A boş/belirsiz; müşteri olduğu için Borç kabul edildi — teyit edilmeli. |
| 294 |  | Aktarıldı, kontrol gerekli | Not | mükerrer? |  | "mükerrer?" notu — aynı VKN'li kayıt varsa birleştirildi; yoksa ayrı aktarıldı, kontrol edilmeli. |
| 294 |  | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 294 |  | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 294 |  | Düzeltilerek aktarıldı | Cari | Gündoğdu Yapı Market | Satır 144 (120.01.096) | Aynı VKN (4390340757) => aynı tüzel kişi. Bu kayıt satır 144 altında birleştirildi; açılış bakiyesi (29.865,59 B) ayrı açılış hareketi olarak eklendi. |
| 295 | 320.01.018 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 296 | 120.01.285 | Aktarıldı, kontrol gerekli | VKN / TCKN | 1739662915 | 1739662915 | VKN kontrol hanesi tutmuyor — doğrulanmalı |
| 296 | 120.01.285 | Düzeltilerek aktarıldı | Satışçı | Serkan Ö. | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 297 | 120.01.149 | Düzeltilerek aktarıldı | Son İşlem Tarihi | 11/12/25 | 2025-12-11 | İki haneli yıl '11/12/25' => 2025 |
| 297 | 120.01.149 | Düzeltilerek aktarıldı | Satışçı | Serkan | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 298 | 120.01.246 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 298 | 120.01.246 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 299 | 120.01.126 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 299 | 120.01.126 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 300 | 120.01.115 | Düzeltilerek aktarıldı | VKN / TCKN | 643821845 | 0643821845 | VKN '643821845' => '0643821845' (Excel baştaki sıfırı silmiş; algoritma doğrulandı) |
| 300 | 120.01.115 | Düzeltilerek aktarıldı | Satışçı | mehmet kaya | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 301 | 120.01.210 | Düzeltilerek aktarıldı | İl | erzincan | Erzincan | İl adı standartlaştırıldı. |
| 303 | 120.01.063 | Düzeltilerek aktarıldı | Ünvan | Şimşek  Yapı Market A.Ş. | Şimşek Yapı Market A.Ş. | Fazla boşluklar temizlendi. |
| 303 | 120.01.063 | Düzeltilerek aktarıldı | Not | kapalı hesap | Pasif | Kapalı hesap: pasif olarak aktarıldı. |
| 304 | 120.01.103 | Aktarıldı, kontrol gerekli | Risk Limiti |  |  | Risk limiti tanımsız: limit girilene kadar bu müşterinin her siparişi patron onayına düşer. |
| 304 | 120.01.103 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 304 | 120.01.103 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 306 | 120.01.250 | Düzeltilerek aktarıldı | Açılış Bakiyesi | -82.723,09 / B | 82723.09 A | Negatif bakiye: tutar pozitife çevrilip borç/alacak yönü ters çevrildi. |
| 306 | 120.01.250 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 308 | 120.01.182 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 309 | 120.01.141 | Düzeltilerek aktarıldı | İl | SIVAS | Sivas | İl adı standartlaştırıldı. |
| 309 | 120.01.141 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 310 | 120.01.070 | Düzeltilerek aktarıldı | İl | Sıvas | Sivas | İl adı standartlaştırıldı. |
| 310 | 120.01.070 | Düzeltilerek aktarıldı | Satışçı | E. Doğan | Emre Doğan | Satışçı adı standartlaştırıldı. |
| 311 | 120.01.264 | Düzeltilerek aktarıldı | Döviz |  | TRY | Döviz boş => TL kabul edildi |
| 311 | 120.01.264 | Düzeltilerek aktarıldı | Satışçı | MEHMET | Mehmet Kaya | Satışçı adı standartlaştırıldı. |
| 312 | 120.01.242 | Düzeltilerek aktarıldı | İl | sivas | Sivas | İl adı standartlaştırıldı. |
| 312 | 120.01.242 | Düzeltilerek aktarıldı | Satışçı | SERKAN ÖZTÜRK | Serkan Öztürk | Satışçı adı standartlaştırıldı. |
| 313 | 320.01.013 | Aktarıldı, kontrol gerekli | Döviz | Euro | EUR | EUR cari. Brifte "bir tedarikçiyle Euro çalışıyoruz" denmiş ama Excel'de 3 EUR cari var — müşteriye teyit sorulmalı. TL karşılığı TCMB 31.12.2025 döviz alış kuru (50,2859) ile hesaplandı. |

## Ürünler — satır satır

| Satır | Kod | Durum | Alan | Eski | Yeni | Gerekçe |
|---:|---|---|---|---|---|---|
| 3 | CMN-0002 | Düzeltilerek aktarıldı | Kategori | ÇIMENTO | Çimento | Kategori yazımı standartlaştırıldı. |
| 3 | CMN-0002 | Düzeltilerek aktarıldı | Birim | trb | TORBA | Birim kodu standartlaştırıldı. |
| 3 | CMN-0002 | Düzeltilerek aktarıldı | Birim Çevrim |  | 1 torba = 25 kg | Torba ↔ kg çevrimi eksikti; ürün adından tamamlandı. |
| 5 | CMN-0004 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 5 | CMN-0004 | Düzeltilerek aktarıldı | Birim | trb | TORBA | Birim kodu standartlaştırıldı. |
| 6 | CMN-0005 | Düzeltilerek aktarıldı | Birim | torba | TORBA | Birim kodu standartlaştırıldı. |
| 8 | CMN-0007 | Düzeltilerek aktarıldı | Kategori | ÇIMENTO | Çimento | Kategori yazımı standartlaştırıldı. |
| 9 | CMN-0008 | Düzeltilerek aktarıldı | Birim | Torba | TORBA | Birim kodu standartlaştırıldı. |
| 10 | HRC-0001 | Düzeltilerek aktarıldı | Birim | trb | TORBA | Birim kodu standartlaştırıldı. |
| 11 | HRC-0002 | Düzeltilerek aktarıldı | Kategori | HARÇ VE YAPIŞTIRICI | Harç ve Yapıştırıcı | Kategori yazımı standartlaştırıldı. |
| 11 | HRC-0002 | Düzeltilerek aktarıldı | Birim | torba | TORBA | Birim kodu standartlaştırıldı. |
| 12 |  | Düzeltilerek aktarıldı | Kategori | harç ve yapıştırıcı | Harç ve Yapıştırıcı | Kategori yazımı standartlaştırıldı. |
| 12 | HRC-0014 | Düzeltilerek aktarıldı | Stok Kodu |  | HRC-0014 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 13 | HRC-0004 | Düzeltilerek aktarıldı | Birim | torba | TORBA | Birim kodu standartlaştırıldı. |
| 13 | HRC-0004 | Düzeltilerek aktarıldı | Birim Çevrim |  | 1 torba = 30 kg | Torba ↔ kg çevrimi eksikti; ürün adından tamamlandı. |
| 14 | HRC-0005 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal Kocabaş |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 14 | HRC-0005 | Düzeltilerek aktarıldı | Kategori | harç ve yapıştırıcı | Harç ve Yapıştırıcı | Kategori yazımı standartlaştırıldı. |
| 14 | HRC-0005 | Düzeltilerek aktarıldı | Birim | torba | TORBA | Birim kodu standartlaştırıldı. |
| 15 | HRC-0006 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik Tesisat Tic. Ltd. Şti. |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 15 | HRC-0006 | Düzeltilerek aktarıldı | Birim Çevrim |  | 1 torba = 25 kg | Torba ↔ kg çevrimi eksikti; ürün adından tamamlandı. |
| 16 | HRC-0007 | Düzeltilerek aktarıldı | Kategori | HARÇ VE YAPIŞTIRICI | Harç ve Yapıştırıcı | Kategori yazımı standartlaştırıldı. |
| 17 | HRC-0008 | Düzeltilerek aktarıldı | Birim Çevrim | torba |  | Çevrim ifadesi anlaşılamadı; mümkünse ürün adından çıkarıldı. |
| 17 | HRC-0008 | Düzeltilerek aktarıldı | Birim Çevrim | torba | 1 torba = 5 kg | Torba ↔ kg çevrimi eksikti; ürün adından tamamlandı. |
| 18 | HRC-0009 | Düzeltilerek aktarıldı | Kategori | harç ve yapıştırıcı | Harç ve Yapıştırıcı | Kategori yazımı standartlaştırıldı. |
| 19 | HRC-0010 | Düzeltilerek aktarıldı | Kategori | HARÇ VE YAPIŞTIRICI | Harç ve Yapıştırıcı | Kategori yazımı standartlaştırıldı. |
| 19 | HRC-0010 | Düzeltilerek aktarıldı | Birim | Torba | TORBA | Birim kodu standartlaştırıldı. |
| 20 | HRC-0011 | Aktarıldı, kontrol gerekli | Alış Fiyatı |  |  | Alış fiyatı yok; ürün kârlılığı hesaplanamaz. |
| 20 | HRC-0011 | Düzeltilerek aktarıldı | Birim | trb | TORBA | Birim kodu standartlaştırıldı. |
| 21 | HRC-0012 | Düzeltilerek aktarıldı | Kategori | HARÇ VE YAPIŞTIRICI | Harç ve Yapıştırıcı | Kategori yazımı standartlaştırıldı. |
| 21 | HRC-0012 | Düzeltilerek aktarıldı | Birim | trb | TORBA | Birim kodu standartlaştırıldı. |
| 22 | HRC-0013 | Düzeltilerek aktarıldı | Birim | trb | TORBA | Birim kodu standartlaştırıldı. |
| 22 | HRC-0013 | Düzeltilerek aktarıldı | KDV | 18 | %20 | KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı |
| 23 | DMR-0001 | Düzeltilerek aktarıldı | Birim | kg | KG | Birim kodu standartlaştırıldı. |
| 24 | DMR-0002 | Düzeltilerek aktarıldı | Birim | kg | KG | Birim kodu standartlaştırıldı. |
| 25 | DMR-0003 | Düzeltilerek aktarıldı | Kategori | i̇nşaat demiri | İnşaat Demiri | Kategori yazımı standartlaştırıldı. |
| 25 | DMR-0003 | Düzeltilerek aktarıldı | Birim | kg | KG | Birim kodu standartlaştırıldı. |
| 26 | DMR-0004 | Düzeltilerek aktarıldı | Satış Fiyatı | 33,44 KDV dahil | 27.8667 | KDV dahil fiyat %20 KDV ayrıştırılarak KDV hariç fiyata çevrildi. |
| 27 | DMR-0005 | Düzeltilerek aktarıldı | Birim | kilo | KG | Birim kodu standartlaştırıldı. |
| 28 | DMR-0006 | Düzeltilerek aktarıldı | Kategori | İNŞAAT DEMIRI | İnşaat Demiri | Kategori yazımı standartlaştırıldı. |
| 28 | DMR-0006 | Düzeltilerek aktarıldı | Birim | kilo | KG | Birim kodu standartlaştırıldı. |
| 29 | DMR-0007 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 18.53 |  | Satış fiyatı alış fiyatının altında/eşit (alış 26.33). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 29 | DMR-0007 | Düzeltilerek aktarıldı | Birim | kilo | KG | Birim kodu standartlaştırıldı. |
| 30 | DMR-0008 | Düzeltilerek aktarıldı | Kategori | İNŞAAT DEMIRI | İnşaat Demiri | Kategori yazımı standartlaştırıldı. |
| 30 | DMR-0008 | Düzeltilerek aktarıldı | Birim | kg | KG | Birim kodu standartlaştırıldı. |
| 31 | DMR-0009 | Düzeltilerek aktarıldı | Kategori | i̇nşaat demiri | İnşaat Demiri | Kategori yazımı standartlaştırıldı. |
| 31 | DMR-0009 | Düzeltilerek aktarıldı | Birim | Kg | KG | Birim kodu standartlaştırıldı. |
| 32 | DMR-0010 | Düzeltilerek aktarıldı | Birim | Kg | KG | Birim kodu standartlaştırıldı. |
| 33 | DMR-0011 | Düzeltilerek aktarıldı | Birim | kilo | KG | Birim kodu standartlaştırıldı. |
| 34 | DMR-0012 | Düzeltilerek aktarıldı | Kategori | i̇nşaat demiri | İnşaat Demiri | Kategori yazımı standartlaştırıldı. |
| 34 | DMR-0012 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 35 | DMR-0013 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 36 | DMR-0014 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik |  | Tedarikçi adı birden çok cariyle eşleşiyor (3 aday); bağlanmadı, ürün kartından seçilmeli. |
| 37 | DMR-0015 | Düzeltilerek aktarıldı | Kategori | İNŞAAT DEMIRI | İnşaat Demiri | Kategori yazımı standartlaştırıldı. |
| 37 | DMR-0015 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 38 | DMR-0016 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal Kocabaş |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 38 | DMR-0016 | Düzeltilerek aktarıldı | Birim | kg | KG | Birim kodu standartlaştırıldı. |
| 38 | DMR-0016 | Düzeltilerek aktarıldı | KDV | %18 | %20 | KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı |
| 39 | DVR-0001 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 41 | DVR-0003 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 42 | DVR-0004 | Düzeltilerek aktarıldı | Kategori | DUVAR MALZEMESI | Duvar Malzemesi | Kategori yazımı standartlaştırıldı. |
| 42 | DVR-0004 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 43 | DVR-0005 | Düzeltilerek aktarıldı | Kategori | duvar malzemesi | Duvar Malzemesi | Kategori yazımı standartlaştırıldı. |
| 46 | BOY-0001 | Aktarıldı, kontrol gerekli | Tedarikçi | Akbulut Yapı | Akbulut Yapı San. ve Tic. A.Ş. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 46 | BOY-0001 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 46 | BOY-0001 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 47 | BOY-0002 | Aktarıldı, kontrol gerekli | Barkod | 8696309432076 | 8696309432076 | EAN-13 kontrol hanesi tutmuyor; aktarıldı, kontrol edilmeli. |
| 47 | BOY-0002 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 47 | BOY-0002 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 48 | BOY-0003 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 49 | BOY-0004 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik Tesisat |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 51 | BOY-0006 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 52 | BOY-0007 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 53 | BOY-0008 | Aktarıldı, kontrol gerekli | Tedarikçi | Duman |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 53 | BOY-0008 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 54 | BOY-0009 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 54 | BOY-0009 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 55 | BOY-0010 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 56 | BOY-0011 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 57 | BOY-0012 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 58 | BOY-0013 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 58 | BOY-0013 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 59 | BOY-0014 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 61 | BOY-0016 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 62 | BOY-0017 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 63 | BOY-0018 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 65 | BOY-0020 | Aktarıldı, kontrol gerekli | OSB Depo | -73 | 0 | Negatif stok fiziken mümkün değil; 0 alındı. SAYIM GEREKLİ. |
| 65 | BOY-0020 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 65 | BOY-0020 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 66 | BOY-0021 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 67 | BOY-0022 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 68 | BOY-0023 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 68 | BOY-0023 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 69 | BOY-0024 | Aktarıldı, kontrol gerekli | Tedarikçi | Duman |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 69 | BOY-0024 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 69 | BOY-0024 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 70 | BOY-0025 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 70 | BOY-0025 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 70 | BOY-0025 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 71 | BOY-0026 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 71 | BOY-0026 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 73 | BOY-0028 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 74 | BOY-0029 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 74 | BOY-0029 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 76 | BOY-0031 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 76 | BOY-0031 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 77 | BOY-0032 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 78 | BOY-0033 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 79 | BOY-0034 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 81 | BOY-0036 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 82 | BOY-0037 | Aktarıldı, kontrol gerekli | Tedarikçi | Akbulut Yapı | Akbulut Yapı San. ve Tic. A.Ş. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 82 | BOY-0037 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 82 | BOY-0037 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 83 | BOY-0038 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 84 | BOY-0039 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 85 | BOY-0040 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 85 | BOY-0040 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 86 |  | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 86 | BOY-0131 | Düzeltilerek aktarıldı | Stok Kodu |  | BOY-0131 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 87 | BOY-0042 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan Yapı | ERDOĞAN YAPI TIC. LTD. ŞTI. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 87 | BOY-0042 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 88 | BOY-0043 | Aktarıldı, kontrol gerekli | Alış Fiyatı | 1.950 | 1950 | Belirsiz sayı '1.950' => Türkçe binlik ayraç kabul edildi (1950); teyit edilmeli |
| 89 | BOY-0044 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 90 | BOY-0045 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 90 | BOY-0045 | Düzeltilerek aktarıldı | OSB Depo | yok | 0 | 'yok' => 0 |
| 91 | BOY-0046 | Aktarıldı, kontrol gerekli | Tedarikçi | Duman |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 93 | BOY-0048 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 94 | BOY-0049 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 95 | BOY-0050 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 96 | BOY-0051 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 97 | BOY-0052 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 98 | BOY-0053 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 99 | BOY-0054 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 100 | BOY-0055 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 100 | BOY-0055 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 101 | BOY-0056 | Düzeltilerek aktarıldı | Ürün Adı | Dış Cephe Akrilik Boya Fildişi 7,5 L  (KULLANMA - SATIŞTAN KALKTI) | Dış Cephe Akrilik Boya Fildişi 7,5 L (KULLANMA - SATIŞTAN KALKTI) | Fazla boşluklar temizlendi. |
| 101 | BOY-0056 | Düzeltilerek aktarıldı | Ürün Adı | Dış Cephe Akrilik Boya Fildişi 7,5 L (KULLANMA - SATIŞTAN KALKTI) | Pasif | Adında "KULLANMA - SATIŞTAN KALKTI" yazıyor; ürün pasif aktarıldı (satışta görünmez). |
| 101 | BOY-0056 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 103 | BOY-0058 | Aktarıldı, kontrol gerekli | OSB Depo | -91 | 0 | Negatif stok fiziken mümkün değil; 0 alındı. SAYIM GEREKLİ. |
| 103 | BOY-0058 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 104 | BOY-0059 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 104 | BOY-0059 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 105 | BOY-0060 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 105 | BOY-0060 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 106 | BOY-0061 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 106 | BOY-0061 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 107 | BOY-0062 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 107 | BOY-0062 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 108 | BOY-0063 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 108 | BOY-0063 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 109 | BOY-0064 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 109 | BOY-0064 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 109 | BOY-0064 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 109 | BOY-0064 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 110 | BOY-0065 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 112 | BOY-0067 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 112 | BOY-0067 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 113 | BOY-0068 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 115 | BOY-0070 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 116 | YLT-0001 | Düzeltilerek aktarıldı | Ürün Adı | Taşyünü Levha 5 cm  (KULLANMA - SATIŞTAN KALKTI) | Taşyünü Levha 5 cm (KULLANMA - SATIŞTAN KALKTI) | Fazla boşluklar temizlendi. |
| 116 | YLT-0001 | Düzeltilerek aktarıldı | Ürün Adı | Taşyünü Levha 5 cm (KULLANMA - SATIŞTAN KALKTI) | Pasif | Adında "KULLANMA - SATIŞTAN KALKTI" yazıyor; ürün pasif aktarıldı (satışta görünmez). |
| 117 | YLT-0002 | Aktarıldı, kontrol gerekli | Alış Fiyatı |  |  | Alış fiyatı yok; ürün kârlılığı hesaplanamaz. |
| 117 | YLT-0002 | Düzeltilerek aktarıldı | Birim | pk | PAKET | Birim kodu standartlaştırıldı. |
| 118 | YLT-0003 | Düzeltilerek aktarıldı | Kategori | yalıtım | Yalıtım | Kategori yazımı standartlaştırıldı. |
| 118 | YLT-0003 | Düzeltilerek aktarıldı | KDV | 18 | %20 | KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı |
| 119 | YLT-0004 | Düzeltilerek aktarıldı | Kategori | YALITIM | Yalıtım | Kategori yazımı standartlaştırıldı. |
| 120 | YLT-0005 | Aktarıldı, kontrol gerekli | Merkez Depo | -63 | 0 | Negatif stok fiziken mümkün değil; 0 alındı. SAYIM GEREKLİ. |
| 120 | YLT-0005 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 121 | YLT-0006 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 122 | YLT-0007 | Düzeltilerek aktarıldı | Birim | Rulo | RULO | Birim kodu standartlaştırıldı. |
| 123 | YLT-0008 | Düzeltilerek aktarıldı | Birim | Rulo | RULO | Birim kodu standartlaştırıldı. |
| 123 | YLT-0008 | Düzeltilerek aktarıldı | KDV | %18 | %20 | KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı |
| 124 | YLT-0009 | Düzeltilerek aktarıldı | Kategori | yalıtım | Yalıtım | Kategori yazımı standartlaştırıldı. |
| 124 | YLT-0009 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 126 | YLT-0011 | Düzeltilerek aktarıldı | Birim | Rulo | RULO | Birim kodu standartlaştırıldı. |
| 127 | YLT-0012 | Düzeltilerek aktarıldı | Kategori | YALITIM | Yalıtım | Kategori yazımı standartlaştırıldı. |
| 127 | YLT-0012 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 128 | YLT-0013 | Düzeltilerek aktarıldı | Birim | Rulo | RULO | Birim kodu standartlaştırıldı. |
| 129 | SRM-0001 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 275.28 |  | Satış fiyatı alış fiyatının altında/eşit (alış 346.23). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 130 | BOY-0024 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 130 | BOY-0024 | Düzeltilerek aktarıldı | Stok Kodu | BOY-0024 | (yeni kod) | Aynı stok kodu satır 69'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 130 | SRM-0032 | Düzeltilerek aktarıldı | Stok Kodu |  | SRM-0032 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 131 | SRM-0003 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 131 | SRM-0003 | Düzeltilerek aktarıldı | Kategori | seramik | Seramik | Kategori yazımı standartlaştırıldı. |
| 131 | SRM-0003 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 131 | SRM-0003 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 132 | SRM-0004 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan Yapı | ERDOĞAN YAPI TIC. LTD. ŞTI. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 132 | SRM-0004 | Düzeltilerek aktarıldı | Birim | metrekare | M2 | Birim kodu standartlaştırıldı. |
| 133 | SRM-0005 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 134 | SRM-0006 | Düzeltilerek aktarıldı | Kategori | SERAMIK | Seramik | Kategori yazımı standartlaştırıldı. |
| 134 | SRM-0006 | Düzeltilerek aktarıldı | Birim | metrekare | M2 | Birim kodu standartlaştırıldı. |
| 135 | SRM-0007 | Düzeltilerek aktarıldı | Kategori | SERAMIK | Seramik | Kategori yazımı standartlaştırıldı. |
| 136 | SRM-0008 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 137 | SRM-0009 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 138 | SRM-0010 | Düzeltilerek aktarıldı | Kategori | seramik | Seramik | Kategori yazımı standartlaştırıldı. |
| 138 | SRM-0010 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 139 | SRM-0011 | Düzeltilerek aktarıldı | Kategori | SERAMIK | Seramik | Kategori yazımı standartlaştırıldı. |
| 139 | SRM-0011 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 140 | SRM-0012 | Düzeltilerek aktarıldı | Kategori | SERAMIK | Seramik | Kategori yazımı standartlaştırıldı. |
| 141 | SRM-0013 | Düzeltilerek aktarıldı | Birim | metrekare | M2 | Birim kodu standartlaştırıldı. |
| 142 | SRM-0014 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 145 | SRM-0017 | Düzeltilerek aktarıldı | Kategori | SERAMIK | Seramik | Kategori yazımı standartlaştırıldı. |
| 145 | SRM-0017 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 146 | SRM-0018 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 147 | SRM-0019 | Düzeltilerek aktarıldı | Kategori | SERAMIK | Seramik | Kategori yazımı standartlaştırıldı. |
| 147 | SRM-0019 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 148 | SRM-0020 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 149 | TSS-0001 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 149 | TSS-0001 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 149 | TSS-0001 | Düzeltilerek aktarıldı | Merkez Depo | yok | 0 | 'yok' => 0 |
| 150 | TSS-0002 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 151 |  | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 151 |  | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 151 | TSS-0090 | Düzeltilerek aktarıldı | Stok Kodu |  | TSS-0090 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 152 | TSS-0004 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 153 | TSS-0005 | Aktarıldı, kontrol gerekli | Merkez Depo | 12,5 | 12.000 | Sayılabilir birimde (ADET) küsuratlı stok; aşağı yuvarlandı. SAYIM GEREKLİ. |
| 153 | TSS-0005 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 154 | TSS-0006 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 154 | TSS-0006 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 154 | TSS-0006 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 155 | TSS-0007 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 156 | TSS-0008 | Aktarıldı, kontrol gerekli | Barkod | 8692432822043 | 8692432822043 | EAN-13 kontrol hanesi tutmuyor; aktarıldı, kontrol edilmeli. |
| 157 | TSS-0009 | Aktarıldı, kontrol gerekli | Tedarikçi | ÇELIK TESISAT TIC. LTD. ŞTI. |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 157 | TSS-0009 | Düzeltilerek aktarıldı | KDV | 18 | %20 | KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı |
| 158 | TSS-0010 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 159 | TSS-0011 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 159 | TSS-0011 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 160 | TSS-0012 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 161 | TSS-0013 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 162 | TSS-0014 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 162 | TSS-0014 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 164 | TSS-0016 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik Tesisat |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 164 | TSS-0016 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 165 | TSS-0017 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 166 | TSS-0018 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 167 | TSS-0019 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 167 | TSS-0019 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 167 | TSS-0019 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 168 | TSS-0020 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 168 | TSS-0020 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 168 | TSS-0020 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 169 | TSS-0021 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 170 | TSS-0022 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 171 | TSS-0023 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 172 | TSS-0024 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 173 | TSS-0025 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 173 | TSS-0025 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 174 | TSS-0026 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 175 | TSS-0027 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 175 | TSS-0027 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 176 | TSS-0028 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 177 | TSS-0029 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 178 | TSS-0030 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 180 | TSS-0032 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 180 | TSS-0032 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 182 | TSS-0034 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 182 | TSS-0034 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 182 | TSS-0034 | Düzeltilerek aktarıldı | Satış Fiyatı | 152,50 + KDV | 152.5 | Fiyattaki metin ifadesi temizlendi (KDV hariç kabul). |
| 183 | TSS-0035 | Aktarıldı, kontrol gerekli | Barkod | 8696527293015 | 8696527293015 | EAN-13 kontrol hanesi tutmuyor; aktarıldı, kontrol edilmeli. |
| 183 | TSS-0035 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 184 | TSS-0036 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 185 | TSS-0037 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 186 | TSS-0038 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik |  | Tedarikçi adı birden çok cariyle eşleşiyor (3 aday); bağlanmadı, ürün kartından seçilmeli. |
| 186 | TSS-0038 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 187 | TSS-0039 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 189 | TSS-0041 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 190 | TSS-0042 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 191 | TSS-0043 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 192 | TSS-0044 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 193 | TSS-0045 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 193 | TSS-0045 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 194 | TSS-0046 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 194 | TSS-0046 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 195 | TSS-0047 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 195 | TSS-0047 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 196 | TSS-0048 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 198 | TSS-0050 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 199 | ELK-0001 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 199 | ELK-0001 | Düzeltilerek aktarıldı | Birim | m | M | Birim kodu standartlaştırıldı. |
| 200 | HRD-0029 | Düzeltilerek aktarıldı | Birim | m | M | Birim kodu standartlaştırıldı. |
| 201 | ELK-0003 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 37.6 |  | Satış fiyatı alış fiyatının altında/eşit (alış 49). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 201 | ELK-0003 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 201 | ELK-0003 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 202 | ELK-0004 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 203 | ELK-0005 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 203 | ELK-0005 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 204 | ELK-0006 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 205 | ELK-0007 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 206 | ELK-0008 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan Yapı | ERDOĞAN YAPI TIC. LTD. ŞTI. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 206 | ELK-0008 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 207 | ELK-0009 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 207 | ELK-0009 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 208 | ELK-0010 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 208 | ELK-0010 | Düzeltilerek aktarıldı | Birim | m | M | Birim kodu standartlaştırıldı. |
| 209 | ELK-0011 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 210 | ELK-0012 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 211 | ELK-0013 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 211 | ELK-0013 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 212 | ELK-0014 | Aktarıldı, kontrol gerekli | Merkez Depo | -71 | 0 | Negatif stok fiziken mümkün değil; 0 alındı. SAYIM GEREKLİ. |
| 212 | ELK-0014 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 213 | ELK-0015 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 214 | ELK-0016 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 215 | ELK-0017 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 216 | ELK-0018 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 217 | ELK-0019 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 217 | ELK-0019 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 218 | ELK-0020 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 218 | ELK-0020 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 219 | ELK-0021 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 219 | ELK-0021 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 220 | ELK-0022 | Aktarıldı, kontrol gerekli | Tedarikçi | Akbulut Yapı | Akbulut Yapı San. ve Tic. A.Ş. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 220 | ELK-0022 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 222 | ELK-0024 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 223 | ELK-0025 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 224 | ELK-0026 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 224 | ELK-0026 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 225 | ELK-0027 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 225 | ELK-0027 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 226 | ELK-0028 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 226 | ELK-0028 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 227 | ELK-0029 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik Tesisat |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 227 | ELK-0029 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 228 | CMN-0006 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 228 | CMN-0006 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 228 | CMN-0006 | Düzeltilerek aktarıldı | Stok Kodu | CMN-0006 | (yeni kod) | Aynı stok kodu satır 7'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 228 | ELK-0065 | Düzeltilerek aktarıldı | Stok Kodu |  | ELK-0065 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 229 | HRD-0001 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 229 | HRD-0001 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 230 |  | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 230 | HRD-0122 | Düzeltilerek aktarıldı | Stok Kodu |  | HRD-0122 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 231 | HRD-0003 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 232 | HRD-0004 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 233 | HRD-0005 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 234 | HRD-0006 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 234 | HRD-0006 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 235 | HRD-0007 | Aktarıldı, kontrol gerekli | Alış Fiyatı | - |  | Alış fiyatı yok; ürün kârlılığı hesaplanamaz. |
| 236 | HRD-0008 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 237 | HRD-0009 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 238 | HRD-0010 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal Kocabaş |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 238 | HRD-0010 | Düzeltilerek aktarıldı | Birim | pk | PAKET | Birim kodu standartlaştırıldı. |
| 239 | HRD-0011 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 240 | HRD-0012 | Düzeltilerek aktarıldı | Birim | Paket | PAKET | Birim kodu standartlaştırıldı. |
| 241 | HRD-0013 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 241 | HRD-0013 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 242 | HRD-0014 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 242 | HRD-0014 | Düzeltilerek aktarıldı | Birim | pk | PAKET | Birim kodu standartlaştırıldı. |
| 243 | TSS-0086 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 243 | TSS-0086 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 244 | HRD-0016 | Aktarıldı, kontrol gerekli | Tedarikçi | Akbulut Yapı | Akbulut Yapı San. ve Tic. A.Ş. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 244 | HRD-0016 | Düzeltilerek aktarıldı | Birim | pk | PAKET | Birim kodu standartlaştırıldı. |
| 245 | HRD-0017 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 245 | HRD-0017 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 246 | HRD-0018 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 247 | HRD-0019 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 248 | HRD-0020 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 29.18 |  | Satış fiyatı alış fiyatının altında/eşit (alış 32.5). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 248 | HRD-0020 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 250 | HRD-0022 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 250 | HRD-0022 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 251 | HRD-0023 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 251 | HRD-0023 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 252 | HRD-0024 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 252 | HRD-0024 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 253 | HRD-0025 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 253 | HRD-0025 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 253 | HRD-0025 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 254 | HRD-0026 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 48.89 |  | Satış fiyatı alış fiyatının altında/eşit (alış 65). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 254 | HRD-0026 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 256 | HRD-0028 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 256 | HRD-0028 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 257 | HRD-0029 | Düzeltilerek aktarıldı | Stok Kodu | HRD-0029 | (yeni kod) | Aynı stok kodu satır 200'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 257 | HRD-0123 | Düzeltilerek aktarıldı | Stok Kodu |  | HRD-0123 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 258 | HRD-0030 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 259 | HRD-0031 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 259 | HRD-0031 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 260 | HRD-0032 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 262 | HRD-0034 | Aktarıldı, kontrol gerekli | Barkod | 8690842065906 | 8690842065906 | EAN-13 kontrol hanesi tutmuyor; aktarıldı, kontrol edilmeli. |
| 262 | HRD-0034 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 263 | HRD-0035 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 264 | HRD-0036 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 264 | HRD-0036 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 265 | HRD-0037 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 266 | HRD-0038 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 267 | HRD-0039 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 20.69 |  | Satış fiyatı alış fiyatının altında/eşit (alış 28). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 267 | HRD-0039 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik |  | Tedarikçi adı birden çok cariyle eşleşiyor (3 aday); bağlanmadı, ürün kartından seçilmeli. |
| 267 | HRD-0039 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 267 | HRD-0039 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 268 | HRD-0040 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 268 | HRD-0040 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 269 | HRD-0041 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 269 | HRD-0041 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 270 | HRD-0042 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 270 | HRD-0042 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 271 | HRD-0043 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 271 | HRD-0043 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 272 | HRD-0044 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 272 | HRD-0044 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 273 | HRD-0045 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 274 | HRD-0046 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 275 | HRD-0047 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 276 | HRD-0048 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 276 | HRD-0048 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 278 | HRD-0050 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 278 | HRD-0050 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 279 | HRD-0051 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 279 | HRD-0051 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 280 | HRD-0052 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 281 | HRD-0053 | Aktarıldı, kontrol gerekli | Merkez Depo | 7,25 | 7.000 | Sayılabilir birimde (ADET) küsuratlı stok; aşağı yuvarlandı. SAYIM GEREKLİ. |
| 281 | HRD-0053 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 282 | HRD-0054 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 282 | HRD-0054 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 282 | HRD-0054 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 283 | HRD-0055 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal Kocabaş |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 284 | HRD-0056 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 284 | HRD-0056 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 285 | HRD-0057 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 285 | HRD-0057 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 286 | HRD-0058 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 286 | HRD-0058 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 286 | HRD-0058 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 286 | HRD-0058 | Düzeltilerek aktarıldı | OSB Depo | bitti | 0 | 'bitti' => 0 |
| 287 | HRD-0059 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 288 | HRD-0060 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 289 | HRD-0061 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 289 | HRD-0061 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 290 | AGR-0001 | Düzeltilerek aktarıldı | Kategori | AGREGA | Agrega | Kategori yazımı standartlaştırıldı. |
| 290 | AGR-0001 | Düzeltilerek aktarıldı | Birim | Ton | TON | Birim kodu standartlaştırıldı. |
| 291 | AGR-0002 | Düzeltilerek aktarıldı | Kategori | AGREGA | Agrega | Kategori yazımı standartlaştırıldı. |
| 292 | AGR-0003 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik |  | Tedarikçi adı birden çok cariyle eşleşiyor (3 aday); bağlanmadı, ürün kartından seçilmeli. |
| 293 | HRD-0062 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 293 | HRD-0062 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 294 | HRD-0063 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 295 | HRD-0064 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 295 | HRD-0064 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 296 | KRS-0001 | Aktarıldı, kontrol gerekli | Merkez Depo | 3.5 | 3.000 | Sayılabilir birimde (ADET) küsuratlı stok; aşağı yuvarlandı. SAYIM GEREKLİ. |
| 296 | KRS-0001 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 297 | KRS-0002 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 298 | KRS-0003 | Düzeltilerek aktarıldı | Kategori | kereste ve hurda | Kereste ve Hurda | Kategori yazımı standartlaştırıldı. |
| 298 | KRS-0003 | Düzeltilerek aktarıldı | Birim | Kg | KG | Birim kodu standartlaştırıldı. |
| 299 | HRD-0065 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 299 | HRD-0065 | Düzeltilerek aktarıldı | Satış Fiyatı | 87,92 + KDV | 87.92 | Fiyattaki metin ifadesi temizlendi (KDV hariç kabul). |
| 300 | HRD-0066 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 301 | BOY-0071 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 301 | BOY-0071 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 302 | TSS-0051 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 302 | TSS-0051 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 303 | HRD-0067 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 304 | TSS-0052 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 306 | ELK-0031 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 306 | ELK-0031 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 307 | TSS-0053 | Aktarıldı, kontrol gerekli | Satış Fiyatı | sorulacak |  | Satış fiyatı yok/okunamadı ("sorulacak"). Ürün aktarıldı; fiyat girilene kadar satışta fiyat elle yazılmalı. |
| 307 | TSS-0053 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 308 | ELK-0032 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 309 | ELK-0033 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 310 | ELK-0034 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 310 | ELK-0034 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 311 | BOY-0073 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 311 | BOY-0073 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 312 | TSS-0054 | Aktarıldı, kontrol gerekli | Tedarikçi | Duman |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 312 | TSS-0054 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 312 | TSS-0054 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 313 | ELK-0035 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 314 | HRD-0068 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 314 | HRD-0068 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 317 | TSS-0055 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 317 | TSS-0055 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 318 | ELK-0037 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 319 | TSS-0056 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 320 | ELK-0038 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 321 | TSS-0057 | Aktarıldı, kontrol gerekli | OSB Depo | -56 | 0 | Negatif stok fiziken mümkün değil; 0 alındı. SAYIM GEREKLİ. |
| 321 | TSS-0057 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 321 | TSS-0057 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 322 | SRM-0022 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 324 |  | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 324 |  | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 324 | HRD-0124 | Düzeltilerek aktarıldı | Stok Kodu |  | HRD-0124 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 325 | BOY-0074 | Aktarıldı, kontrol gerekli | OSB Depo | sayılacak | 0 | 'sayılacak' sayı değil => 0 alındı; SAYIM GEREKLİ |
| 326 | ELK-0039 | Aktarıldı, kontrol gerekli | Tedarikçi | Duman |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 326 | ELK-0039 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 326 | ELK-0039 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 327 | BOY-0075 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 428.48 |  | Satış fiyatı alış fiyatının altında/eşit (alış 610.3099999999999). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 327 | BOY-0075 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 328 | HRD-0071 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 329 | TSS-0058 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 330 | HRD-0072 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 331 | BOY-0076 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 332 | ELK-0040 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 332 | ELK-0040 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 333 | HRD-0073 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 333 | HRD-0073 | Düzeltilerek aktarıldı | Birim | pk | PAKET | Birim kodu standartlaştırıldı. |
| 334 | ELK-0041 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 334 | ELK-0041 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 334 | ELK-0041 | Düzeltilerek aktarıldı | Satış Fiyatı | 38,68 KDV dahil | 32.2333 | KDV dahil fiyat %20 KDV ayrıştırılarak KDV hariç fiyata çevrildi. |
| 335 | TSS-0059 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 335 | TSS-0059 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 336 | HRD-0074 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 336 | HRD-0074 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 338 | BOY-0078 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 339 | HRD-0075 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 340 | BOY-0079 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 341 | BOY-0080 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 341 | BOY-0080 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 342 | BOY-0081 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 343 | BOY-0082 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 344 | BOY-0083 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 344 | BOY-0083 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 345 | HRD-0076 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 345 | HRD-0076 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 346 | BOY-0084 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 347 | BOY-0085 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 347 | BOY-0085 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 348 | BOY-0086 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 349 | BOY-0087 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 349 | BOY-0087 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 349 | BOY-0087 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 349 | BOY-0087 | Düzeltilerek aktarıldı | Satış Fiyatı | 694,34 + KDV | 694.34 | Fiyattaki metin ifadesi temizlendi (KDV hariç kabul). |
| 350 | BOY-0088 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 352 | SRM-0023 | Düzeltilerek aktarıldı | Birim | metrekare | M2 | Birim kodu standartlaştırıldı. |
| 354 | BOY-0090 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 354 | BOY-0090 | Düzeltilerek aktarıldı | Merkez Depo | yok | 0 | 'yok' => 0 |
| 355 | ELK-0042 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 356 | TSS-0060 | Aktarıldı, kontrol gerekli | Merkez Depo | 7,25 | 7.000 | Sayılabilir birimde (ADET) küsuratlı stok; aşağı yuvarlandı. SAYIM GEREKLİ. |
| 356 | TSS-0060 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 357 | BOY-0091 | Aktarıldı, kontrol gerekli | Tedarikçi | Duman |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 357 | BOY-0091 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 358 | BOY-0092 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 359 | HRD-0078 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 360 | HRD-0079 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 361 | ELK-0043 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 362 | HRD-0080 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 362 | HRD-0080 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 362 | HRD-0080 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 363 | BOY-0093 | Aktarıldı, kontrol gerekli | Tedarikçi | Akbulut Yapı | Akbulut Yapı San. ve Tic. A.Ş. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 364 | TSS-0061 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 366 | HRD-0082 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 366 | HRD-0082 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 368 | SRM-0024 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 369 | HRD-0083 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 369 | HRD-0083 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 371 | ELK-0044 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 372 | HRD-0085 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 90.83 |  | Satış fiyatı alış fiyatının altında/eşit (alış 120.93). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 372 | HRD-0085 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 372 | HRD-0085 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 373 | TSS-0062 | Aktarıldı, kontrol gerekli | Tedarikçi | Akbulut Yapı | Akbulut Yapı San. ve Tic. A.Ş. | Tedarikçi cari listesinde "müşteri" tipinde kayıtlı; yine de bağlandı, kontrol edilmeli. |
| 373 | TSS-0062 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 373 | TSS-0062 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 374 | SRM-0025 | Düzeltilerek aktarıldı | Kategori | seramik | Seramik | Kategori yazımı standartlaştırıldı. |
| 374 | SRM-0025 | Düzeltilerek aktarıldı | Birim | m² | M2 | Birim kodu standartlaştırıldı. |
| 375 | BOY-0095 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 376 | ELK-0045 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 378 | ELK-0046 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik |  | Tedarikçi adı birden çok cariyle eşleşiyor (3 aday); bağlanmadı, ürün kartından seçilmeli. |
| 378 | ELK-0046 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 379 | HRD-0086 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 380 | ELK-0047 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 380 | ELK-0047 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 381 | TSS-0064 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 381 | TSS-0064 | Düzeltilerek aktarıldı | Birim | m | M | Birim kodu standartlaştırıldı. |
| 382 | BOY-0096 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 383 | TSS-0065 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 384 | TSS-0066 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 385 | TSS-0067 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 386 | BOY-0097 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 386 | BOY-0097 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 386 | BOY-0097 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 387 | HRD-0087 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 388 | TSS-0068 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 388 | TSS-0068 | Düzeltilerek aktarıldı | Birim | m | M | Birim kodu standartlaştırıldı. |
| 389 | HRD-0044 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 389 | HRD-0044 | Düzeltilerek aktarıldı | Stok Kodu | HRD-0044 | (yeni kod) | Aynı stok kodu satır 272'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 389 | BOY-0132 | Düzeltilerek aktarıldı | Stok Kodu |  | BOY-0132 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 390 | ELK-0048 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 391 | HRD-0088 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 392 | HRD-0089 | Aktarıldı, kontrol gerekli | Tedarikçi | Duman |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 392 | HRD-0089 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 394 | SRM-0026 | Düzeltilerek aktarıldı | Kategori | SERAMIK | Seramik | Kategori yazımı standartlaştırıldı. |
| 394 | SRM-0026 | Düzeltilerek aktarıldı | Birim | metrekare | M2 | Birim kodu standartlaştırıldı. |
| 396 | HRD-0090 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 397 | ELK-0049 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 398 | HRD-0091 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 399 | BOY-0101 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 400 | BOY-0102 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik Tesisat |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 401 | TSS-0069 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 401 | TSS-0069 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 402 | BOY-0103 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 402 | BOY-0103 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 402 | BOY-0103 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 402 | BOY-0103 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 404 | SRM-0027 | Düzeltilerek aktarıldı | Kategori | seramik | Seramik | Kategori yazımı standartlaştırıldı. |
| 404 | SRM-0027 | Düzeltilerek aktarıldı | Birim | metrekare | M2 | Birim kodu standartlaştırıldı. |
| 406 | BOY-0104 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 407 | BOY-0105 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 407 | BOY-0105 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 408 | HRD-0092 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 409 | SRM-0028 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 410 | ELK-0051 | Düzeltilerek aktarıldı | Kategori | elektrik | Elektrik | Kategori yazımı standartlaştırıldı. |
| 410 | ELK-0051 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 411 | HRD-0093 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 411 | HRD-0093 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 412 | BOY-0106 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 414 | BOY-0107 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 415 | HRD-0094 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 415 | HRD-0094 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 416 | TSS-0072 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 417 | TSS-0073 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 418 | HRD-0095 | Aktarıldı, kontrol gerekli | Satış Fiyatı | - |  | Satış fiyatı yok/okunamadı ("-"). Ürün aktarıldı; fiyat girilene kadar satışta fiyat elle yazılmalı. |
| 418 | HRD-0095 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 419 | ELK-0052 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 420 | HRD-0096 | Aktarıldı, kontrol gerekli | Merkez Depo | -3 | 0 | Negatif stok fiziken mümkün değil; 0 alındı. SAYIM GEREKLİ. |
| 420 | HRD-0096 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 421 | HRD-0097 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 422 | TSS-0074 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 422 | TSS-0074 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 423 | BOY-0108 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 424 | HRD-0098 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 425 | SRM-0029 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 426 | ELK-0053 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 427 | TSS-0075 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 427 | TSS-0075 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 428 | HRD-0099 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 428 | HRD-0099 | Düzeltilerek aktarıldı | Birim | Paket | PAKET | Birim kodu standartlaştırıldı. |
| 429 | BOY-0109 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 429 | BOY-0109 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 429 | BOY-0109 | Düzeltilerek aktarıldı | Barkod | 8695745035343 |  | Barkod satır 413'deki ürünle aynı; barkod tekil olmalı, bu üründe boş bırakıldı. |
| 430 | HRD-0100 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 430 | HRD-0100 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 430 | HRD-0100 | Düzeltilerek aktarıldı | Satış Fiyatı | 144,05 (kdv hariç) | 144.05 | Fiyattaki metin ifadesi temizlendi (KDV hariç kabul). |
| 431 | HRD-0101 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 431 | HRD-0101 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 432 | HRD-0063 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 432 | HRD-0063 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 432 | HRD-0063 | Düzeltilerek aktarıldı | Stok Kodu | HRD-0063 | (yeni kod) | Aynı stok kodu satır 294'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 432 | TSS-0091 | Düzeltilerek aktarıldı | Stok Kodu |  | TSS-0091 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 433 | HRD-0102 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 434 | BOY-0110 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 435 | HRD-0103 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 435 | HRD-0103 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 436 | TSS-0077 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 438 | BOY-0035 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 438 | BOY-0035 | Düzeltilerek aktarıldı | Stok Kodu | BOY-0035 | (yeni kod) | Aynı stok kodu satır 80'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 438 | TSS-0092 | Düzeltilerek aktarıldı | Stok Kodu |  | TSS-0092 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 439 | BOY-0112 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 439 | BOY-0112 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 440 | HRD-0104 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 440 | HRD-0104 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 441 | TSS-0079 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 441 | TSS-0079 | Düzeltilerek aktarıldı | Kategori | TESISAT | Tesisat | Kategori yazımı standartlaştırıldı. |
| 441 | TSS-0079 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 442 | HRD-0105 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 442 | HRD-0105 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 443 | BOY-0113 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 443 | BOY-0113 | Düzeltilerek aktarıldı | Barkod | 8699436104691 |  | Barkod satır 75'deki ürünle aynı; barkod tekil olmalı, bu üründe boş bırakıldı. |
| 445 | HRD-0125 | Düzeltilerek aktarıldı | Stok Kodu |  | HRD-0125 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 446 | ELK-0054 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 447 | HRD-0108 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik Tesisat Tic. Ltd. Şti. |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 447 | HRD-0108 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 448 | TSS-0080 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 448 | TSS-0080 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 449 | TSS-0081 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 450 | ELK-0055 | Düzeltilerek aktarıldı | Kategori | ELEKTRIK | Elektrik | Kategori yazımı standartlaştırıldı. |
| 451 | SRM-0030 | Düzeltilerek aktarıldı | Birim | m2 | M2 | Birim kodu standartlaştırıldı. |
| 452 | TSS-0082 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 454 | BOY-0115 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 454 | BOY-0115 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 455 | BOY-0116 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 456 | BOY-0117 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 458 |  | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 458 | ELK-0031 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 458 | ELK-0031 | Düzeltilerek aktarıldı | Birim | Ad | ADET | Birim kodu standartlaştırıldı. |
| 458 | ELK-0031 | Düzeltilerek aktarıldı | Stok Kodu | ELK-0031 | (yeni kod) | Aynı stok kodu satır 306'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 458 | HRD-0126 | Düzeltilerek aktarıldı | Stok Kodu |  | HRD-0126 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 459 | TSS-0083 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 459 | TSS-0083 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 461 | TSS-0084 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 462 | HRD-0110 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 463 | BOY-0119 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 464 | TSS-0085 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 464 | TSS-0085 | Düzeltilerek aktarıldı | Birim | MT | M | Birim kodu standartlaştırıldı. |
| 464 | TSS-0085 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 465 | BOY-0120 | Aktarıldı, kontrol gerekli | Tedarikçi | Kara |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 465 | BOY-0120 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 465 | BOY-0120 | Düzeltilerek aktarıldı | KDV | %18 | %20 | KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı |
| 466 | BOY-0121 | Aktarıldı, kontrol gerekli | Barkod | 8691706073914 | 8691706073914 | EAN-13 kontrol hanesi tutmuyor; aktarıldı, kontrol edilmeli. |
| 466 | BOY-0121 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 467 | BOY-0122 | Aktarıldı, kontrol gerekli | Satış Fiyatı | 223.9 |  | Satış fiyatı alış fiyatının altında/eşit (alış 259.05). Veri hatası olabilir; aktarıldı, kontrol edilmeli. |
| 467 | BOY-0122 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 467 | BOY-0122 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 467 | BOY-0122 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 468 | BOY-0123 | Düzeltilerek aktarıldı | Kategori | boya | Boya | Kategori yazımı standartlaştırıldı. |
| 469 | ELK-0057 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 470 | TSS-0086 | Düzeltilerek aktarıldı | Kategori | tesisat | Tesisat | Kategori yazımı standartlaştırıldı. |
| 470 | TSS-0086 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 470 | TSS-0086 | Düzeltilerek aktarıldı | Stok Kodu | TSS-0086 | (yeni kod) | Aynı stok kodu satır 243'deki farklı üründe kullanılmış; bu ürüne yeni kod verildi. |
| 470 | TSS-0093 | Düzeltilerek aktarıldı | Stok Kodu |  | TSS-0093 | Stok kodu boş/çakışıyordu; kategori önekine göre yeni kod verildi. |
| 471 | HRD-0111 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 471 | HRD-0111 | Düzeltilerek aktarıldı | Birim | Kutu | KUTU | Birim kodu standartlaştırıldı. |
| 472 | HRD-0112 | Aktarıldı, kontrol gerekli | Barkod | 8691279781377 | 8691279781377 | EAN-13 kontrol hanesi tutmuyor; aktarıldı, kontrol edilmeli. |
| 472 | HRD-0112 | Düzeltilerek aktarıldı | Birim | kt | KUTU | Birim kodu standartlaştırıldı. |
| 473 | BOY-0124 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 474 | ELK-0058 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 476 | BOY-0125 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 476 | BOY-0125 | Düzeltilerek aktarıldı | KDV | %18 | %20 | KDV %18 eski oran (10.07.2023'te %20 oldu) => %20 yapıldı |
| 477 | ELK-0059 | Aktarıldı, kontrol gerekli | Tedarikçi | Çelik |  | Tedarikçi adı birden çok cariyle eşleşiyor (3 aday); bağlanmadı, ürün kartından seçilmeli. |
| 477 | ELK-0059 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 478 | ELK-0060 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 479 | BOY-0126 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 479 | BOY-0126 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 480 | HRD-0114 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 480 | HRD-0114 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 481 | HRD-0115 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 481 | HRD-0115 | Düzeltilerek aktarıldı | Barkod | 8698371482895 |  | Barkod satır 420'deki ürünle aynı; barkod tekil olmalı, bu üründe boş bırakıldı. |
| 482 | HRD-0116 | Aktarıldı, kontrol gerekli | Tedarikçi | Kemal |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 482 | HRD-0116 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 484 | TSS-0087 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 485 | HRD-0117 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
| 486 | BOY-0128 | Aktarıldı, kontrol gerekli | Tedarikçi | Coşkun |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 486 | BOY-0128 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 487 | HRD-0118 | Aktarıldı, kontrol gerekli | Tedarikçi | Erdoğan |  | Tedarikçi adı birden çok cariyle eşleşiyor (2 aday); bağlanmadı, ürün kartından seçilmeli. |
| 487 | HRD-0118 | Düzeltilerek aktarıldı | Kategori | HIRDAVAT | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 487 | HRD-0118 | Düzeltilerek aktarıldı | Birim | Paket | PAKET | Birim kodu standartlaştırıldı. |
| 488 | TSS-0088 | Düzeltilerek aktarıldı | Birim | Adet | ADET | Birim kodu standartlaştırıldı. |
| 489 | ELK-0061 | Düzeltilerek aktarıldı | Barkod | 8,60E+12 |  | Barkod Excel'de bilimsel gösterime dönüşüp bozulmuş (geri getirilemez); boş bırakıldı, yeniden okutulmalı. |
| 490 | BOY-0129 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 491 | HRD-0119 | Düzeltilerek aktarıldı | Kategori | hırdavat | Hırdavat | Kategori yazımı standartlaştırıldı. |
| 493 | ELK-0062 | Düzeltilerek aktarıldı | Birim | Metre | M | Birim kodu standartlaştırıldı. |
| 494 | ELK-0063 | Düzeltilerek aktarıldı | Birim | mt | M | Birim kodu standartlaştırıldı. |
| 495 | HRD-0120 | Düzeltilerek aktarıldı | Birim | ad. | ADET | Birim kodu standartlaştırıldı. |
| 496 | SRM-0031 | Düzeltilerek aktarıldı | Kategori | seramik | Seramik | Kategori yazımı standartlaştırıldı. |
| 496 | SRM-0031 | Düzeltilerek aktarıldı | Birim | metrekare | M2 | Birim kodu standartlaştırıldı. |
| 497 | BOY-0130 | Düzeltilerek aktarıldı | Kategori | BOYA | Boya | Kategori yazımı standartlaştırıldı. |
| 497 | BOY-0130 | Düzeltilerek aktarıldı | Birim | Kova | KOVA | Birim kodu standartlaştırıldı. |
| 498 | ELK-0064 | Düzeltilerek aktarıldı | Birim | m | M | Birim kodu standartlaştırıldı. |
| 499 | HRD-0121 | Düzeltilerek aktarıldı | Birim | adt | ADET | Birim kodu standartlaştırıldı. |
