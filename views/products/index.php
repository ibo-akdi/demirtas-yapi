<form class="filters" method="get">
  <div class="field" style="min-width:240px"><label>Ara</label><input name="q" value="<?= e($f['q']) ?>" placeholder="Ad, kod, barkod"></div>
  <div class="field"><label>Kategori</label><select name="category"><option value="">Tümü</option><?php foreach ($categories as $c): ?><option <?= $f['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach ?></select></div>
  <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="all" value="1" <?= $f['all'] ? 'checked' : '' ?>> Pasifler</label>
  <button class="btn">Filtrele</button>
</form>
<div class="card"><div class="tbl"><table><thead><tr><th>Kod</th><th>Ürün</th><th>Kategori</th><th>Birim</th><th class="num">Satış fiyatı</th><th class="num">KDV</th><th class="num">Merkez</th><th class="num">OSB</th><th class="num">Toplam</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td class="nowrap"><a href="<?= url('/products/' . $r['id']) ?>"><?= e($r['code']) ?></a></td><td><?= e($r['name']) ?> <?= !$r['is_active'] ? '<span class="badge">pasif</span>' : '' ?></td><td class="muted"><?= e($r['category']) ?></td><td><?= e($r['base_unit']) ?></td>
  <td class="num"><?= $r['sale_price'] !== null ? money($r['sale_price']) : '<span class="badge b-warn">yok</span>' ?></td><td class="num">%<?= (int) $r['vat_rate'] ?></td>
  <td class="num"><?= qty($r['mrk']) ?></td><td class="num"><?= qty($r['osb']) ?></td><td class="num"><b><?= qty($r['total']) ?></b></td></tr>
<?php endforeach ?></tbody></table></div><p class="muted small"><?= count($rows) ?> ürün. Fiyatlar KDV hariç, temel birim başına.</p></div>
