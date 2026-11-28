<div class="card"><p class="muted small">Tanıtım sitesindeki demo formundan gelen talepler (utm_* ile kampanya kaynağı).</p>
<div class="tbl"><table><thead><tr><th>Tarih</th><th>Ad</th><th>Firma</th><th>Telefon</th><th>E-posta</th><th>İl</th><th>Kaynak</th><th>Mesaj</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="small nowrap"><?= e($r['created_at']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['company']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['city']) ?></td>
<td class="small"><?= e(trim($r['utm_source'] . ' / ' . $r['utm_medium'] . ' / ' . $r['utm_campaign'], ' /')) ?></td><td class="small"><?= e($r['message']) ?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="8" class="muted">Henüz talep yok.</td></tr><?php endif ?></tbody></table></div></div>
