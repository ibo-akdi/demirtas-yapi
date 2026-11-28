<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\View;

final class AuthController extends Controller
{
    public function form(): string
    {
        if (Auth::user()) {
            return $this->redirect('/');
        }
        return View::render('auth/login', ['title' => 'Giriş'], 'layout/bare');
    }

    public function login(): string
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            throw new HttpException(419);
        }
        [$ok, $res] = Auth::attempt((string) $this->p('username', ''), (string) ($_POST['password'] ?? ''), $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        if (!$ok) {
            flash('error', $res);
            return $this->redirect('/login');
        }
        Auth::loginSession($res);
        return $this->redirect('/');
    }

    public function logout(): string
    {
        Auth::logout();
        return $this->redirect('/login');
    }

    public function home(): string
    {
        $role = $this->user()['role'] ?? '';
        return $this->redirect(match ($role) {
            'patron' => '/dashboard',
            'muhasebe' => '/accounts',
            'depo' => '/orders?status=approved',
            default => '/orders',
        });
    }
}
