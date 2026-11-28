<?php
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Rbac;

$u = $user ?? App\Core\Auth::user();
$cur = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$pending = Rbac::can($u, 'orders.approve') ? (int) Db::value("SELECT COUNT(*) FROM orders WHERE status='pending_approval'") : 0;
$nav = [
    'Yönetim' => [
        ['/dashboard', 'Patron paneli', 'dashboard.view'],
        ['/orders?status=pending_approval', 'Onay bekleyenler', 'orders.approve', $pending],
        ['/assistant', 'Yapay zekâ asistanı', 'ai.use'],
        ['/reports/profit', 'Ürün kârlılığı', 'dashboard.view'],
    ],
    'Satış' => [
        ['/orders', 'Siparişler', 'orders.view'],
        ['/orders/new', 'Yeni sipariş', 'orders.create'],
        ['/dispatches', 'İrsaliyeler', 'dispatch.view'],
        ['/invoices', 'Faturalar', 'invoices.view'],
        ['/invoices/new', 'İrsaliyesiz fatura', 'invoices.create'],
        ['/invoices/purchase', 'Alış faturası', 'invoices.create'],
    ],
    'Finans' => [
        ['/accounts', 'Cari hesaplar', 'accounts.view'],
        ['/payments/new', 'Tahsilat / ödeme', 'payments.create'],
        ['/payments', 'Tahsilat listesi', 'payments.view'],
        ['/cheques', 'Çekler', 'cheques.manage'],
        ['/reports/aging', 'Yaşlandırma', 'reports.aging'],
        ['/reports/cashflow', 'Nakit akışı (30 gün)', 'reports.cashflow'],
        ['/reports/fx', 'Kur farkı', 'reports.fx'],
        ['/rates', 'TCMB kurları', 'rates.manage'],
    ],
    'Stok' => [
        ['/stock', 'Stok durumu', 'stock.view'],
        ['/stock?critical=1', 'Kritik stok', 'stock.view'],
        ['/products', 'Ürünler', 'products.view'],
        ['/stock/transfer', 'Depo transferi', 'stock.transfer'],
        ['/stock/count', 'Sayım', 'stock.count'],
    ],
    'Sistem' => [
        ['/import', 'Veri aktarımı', 'import.run'],
        ['/audit', 'İşlem kaydı', 'audit.view'],
        ['/users', 'Kullanıcılar', 'users.manage'],
        ['/demo-requests', 'Demo talepleri', 'demo_requests.view'],
    ],
];
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'Demirtaş') ?> · Demirtaş Yapı Market</title>
<link rel="stylesheet" href="<?= url('/assets/app.css') ?>">
<meta name="csrf" content="<?= e(Csrf::token()) ?>">
</head>
<body>
<div class="app">
  <aside class="side">
    <div class="brand"><div class="logo">D</div><div>Demirtaş<small>Yapı Market · Sivas</small></div></div>
    <?php foreach ($nav as $group => $items):
        $visible = array_filter($items, fn($i) => Rbac::can($u, $i[2]));
        if (!$visible) continue; ?>
      <h6><?= e($group) ?></h6>
      <?php foreach ($visible as $i): ?>
        <a href="<?= url($i[0]) ?>" class="<?= $cur === parse_url($i[0], PHP_URL_PATH) ? 'on' : '' ?>"><span><?= e($i[1]) ?></span><?php if (!empty($i[3])): ?><span class="pill"><?= (int) $i[3] ?></span><?php endif ?></a>
      <?php endforeach ?>
    <?php endforeach ?>
  </aside>
  <main class="main">
    <div class="top">
      <h1><?= e($title ?? '') ?></h1>
      <div class="who"><span><?= e($u['full_name'] ?? '') ?> · <b><?= e(Rbac::ROLES[$u['role']] ?? '') ?></b></span>
        <form method="post" action="<?= url('/logout') ?>"><?= Csrf::field() ?><button class="btn sm">Çıkış</button></form></div>
    </div>
    <?php foreach (flash() as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= url('/assets/app.js') ?>"></script>
</body>
</html>
