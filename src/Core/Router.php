<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal yönlendirici. Her rota bir yetki ile tanımlanır; yetki kontrolü
 * denetleyiciye ulaşmadan ÖNCE sunucu tarafında yapılır.
 */
final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable|array $handler, ?string $permission = null, array $opts = []): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'permission', 'opts');
    }

    public function get(string $p, callable|array $h, ?string $perm = null, array $o = []): void { $this->add('GET', $p, $h, $perm, $o); }
    public function post(string $p, callable|array $h, ?string $perm = null, array $o = []): void { $this->add('POST', $p, $h, $perm, $o); }

    public function dispatch(string $method, string $path): void
    {
        $allowed = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            $allowed = true;
            if ($r['method'] !== $method) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $isApi = !empty($r['opts']['api']);
            $public = !empty($r['opts']['public']);

            if ($isApi) {
                $user = Auth::userFromBearer($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null));
                if (!$public && !$user) {
                    throw new HttpException(401, 'Geçersiz veya süresi dolmuş oturum anahtarı.');
                }
                Auth::setUser($user);
            } else {
                if (!$public && !Auth::user()) {
                    header('Location: ' . url('/login'));
                    return;
                }
                if ($method === 'POST' && empty($r['opts']['no_csrf']) && !Csrf::verify($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null))) {
                    throw new HttpException(419);
                }
            }
            if ($r['permission'] !== null && !Rbac::can(Auth::user(), $r['permission'])) {
                Audit::log('forbidden', 'route', null, null, ['path' => $path, 'method' => $method]);
                throw new HttpException(403);
            }
            $h = $r['handler'];
            if (is_array($h)) {
                $h = [new $h[0](), $h[1]];
            }
            $out = $h(...array_values($params));
            if (is_string($out)) {
                echo $out;
            } elseif (is_array($out)) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($out, JSON_UNESCAPED_UNICODE);
            }
            return;
        }
        throw new HttpException($allowed ? 405 : 404);
    }
}
