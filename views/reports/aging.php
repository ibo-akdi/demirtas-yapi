<?php $labels = ['not_due' => 'Vadesi gelmemiş', 'd0_30' => '0–30', 'd31_60' => '31–60', 'd61_90' => '61–90', 'd90p' => '90+']; ?>
<form class="filters" method="get">
  <div class="field"><label>Rapor tarihi</label><input type="date" name="date" value="<?= e($asOf) ?>"></div>
  <div class="field"><label>Gün hesabı</label><select name="basis"><option value="due" <?= $basis === 'due' ? 'selected' : '' ?>>Vade tarihine göre (gecikme)</option><option value="date" <?= $basis === 'date' ? 'selected' : '' ?>>Belge tarihine göre (yaş)</option></select></div>
  <div class="field"><label>Taraf</label><select name="type"><option value="customer">Alacaklar (müşteri)</option><option value="supplier" <?= $type === 'supplier' ? 'selected' : '' ?>>Borçlar (tedarikçi)</option></select></div>
  <button class="btn">Göster</button>
</form>
<div class="card">
  <p class="muted small">Tahsilatlar en eski borç kaleminden başlayarak kapatılır (FIFO); kalan açık kalemler gün dilimlerine dağıtılır. Tutarlar TL.</p>
  <div class="tbl"><table><thead><tr><th>Kod</th><th>Cari</th><th>Satışçı</th><?php foreach ($labels as $k => $l): if ($basis === 'date' && $k === 'not_due') continue; ?><th class="num"><?= $l ?></th><?php endforeach ?><th class="num">Toplam</th></tr></thead><tbody>
  <?php foreach ($r['rows'] as $row): ?>
    <tr><td class="nowrap"><?= e($row['code']) ?></td><td><a href="<?= url('/accounts/' . $row['id']) ?>"><?= e($row['title']) ?></a></td><td class="muted"><?= e($row['salesperson_name']) ?></td>
    <?php foreach ($labels as $k => $l): if ($basis === 'date' && $k === 'not_due') continue; ?><td class="num"><?= money($row['buckets'][$k]) ?></td><?php endforeach ?><td class="num"><b><?= money($row['total']) ?></b></td></tr>
  <?php endforeach ?></tbody>
  <tfoot><tr><td colspan="3">Toplam (<?= count($r['rows']) ?> cari)</td><?php foreach ($labels as $k => $l): if ($basis === 'date' && $k === 'not_due') continue; ?><td class="num"><?= money($r['totals'][$k]) ?></td><?php endforeach ?><td class="num"><?= money($r['grand']) ?></td></tr></tfoot></table></div>
</div>
