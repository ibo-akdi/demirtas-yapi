<?php use App\Core\Csrf; ?>
<div class="card">
  <form method="post" action="<?= url('/assistant') ?>">
    <?= Csrf::field() ?>
    <div class="field"><label for="q">Sorunuzu yazın</label>
      <textarea id="q" name="question" rows="2" maxlength="500" placeholder="Bu ay en çok borcu olan 5 müşteri kim?"><?= e($question) ?></textarea></div>
    <div class="actions"><button class="btn primary">Sor</button>
      <div class="chips">
        <?php foreach (['Bu ay en çok borcu olan 5 müşteri kim?', 'Geçen haftaya göre çimento satışı ne durumda?', 'Kritik stoktaki ürünler hangileri?', 'Bu ay ne kadar tahsilat yaptık?', 'Önümüzdeki 30 günde vadesi gelen çekler'] as $s): ?>
          <button type="button" class="chip" data-fill="<?= e($s) ?>" data-target="#q"><?= e($s) ?></button>
        <?php endforeach ?></div></div>
  </form>
  <p class="muted small" style="margin-top:10px">Asistan yalnızca <b>veri okur</b>: ürettiği sorgu SELECT denetiminden, salt-okunur veritabanı kullanıcısından ve READ ONLY transaction'dan geçer; kayıt silemez veya değiştiremez.
    Mod: <?= $llm ? '<span class="badge b-ok">LLM bağlı</span>' : '<span class="badge b-warn">LLM anahtarı yok — kural tabanlı mod</span>' ?></p>
</div>
<?php if ($result): ?>
<div class="card">
  <?php if (!empty($result['notice'])): ?><div class="flash warning"><?= e($result['notice']) ?></div><?php endif ?>
  <div class="answer"><?= e($result['answer']) ?></div>
  <?php if ($result['rows']): ?>
    <div class="tbl" style="margin-top:14px"><table><thead><tr><?php foreach (array_keys($result['rows'][0]) as $k): ?><th><?= e($k) ?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($result['rows'] as $r): ?><tr><?php foreach ($r as $v): ?><td class="<?= is_numeric($v) ? 'num' : '' ?>"><?= is_numeric($v) && str_contains((string) $v, '.') ? money($v) : e($v) ?></td><?php endforeach ?></tr><?php endforeach ?>
    </tbody></table></div>
  <?php endif ?>
  <?php if ($result['sql']): ?><details style="margin-top:12px"><summary class="muted small">Çalıştırılan sorgu (<?= e($result['mode']) ?>)</summary><pre class="sql"><?= e($result['sql']) ?></pre></details><?php endif ?>
</div>
<?php endif ?>
