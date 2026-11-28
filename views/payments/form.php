<?php use App\Core\Csrf; ?>
<form method="post" class="card" action="<?= url('/payments/new') ?>">
  <?= Csrf::field() ?>
  <p class="muted small">Müşteri seçilirse <b>tahsilat</b> (cari alacaklanır), tedarikçi seçilirse <b>ödeme</b> (cari borçlanır) kaydedilir. Müşteri çeki portföye girer ve vadesiyle izlenir.</p>
  <div class="row">
    <div class="field" style="grid-column:span 2"><label>Cari *</label><select name="account_id" required><option value="">Seçin…</option>
      <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>" <?= $selected === (int) $a['id'] ? 'selected' : '' ?>><?= e(($a['type'] === 'customer' ? 'M ' : 'T ') . $a['code'] . ' — ' . $a['title']) ?><?= $a['currency'] !== 'TRY' ? ' [' . e($a['currency']) . ']' : '' ?></option><?php endforeach ?></select></div>
    <div class="field"><label>Yöntem *</label><select name="method" id="method"><option value="cash">Nakit</option><option value="transfer">Havale / EFT</option><option value="card">Kredi kartı</option><option value="cheque">Çek</option></select></div>
    <div class="field"><label>Tarih</label><input type="date" name="payment_date" value="<?= date('Y-m-d') ?>"></div>
  </div>
  <div class="row">
    <div class="field"><label>Tutar *</label><input name="amount" required inputmode="decimal"></div>
    <div class="field"><label>Ödeme dövizi</label><select name="currency"><option value="TRY">TL</option><option value="EUR">EUR</option></select></div>
    <div class="field"><label>Kur (dövizli cari; boş = TCMB)</label><input name="fx_rate" placeholder="otomatik"></div>
    <div class="field"><label>Açıklama</label><input name="description"></div>
  </div>
  <div class="row cheque-only">
    <div class="field"><label>Çek no</label><input name="cheque_no"></div>
    <div class="field"><label>Banka</label><input name="bank_name"></div>
    <div class="field"><label>Vade</label><input type="date" name="due_date"></div>
    <div class="field"><label>…veya portföydeki müşteri çekini ciro et (tedarikçiye)</label><select name="endorse_cheque_id"><option value="">—</option>
      <?php foreach ($portfolio as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['bank_name'] . ' ' . $c['cheque_no'] . ' · ' . trdate($c['due_date']) . ' · ' . money($c['amount']) . ' ₺ · ' . $c['account_title']) ?></option><?php endforeach ?></select></div>
  </div>
  <button class="btn primary">Kaydet</button>
</form>
