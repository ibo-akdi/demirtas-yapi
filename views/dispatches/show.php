<?php use App\Core\Csrf; ?>
<div class="card"><h2>İrsaliye <?= e($d['dispatch_no']) ?></h2>
  <dl class="dl"><dt>Müşteri</dt><dd><?= e($d['account_code'] . ' ' . $d['account_title']) ?></dd><dt>Sipariş</dt><dd><?= $d['order_id'] ? '<a href="' . url('/orders/' . $d['order_id']) . '">' . e($d['order_no']) . '</a>' : '—' ?></dd>
  <dt>Tarih / depo</dt><dd><?= trdate($d['dispatch_date']) ?> · <?= e($d['warehouse_name']) ?></dd><dt>Fatura</dt><dd><?= $d['invoice_id'] ? '<a href="' . url('/invoices/' . $d['invoice_id']) . '">' . e($d['invoice_no']) . '</a>' : 'Faturalanmadı' ?></dd></dl>
  <table style="margin-top:10px"><thead><tr><th>Ürün</th><th class="num">Miktar</th><th class="num">Temel birim</th></tr></thead><tbody>
  <?php foreach ($d['lines'] as $l): ?><tr><td><?= e($l['product_code'] . ' ' . $l['product_name']) ?></td><td class="num"><?= qty($l['qty']) ?> <?= e($l['unit']) ?></td><td class="num muted"><?= qty($l['qty_base']) ?></td></tr><?php endforeach ?></tbody></table>
</div>
<?php if (!$d['invoice_id'] && $canInvoice): ?>
<form method="post" class="card" action="<?= url('/invoices/from-dispatches') ?>" data-confirm="Fatura kesilsin ve müşteri carisi borçlandırılsın mı?">
  <?= Csrf::field() ?><h2>Faturalandır</h2>
  <input type="hidden" name="dispatch_ids[]" value="<?= (int) $d['id'] ?>">
  <?php if ($others): ?><p class="small">Aynı müşterinin faturalanmamış diğer irsaliyelerini de ekle:</p>
    <?php foreach ($others as $o): ?><label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="dispatch_ids[]" value="<?= (int) $o['id'] ?>"> <?= e($o['dispatch_no']) ?> (<?= trdate($o['dispatch_date']) ?>)</label><?php endforeach ?><?php endif ?>
  <div class="row" style="max-width:640px;margin-top:10px">
    <div class="field"><label>Fatura tarihi</label><input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>"></div>
    <div class="field"><label>Genel iskonto</label><select name="general_discount_type"><option value="order">Siparişteki oran</option><option value="none">Yok</option><option value="rate">Oran (%)</option><option value="amount">Tutar (TL)</option></select></div>
    <div class="field"><label>Değer</label><input name="general_discount_value" value="0"></div>
  </div>
  <button class="btn primary">Fatura kes</button>
  <p class="muted small">Stok irsaliyede düştü; fatura stoğu tekrar düşürmez. Fatura müşterinin carisini KDV dahil toplamla borçlandırır.</p>
</form>
<?php endif ?>
