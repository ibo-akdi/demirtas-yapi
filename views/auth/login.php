<?php use App\Core\Csrf; ?>
<div class="login">
  <div class="card">
    <div class="brand" style="color:var(--ink);padding:0 0 14px"><div class="logo">D</div><div>Demirtaş Yapı Market<small style="color:var(--muted)">Ön muhasebe · Stok · Saha satış</small></div></div>
    <?php foreach (flash() as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach ?>
    <form method="post" action="<?= url('/login') ?>" autocomplete="on">
      <?= Csrf::field() ?>
      <div class="field"><label for="u">Kullanıcı adı</label><input id="u" name="username" required autofocus autocomplete="username"></div>
      <div class="field"><label for="p">Parola</label><input id="p" type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn primary" style="width:100%;justify-content:center">Giriş yap</button>
    </form>
  </div>
</div>
