<?php use App\Core\Csrf; ?>
<form method="post" class="filters" action="<?= url('/rates/fetch') ?>"><?= Csrf::field() ?>
  <div class="field"><label>Tarih</label><input type="date" name="date" value="<?= date('Y-m-d') ?>"></div><button class="btn primary">TCMB'den çek</button>
  <span class="muted small">Kaynak: tcmb.gov.tr/kurlar (today.xml / YYYYAA/GGAAYYYY.xml). Hafta sonu/tatilde önceki iş gününün bülteni kullanılır. Günlük otomatik çekim: <code>php bin/fetch_rates.php</code> (cron 15:45).</span></form>
<div class="card"><table><thead><tr><th>Tarih</th><th>Bülten tarihi</th><th>Döviz</th><th class="num">Döviz alış</th><th class="num">Döviz satış</th><th>Alındı</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= trdate($r['rate_date']) ?></td><td class="muted"><?= trdate($r['bulletin_date']) ?></td><td><?= e($r['currency']) ?></td><td class="num"><?= money($r['forex_buying'], 4) ?></td><td class="num"><?= money($r['forex_selling'], 4) ?></td><td class="small muted"><?= e($r['fetched_at']) ?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="6" class="muted">Kayıtlı kur yok.</td></tr><?php endif ?></tbody></table></div>
