<?php
use App\Core\Csrf;
$isInvoice = $mode === 'invoice';
$action = $isInvoice ? url('/invoices/new') : url('/orders/new');
?>
<form method="post" action="<?= $action ?>">
  <?= Csrf::field() ?>
  <?php if (!$isInvoice): ?><input type="hidden" name="client_uuid" value="<?= e(App\Domain\Sequence::uuid()) ?>"><?php endif ?>
  <div class="card">
    <div class="row">
      <div class="field" style="grid-column:span 2"><label>Müşteri *</label>
        <select name="account_id" id="account_id" required><option value="">Seçin…</option>
        <?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $selected === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['code'] . ' — ' . $c['title']) ?><?= $c['sales_blocked'] ? ' [BLOKELİ]' : '' ?></option><?php endforeach ?></select></div>
      <div class="field"><label>Depo</label><select name="warehouse_id"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach ?></select></div>
      <?php if ($isInvoice): ?><div class="field"><label>Fatura tarihi</label><input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>"></div><?php endif ?>
    </div>
    <?php if ($isInvoice): ?><p class="muted small">İrsaliyesiz fatura: kaydedildiğinde stok fatura anında düşer ve müşteri carisi borçlanır.</p><?php endif ?>
  </div>

  <div class="card" id="line-editor" data-mode="<?= e($mode) ?>" data-can-price="<?= $canPrice ? '1' : '0' ?>" data-products="<?= url('/products/search') ?>" data-preview="<?= url('/orders/preview') ?>">
    <h2>Satırlar</h2>
    <table class="lines"><thead><tr><th style="width:34%">Ürün</th><th>Birim</th><th class="num">Miktar</th><th class="num">Birim fiyat (KDV hariç)</th><th class="num">İsk. %</th><th class="num">KDV</th><th class="num">Matrah</th><th>Stok</th><th></th></tr></thead><tbody></tbody></table>
    <template id="line-tpl"><tr>
      <td><input class="p-input" list="product-list" placeholder="Kod veya ad" autocomplete="off"><input type="hidden" class="pid" data-name="product_id"></td>
      <td><select class="unit" data-name="unit"></select></td>
      <td><input class="num qty" data-name="qty" inputmode="decimal" size="6"></td>
      <td><input class="num price" data-name="unit_price" inputmode="decimal" size="9"></td>
      <td><input class="num" data-name="discount_rate" inputmode="decimal" size="4" value="0"></td>
      <td class="num vat muted"></td><td class="num total"></td><td class="stock muted small"></td>
      <td><button type="button" class="btn sm danger del">×</button></td></tr></template>
    <datalist id="product-list"></datalist>
    <div class="actions" style="margin-top:8px"><button type="button" class="btn sm" id="add-line">+ Satır</button></div>
    <div class="row gd" style="margin-top:14px;max-width:520px">
      <?php if ($isInvoice): ?>
        <div class="field"><label>Genel (fatura altı) iskonto</label><select name="general_discount_type"><option value="rate">Oran (%)</option><option value="amount">Tutar (TL)</option></select></div>
      <?php else: ?><input type="hidden" name="general_discount_type" value="rate"><?php endif ?>
      <div class="field"><label><?= $isInvoice ? 'Değer' : 'Genel iskonto (%)' ?></label><input name="general_discount_value" value="0" inputmode="decimal"></div>
    </div>
    <div class="field"><label>Not</label><input name="notes" maxlength="500"></div>
    <div id="preview"></div>
    <div class="actions" style="margin-top:12px"><button class="btn primary"><?= $isInvoice ? 'Faturayı kes' : 'Siparişi kaydet' ?></button>
      <?php if (!$canPrice): ?><span class="muted small">Satışçı liste fiyatını değiştiremez; satır iskontosu verebilir.</span><?php endif ?></div>
  </div>
</form>
