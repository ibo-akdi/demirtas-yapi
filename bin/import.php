<?php
declare(strict_types=1);

/**
 * Eski Excel verisini aktarır ve raporu docs/aktarim-raporu.md + storage/exports/*.csv olarak yazar.
 *   php bin/import.php [dosya.xlsx]
 * Tekrar çalıştırılabilir: ikinci çalıştırmada kayıtlar çoğalmaz, güncellenir.
 */
require __DIR__ . '/../src/bootstrap.php';

use App\Import\ImportReport;
use App\Import\LegacyImporter;

$file = $argv[1] ?? APP_ROOT . '/data/demirtas_eski_kayitlar.xlsx';
$res = (new LegacyImporter())->run($file, null);
echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";

$md = ImportReport::markdown($res['run_id']);
file_put_contents(APP_ROOT . '/docs/aktarim-raporu.md', $md);
file_put_contents(APP_ROOT . '/storage/exports/aktarim-raporu-' . $res['run_id'] . '.csv', ImportReport::csv($res['run_id']));
echo "Rapor: docs/aktarim-raporu.md\n";
