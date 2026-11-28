<?php
use App\Core\Csrf;
use App\Core\Money;
use App\Domain\UnitConverter;
$conv = fn($l) => new UnitConverter('__', [$l['unit'] => $l['unit_factor']]);
?>
<div class="grid g2">
  <div class="card"><h2><?= e($o['order_no']) ?> <span class="badge"><?= e(status_label($o['status'])) ?></span></h2>
    <dl class="dl"><dt>Müşteri</dt><dd><a href="<?= url('/accounts/' . $o['account_id']) ?>"><?= e($o['account_code'] . ' ' . $o['account_title']) ?></a></dd>
    <dt>Tarih</dt><dd><?= trdate($o['order_date']) ?> · <?= $o['source'] === 'mobile' ? 'Mobil' : 'Web' ?><?= $o['client_uuid'] ? ' <span class="muted small">(' . e($o['client_uuid']) . ')</span>' : '' ?></dd>
    <dt>Satışçı</dt><dd><?= e($o['salesperson_name']) ?></dd><dt>Depo</dt><dd><?= e($o['warehouse_name']) ?></dd>
    <dt>Not</dt><dd><?= e($o['notes']) ?></dd>
    <?php if ($o['decided_by']): ?><dt>Karar</dt><dd><?= e($o['decided_by_name']) ?> · <?= e($o['decided_at']) ?> <?= e($o['decision_note']) ?></dd><?php endif ?></dl>
  </div>
  <div class="card">
    <?php if ($o['approval_reason']): ?><div class="flash <?= $o['status'] === 'pending_approval' ? 'warning' : 'success' ?>"><b>Risk kontrolü:</b> <?= e($o['approval_reason']) ?></div><?php endif ?>
    <table class="totals"><tr><td>Brüt</td><td class="num"><?= money($o['subtotal']) ?></td></tr><tr><td>İskonto (satır + genel %<?= money($o['general_discount_rate']) ?>)</td><td class="num">−<?= money($o['discount_total']) ?></td></tr>
    <tr><td>KDV</td><td class="num"><?= money($o['vat_total']) ?></td></tr><tr class="big"><td>Toplam</td><td class="num"><?= money($o['grand_total']) ?> ₺</td></tr></table>
    <p class="small muted">Müşterinin güncel riski: <?= money($risk['exposure']['total']) ?> ₺ (bu sipariş hariç) · Limit: <?= $risk['limit'] !== null ? money($risk['limit']) . ' ₺' : 'tanımsız/limitsiz' ?></p>
    <div class="actions">
      <?php if ($o['status'] === 'pending_approval' && $can('orders.approve')): ?>
        <form method="post" class="inline" action="<?= url('/orders/' . $o['id'] . '/approve') ?>"><?= Csrf::field() ?><input name="note" placeholder="Not (ops.)" style="width:160px"> <button class="btn primary">Onayla</button></form>
        <form method="post" class="inline" action="<?= url('/orders/' . $o['id'] . '/reject') ?>" data-confirm="Sipariş reddedilsin mi?"><?= Csrf::field() ?><button class="btn danger">Reddet</button></form>
      <?php endif ?>
      <?php if (in_array($o['status'], ['pending_approval', 'approved'], true) && $can('orders.cancel')): ?>
        <form method="post" class="inline" action="<?= url('/orders/' . $o['id'] . '/cancel') ?>" data-confirm="Sipariş iptal edilsin mi?"><?= Csrf::field() ?><button class="btn sm danger">İptal</button></form><?php endif ?>
    </div>
  </div>
</div>

<form method="post" class="card" action="<?= url('/orders/' . $o['id'] . '/dispatch') ?>" data-confirm="İrsaliye oluşturulsun ve stok düşülsün mü?">
  <?= Csrf::field() ?>
  <h2>Satırlar ve sevkiyat</h2>
  <table><thead><tr><th>#</th><th>Ürün</th><th class="num">Sipariş</th><th class="num">Birim fiyat</th><th class="num">İsk.</th><th class="num">KDV</th><th class="num">Matrah</th><th class="num">Sevk edilen</th><th class="num">Faturalanan</th><?php if (in_array($o['status'], ['approved', 'partially_shipped'], true) && $can('dispatch.create')): ?><th class="num">Bu sevkte</th><?php endif ?></tr></thead><tbody>
  <?php foreach ($o['lines'] as $l): $c = $conv($l); $remBase = Money::toStr(Money::toInt($l['qty_base'], 3) - Money::toInt($l['shipped_qty_base'], 3), 3); $rem = $c->fromBase($remBase, $l['unit']); ?>
    <tr><td><?= (int) $l['line_no'] ?></td><td><?= e($l['product_code']) ?> <span class="muted"><?= e($l['product_name']) ?></span></td>
    <td class="num"><?= qty($l['qty']) ?> <?= e($l['unit']) ?><?= $l['unit'] !== $l['base_unit'] ? '<br><span class="muted small">= ' . qty($l['qty_base']) . ' ' . e($l['base_unit']) . '</span>' : '' ?></td>
    <td class="num"><?= money($l['unit_price'], 4) ?></td><td class="num">%<?= money($l['discount_rate']) ?></td><td class="num">%<?= (int) $l['vat_rate'] ?></td><td class="num"><?= money($l['line_net']) ?></td>
    <td class="num"><?= qty($c->fromBase($l['shipped_qty_base'], $l['unit'])) ?></td><td class="num"><?= qty($c->fromBase($l['invoiced_qty_base'], $l['unit'])) ?></td>
    <?php if (in_array($o['status'], ['approved', 'partially_shipped'], true) && $can('dispatch.create')): ?>
      <td class="num"><input name="ship[<?= (int) $l['id'] ?>]" size="6" class="num" data-remaining="<?= e(rtrim(rtrim($rem, '0'), '.')) ?>" placeholder="kalan <?= qty($rem) ?>"></td><?php endif ?></tr>
  <?php endforeach ?></tbody></table>
  <?php if (in_array($o['status'], ['approved', 'partially_shipped'], true) && $can('dispatch.create')): ?>
    <div class="row" style="margin-top:12px;max-width:640px">
      <div class="field"><label>Sevk deposu</label><select name="warehouse_id"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>" <?= (int) $w['id'] === (int) $o['warehouse_id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option><?php endforeach ?></select></div>
      <div class="field"><label>İrsaliye tarihi</label><input type="date" name="dispatch_date" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="actions"><button type="button" class="btn sm" data-fill-all>Kalanın tamamı</button><button class="btn primary">İrsaliye oluştur (kısmi sevk olabilir)</button></div>
  <?php elseif ($o['status'] === 'pending_approval'): ?><p class="muted">Patron onayı olmadan sevk edilemez.</p><?php endif ?>
</form>

<div class="card"><h2>İrsaliyeler</h2>
  <table><thead><tr><th>No</th><th>Tarih</th><th>Fatura</th></tr></thead><tbody>
  <?php foreach ($dispatches as $d): ?><tr><td><a href="<?= url('/dispatches/' . $d['id']) ?>"><?= e($d['dispatch_no']) ?></a></td><td><?= trdate($d['dispatch_date']) ?></td><td><?= $d['invoice_id'] ? '<a href="' . url('/invoices/' . $d['invoice_id']) . '">' . e($d['invoice_no']) . '</a>' : '<span class="badge b-warn">faturalanmadı</span>' ?></td></tr><?php endforeach ?>
  <?php if (!$dispatches): ?><tr><td colspan="3" class="muted">Henüz sevk yok.</td></tr><?php endif ?></tbody></table></div>
