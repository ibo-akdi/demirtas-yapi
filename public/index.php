<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Auth;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Core\View;

// ---- güvenlik başlıkları
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if (Env::bool('APP_HTTPS', true)) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = rtrim(Env::get('APP_BASE_PATH', ''), '/');
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}
$path = rtrim($path, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$isApi = str_starts_with($path, '/api/');
$wantsJson = $isApi || isset($_SERVER['HTTP_X_CSRF_TOKEN']);

if (!$isApi) {
    Auth::startSession();
}

$router = require APP_ROOT . '/src/routes.php';

try {
    $router->dispatch($method, $path);
    unset($_SESSION['old']);
} catch (ValidationException $e) {
    if ($wantsJson) {
        http_response_code(422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } else {
        flash('error', $e->getMessage());
        $_SESSION['old'] = $_POST;
        unset($_SESSION['old']['_csrf']);
        $back = $_SERVER['HTTP_REFERER'] ?? url('/');
        // açık yönlendirmeye karşı yalnızca aynı host
        $selfHost = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        if (parse_url($back, PHP_URL_HOST) !== null && strtolower((string) parse_url($back, PHP_URL_HOST)) !== $selfHost) {
            $back = url('/');
        }
        header('Location: ' . $back);
    }
} catch (HttpException $e) {
    http_response_code($e->status);
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } else {
        echo View::render('layout/error', ['code' => $e->status, 'message' => $e->getMessage(), 'title' => 'Hata']);
    }
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    $msg = Env::bool('APP_DEBUG') ? $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() : 'Beklenmeyen bir hata oluştu. Kayıt altına alındı.';
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE);
    } else {
        echo View::render('layout/error', ['code' => 500, 'message' => $msg, 'title' => 'Hata']);
    }
}
