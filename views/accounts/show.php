<?php use App\Core\Money; use App\Core\Rbac;
$b = Money::toInt($balance['fx'], 2); $cur = $a['currency'] === 'TRY' ? '₺' : $a['currency'];
$stateBadge = ['ok' => ['b-ok', 'Risk uygun'], 'warning' => ['b-warn', 'Limite yakın (%80+)'], 'over' => ['b-bad', 'Limit aşıldı'], 'undefined' => ['b-warn', 'Limit tanımsız'], 'blocked' => ['b-bad', 'Satış blokeli']];
?>
<div class="actions" style="margin-bottom:14px">
  <a class="btn" href="<?= url('/accounts/' . $a['id'] . '/statement') ?>">Ekstre</a>
  <a class="btn" href="<?= url('/accounts/' . $a['id'] . '/statement.pdf') ?>">Ekstre PDF ↓</a>
  <?php if ($a['type'] === 'customer' && Rbac::can($user, 'orders.create')): ?><a class="btn primary" href="<?= url('/orders/new', ['account_id' => $a['id']]) ?>">+ Sipariş</a><?php endif ?>
  <?php if (Rbac::can($user, 'payments.create')): ?><a class="btn" href="<?= url('/payments/new', ['account_id' => $a['id']]) ?>"><?= $a['type'] === 'customer' ? 'Tahsilat al' : 'Ödeme yap' ?></a><?php endif ?>
  <?php if ($canEdit): ?><a class="btn" href="<?= url('/accounts/' . $a['id'] . '/edit') ?>">Düzenle</a><?php endif ?>
</div>
<?php if ($a['sales_blocked']): ?><div class="flash error"><b>Satış blokeli:</b> <?= e($a['block_reason']) ?></div><?php endif ?>
<div class="grid g3">
  <div class="kpi <?= $b > 0 ? 'bad' : 'ok' ?>"><div class="l">Bakiye</div><div class="v"><?= money(Money::toStr(abs($b), 2)) ?> <?= e($cur) ?> <?= $b > 0 ? '(B)' : ($b < 0 ? '(A)' : '') ?></div>
    <div class="s"><?= $a['currency'] !== 'TRY' ? 'TL karşılığı (kayıtlı): ' . money($balance['try']) . ' ₺' : ($b > 0 ? 'Cari bize borçlu' : ($b < 0 ? 'Biz borçluyuz / avans' : 'Kapalı')) ?></div></div>
  <?php if ($risk): [$cls, $lbl] = $stateBadge[$risk['state']]; ?>
  <div class="kpi"><div class="l">Risk</div><div class="v"><?= money($risk['total']) ?> ₺</div>
    <div class="s"><span class="badge <?= $cls ?>"><?= e($lbl) ?></span> Limit: <?= $risk['unlimited'] ? 'limitsiz' : ($risk['limit'] !== null ? money($risk['limit']) . ' ₺' : '—') ?>
    <?= $risk['available'] !== null ? '· Kullanılabilir: ' . money($risk['available']) . ' ₺' : '' ?></div>
    <div class="s">Bakiye <?= money($risk['balance']) ?> + açık sipariş <?= money($risk['open_orders']) ?> + portföy çek <?= money($risk['portfolio_cheques']) ?></div></div>
  <?php endif ?>
  <div class="kpi"><div class="l">Yaşlandırma (vadeye göre)</div><div class="s" style="font-size:13px;color:var(--ink)">
    Gelmemiş <?= money($aging['buckets']['not_due']) ?> · 0–30 <?= money($aging['buckets']['d0_30']) ?> · 31–60 <?= money($aging['buckets']['d31_60']) ?> · 61–90 <?= money($aging['buckets']['d61_90']) ?> · <b>90+ <?= money($aging['buckets']['d90p']) ?></b></div></div>
</div>
<div class="grid g2" style="margin-top:16px">
  <div class="card"><h2>Kart</h2><dl class="dl">
    <dt>Kod</dt><dd><?= e($a['code']) ?> <?= $a['legacy_codes'] ? '<span class="muted small">(eski: ' . e($a['legacy_codes']) . ')</span>' : '' ?></dd>
    <dt>Tip</dt><dd><?= e(status_label($a['type'])) ?> <?= !$a['is_active'] ? '<span class="badge">pasif</span>' : '' ?></dd>
    <dt>VKN/TCKN</dt><dd><?= e($a['tax_number'] ?: '—') ?> · <?= e($a['tax_office']) ?> <?= $a['e_invoice_registered'] ? '<span class="badge b-info">e-Fatura</span>' : '<span class="badge">e-Arşiv</span>' ?></dd>
    <dt>İletişim</dt><dd><?= e($a['phone']) ?> <?= e($a['email']) ?></dd>
    <dt>Adres</dt><dd><?= e($a['address']) ?> <?= e($a['district']) ?> / <?= e($a['city']) ?></dd>
    <dt>Satışçı</dt><dd><?= e($a['salesperson_name'] ?: '—') ?></dd>
    <dt>Vade</dt><dd><?= (int) $a['payment_term_days'] ?> gün · Döviz <?= e($a['currency']) ?></dd>
    <dt>Not</dt><dd><?= e($a['notes']) ?></dd>
    <dt>Kaynak</dt><dd class="muted small"><?= $a['legacy_rows'] ? 'Excel satır ' . e($a['legacy_rows']) : 'Sistemde açıldı' ?></dd>
  </dl></div>
  <div class="card"><h2>Açık kalemler (FIFO)</h2>
    <table><thead><tr><th>Tarih</th><th>Vade</th><th>Belge</th><th class="num">Gün</th><th class="num">Açık tutar</th></tr></thead><tbody>
    <?php foreach (array_slice($aging['open_items'], 0, 15) as $it): ?><tr><td><?= trdate($it['date']) ?></td><td><?= trdate($it['due']) ?></td><td class="small"><?= e($it['ref']) ?></td><td class="num"><?= (int) $it['days'] ?></td><td class="num"><?= money($it['amount']) ?></td></tr><?php endforeach ?>
    <?php if (!$aging['open_items']): ?><tr><td colspan="5" class="muted">Açık kalem yok.</td></tr><?php endif ?>
    </tbody></table></div>
</div>
<div class="card"><h2>Son hareketler</h2>
  <div class="tbl"><table><thead><tr><th>Tarih</th><th>Vade</th><th>Açıklama</th><th class="num">Borç</th><th class="num">Alacak</th><th class="num">Bakiye</th></tr></thead><tbody>
  <?php foreach (array_slice($movements, 0, 50) as $m): ?>
    <tr><td><?= trdate($m['movement_date']) ?></td><td><?= trdate($m['due_date']) ?></td><td><?= e($m['description']) ?>
      <?php if ($m['source_type'] === 'invoice'): ?> <a class="small" href="<?= url('/invoices/' . $m['source_id']) ?>">aç</a><?php endif ?></td>
    <td class="num"><?= Money::toInt($m['debit'], 2) ? money($m['debit']) : '' ?></td><td class="num"><?= Money::toInt($m['credit'], 2) ? money($m['credit']) : '' ?></td><td class="num"><?= money($m['balance']) ?></td></tr>
  <?php endforeach ?></tbody></table></div>
</div>
