<?php
declare(strict_types=1);

/**
 * DEMO verisi (isteğe bağlı). Aktarılmış gerçek açılış verisinin üzerine, Kasım 2026'da
 * yaşanmış gibi tipik bir iş akışı oluşturur. Tüm kayıtlar SERVİSLER üzerinden yazılır
 * (doğrudan SQL yok) — yani demo verisi de aynı hesap/stok/cari kurallarından geçer.
 *   php bin/seed_demo.php
 * Temiz başlangıç: php bin/install.php --fresh && php bin/import.php
 */
require __DIR__ . '/../src/bootstrap.php';

use App\Core\Auth;
use App\Core\Db;
use App\Domain\DispatchService;
use App\Domain\InvoiceService;
use App\Domain\OrderService;
use App\Domain\PaymentService;
use App\Domain\StockService;

if (Db::value("SELECT COUNT(*) FROM invoices")) {
    exit("Faturalar zaten var; demo verisi yalnızca boş sisteme yüklenir.\n");
}

$u = fn(string $username) => Db::one('SELECT id, username, full_name, role FROM users WHERE username = ?', [$username]);
$patron = $u('patron');
$muh = $u('muhasebe');
$depo = $u('depo');
$p = fn(string $code) => (int) Db::value('SELECT id FROM products WHERE code = ?', [$code]);
$acc = fn(string $code) => (int) Db::value('SELECT id FROM accounts WHERE code = ?', [$code]);

// ---- TCMB kurları (tcmb.gov.tr'den alınmış gerçek bülten değerleri)
foreach ([['2026-11-05', '56.151300', '56.252400', '2026-11-05'], ['2026-11-27', '55.505800', '55.605800', '2026-11-27'], ['2026-11-28', '55.505800', '55.605800', '2026-11-27']] as [$d, $b, $s, $bul]) {
    Db::exec("REPLACE INTO exchange_rates (rate_date, currency, forex_buying, forex_selling, bulletin_date) VALUES (?, 'EUR', ?, ?, ?)", [$d, $b, $s, $bul]);
}

