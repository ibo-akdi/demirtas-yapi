# Varsayımlar ve müşteriye sorulacak sorular

Brif "emin olmadığınız yerde sorun; sorma imkânı yoksa varsayımınızı yazın" diyor. Aşağıdakiler, gerçek bir müşteride ilk toplantıda soracağım sorular ve cevap gelene kadar sistemde uyguladığım varsayımlardır.

## Hesap ve süreç

| # | Konu | Varsayım (sistemde uygulanan) | Soru |
|---|---|---|---|
| 1 | Stok ne zaman düşer? | İrsaliyede (mal fiziken çıkınca). İrsaliyesiz faturada fatura anında. | "Fatura kesildiğinde stok düşmeli" dediniz; mal irsaliyeyle çıkıp fatura ay sonu toplu kesiliyorsa stok hangi an düşsün? |
| 2 | KDV yuvarlama | Oran bazında: Σmatrah × oran, sonra satırlara dağıtım. | Muhasebeciniz satır bazlı mı toplam bazlı mı yuvarlıyor? (Fark en fazla birkaç kuruş.) |
| 3 | Genel iskonto | KDV'den önce düşülür, satırlara oransal dağıtılır. Siparişte yüzde, faturada yüzde veya tutar. | Genel iskonto hep yüzde mi, bazen tutar mı? |
| 4 | Risk hesabı | Bakiye + faturalanmamış siparişler + portföydeki müşteri çekleri. | Çekle ödeyen müşterinin vadesi gelmemiş çeki risk sayılsın mı? (Biz sayıyoruz.) |
| 5 | Vadesi geçmiş borç | Siparişi otomatik durdurmaz; yalnızca uyarı. Durduran şey risk limiti. | X gün vadesi geçen müşterinin siparişi de onaya düşsün mü? |
| 6 | Risk limiti boş | "Tanımsız" = her sipariş patron onayına düşer. | Limiti boş olan ~50 müşteri için varsayılan limit ne olsun? |
| 7 | Vade | Cari kartta 30 gün; "Peşin çalış" notlu caride 0. | Müşteri bazında vade günleri neler? |
| 8 | Döviz kuru | TCMB **döviz alış** (VUK değerleme). Hafta sonu → önceki iş günü bülteni. | EUR alışlarda faturadaki kur mu, TCMB alış mı, TCMB satış mı esas? |
| 9 | Euro tedarikçi | Brif "bir tedarikçi" diyor, Excel'de **3** EUR cari var (320.01.003 Hasan Doğan, 320.01.023 Karakaya Tesisat, 320.01.013 Kılıç Yapı Market). Üçü de EUR açıldı. | Hangisi gerçekten EUR çalışıyor? Diğerleri TL'ye çevrilsin mi? |
| 10 | Maliyet | Ağırlıklı ortalama maliyet. Açılış maliyeti = Excel alış fiyatı. | FIFO mu ortalama mı? |
| 11 | Satışçı fiyatı | Satışçı liste fiyatını değiştiremez, satır iskontosu verebilir (sınırsız). | Satışçı en fazla yüzde kaç iskonto verebilsin? |
| 12 | Çimento kg satışı | Torba ürünlerde KG birimi açık; fiyat = torba fiyatı / ağırlık. | Torbası açılıp kg ile satılan çimento oluyor mu? Fiyatı farklı mı? |

## Eski veriyle ilgili

| # | Konu | Varsayım | Soru |
|---|---|---|---|
| 13 | Aynı VKN'li "eski kayıt"lar | Aynı VKN + aynı tip = aynı firma: ana karta birleştirildi, **her iki bakiye de** ayrı açılış hareketi olarak eklendi (17 satır). | Eski kayıttaki bakiye ana bakiyenin içinde mi, ayrıca mı? (Biz ayrıca saydık; toplam Excel ile birebir.) |
| 14 | Okunamayan bakiye | "?" ve "yaklaşık 15 bin" 0 alındı, raporda "Aktarılamadı". | Bu 3 carinin gerçek bakiyesi nedir? |
| 15 | Belirsiz sayılar | "123.100" → 123.100 TL; "1.250.50" → 1.250,50 TL; "12,500,00" → 12.500,00 TL. | Teyit. |
| 16 | Kapalı hesapta bakiye | 120.01.157 (31.287,59 B) ve 120.01.036 (233.054,81 B) "kapalı" denmiş ama bakiyeli. Pasif yapıldı, bakiye silinmedi. | Bu bakiyeler şüpheli alacak mı, silinecek mi? |
| 17 | Konkordato | 120.01.274 ve 120.01.065 satışa kapatıldı. | Konkordato alacağı ayrı izlenecek mi? |
| 18 | Negatif / metin stoklar | 0 alındı, "SAYIM GEREKLİ" listesine yazıldı. | İlk iş sayım yapılabilir mi? (Sayım ekranı hazır.) |
| 19 | KDV %18 | 10.07.2023'ten beri %20; düzeltildi. | %10'luk kapı kasası/kolu/tezgah doğru mu? |
| 20 | Tedarikçi adı eşleşmeyen ürünler | Ürün kartında tedarikçi boş bırakıldı. | Liste verirseniz bağlanır. |
| 21 | Ayrılan satışçı (Hakan Bey) | Müşterileri atanmadı. | Kime devredilecek? |

## Teknik
- Şirket VKN'si, adresi, e-Fatura seri öneki (DMR) uydurma; `settings` tablosundan değiştirilir.
- e-Fatura XML imzasız; mali mühür ve gönderim entegratörde. Alıcı e-Fatura mükellefi değilse (TCKN'li) profil EARSIVFATURA.
- Kur servisi TCMB'ye ulaşamazsa en yakın önceki kayıtlı kur kullanılır ve formda değiştirilebilir.
