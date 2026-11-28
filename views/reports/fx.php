<?php use App\Core\Csrf; use App\Core\Money; ?>
<form class="filters" method="get"><div class="field"><label>Değerleme tarihi</label><input type="date" name="date" value="<?= e($date) ?>"></div><button class="btn">Hesapla</button>
<a class="btn" href="<?= url('/rates') ?>">TCMB kurları</a></form>
<div class="card">
  <p class="muted small">Kur farkı = kayıtlı TL karşılıkları toplamı − (döviz bakiyesi × TCMB döviz alış kuru). Tedarikçide pozitif değer: borcumuzun TL değeri arttı (kur farkı gideri / zarar). "İşle" cariye yalnız TL tutarlı bir kur farkı hareketi yazar; döviz bakiyesi değişmez.</p>
  <table><thead><tr><th>Cari</th><th>Döviz</th><th class="num">Döviz bakiyesi</th><th class="num">Kayıtlı TL</th><th class="num">Kur</th><th class="num">Güncel TL</th><th class="num">Kur farkı</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): $d = $r['fx_diff'] !== null ? Money::toInt($r['fx_diff'], 2) : null; ?>
    <tr><td><a href="<?= url('/accounts/' . $r['id']) ?>"><?= e($r['title']) ?></a> <span class="muted small"><?= e($r['code']) ?></span></td><td><?= e($r['currency']) ?></td>
    <td class="num"><?= money($r['balance_fx']) ?></td><td class="num"><?= money($r['booked_try']) ?></td><td class="num"><?= $r['rate'] ? money($r['rate'], 4) : '<span class="badge b-warn">kur yok</span>' ?></td>
    <td class="num"><?= $r['current_try'] !== null ? money($r['current_try']) : '-' ?></td>
    <td class="num"><?= $d === null ? '-' : '<b class="' . ($d > 0 ? '' : '') . '">' . money($r['fx_diff']) . '</b> ' . ($d > 0 ? '<span class="badge b-bad">zarar</span>' : ($d < 0 ? '<span class="badge b-ok">kâr</span>' : '')) ?></td>
    <td><?php if ($d): ?><form method="post" class="inline" action="<?= url('/reports/fx/' . $r['id'] . '/post') ?>" data-confirm="Kur farkı cariye işlensin mi?"><?= Csrf::field() ?><input type="hidden" name="date" value="<?= e($date) ?>"><button class="btn sm">İşle</button></form><?php endif ?></td></tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted">Dövizli cari yok.</td></tr><?php endif ?></tbody></table>
</div>
