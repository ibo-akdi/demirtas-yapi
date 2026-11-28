<?php use App\Core\Money; ?>
<form class="filters" method="get">
  <div class="field" style="min-width:220px"><label>Ara</label><input name="q" value="<?= e($f['q']) ?>"></div>
  <div class="field"><label>Kategori</label><select name="category"><option value="">Tümü</option><?php foreach ($categories as $c): ?><option <?= $f['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach ?></select></div>
  <div class="field"><label>Geçmiş tarih (gün sonu)</label><input type="date" name="at" value="<?= e($f['at']) ?>"></div>
  <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="critical" value="1" <?= $f['critical'] ? 'checked' : '' ?>> Yalnız kritik</label>
  <button class="btn">Göster</button>
</form>
<?php if ($f['at']): ?><div class="flash warning"><?= trdate($f['at']) ?> gün sonu itibarıyla stoklar (hareketlerden geriye dönük hesaplandı).</div><?php endif ?>
<div class="card"><div class="tbl"><table><thead><tr><th>Kod</th><th>Ürün</th><th>Birim</th><th class="num">Merkez Depo</th><th class="num">OSB Depo</th><th class="num">Toplam</th><th class="num">Kritik</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $crit = $r['critical_stock'] !== null && Money::toInt($r['total'], 3) <= Money::toInt($r['critical_stock'], 3); ?>
  <tr><td class="nowrap"><a href="<?= url('/products/' . $r['id']) ?>"><?= e($r['code']) ?></a></td><td><?= e($r['name']) ?></td><td><?= e($r['base_unit']) ?></td>
  <td class="num"><?= qty($r['mrk']) ?></td><td class="num"><?= qty($r['osb']) ?></td><td class="num"><b><?= qty($r['total']) ?></b></td><td class="num muted"><?= qty($r['critical_stock']) ?></td>
  <td><?= $crit ? '<span class="badge b-bad">kritik</span>' : '' ?></td></tr>
<?php endforeach ?></tbody></table></div><p class="muted small"><?= count($rows) ?> ürün.</p></div>
