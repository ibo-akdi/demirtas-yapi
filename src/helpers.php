<?php
declare(strict_types=1);

use App\Core\Money;

/** HTML çıktı kaçışı (XSS koruması). Şablonlarda tüm dinamik değerler bundan geçer. */
function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $v, int $d = 2): string
{
    return Money::fmt($v === null ? null : (string) $v, $d);
}

function qty(mixed $v): string
{
    return Money::fmtQty($v === null ? null : (string) $v);
}

function trdate(?string $d): string
{
    if (!$d) {
        return '';
    }
    $t = strtotime($d);
    return $t ? date('d.m.Y', $t) : $d;
}

function url(string $path = '', array $query = []): string
{
    $base = rtrim(App\Core\Env::get('APP_BASE_PATH', ''), '/');
    $u = $base . '/' . ltrim($path, '/');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function flash(?string $type = null, ?string $msg = null): array
{
    if ($type !== null) {
        $_SESSION['flash'][] = [$type, $msg];
        return [];
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['old'][$key] ?? $default;
}

/** Türkçe büyük/küçük harf dönüşümü (İ/ı sorunu için). */
function tr_upper(string $s): string
{
    return mb_strtoupper(strtr($s, ['i' => 'İ', 'ı' => 'I']), 'UTF-8');
}

function tr_lower(string $s): string
{
    return mb_strtolower(strtr($s, ['İ' => 'i', 'I' => 'ı']), 'UTF-8');
}

function status_label(string $s): string
{
    return [
        'pending_approval' => 'Patron onayında',
        'approved' => 'Onaylandı',
        'partially_shipped' => 'Kısmi sevk',
        'shipped' => 'Sevk edildi',
        'rejected' => 'Reddedildi',
        'cancelled' => 'İptal',
        'portfolio' => 'Portföyde',
        'collected' => 'Tahsil edildi',
        'endorsed' => 'Ciro edildi',
        'bounced' => 'Karşılıksız',
        'paid' => 'Ödendi',
        'cash' => 'Nakit',
        'transfer' => 'Havale/EFT',
        'card' => 'Kredi kartı',
        'cheque' => 'Çek',
        'customer' => 'Müşteri',
        'supplier' => 'Tedarikçi',
        'sales' => 'Satış',
        'purchase' => 'Alış',
    ][$s] ?? $s;
}
