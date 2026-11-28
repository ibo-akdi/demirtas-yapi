<?php use App\Core\Csrf; ?>
<form method="post" class="card" id="single-editor" data-products="<?= url('/products/search') ?>">
  <?= Csrf::field() ?>
  <p class="muted small">Transfer tek işlemde çıkış deposundan düşer ve giriş deposuna ekler; her ikisi de stok hareketi olarak kaydedilir.</p>
  <?= App\Core\View::partial('stock/_product_picker') ?>
  <div class="row">
    <div class="field"><label>Çıkış deposu</label><select name="from"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label>Giriş deposu</label><select name="to"><?php foreach (array_reverse($warehouses) as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label>Miktar</label><input name="qty" required inputmode="decimal"></div>
    <div class="field"><label>Not</label><input name="note"></div>
  </div>
  <button class="btn primary">Transfer et</button>
</form>
