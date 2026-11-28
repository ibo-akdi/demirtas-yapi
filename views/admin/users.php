<?php use App\Core\Csrf; use App\Core\Rbac; ?>
<div class="card"><table><thead><tr><th>Kullanıcı adı</th><th>Ad</th><th>Rol</th><th>Durum</th><th>Son giriş</th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td><?= e($u['username']) ?></td><td><?= e($u['full_name']) ?></td><td><?= e(Rbac::ROLES[$u['role']]) ?></td><td><?= $u['is_active'] ? '<span class="badge b-ok">aktif</span>' : '<span class="badge">pasif</span>' ?></td><td class="small muted"><?= e($u['last_login_at']) ?></td></tr><?php endforeach ?></tbody></table></div>
<form method="post" class="card"><?= Csrf::field() ?><h2>Kullanıcı ekle / parolasını değiştir</h2>
  <div class="row"><div class="field"><label>Kullanıcı adı</label><input name="username" required pattern="[a-z0-9_.]{3,30}"></div><div class="field"><label>Ad soyad</label><input name="full_name" required></div>
  <div class="field"><label>Rol</label><select name="role"><?php foreach (Rbac::ROLES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach ?></select></div>
  <div class="field"><label>Parola (min 10, harf+rakam)</label><input name="password" type="password" required minlength="10" autocomplete="new-password"></div>
  <div class="field"><label style="display:flex;gap:6px;align-items:center;margin-top:22px"><input type="checkbox" name="is_active" value="1" checked> Aktif</label></div></div>
  <button class="btn primary">Kaydet</button> <span class="muted small">Parola değişince kullanıcının mobil oturumları iptal edilir.</span>
</form>
