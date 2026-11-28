<form class="filters" method="get">
  <div class="field"><label>Başlangıç</label><input type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="field"><label>Bitiş</label><input type="date" name="to" value="<?= e($to) ?>"></div>
  <button class="btn">Göster</button>
</form>
<div class="card">
  <p class="muted small">Kâr = satış matrahı (satır + genel iskonto düşülmüş, KDV hariç) − satılan miktar × satış anındaki ağırlıklı ortalama maliyet.</p>
  <div class="tbl"><table><thead><tr><th>Kod</th><th>Ürün</th><th>Kategori</th><th class="num">Miktar</th><th class="num">Satış</th><th class="num">Maliyet</th><th class="num">Kâr</th><th class="num">Marj</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><a href="<?= url('/products/' . $r['id']) ?>"><?= e($r['code']) ?></a></td><td><?= e($r['name']) ?></td><td class="muted"><?= e($r['category']) ?></td>
    <td class="num"><?= qty($r['qty']) ?> <?= e($r['base_unit']) ?></td><td class="num"><?= money($r['revenue']) ?></td><td class="num"><?= money($r['cost']) ?><?= $r['missing_cost'] ? ' <span class="badge b-warn">maliyet eksik</span>' : '' ?></td>
    <td class="num"><b><?= money($r['profit']) ?></b></td><td class="num"><?= $r['margin'] !== null ? money($r['margin']) . '%' : '-' ?></td></tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted">Bu aralıkta satış yok.</td></tr><?php endif ?>
  </tbody></table></div>
</div>
