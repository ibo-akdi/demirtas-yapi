<?php
use App\Core\Money;
$cf = $d['cashflow'];
$max = 1;
foreach ($cf['rows'] as $r) { $max = max($max, Money::toInt($r['in'], 2), Money::toInt($r['out'], 2)); }
$bucketLabels = ['not_due' => 'Vadesi gelmemiş', 'd0_30' => '0–30 gün', 'd31_60' => '31–60 gün', 'd61_90' => '61–90 gün', 'd90p' => '90+ gün'];
?>
<form class="filters noprint" method="get"><div class="field"><label>Gün</label><input type="date" name="date" value="<?= e($d['date']) ?>"></div><button class="btn">Göster</button>
<a class="btn" href="<?= url('/assistant') ?>">Asistana sor →</a></form>

<div class="grid g4">
  <div class="kpi"><div class="l">Bugünkü satış (KDV hariç)</div><div class="v"><?= money($d['sales_today']['net']) ?> ₺</div>
    <div class="s"><?= (int) $d['sales_today']['n'] ?> fatura · KDV dahil <?= money($d['sales_today']['gross']) ?> ₺ · Ay: <?= money($d['sales_month']['net']) ?> ₺</div></div>
  <div class="kpi ok"><div class="l">Bugünkü tahsilat</div><div class="v"><?= money($d['collections_today']['total']) ?> ₺</div>
    <div class="s"><?php foreach ($d['collections_today']['by_method'] as $m) echo e(status_label($m['method'])) . ' ' . money($m['total']) . ' · '; ?>Ay: <?= money($d['collections_month']) ?> ₺</div></div>
  <div class="kpi bad"><div class="l">Vadesi geçen alacak</div><div class="v"><?= money($d['overdue_total']) ?> ₺</div>
    <div class="s"><a href="<?= url('/reports/aging') ?>">Yaşlandırma raporu →</a></div></div>
  <div class="kpi <?= Money::toInt($cf['net'], 2) >= 0 ? 'ok' : 'warn' ?>"><div class="l">30 gün net nakit</div><div class="v"><?= money($cf['net']) ?> ₺</div>
    <div class="s">Giriş <?= money($cf['total_in']) ?> · Çıkış <?= money($cf['total_out']) ?></div></div>
</div>

<div class="grid g4" style="margin-top:16px">
  <div class="kpi warn"><div class="l">Onay bekleyen sipariş</div><div class="v"><a href="<?= url('/orders?status=pending_approval') ?>"><?= (int) $d['pending_approvals'] ?></a></div><div class="s">Risk limiti / blokeli cari</div></div>
  <div class="kpi"><div class="l">Bugünkü sipariş</div><div class="v"><?= (int) $d['orders_today']['n'] ?></div><div class="s"><?= money($d['orders_today']['total']) ?> ₺ (KDV dahil)</div></div>
  <div class="kpi warn"><div class="l">Kritik stok</div><div class="v"><a href="<?= url('/stock?critical=1') ?>"><?= (int) $d['critical_stock'] ?></a></div><div class="s">ürün kritik seviyede/altında</div></div>
  <div class="kpi"><div class="l">Gecikmiş (tahmine katılmadı)</div><div class="v small" style="font-size:15px">Alacak <?= money($cf['overdue_receivable']) ?> ₺<br>Borç <?= money($cf['overdue_payable']) ?> ₺</div></div>
</div>

<div class="grid g2" style="margin-top:16px">
  <div class="card">
    <h2>Önümüzdeki 30 günün nakit akışı</h2>
    <p class="muted small">Yeşil: çek vadeleri + açık satış faturası vadeleri. Kırmızı: verilen çekler + açık alış faturası vadeleri. <a href="<?= url('/reports/cashflow') ?>">Ayrıntı →</a></p>
    <div class="chart">
      <?php foreach ($cf['rows'] as $r): $hi = intdiv(Money::toInt($r['in'], 2) * 60, $max); $ho = intdiv(Money::toInt($r['out'], 2) * 60, $max); ?>
        <div class="c" title="<?= e(trdate($r['date'])) ?>: giriş <?= money($r['in']) ?> / çıkış <?= money($r['out']) ?>">
          <div class="in" style="height:<?= $hi ?>px"></div><div class="out" style="height:<?= $ho ?>px"></div>
          <div class="lbl"><?= e(date('d', strtotime($r['date']))) ?></div></div>
      <?php endforeach ?>
    </div>
  </div>
  <div class="card">
    <h2>Alacak yaşlandırma</h2>
    <table><?php $tot = max(1, array_sum(array_map(fn($v) => Money::toInt($v, 2), $d['aging_totals'])));
      foreach ($d['aging_totals'] as $k => $v): ?>
      <tr><td><?= e($bucketLabels[$k]) ?></td><td style="width:45%"><div class="bar"><span style="width:<?= intdiv(Money::toInt($v, 2) * 100, $tot) ?>%"></span></div></td><td class="num"><?= money($v) ?> ₺</td></tr>
    <?php endforeach ?></table>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <h2>Vadesi geçen en büyük 10 alacak</h2>
    <table><thead><tr><th>Cari</th><th>Satışçı</th><th class="num">Vadesi geçen</th><th class="num">90+</th></tr></thead><tbody>
    <?php foreach ($d['top_overdue'] as $r): ?>
      <tr><td><a href="<?= url('/accounts/' . $r['id']) ?>"><?= e($r['title']) ?></a></td><td class="muted"><?= e($r['salesperson_name']) ?></td>
      <td class="num"><?= money($r['overdue']) ?></td><td class="num"><?= money($r['buckets']['d90p']) ?></td></tr>
    <?php endforeach ?></tbody></table>
  </div>
  <div class="card">
    <h2>Bu ay ürün bazında kârlılık <span class="muted small">(<a href="<?= url('/reports/profit') ?>">tümü</a>)</span></h2>
    <?php if (!$d['profitability']): ?><p class="muted">Bu ay satış faturası yok.</p><?php else: ?>
    <table><thead><tr><th>Ürün</th><th class="num">Satış</th><th class="num">Kâr</th><th class="num">Marj</th></tr></thead><tbody>
    <?php foreach (array_slice($d['profitability'], 0, 10) as $r): ?>
      <tr><td><?= e($r['code']) ?> <span class="muted"><?= e($r['name']) ?></span></td><td class="num"><?= money($r['revenue']) ?></td>
      <td class="num"><?= money($r['profit']) ?></td><td class="num"><?= $r['margin'] !== null ? money($r['margin']) . '%' : '-' ?></td></tr>
    <?php endforeach ?></tbody></table><?php endif ?>
  </div>
</div>
