<form class="filters" method="get"><label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="uninvoiced" value="1" <?= !empty($_GET['uninvoiced']) ? 'checked' : '' ?>> Yalnız faturalanmamış</label><button class="btn">Filtrele</button></form>
<div class="card"><div class="tbl"><table><thead><tr><th>No</th><th>Tarih</th><th>Müşteri</th><th>Sipariş</th><th>Fatura</th></tr></thead><tbody>
<?php foreach ($rows as $d): ?><tr><td><a href="<?= url('/dispatches/' . $d['id']) ?>"><?= e($d['dispatch_no']) ?></a></td><td><?= trdate($d['dispatch_date']) ?></td><td><?= e($d['account_title']) ?></td><td><?= e($d['order_no']) ?></td>
<td><?= $d['invoice_id'] ? '<a href="' . url('/invoices/' . $d['invoice_id']) . '">' . e($d['invoice_no']) . '</a>' : '<span class="badge b-warn">faturalanmadı</span>' ?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="5" class="muted">İrsaliye yok.</td></tr><?php endif ?></tbody></table></div></div>
