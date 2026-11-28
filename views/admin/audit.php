<form class="filters" method="get">
  <div class="field"><label>Kullanıcı</label><select name="user"><option value="">Tümü</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($_GET['user'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['full_name']) ?></option><?php endforeach ?></select></div>
  <div class="field"><label>Kayıt türü</label><input name="entity" value="<?= e($_GET['entity'] ?? '') ?>" placeholder="order, invoice, account…"></div>
  <div class="field"><label>İşlem</label><select name="action"><option value="">Tümü</option><?php foreach (['create', 'update', 'delete', 'approve', 'reject', 'login', 'login_failed', 'forbidden', 'import', 'ai_query'] as $a): ?><option <?= ($_GET['action'] ?? '') === $a ? 'selected' : '' ?>><?= $a ?></option><?php endforeach ?></select></div>
  <button class="btn">Filtrele</button>
</form>
<div class="card"><div class="tbl"><table><thead><tr><th>Zaman</th><th>Kullanıcı</th><th>İşlem</th><th>Kayıt</th><th>Değişiklik</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td class="nowrap small"><?= e(substr($r['created_at'], 0, 19)) ?></td><td><?= e($r['full_name'] ?? 'sistem') ?></td><td><span class="badge"><?= e($r['action']) ?></span></td><td class="nowrap"><?= e($r['entity']) ?> #<?= e($r['entity_id']) ?></td>
  <td class="small"><?php if ($r['old_values']): ?><span class="muted">önce:</span> <?= e(mb_strimwidth($r['old_values'], 0, 220, '…')) ?><br><?php endif ?><?php if ($r['new_values']): ?><span class="muted">sonra:</span> <?= e(mb_strimwidth($r['new_values'], 0, 260, '…')) ?><?php endif ?></td>
  <td class="small muted"><?= e($r['ip']) ?></td></tr>
<?php endforeach ?></tbody></table></div></div>
