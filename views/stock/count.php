<?php use App\Core\Csrf; ?>
<form method="post" class="card" id="single-editor" data-products="<?= url('/products/search') ?>">
  <?= Csrf::field() ?>
  <p class="muted small">Sayılan miktarı girin. Sistem stoğu ile fark "sayım farkı" hareketi olarak yazılır (kim, ne zaman, ne kadar — işlem kaydında görünür).</p>
  <?= App\Core\View::partial('stock/_product_picker') ?>
  <div class="row">
    <div class="field"><label>Depo</label><select name="warehouse_id"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label>Sayılan miktar</label><input name="qty" required inputmode="decimal"></div>
    <div class="field"><label>Not</label><input name="note" placeholder="Kasım sayımı"></div>
  </div>
  <button class="btn primary">Sayımı kaydet</button>
</form>
