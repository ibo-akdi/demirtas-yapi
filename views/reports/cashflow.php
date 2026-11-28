<form class="filters" method="get"><div class="field"><label>Gün sayısı</label><input type="number" name="days" min="7" max="90" value="<?= (int) $days ?>"></div><button class="btn">Göster</button></form>
<div class="grid g4">
  <div class="kpi ok"><div class="l">Beklenen giriş</div><div class="v"><?= money($cf['total_in']) ?> ₺</div></div>
  <div class="kpi bad"><div class="l">Beklenen çıkış</div><div class="v"><?= money($cf['total_out']) ?> ₺</div></div>
  <div class="kpi"><div class="l">Net</div><div class="v"><?= money($cf['net']) ?> ₺</div></div>
  <div class="kpi warn"><div class="l">Vadesi geçmiş (dahil edilmedi)</div><div class="v" style="font-size:15px">Alacak <?= money($cf['overdue_receivable']) ?><br>Borç <?= money($cf['overdue_payable']) ?></div></div>
</div>
<div class="card" style="margin-top:16px">
  <p class="muted small">Girişler: portföydeki müşteri çeklerinin vadesi + açık satış faturalarının kalan tutarının vadesi. Çıkışlar: verdiğimiz çekler + açık alış faturaları. Çekle kapanmış fatura çifte sayılmaz. Vadesi geçmiş alacakların ne zaman tahsil edileceği belirsiz olduğu için günlük seriye katılmadı.</p>
  <div class="tbl"><table><thead><tr><th>Tarih</th><th class="num">Çek girişi</th><th class="num">Fatura tahsili</th><th class="num">Verilen çek</th><th class="num">Fatura ödemesi</th><th class="num">Net</th><th class="num">Kümülatif</th></tr></thead><tbody>
  <?php foreach ($cf['rows'] as $r): ?>
    <tr><td><?= trdate($r['date']) ?> <span class="muted small"><?= ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'][(int) date('w', strtotime($r['date']))] ?></span></td>
    <td class="num"><?= money($r['in_cheque']) ?></td><td class="num"><?= money($r['in_invoice']) ?></td><td class="num"><?= money($r['out_cheque']) ?></td><td class="num"><?= money($r['out_invoice']) ?></td>
    <td class="num"><?= money($r['net']) ?></td><td class="num"><b><?= money($r['cumulative']) ?></b></td></tr>
  <?php endforeach ?></tbody></table></div>
</div>
