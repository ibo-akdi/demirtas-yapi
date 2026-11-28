<?php use App\Core\Csrf; ?>
<form method="post" action="<?= url('/invoices/purchase') ?>">
  <?= Csrf::field() ?>
  <div class="card"><div class="row">
    <div class="field" style="grid-column:span 2"><label>Tedarikçi *</label><select name="account_id" id="account_id" required><option value="">Seçin…</option>
      <?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['code'] . ' — ' . $s['title']) ?><?= $s['currency'] !== 'TRY' ? ' [' . e($s['currency']) . ']' : '' ?></option><?php endforeach ?></select></div>
    <div class="field"><label>Giriş deposu</label><select name="warehouse_id"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label>Fatura tarihi</label><input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>"></div>
    <div class="field"><label>Tedarikçi fatura no</label><input name="supplier_invoice_no"></div>
    <div class="field"><label>Kur (dövizli ise; boş = TCMB)</label><input name="fx_rate" placeholder="otomatik"></div>
  </div><p class="muted small">Dövizli tedarikçide birim fiyatlar tedarikçinin dövizinde girilir; kur boşsa fatura tarihinin TCMB döviz alış kuru otomatik alınır. Demiri TON biriminde girebilirsiniz; stok KG olarak artar, maliyet kg'a çevrilir.</p></div>
  <div class="card" id="line-editor" data-mode="purchase" data-can-price="1" data-products="<?= url('/products/search') ?>" data-preview="<?= url('/orders/preview') ?>">
    <h2>Satırlar</h2>
    <table class="lines"><thead><tr><th style="width:34%">Ürün</th><th>Birim</th><th class="num">Miktar</th><th class="num">Birim fiyat (KDV hariç)</th><th class="num">İsk. %</th><th class="num">KDV</th><th class="num">Matrah</th><th>Stok</th><th></th></tr></thead><tbody></tbody></table>
    <template id="line-tpl"><tr>
      <td><input class="p-input" list="product-list" autocomplete="off"><input type="hidden" class="pid" data-name="product_id"></td>
      <td><select class="unit" data-name="unit"></select></td><td><input class="num qty" data-name="qty" size="6"></td>
      <td><input class="num price" data-name="unit_price" size="9"></td><td><input class="num" data-name="discount_rate" size="4" value="0"></td>
      <td class="num vat muted"></td><td class="num total"></td><td class="stock muted small"></td><td><button type="button" class="btn sm danger del">×</button></td></tr></template>
    <datalist id="product-list"></datalist>
    <div class="actions" style="margin-top:8px"><button type="button" class="btn sm" id="add-line">+ Satır</button></div>
    <div class="row gd" style="margin-top:14px;max-width:520px"><div class="field"><label>Genel iskonto</label><select name="general_discount_type"><option value="rate">Oran (%)</option><option value="amount">Tutar</option></select></div><div class="field"><label>Değer</label><input name="general_discount_value" value="0"></div></div>
    <div class="field"><label>Not</label><input name="notes"></div>
    <div id="preview"></div>
    <button class="btn primary">Alış faturasını işle</button>
  </div>
</form>
