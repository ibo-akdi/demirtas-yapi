<?php $badge = ['pending_approval' => 'b-warn', 'approved' => 'b-info', 'partially_shipped' => 'b-warn', 'shipped' => 'b-ok', 'rejected' => 'b-bad', 'cancelled' => '']; ?>
<form class="filters" method="get">
  <div class="field"><label>Durum</label><select name="status"><option value="">Tümü</option>
  <?php foreach ($badge as $s => $_): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach ?></select></div>
  <button class="btn">Filtrele</button>
  <?php if (App\Core\Rbac::can($user, 'orders.create')): ?><a class="btn primary" href="<?= url('/orders/new') ?>">+ Yeni sipariş</a><?php endif ?>
</form>
<div class="card"><div class="tbl"><table><thead><tr><th>No</th><th>Tarih</th><th>Müşteri</th><th>Satışçı</th><th>Kaynak</th><th>Durum</th><th class="num">Tutar (KDV dahil)</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?>
  <tr><td class="nowrap"><a href="<?= url('/orders/' . $o['id']) ?>"><?= e($o['order_no']) ?></a></td><td><?= trdate($o['order_date']) ?></td><td><?= e($o['account_title']) ?></td><td class="muted"><?= e($o['salesperson_name']) ?></td>
  <td><?= $o['source'] === 'mobile' ? '<span class="badge b-info">mobil</span>' : 'web' ?></td><td><span class="badge <?= $badge[$o['status']] ?>"><?= e(status_label($o['status'])) ?></span></td><td class="num"><?= money($o['grand_total']) ?></td></tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="7" class="muted">Sipariş yok.</td></tr><?php endif ?></tbody></table></div></div>
