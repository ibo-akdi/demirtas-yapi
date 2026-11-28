<?php
declare(strict_types=1);

/**
 * TCMB günlük kurlarını çeker. Cron (hafta içi, TCMB 15:30'da yayınlar):
 *   45 15 * * 1-5  php /path/bin/fetch_rates.php
 */
require __DIR__ . '/../src/bootstrap.php';

$date = $argv[1] ?? date('Y-m-d');
try {
    $r = App\Domain\ExchangeRateService::fetch($date);
    echo "TCMB bülten {$r['date']} -> " . json_encode($r['rates']) . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Kur alınamadı: ' . $e->getMessage() . "\n");
    exit(1);
}
