<?php use App\Core\Money; use App\Core\Rbac; ?>
<form class="filters" method="get">
  <div class="field" style="min-width:260px"><label>Ara</label><input name="q" value="<?= e($f['q']) ?>" placeholder="Ünvan, kod, VKN"></div>
  <div class="field"><label>Tip</label><select name="type"><option value="">Tümü</option>
    <option value="customer" <?= $f['type'] === 'customer' ? 'selected' : '' ?>>Müşteri</option><option value="supplier" <?= $f['type'] === 'supplier' ? 'selected' : '' ?>>Tedarikçi</option></select></div>
  <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="all" value="1" <?= $f['all'] ? 'checked' : '' ?>> Pasifleri de göster</label>
  <button class="btn">Filtrele</button>
  <?php if (Rbac::can($user, 'accounts.edit')): ?><a class="btn primary" href="<?= url('/accounts/new') ?>">+ Yeni cari</a><?php endif ?>
</form>
<div class="card">
  <div class="tbl"><table><thead><tr><th>Kod</th><th>Ünvan</th><th>Tip</th><th>İl / İlçe</th><th>Satışçı</th><th class="num">Bakiye</th><th class="num">Risk limiti</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): $b = Money::toInt($r['balance'], 2); ?>
    <tr><td class="nowrap"><?= e($r['code']) ?></td><td><a href="<?= url('/accounts/' . $r['id']) ?>"><?= e($r['title']) ?></a></td>
    <td><?= e(status_label($r['type'])) ?></td><td class="muted"><?= e($r['city']) ?> / <?= e($r['district']) ?></td><td class="muted"><?= e($r['salesperson_name']) ?></td>
    <td class="num"><?= money(Money::toStr(abs($b), 2)) ?> <?= e($r['currency'] === 'TRY' ? '₺' : $r['currency']) ?> <span class="muted"><?= $b > 0 ? 'B' : ($b < 0 ? 'A' : '') ?></span></td>
    <td class="num"><?= $r['risk_unlimited'] ? 'limitsiz' : ($r['risk_limit'] !== null ? money($r['risk_limit']) : ($r['type'] === 'customer' ? '<span class="badge b-warn">tanımsız</span>' : '')) ?></td>
    <td><?= $r['sales_blocked'] ? '<span class="badge b-bad">blokeli</span>' : '' ?><?= !$r['is_active'] ? ' <span class="badge">pasif</span>' : '' ?></td></tr>
  <?php endforeach ?>
  </tbody></table></div>
  <p class="muted small"><?= count($rows) ?> kayıt. B = bize borçlu, A = alacaklı.</p>
</div>
