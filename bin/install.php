<?php
declare(strict_types=1);

/**
 * Kurulum: şemayı uygular, görünümleri oluşturur, depoları ve deneme kullanıcılarını ekler.
 *   php bin/install.php            (mevcut veriye dokunmaz; CREATE IF NOT EXISTS)
 *   php bin/install.php --fresh    (TÜM tabloları siler ve yeniden kurar — dikkat!)
 */
require __DIR__ . '/../src/bootstrap.php';

use App\Core\Db;

$fresh = in_array('--fresh', $argv, true);
$pdo = Db::pdo();

if ($fresh) {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pdo->query("SELECT table_name, table_type FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchAll() as $t) {
        $name = $t['table_name'] ?? $t['TABLE_NAME'];
        $type = $t['table_type'] ?? $t['TABLE_TYPE'];
        $pdo->exec(($type === 'VIEW' ? 'DROP VIEW ' : 'DROP TABLE ') . "`$name`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    echo "Tüm tablolar silindi.\n";
}

foreach (['schema.sql', 'views.sql'] as $f) {
    $sql = file_get_contents(APP_ROOT . '/database/' . $f);
    // basit bölücü: ; ile biten satırlar (şemada saklı yordam yok)
    foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
        $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
        if ($stmt !== '') {
            $pdo->exec($stmt);
        }
    }
    echo "$f uygulandı.\n";
}

Db::exec("INSERT IGNORE INTO warehouses (code, name) VALUES ('MRK','Merkez Depo'), ('OSB','Organize Sanayi Depo')");

// Deneme kullanıcıları. Parolalar .env'den okunur; yoksa varsayılan deneme parolaları.
$demoPass = App\Core\Env::get('DEMO_PASSWORD', 'Demirtas2026!');
$users = [
    ['patron', 'Hüseyin Demirtaş', 'patron'],
    ['muhasebe', 'Ayşe Kılınç', 'muhasebe'],
    ['depo', 'Kemal Arslan', 'depo'],
    ['emre', 'Emre Doğan', 'satisci'],
    ['mehmet', 'Mehmet Kaya', 'satisci'],
    ['serkan', 'Serkan Öztürk', 'satisci'],
    ['ahmet', 'Ahmet Yılmaz', 'satisci'],
];
foreach ($users as [$u, $name, $role]) {
    if (!Db::value('SELECT id FROM users WHERE username = ?', [$u])) {
        Db::insert('users', ['username' => $u, 'password_hash' => password_hash($demoPass, PASSWORD_DEFAULT), 'full_name' => $name, 'role' => $role]);
        echo "Kullanıcı: $u ($role)\n";
    }
}
$defaults = [
    'company_title' => 'Demirtaş Yapı Market İnşaat Malzemeleri Tic. Ltd. Şti.',
    'company_vkn' => '2950000005',
    'company_tax_office' => 'Sivas Kale',
    'company_address' => 'Organize Sanayi Bölgesi 3. Cadde No:12',
    'company_district' => 'Merkez',
    'company_city' => 'Sivas',
    'company_phone' => '+903462250000',
    'company_email' => 'muhasebe@demirtasyapi.com.tr',
    'invoice_prefix' => 'DMR',
    'fx_rate_type' => 'forex_buying',
];
foreach ($defaults as $k => $v) {
    Db::exec('INSERT IGNORE INTO settings (`key`, `value`) VALUES (?, ?)', [$k, $v]);
}
echo "Kurulum tamam.\n";
