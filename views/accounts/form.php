<?php use App\Core\Csrf; $v = fn($k, $d = '') => e(old($k, $a[$k] ?? $d)); ?>
<form method="post" class="card">
  <?= Csrf::field() ?>
  <div class="row">
    <div class="field" style="grid-column:span 2"><label>Ünvan *</label><input name="title" required value="<?= $v('title') ?>"></div>
    <div class="field"><label>Tip *</label><select name="type"><option value="customer" <?= ($a['type'] ?? '') === 'customer' ? 'selected' : '' ?>>Müşteri</option><option value="supplier" <?= ($a['type'] ?? '') === 'supplier' ? 'selected' : '' ?>>Tedarikçi</option></select></div>
    <div class="field"><label>Döviz</label><select name="currency"><?php foreach (['TRY', 'EUR', 'USD'] as $c): ?><option <?= ($a['currency'] ?? 'TRY') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach ?></select></div>
  </div>
  <div class="row">
    <div class="field"><label>VKN / TCKN</label><input name="tax_number" value="<?= $v('tax_number') ?>" inputmode="numeric" maxlength="11"></div>
    <div class="field"><label>Vergi dairesi</label><input name="tax_office" value="<?= $v('tax_office') ?>"></div>
    <div class="field"><label>Telefon</label><input name="phone" value="<?= $v('phone') ?>"></div>
    <div class="field"><label>E-posta</label><input name="email" type="email" value="<?= $v('email') ?>"></div>
  </div>
  <div class="row">
    <div class="field" style="grid-column:span 2"><label>Adres</label><input name="address" value="<?= $v('address') ?>"></div>
    <div class="field"><label>İlçe</label><input name="district" value="<?= $v('district') ?>"></div>
    <div class="field"><label>İl</label><input name="city" value="<?= $v('city') ?>"></div>
  </div>
  <div class="row">
    <div class="field"><label>Risk limiti (TL)</label><input name="risk_limit" value="<?= $v('risk_limit') ?>" placeholder="boş = tanımsız (onay gerekir)"></div>
    <div class="field"><label style="display:flex;gap:6px;align-items:center;margin-top:22px"><input type="checkbox" name="risk_unlimited" value="1" <?= !empty($a['risk_unlimited']) ? 'checked' : '' ?>> Limitsiz</label></div>
    <div class="field"><label>Vade (gün)</label><input name="payment_term_days" type="number" min="0" value="<?= $v('payment_term_days', 30) ?>"></div>
    <div class="field"><label>Satışçı</label><select name="salesperson_id"><option value="">—</option><?php foreach ($salespeople as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) ($a['salesperson_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div class="row">
    <div class="field"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="sales_blocked" value="1" <?= !empty($a['sales_blocked']) ? 'checked' : '' ?>> Satış blokesi</label><input name="block_reason" value="<?= $v('block_reason') ?>" placeholder="Bloke nedeni"></div>
    <div class="field"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="e_invoice_registered" value="1" <?= !empty($a['e_invoice_registered']) ? 'checked' : '' ?>> e-Fatura mükellefi</label></div>
    <div class="field"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" <?= !empty($a['is_active']) ? 'checked' : '' ?>> Aktif</label></div>
  </div>
  <div class="field"><label>Not</label><textarea name="notes" rows="2"><?= $v('notes') ?></textarea></div>
  <button class="btn primary">Kaydet</button>
</form>
