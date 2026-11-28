<?php use App\Core\Csrf; use App\Core\Money; ?>
<div class="grid g2">
  <div class="card"><h2><?= e($p['code']) ?> · <?= e($p['name']) ?></h2>
    <dl class="dl"><dt>Kategori</dt><dd><?= e($p['category']) ?></dd><dt>Temel birim</dt><dd><?= e($p['base_unit']) ?> (stok bu birimde)</dd>
    <dt>Satış / alış</dt><dd><?= $p['sale_price'] !== null ? money($p['sale_price'], 4) : '—' ?> / <?= $p['purchase_price'] !== null ? money($p['purchase_price'], 4) : '—' ?> ₺ (KDV hariç)</dd>
    <dt>Ort. maliyet</dt><dd><?= $p['avg_cost'] !== null ? money($p['avg_cost'], 4) . ' ₺' : '—' ?></dd>
    <dt>KDV</dt><dd>%<?= (int) $p['vat_rate'] ?></dd><dt>Kritik stok</dt><dd><?= qty($p['critical_stock']) ?: '—' ?></dd>
    <dt>Barkod</dt><dd><?= e($p['barcode'] ?: '—') ?></dd><dt>Tedarikçi</dt><dd><?= $supplier ? '<a href="' . url('/accounts/' . $supplier['id']) . '">' . e($supplier['title']) . '</a>' : '—' ?></dd>
    <dt>Birim dönüşümü</dt><dd><?php foreach ($units as $u): ?>1 <?= e($u['unit']) ?> = <?= qty($u['factor']) ?> <?= e($p['base_unit']) ?><br><?php endforeach ?><?= $units ? '' : '—' ?></dd></dl>
  </div>
  <div class="card"><h2>Depo stokları</h2>
    <form class="filters" method="get"><div class="field"><label>Geçmiş tarihteki stok</label><input type="date" name="at" value="<?= e($at) ?>"></div><button class="btn">Göster</button></form>
    <table><thead><tr><th>Depo</th><th class="num">Şu an</th><?php if ($at): ?><th class="num"><?= trdate($at) ?> gün sonu</th><?php endif ?></tr></thead><tbody>
    <?php foreach ($levels as $l): ?><tr><td><?= e($l['warehouse']) ?></td><td class="num"><b><?= qty($l['now']) ?></b> <?= e($p['base_unit']) ?></td><?php if ($at): ?><td class="num"><?= qty($l['at']) ?></td><?php endif ?></tr><?php endforeach ?></tbody></table>
    <div class="actions" style="margin-top:10px"><a class="btn sm" href="<?= url('/stock/transfer') ?>">Transfer</a><a class="btn sm" href="<?= url('/stock/count') ?>">Sayım</a></div>
  </div>
</div>
<?php if ($canEdit): ?>
<form method="post" class="card"><?= Csrf::field() ?><h2>Ürün kartını düzenle</h2>
  <div class="row"><div class="field" style="grid-column:span 2"><label>Ad</label><input name="name" value="<?= e($p['name']) ?>"></div>
  <div class="field"><label>Satış fiyatı (<?= e($p['base_unit']) ?>)</label><input name="sale_price" value="<?= e($p['sale_price']) ?>"></div>
  <div class="field"><label>Alış fiyatı</label><input name="purchase_price" value="<?= e($p['purchase_price']) ?>"></div>
  <div class="field"><label>KDV</label><select name="vat_rate"><?php foreach (['20', '10', '1', '0'] as $v): ?><option <?= (int) $p['vat_rate'] === (int) $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
  <div class="field"><label>Kritik stok</label><input name="critical_stock" value="<?= e($p['critical_stock']) ?>"></div>
  <div class="field"><label>Barkod</label><input name="barcode" value="<?= e($p['barcode']) ?>"></div>
  <div class="field"><label>Tedarikçi</label><select name="supplier_id"><option value="">—</option><?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) $p['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach ?></select></div>
  <div class="field"><label style="display:flex;gap:6px;align-items:center;margin-top:22px"><input type="checkbox" name="is_active" value="1" <?= $p['is_active'] ? 'checked' : '' ?>> Aktif</label></div></div>
  <h3>Alternatif birimler: 1 birim = katsayı × <?= e($p['base_unit']) ?></h3>
  <div class="row"><?php foreach (array_merge($units, [['unit' => '', 'factor' => '']]) as $u): ?>
    <div class="field"><input name="unit[]" value="<?= e($u['unit']) ?>" placeholder="Birim (KG, TON, KUTU)"><input name="factor[]" value="<?= e($u['factor'] !== '' ? rtrim(rtrim((string) $u['factor'], '0'), '.') : '') ?>" placeholder="Katsayı" style="margin-top:4px"></div><?php endforeach ?></div>
  <button class="btn primary">Kaydet</button>
</form>
<?php endif ?>
<div class="card"><h2>Stok hareketleri (son 300)</h2>
  <div class="tbl"><table><thead><tr><th>Zaman</th><th>Depo</th><th>Tür</th><th class="num">Miktar</th><th class="num">Depo bakiyesi</th><th class="num">Birim maliyet</th><th>Not</th><th>Kullanıcı</th></tr></thead><tbody>
  <?php $tl = ['opening' => 'Açılış', 'purchase' => 'Alış', 'sale' => 'Satış', 'transfer_out' => 'Transfer çıkış', 'transfer_in' => 'Transfer giriş', 'count_adjust' => 'Sayım farkı'];
  foreach ($history as $h): ?><tr><td class="nowrap"><?= e(date('d.m.Y H:i', strtotime($h['movement_at']))) ?></td><td><?= e($h['warehouse']) ?></td><td><?= e($tl[$h['type']] ?? $h['type']) ?></td>
    <td class="num" style="color:<?= Money::toInt($h['qty'], 3) < 0 ? 'var(--bad)' : 'var(--ok)' ?>"><?= qty($h['qty']) ?></td><td class="num"><?= qty($h['running']) ?></td><td class="num"><?= $h['unit_cost'] ? money($h['unit_cost'], 4) : '' ?></td><td class="small"><?= e($h['note']) ?></td><td class="muted small"><?= e($h['user_name']) ?></td></tr><?php endforeach ?>
  </tbody></table></div></div>
