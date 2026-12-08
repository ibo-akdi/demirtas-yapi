@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"
title Demirtas Yapi - yerel sunucu

rem ---------------------------------------------------------------
rem  Windows'ta sistemi yerelde calistirir (XAMPP gerekir).
rem  Ilk calistirmada: veritabani + tablolar + eski Excel aktarimi + demo veri.
rem  Sifirdan kurmak icin:  yerel-baslat.bat sifirla
rem ---------------------------------------------------------------

set "XAMPP=C:\xampp"
set "PHP=%XAMPP%\php\php.exe"
set "MYSQL=%XAMPP%\mysql\bin\mysql.exe"
set "PORT=8080"

if not exist "%PHP%" (
  echo.
  echo  XAMPP bulunamadi: %XAMPP%
  echo  https://www.apachefriends.org adresinden XAMPP ^(PHP 8.2^) indirip
  echo  varsayilan klasore ^(C:\xampp^) kurun, sonra bu dosyayi tekrar calistirin.
  echo.
  pause
  exit /b 1
)

rem XAMPP'ta zip eklentisi kapali gelebilir; Excel aktarimi icin gerekli
set "PHPX="%PHP%""
"%PHP%" -m | findstr /i /x "zip" >nul || set "PHPX="%PHP%" -d extension=zip"

rem MySQL calisiyor mu? Degilse baslat.
"%MYSQL%" -u root -e "SELECT 1" >nul 2>&1
if errorlevel 1 (
  echo MySQL baslatiliyor...
  start "XAMPP MySQL" /min "%XAMPP%\mysql_start.bat"
  timeout /t 6 /nobreak >nul
  "%MYSQL%" -u root -e "SELECT 1" >nul 2>&1
  if errorlevel 1 (
    echo.
    echo  MySQL baslatilamadi. XAMPP Control Panel'i acip MySQL satirinda Start'a basin,
    echo  sonra bu dosyayi tekrar calistirin.
    pause
    exit /b 1
  )
)

if not exist ".env" (
  echo .env olusturuluyor...
  > .env (
    echo APP_ENV=local
    echo APP_DEBUG=true
    echo APP_URL=http://localhost:%PORT%
    echo APP_BASE_PATH=
    echo APP_HTTPS=false
    echo APP_TIMEZONE=Europe/Istanbul
    echo DB_HOST=127.0.0.1
    echo DB_PORT=3306
    echo DB_NAME=demirtas
    echo DB_TEST_NAME=demirtas_test
    echo DB_USER=root
    echo DB_PASS=
    echo DB_RO_USER=
    echo DB_RO_PASS=
    echo DEMO_PASSWORD=Demirtas2026!
    echo LLM_BASE_URL=https://api.groq.com/openai/v1
    echo LLM_API_KEY=
    echo LLM_MODEL=llama-3.3-70b-versatile
    echo SITE_ORIGIN=http://localhost:%PORT%
  )
)

"%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS demirtas CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci; CREATE DATABASE IF NOT EXISTS demirtas_test CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;"
if errorlevel 1 ( echo Veritabani olusturulamadi. & pause & exit /b 1 )

if /i "%~1"=="sifirla" if exist "storage\.yerel-kurulum" del "storage\.yerel-kurulum"

if not exist "storage\.yerel-kurulum" (
  echo.
  echo === Kurulum: tablolar + kullanicilar ===
  %PHPX% bin\install.php --fresh || goto :hata
  echo.
  echo === Eski Excel kayitlari aktariliyor ===
  %PHPX% bin\import.php || goto :hata
  echo.
  echo === Kasim 2026 demo hareketleri ===
  %PHPX% bin\seed_demo.php || goto :hata
  echo ok> "storage\.yerel-kurulum"
)

echo.
echo  ============================================================
echo   Sistem acik:  http://localhost:%PORT%
echo   Kullanicilar: patron / muhasebe / depo / emre
echo   Parola:       .env dosyasindaki DEMO_PASSWORD  (varsayilan Demirtas2026!)
echo   Kapatmak icin bu pencerede Ctrl+C
echo  ============================================================
echo.
start "" "http://localhost:%PORT%"
%PHPX% -S localhost:%PORT% -t public public\router.php
exit /b 0

:hata
echo.
echo  Kurulum adiminda hata olustu. Yukaridaki mesaji Claude'a yapistirin.
pause
exit /b 1
