<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;

abstract class Controller
{
    protected function view(string $tpl, array $data = []): string
    {
        return View::render($tpl, $data + ['user' => Auth::user()]);
    }

    protected function redirect(string $path, ?string $msg = null, string $type = 'success'): string
    {
        if ($msg) {
            flash($type, $msg);
        }
        header('Location: ' . url($path));
        return '';
    }

    protected function user(): array
    {
        return Auth::user() ?? [];
    }

    protected function q(string $k, ?string $default = null): ?string
    {
        $v = $_GET[$k] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    protected function p(string $k, mixed $default = null): mixed
    {
        $v = $_POST[$k] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    protected function date(?string $v, string $default): string
    {
        return ($v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : $default;
    }

    protected function json(array $data, int $status = 200): array
    {
        http_response_code($status);
        return $data;
    }
}
