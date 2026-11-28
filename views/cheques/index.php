<?php use App\Core\Csrf; $b = ['portfolio' => 'b-info', 'collected' => 'b-ok', 'endorsed' => '', 'bounced' => 'b-bad', 'paid' => 'b-ok']; ?>
<form class="filters" method="get">
  <div class="field"><label>Yön</label><select name="direction"><option value="">Tümü</option><option value="in" <?= ($_GET['direction'] ?? '') === 'in' ? 'selected' : '' ?>>Alınan (müşteri)</option><option value="out" <?= ($_GET['direction'] ?? '') === 'out' ? 'selected' : '' ?>>Verilen (kendi çekimiz)</option></select></div>
  <div class="field"><label>Durum</label><select name="status"><option value="">Tümü</option><?php foreach ($b as $s => $_): ?><option value="<?= $s ?>" <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach ?></select></div>
  <button class="btn">Filtrele</button>
</form>
<div class="card"><div class="tbl"><table><thead><tr><th>Vade</th><th class="num">Kalan gün</th><th>Yön</th><th>Cari</th><th>Banka / No</th><th class="num">Tutar</th><th>Durum</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $c): $d = (int) $c['days_left']; ?>
  <tr><td><?= trdate($c['due_date']) ?></td><td class="num"><?= $c['status'] === 'portfolio' ? ($d < 0 ? '<span class="badge b-bad">' . $d . '</span>' : ($d <= 7 ? '<span class="badge b-warn">' . $d . '</span>' : $d)) : '' ?></td>
  <td><?= $c['direction'] === 'in' ? 'Alınan' : 'Verilen' ?></td><td><?= e($c['account_title']) ?><?= $c['endorsed_to'] ? '<br><span class="small muted">ciro: ' . e($c['endorsed_to']) . '</span>' : '' ?></td>
  <td><?= e($c['bank_name']) ?> · <?= e($c['cheque_no']) ?></td><td class="num"><?= money($c['amount']) ?></td><td><span class="badge <?= $b[$c['status']] ?>"><?= e(status_label($c['status'])) ?></span></td>
  <td class="nowrap"><?php if ($c['status'] === 'portfolio'): ?>
    <?php foreach ($c['direction'] === 'in' ? ['collected' => 'Tahsil edildi', 'bounced' => 'Karşılıksız'] : ['paid' => 'Ödendi'] as $s => $l): ?>
      <form method="post" class="inline" action="<?= url('/cheques/' . $c['id'] . '/status') ?>" data-confirm="<?= e($l) ?> olarak işaretlensin mi?<?= $s === 'bounced' ? ' Müşteri carisi tekrar borçlandırılacak.' : '' ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="<?= $s ?>"><button class="btn sm <?= $s === 'bounced' ? 'danger' : '' ?>"><?= $l ?></button></form>
    <?php endforeach ?><?php endif ?></td></tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="8" class="muted">Çek yok.</td></tr><?php endif ?></tbody></table></div></div>
