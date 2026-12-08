<?php
declare(strict_types=1);

/**
 * Uygulama önyükleyici: .env okur, autoloader'ı kurar, hata yönetimini ve saat dilimini ayarlar.
 * Hem web (public/index.php) hem CLI (bin/*.php) hem de testler bu dosyayı kullanır.
 */

define('APP_ROOT', dirname(__DIR__));

// Composer varsa onu kullan (PHPUnit vb. için); yoksa kendi PSR-4 autoloader'ımız yeterli.
if (is_file(APP_ROOT . '/vendor/autoload.php')) {
    require APP_ROOT . '/vendor/autoload.php';
}
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

App\Core\Env::load(APP_ROOT . '/.env');

date_default_timezone_set(App\Core\Env::get('APP_TIMEZONE', 'Europe/Istanbul'));
mb_internal_encoding('UTF-8');

$debug = App\Core\Env::bool('APP_DEBUG', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');

// Uyarıları istisnaya çevir: sessizce yanlış hesap yapılmasını engeller.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    // PHP sürüm geçiş uyarıları (8.4+ deprecation) hesap hatası değildir: yalnızca log'a yaz
    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

require_once APP_ROOT . '/src/helpers.php';
