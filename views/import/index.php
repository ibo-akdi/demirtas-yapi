<?php use App\Core\Csrf; use App\Core\Money; use App\Import\ImportReport; $s = $run['summary'] ?? null; ?>
<form method="post" class="card" enctype="multipart/form-data" action="<?= url('/import') ?>" data-confirm="Aktarım çalıştırılsın mı? (Tekrar çalıştırılabilir: kayıtlar çoğalmaz, güncellenir.)">
  <?= Csrf::field() ?>
  <div class="actions"><input type="file" name="file" accept=".xlsx" style="max-width:320px"><button class="btn primary">Aktarımı çalıştır</button>
  <span class="muted small">Dosya seçilmezse repodaki <code>data/demirtas_eski_kayitlar.xlsx</code> kullanılır.</span></div>
</form>
<?php if ($s): ?>
<div class="grid g4">
  <div class="kpi"><div class="l">Cariler</div><div class="v"><?= (int) $s['accounts']['read'] ?> satır</div><div class="s"><?= (int) $s['accounts']['inserted'] ?> yeni · <?= (int) $s['accounts']['updated'] ?> güncel · <?= (int) $s['accounts']['merged'] ?> birleştirildi</div></div>
  <div class="kpi"><div class="l">Ürünler</div><div class="v"><?= (int) $s['products']['read'] ?> satır</div><div class="s"><?= (int) $s['products']['inserted'] ?> yeni · <?= (int) $s['products']['updated'] ?> güncel</div></div>
  <?php foreach ($s['reconciliation'] as $cur => $r): ?>
  <div class="kpi <?= $r['match'] ? 'ok' : 'bad' ?>"><div class="l">Mutabakat <?= e($cur) ?></div><div class="v" style="font-size:16px"><?= $r['match'] ? '✓ Excel = Sistem' : '✗ fark var' ?></div><div class="s">Borç <?= money($r['system_debit']) ?> · Alacak <?= money($r['system_credit']) ?></div></div>
  <?php endforeach ?>
</div>
<div class="card" style="margin-top:16px">
  <form class="filters" method="get"><input type="hidden" name="run" value="<?= (int) $run['id'] ?>">
    <div class="field"><label>Sayfa</label><select name="sheet"><option value="">Tümü</option><option <?= $f['sheet'] === 'Cariler' ? 'selected' : '' ?>>Cariler</option><option <?= $f['sheet'] === 'Ürünler' ? 'selected' : '' ?>>Ürünler</option></select></div>
    <div class="field"><label>Durum</label><select name="sev"><option value="">Tümü</option><?php foreach (ImportReport::SEV as $k => $l): ?><option value="<?= $k ?>" <?= $f['sev'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></div>
    <button class="btn">Filtrele</button><a class="btn" href="<?= url('/import/report.csv', ['run' => $run['id']]) ?>">CSV indir</a>
    <span class="muted small">Çalıştırma #<?= (int) $run['id'] ?> · <?= e($run['started_at']) ?> · <?= count($issues) ?> kayıt</span>
  </form>
  <div class="tbl"><table><thead><tr><th>Sayfa</th><th class="num">Satır</th><th>Kod</th><th>Durum</th><th>Alan</th><th>Eski</th><th>Yeni</th><th>Gerekçe</th></tr></thead><tbody>
  <?php $cls = ['rejected' => 'b-bad', 'fixed' => 'b-info', 'warning' => 'b-warn']; foreach ($issues as $i): ?>
    <tr><td><?= e($i['sheet']) ?></td><td class="num"><?= (int) $i['row_no'] ?></td><td class="nowrap"><?= e($i['record_key']) ?></td><td><span class="badge <?= $cls[$i['severity']] ?>"><?= e(ImportReport::SEV[$i['severity']]) ?></span></td>
    <td><?= e($i['field']) ?></td><td class="small"><?= e($i['original_value']) ?></td><td class="small"><?= e($i['new_value']) ?></td><td class="small"><?= e($i['message']) ?></td></tr>
  <?php endforeach ?></tbody></table></div>
</div>
<?php endif ?>
