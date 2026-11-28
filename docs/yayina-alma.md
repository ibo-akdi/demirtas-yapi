# Yayına alma (HTTPS, ücretsiz)

Önerilen: **alwaysdata** ücretsiz plan (100 MB, PHP 8.x, MariaDB, SSH, zamanlanmış görev, otomatik Let's Encrypt HTTPS). Mobil uygulama API'si için tarayıcı doğrulaması (bot çerezi) yapmayan bir host gerekir; InfinityFree gibi hostlar bu yüzden uygun değil.

## 1. Hesap ve veritabanı
1. https://www.alwaysdata.com → ücretsiz hesap. Hesap adı örn. `demirtas` → site adresi `https://demirtas.alwaysdata.net`.
2. **Databases → MySQL → Add a database**: `demirtas_app`. Bir kullanıcı oluşturun (tam yetki).
3. (Önerilen) İkinci kullanıcı `demirtas_ro`: yalnızca okuma yetkisi verilebiliyorsa verin; AI asistanı bunu kullanır. Verilemiyorsa `DB_RO_USER` boş kalsın — READ ONLY transaction ve SQL denetçisi yine korur.

## 2. Kodu sunucuya alma (SSH)
```bash
ssh demirtas@ssh-demirtas.alwaysdata.net
git clone https://github.com/ibo-akdi/demirtas-yapi.git ~/demirtas
cd ~/demirtas && cp .env.example .env && nano .env
#   DB_HOST=mysql-demirtas.alwaysdata.net  DB_NAME=demirtas_app  DB_USER=...  DB_PASS=...
#   APP_URL=https://demirtas.alwaysdata.net   APP_DEBUG=false   APP_HTTPS=true
#   DEMO_PASSWORD=<güçlü bir parola>   LLM_API_KEY=<groq anahtarı>
#   SITE_ORIGIN=https://ibo-akdi.github.io
php bin/install.php
php bin/import.php
php bin/seed_demo.php          # isteğe bağlı demo hareketleri
chmod -R 775 storage
```

## 3. Site ayarı
**Web → Sites → (site) → Edit**: Type **PHP**, PHP 8.3, **Root directory** `/home/demirtas/demirtas/public`. **Force HTTPS** açık. `.htaccess` HTTPS yönlendirmesini ve mobil Bearer başlığını zaten ayarlar.

## 4. Zamanlanmış görev (TCMB kuru)
**Advanced → Scheduled tasks**: `php /home/demirtas/demirtas/bin/fetch_rates.php` — hafta içi her gün 15:45.

## 5. Ücretsiz LLM anahtarı
https://console.groq.com → API Keys → anahtarı `.env` içine `LLM_API_KEY=` olarak yazın (model `llama-3.3-70b-versatile`). Alternatif Gemini: `LLM_BASE_URL=https://generativelanguage.googleapis.com/v1beta/openai`, `LLM_MODEL=gemini-2.0-flash`.

## 6. APK
GitHub'a push edildiğinde **Actions → Android APK** çalışır ve **Releases** altına `demirtas-saha.apk` yükler. Uygulamanın varsayılan sunucu adresi `mobile/app.json → extra.apiUrl`; giriş ekranında da değiştirilebilir.
Alternatif (Expo hesabıyla): `cd mobile && npx eas-cli build -p android --profile preview`.

## 7. Tanıtım sitesi
GitHub'da **Settings → Pages → Source: GitHub Actions**. `site/` klasörü `pages.yml` ile yayınlanır: `https://ibo-akdi.github.io/demirtas-yapi/`. `site/index.html` içindeki `G-XXXXXXXXXX` (GA4) ve `000000000000000` (Meta Pixel) kimliklerini kendi kimliklerinizle değiştirin; `data-api` adresini canlı sistemin adresi yapın.

## Başka bir hosting (cPanel vb.)
PHP 8.1+ ve MySQL olan her hosting çalışır: dosyaları yükleyin, belge kökünü `public/` yapın (yapılamıyorsa `public/` içeriğini kök dizine koyup `index.php` içindeki `../src` yollarını düzeltin), `.env`'i oluşturun, `bin/install.php`'yi SSH veya tarayıcıdan bir kez çalıştırın.
