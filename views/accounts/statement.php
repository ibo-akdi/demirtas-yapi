<?php use App\Core\Money; $bal = fn($v) => money(Money::toStr(abs(Money::toInt($v, 2)), 2)) . (Money::toInt($v, 2) > 0 ? ' B' : (Money::toInt($v, 2) < 0 ? ' A' : '')); ?>
<form class="filters" method="get">
  <div class="field"><label>Başlangıç</label><input type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="field"><label>Bitiş</label><input type="date" name="to" value="<?= e($to) ?>"></div>
  <?php if ($a['currency'] !== 'TRY'): ?><label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="try" value="1" <?= $try ? 'checked' : '' ?>> TL karşılığı</label><?php endif ?>
  <button class="btn">Göster</button>
  <a class="btn primary" href="<?= url('/accounts/' . $a['id'] . '/statement.pdf', ['from' => $from, 'to' => $to, 'try' => $try ? 1 : 0]) ?>">PDF indir</a>
</form>
<div class="card">
  <h2><?= e($a['code']) ?> · <?= e($a['title']) ?> <span class="muted small">(<?= e($try ? 'TL' : $a['currency']) ?>)</span></h2>
  <table><thead><tr><th>Tarih</th><th>Vade</th><th>Açıklama</th><th class="num">Borç</th><th class="num">Alacak</th><th class="num">Bakiye</th></tr></thead><tbody>
  <tr><td colspan="5" class="muted">Devir (<?= trdate($from) ?> öncesi)</td><td class="num"><?= $bal($s['opening']) ?></td></tr>
  <?php foreach ($s['rows'] as $r): ?>
    <tr><td><?= trdate($r['movement_date']) ?></td><td><?= trdate($r['due_date']) ?></td><td><?= e($r['description']) ?></td>
    <td class="num"><?= Money::toInt($r['debit'], 2) ? money($r['debit']) : '' ?></td><td class="num"><?= Money::toInt($r['credit'], 2) ? money($r['credit']) : '' ?></td><td class="num"><?= $bal($r['balance']) ?></td></tr>
  <?php endforeach ?></tbody>
  <tfoot><tr><td colspan="3">Toplam / kapanış</td><td class="num"><?= money($s['debit']) ?></td><td class="num"><?= money($s['credit']) ?></td><td class="num"><?= $bal($s['closing']) ?></td></tr></tfoot></table>
</div>