// Limiti müsait müşteriler (satışçıya göre)
$pick = function (string $salesperson, int $n) {
    return array_column(Db::all(
        "SELECT a.id FROM accounts a JOIN users u ON u.id = a.salesperson_id
         LEFT JOIN account_movements m ON m.account_id = a.id
         WHERE a.type='customer' AND a.is_active=1 AND a.sales_blocked=0 AND u.username = ? AND (a.risk_unlimited=1 OR a.risk_limit >= 100000)
         GROUP BY a.id HAVING MAX(a.risk_unlimited)=1 OR (MAX(a.risk_limit) - COALESCE(SUM(m.debit_try - m.credit_try),0)) > 90000
         ORDER BY a.id LIMIT $n", [$salesperson]), 'id');
};

$sup = (int) Db::value("SELECT id FROM accounts WHERE type='supplier' AND currency='TRY' AND is_active=1 ORDER BY id LIMIT 1");
$eurSup = (int) Db::value("SELECT id FROM accounts WHERE type='supplier' AND currency='EUR' ORDER BY id LIMIT 1");

Auth::setUser($muh);
// ---- alışlar: demir TON ile alınır, KG stoklanır; EUR tedarikçiden dövizli alış
InvoiceService::createPurchase($sup, 1, [
    ['product_id' => $p('DMR-0003'), 'unit' => 'TON', 'qty' => '30', 'unit_price' => '24500'],
    ['product_id' => $p('CMN-0001'), 'unit' => 'TORBA', 'qty' => '600', 'unit_price' => '248'],
], ['invoice_date' => '2026-11-03', 'supplier_invoice_no' => 'ABC2026000004512']);
InvoiceService::createPurchase($eurSup, 2, [
    ['product_id' => $p('TSS-0039'), 'unit' => 'ADET', 'qty' => '200', 'unit_price' => '2.75'],
    ['product_id' => $p('TSS-0043'), 'unit' => 'ADET', 'qty' => '40', 'unit_price' => '19.80'],
], ['invoice_date' => '2026-11-05', 'supplier_invoice_no' => 'EU-88231']);

Auth::setUser($depo);
StockService::transfer($p('CMN-0001'), 1, 2, '150', 'TORBA', 'OSB şantiye sevkiyatları için');

// ---- siparişler
$flows = [
    // [satışçı, sipariş günü, satırlar, genel iskonto %, sevkler [[gün, oran]], fatura]
    ['emre', '2026-11-16', [['CMN-0001', 'TORBA', '100', '5'], ['HRC-0005', 'TORBA', '40', '0']], '2', [['2026-11-17', 0.6], ['2026-11-24', 0.4]]],
    ['mehmet', '2026-11-17', [['DMR-0003', 'KG', '2500', '3'], ['DMR-0002', 'TON', '1.5', '0']], '0', [['2026-11-18', 1]]],
    ['serkan', '2026-11-18', [['CMN-0003', 'TORBA', '80', '0'], ['KRS-0002', 'ADET', '30', '0'], ['HRD-0063', 'ADET', '6', '10']], '3', [['2026-11-19', 1]]],
    ['ahmet', '2026-11-20', [['CMN-0001', 'TORBA', '60', '4'], ['BOY-0001', 'KOVA', '10', '0']], '0', [['2026-11-21', 1]]],
    ['emre', '2026-11-24', [['CMN-0001', 'TORBA', '120', '5'], ['CMN-0005', 'TORBA', '50', '0']], '1', [['2026-11-25', 1]]],
    ['mehmet', '2026-11-25', [['CMN-0002', 'TORBA', '90', '0'], ['SRM-0001', 'KUTU', '20', '5']], '0', [['2026-11-26', 1]]],
    ['serkan', '2026-11-26', [['CMN-0001', 'KG', '2000', '0'], ['ELK-0001', 'M', '300', '0']], '0', [['2026-11-27', 1]]],
    ['ahmet', '2026-11-28', [['CMN-0003', 'TORBA', '70', '2'], ['DMR-0001', 'TON', '2', '0']], '0', [['2026-11-28', 1]]],
];
$used = [];
foreach ($flows as $i => [$sp, $date, $lines, $gd, $ships]) {
    $user = $u($sp);
    $cands = array_values(array_diff($pick($sp, 6), $used));
    if (!$cands) {
        continue;
    }
    $accountId = $cands[0];
    $used[] = $accountId;
    Auth::setUser($user);
    $res = OrderService::create(['account_id' => $accountId, 'order_date' => $date, 'warehouse_id' => 1, 'general_discount_rate' => $gd,
        'lines' => array_map(fn($l) => ['product_id' => $p($l[0]), 'unit' => $l[1], 'qty' => $l[2], 'discount_rate' => $l[3]], $lines)],
        $user, $i % 2 ? 'mobile' : 'web', App\Domain\Sequence::uuid());
    $o = $res['order'];
    if ($o['status'] !== 'approved') {
        Auth::setUser($patron);
        OrderService::decide((int) $o['id'], true, $patron, 'Demo: patron onayı');
    }
    Auth::setUser($depo);
    foreach ($ships as [$shipDate, $ratio]) {
        $qty = [];
        foreach (Db::all('SELECT * FROM order_lines WHERE order_id = ?', [$o['id']]) as $ol) {
            $q = $ratio >= 1 ? bcfree_sub($ol['qty'], (new App\Domain\UnitConverter('__', [$ol['unit'] => $ol['unit_factor']]))->fromBase($ol['shipped_qty_base'], $ol['unit'])) : (string) round((float) $ol['qty'] * $ratio);
            $qty[$ol['id']] = $q;
        }
        $did = DispatchService::createFromOrder((int) $o['id'], $qty, null, $shipDate);
        Auth::setUser($muh);
        InvoiceService::createSalesFromDispatches([$did], ['invoice_date' => $shipDate]);
        Auth::setUser($depo);
    }
}

function bcfree_sub(string $a, string $b): string
{
    return App\Core\Money::toStr(App\Core\Money::toInt($a, 3) - App\Core\Money::toInt($b, 3), 3);
}

// ---- karışık KDV'li, tutar iskontolu irsaliyesiz fatura
Auth::setUser($muh);
$mixedCustomer = $pick('ahmet', 8)[3] ?? $used[0];
InvoiceService::createDirectSales((int) $mixedCustomer, 1, [
    ['product_id' => $p('CMN-0001'), 'unit' => 'TORBA', 'qty' => '25', 'discount_rate' => '5'],
    ['product_id' => $p('KRS-0002'), 'unit' => 'ADET', 'qty' => '40', 'discount_rate' => '0'],
    ['product_id' => $p('HRD-0062'), 'unit' => 'ADET', 'qty' => '3', 'discount_rate' => '10'],
], ['invoice_date' => '2026-11-27', 'general_discount_type' => 'amount', 'general_discount_value' => '250'], $muh);

// ---- risk limitini aşan sipariş (patron onayı bekler) ve konkordatolu müşteri siparişi
$over = Db::one("SELECT a.id, a.salesperson_id FROM accounts a LEFT JOIN account_movements m ON m.account_id = a.id
                 WHERE a.type='customer' AND a.risk_limit IS NOT NULL AND a.risk_unlimited = 0 AND a.sales_blocked = 0 AND a.is_active = 1 AND a.salesperson_id IS NOT NULL
                 GROUP BY a.id HAVING SUM(m.debit_try - m.credit_try) BETWEEN MAX(a.risk_limit) * 0.7 AND MAX(a.risk_limit) * 0.95 ORDER BY a.id LIMIT 1");
if ($over) {
    $user = Db::one('SELECT id, username, full_name, role FROM users WHERE id = ?', [$over['salesperson_id']]);
    Auth::setUser($user);
    OrderService::create(['account_id' => (int) $over['id'], 'order_date' => '2026-11-28', 'lines' => [['product_id' => $p('CMN-0001'), 'unit' => 'TORBA', 'qty' => '200', 'discount_rate' => '0']]],
        $user, 'mobile', App\Domain\Sequence::uuid());
}
$blocked = Db::one("SELECT id, salesperson_id FROM accounts WHERE sales_blocked = 1 AND salesperson_id IS NOT NULL LIMIT 1");
if ($blocked) {
    $user = Db::one('SELECT id, username, full_name, role FROM users WHERE id = ?', [$blocked['salesperson_id']]);
    Auth::setUser($user);
    OrderService::create(['account_id' => (int) $blocked['id'], 'order_date' => '2026-11-28', 'lines' => [['product_id' => $p('HRC-0005'), 'unit' => 'TORBA', 'qty' => '20']]],
        $user, 'web', App\Domain\Sequence::uuid());
}

// ---- tahsilatlar: nakit, havale, kart, çek (vadesi önümüzdeki 30 günde)
Auth::setUser($muh);
$payers = $used;
$methods = [['cash', '2026-11-28', '18500'], ['transfer', '2026-11-28', '42750.50'], ['card', '2026-11-27', '9800'],
    ['cheque', '2026-11-26', '65000', 'Ziraat Bankası', '0045821', '2026-12-15'], ['cheque', '2026-11-27', '38000', 'Halkbank', '1187730', '2026-12-08'],
    ['cheque', '2026-11-20', '27500', 'Vakıfbank', '3390115', '2026-12-22'], ['transfer', '2026-11-24', '31000'], ['cash', '2026-11-21', '12000']];
foreach ($methods as $i => $m) {
    $in = ['account_id' => (int) $payers[$i % count($payers)], 'method' => $m[0], 'payment_date' => $m[1], 'amount' => $m[2], 'currency' => 'TRY'];
    if ($m[0] === 'cheque') {
        $in += ['bank_name' => $m[3], 'cheque_no' => $m[4], 'due_date' => $m[5]];
    }
    PaymentService::record($in);
}
// tedarikçiye kendi çekimizle ödeme ve EUR tedarikçiye TL havale (kur farkı oluşur)
PaymentService::record(['account_id' => $sup, 'method' => 'cheque', 'payment_date' => '2026-11-10', 'amount' => '250000', 'bank_name' => 'Ziraat Bankası', 'cheque_no' => 'DMR-000117', 'due_date' => '2026-12-10']);
PaymentService::record(['account_id' => $eurSup, 'method' => 'transfer', 'payment_date' => '2026-11-27', 'amount' => '100000', 'currency' => 'TRY']);

// ---- sayım farkı
Auth::setUser($depo);
StockService::count($p('HRC-0005'), 2, '300', 'TORBA', 'Kasım sonu OSB sayımı');

echo "Demo verisi yüklendi.\n";
