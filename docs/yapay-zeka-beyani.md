# Yapay zekâ kullanım beyanı

Brif yapay zekâ araçlarını serbest bırakıyor ve hangi aracın nerede kullanıldığının açıkça yazılmasını istiyor. Bu projede kullanılan araç ve kullanım yerleri:

**Araç:** Claude (Anthropic), Claude uygulamasının ajan modunda (kod yazma, terminal, dosya, web arama araçlarıyla). Başka bir yapay zekâ aracı kullanılmadı.

| İş | Yapay zekânın rolü | Benim rolüm |
|---|---|---|
| Brifin ve Excel'in analizi | Excel'deki hata tiplerini çıkardı (mükerrer kod, aynı VKN, baştaki sıfırı silinmiş VKN, %18 KDV, "KDV dahil" fiyat, metin/negatif stok vb.) | Bulguları gözden geçirdim, iş kurallarını onayladım |
| Teknoloji seçimi | PHP + MySQL (framework'süz) ve Expo önerisi | Seçimi yaptım (firma tercihi PHP + MySQL) |
| Kod (web, API, aktarım, e-Fatura, AI asistanı, mobil) | Kodun tamamına yakınını yazdı | Gereksinimleri verdim, akışları test ettim, kararları onayladım |
| Otomatik testler | PHPUnit ve mobil testleri yazdı, çalıştırdı. KDV yuvarlama hatasını testler yakaladı, düzeltti | Test senaryolarını gözden geçirdim |
| Doğrulama | Fatura tutarlarını bağımsız Python hesabıyla, Excel toplamlarını ayrı bir betikle karşılaştırdı; e-Fatura XML'ini UBL 2.1 XSD ile doğruladı | Sonuçları kontrol ettim |
| Dokümantasyon | README, varsayımlar, yayına alma, aktarım raporu | Düzenledim |
| Pazarlama (Bölüm B) | Rakip fiyat araştırması (web), konumlandırma, site, kampanya kurguları, içerik takvimi, tasarımlar, broşür, video taslakları | Ürün adını ve fiyatlandırmayı onayladım |
| Demo verisi | Kasım 2026 için servisler üzerinden demo hareketleri üreten betik | — |

**Kullanılmayan:** ürünün kendisindeki asistan (Modül 09) Groq / Gemini gibi ücretsiz bir LLM API'sine bağlanır; bu, geliştirme aracı değil ürün özelliğidir.

**Doğrulanmamış / tahmini olan:** Google Ads tıklama maliyetleri ve aranma hacimleri Anahtar Kelime Planlayıcı'dan alınmadı, tahmindir (pazarlama dokümanında belirtildi). Rakip fiyatları kaynak ve tarihleriyle verildi; değişmiş olabilir.

> Sunumda kodun her satırını açıklayabilmem gerekiyor. Bunun için `docs/sunum-hazirlik.md` dosyasındaki akışları ve olası canlı değişiklikleri çalıştım.

*(Bu tabloyu kendi katkınıza göre güncelleyin — beyanın doğru olması değerlendirmede "dürüstlük" maddesidir.)*
