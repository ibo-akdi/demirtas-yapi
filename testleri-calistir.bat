@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"
rem Tum PHP testlerini calistirir (birim + veritabanli entegrasyon testleri).
rem Once yerel-baslat.bat bir kez calismis olmali (.env ve demirtas_test veritabani).
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" ( echo XAMPP bulunamadi: C:\xampp & pause & exit /b 1 )
set "PHPX="%PHP%""
"%PHP%" -m | findstr /i /x "zip" >nul || set "PHPX="%PHP%" -d extension=zip"
"C:\xampp\mysql\bin\mysql.exe" -u root -e "SELECT 1" >nul 2>&1 || ( echo MySQL kapali. XAMPP Control Panel'den MySQL'i baslatin. & pause & exit /b 1 )
%PHPX% tests\shim\run.php
echo.
pause
