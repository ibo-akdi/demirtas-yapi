<?php $cur = $i['currency'] === 'TRY' ? '₺' : $i['currency']; ?>
<div class="actions noprint" style="margin-bottom:12px">
  <?php if ($i['direction'] === 'sales'): ?><a class="btn primary" href="<?= url('/invoices/' . $i['id'] . '/ubl.xml') ?>">e-Fatura XML (UBL-TR 1.2) ↓</a><?php endif ?>
  <button type="button" class="btn" data-print>Yazdır</button>
  <a class="btn" href="<?= url('/accounts/' . $i['account_id']) ?>">Cariye git</a>
</div>
<div class="card">
  <div class="grid g2">
    <div><h2><?= $i['direction'] === 'sales' ? 'SATIŞ FATURASI' : 'ALIŞ FATURASI' ?> · <?= e($i['invoice_no']) ?></h2>
      <dl class="dl"><dt>Tarih</dt><dd><?= trdate($i['invoice_date']) ?> <?= e(substr($i['invoice_time'], 0, 5)) ?></dd><dt>Vade</dt><dd><?= trdate($i['due_date']) ?></dd>
      <dt>Profil / ETTN</dt><dd><?= e($i['profile']) ?> · <span class="small muted"><?= e($i['uuid']) ?></span></dd>
      <?php if ($i['supplier_invoice_no']): ?><dt>Tedarikçi belge no</dt><dd><?= e($i['supplier_invoice_no']) ?></dd><?php endif ?>
      <?php if ($i['currency'] !== 'TRY'): ?><dt>Döviz / kur</dt><dd><?= e($i['currency']) ?> · TCMB <?= money($i['fx_rate'], 4) ?></dd><?php endif ?>
      <?php if ($i['dispatches']): ?><dt>İrsaliyeler</dt><dd><?php foreach ($i['dispatches'] as $d): ?><a href="<?= url('/dispatches/' . $d['id']) ?>"><?= e($d['dispatch_no']) ?></a> <?php endforeach ?></dd><?php endif ?></dl></div>
    <div><h3>Cari</h3><b><?= e($i['account_title']) ?></b><br><span class="small">VKN/TCKN <?= e($i['tax_number'] ?: '—') ?> · <?= e($i['tax_office']) ?><br><?= e($i['district']) ?> / <?= e($i['city']) ?></span></div>
  </div>
  <table style="margin-top:14px"><thead><tr><th>#</th><th>Ürün</th><th class="num">Miktar</th><th class="num">Birim fiyat</th><th class="num">Brüt</th><th class="num">Satır isk.</th><th class="num">Genel isk. payı</th><th class="num">Matrah</th><th class="num">KDV</th></tr></thead><tbody>
  <?php foreach ($i['lines'] as $l): ?><tr><td><?= (int) $l['line_no'] ?></td><td><?= e($l['product_code']) ?> <?= e($l['description']) ?></td><td class="num"><?= qty($l['qty']) ?> <?= e($l['unit']) ?></td>
    <td class="num"><?= money($l['unit_price'], 4) ?></td><td class="num"><?= money($l['gross_amount']) ?></td><td class="num"><?= (float) $l['discount_rate'] ? '%' . money($l['discount_rate']) . ' = ' . money($l['discount_amount']) : '' ?></td>
    <td class="num"><?= money($l['general_discount_share']) ?></td><td class="num"><?= money($l['net_amount']) ?></td><td class="num">%<?= (int) $l['vat_rate'] ?> <?= money($l['vat_amount']) ?></td></tr><?php endforeach ?></tbody></table>
  <table class="totals" style="margin-top:10px">
    <tr><td>Brüt toplam</td><td class="num"><?= money($i['gross_total']) ?></td></tr>
    <tr><td>Satır iskontoları</td><td class="num">−<?= money($i['line_discount_total']) ?></td></tr>
    <tr><td>Genel iskonto <?= $i['general_discount_type'] === 'rate' ? '(%' . money($i['general_discount_value']) . ')' : '' ?></td><td class="num">−<?= money($i['general_discount_total']) ?></td></tr>
    <tr><td>KDV matrahı</td><td class="num"><?= money($i['net_total']) ?></td></tr>
    <?php foreach ($i['vat_breakdown'] as $rate => $b): ?><tr><td>KDV %<?= (int) $rate ?> <span class="muted small">(matrah <?= money($b['base']) ?>)</span></td><td class="num"><?= money($b['vat']) ?></td></tr><?php endforeach ?>
    <tr class="big"><td>Ödenecek</td><td class="num"><?= money($i['payable_total']) ?> <?= e($cur) ?></td></tr>
  </table>
  <p class="small muted">Yalnız: <?= e(App\Domain\UblInvoiceBuilder::amountInWords($i['payable_total'])) ?></p>
</div>
