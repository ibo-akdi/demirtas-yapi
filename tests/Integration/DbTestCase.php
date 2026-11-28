<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Env;
use PHPUnit\Framework\TestCase;

/**
 * Gerçek MySQL/MariaDB test veritabanı (DB_TEST_NAME, varsayılan demirtas_test).
 * Her test sınıfı şemayı sıfırdan kurar; her test kendi verisini oluşturur.
 */
abstract class DbTestCase extends TestCase
{
    protected static bool $ready = false;
    protected array $patron;
    protected array $sales;

    protected function setUp(): void
    {
        if (!static::$ready) {
            Env::set('DB_NAME', Env::get('DB_TEST_NAME', 'demirtas_test'));
            $pdo = new \PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', Env::get('DB_HOST', '127.0.0.1'), Env::get('DB_PORT', '3306'), Env::get('DB_NAME')),
                Env::get('DB_USER'), Env::get('DB_PASS'), [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC, \PDO::ATTR_STRINGIFY_FETCHES => true]);
            Db::setPdo($pdo);
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($pdo->query('SELECT table_name t, table_type y FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll() as $t) {
                $pdo->exec(($t['y'] === 'VIEW' ? 'DROP VIEW `' : 'DROP TABLE `') . $t['t'] . '`');
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            foreach (['schema.sql', 'views.sql'] as $f) {
                foreach (preg_split('/;\s*\n/', file_get_contents(dirname(__DIR__, 2) . '/database/' . $f)) as $stmt) {
                    $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
                    if ($stmt !== '') {
                        $pdo->exec($stmt);
                    }
                }
            }
            Db::exec("INSERT INTO warehouses (code, name) VALUES ('MRK','Merkez Depo'), ('OSB','OSB Depo')");
            foreach ([['patron', 'Patron', 'patron'], ['emre', 'Emre Doğan', 'satisci'], ['mehmet', 'Mehmet Kaya', 'satisci'], ['muhasebe', 'Muhasebe', 'muhasebe']] as [$u, $n, $r]) {
                Db::insert('users', ['username' => $u, 'password_hash' => password_hash('x', PASSWORD_DEFAULT), 'full_name' => $n, 'role' => $r]);
            }
            Db::exec("INSERT INTO settings (`key`,`value`) VALUES ('invoice_prefix','TST'), ('company_vkn','2950000007'), ('company_title','Test')");
            static::$ready = true;
        }
        $this->patron = Db::one("SELECT id, username, full_name, role FROM users WHERE username='patron'");
        $this->sales = Db::one("SELECT id, username, full_name, role FROM users WHERE username='emre'");
        Auth::setUser($this->patron);
    }

    public static function tearDownAfterClass(): void
    {
        static::$ready = false;
    }

    protected function customer(?string $limit = '100000', bool $unlimited = false, array $extra = []): int
    {
        static $n = 0;
        $n++;
        return Db::insert('accounts', $extra + ['code' => sprintf('120.99.%03d', $n), 'title' => "Test Müşteri $n", 'type' => 'customer',
            'risk_limit' => $limit, 'risk_unlimited' => $unlimited ? 1 : 0, 'salesperson_id' => $this->sales['id'], 'tax_number' => '7279206511']);
    }

    protected function supplier(string $currency = 'TRY'): int
    {
        static $n = 0;
        $n++;
        return Db::insert('accounts', ['code' => sprintf('320.99.%03d', $n), 'title' => "Test Tedarikçi $n", 'type' => 'supplier', 'currency' => $currency]);
    }

    protected function product(string $code, string $unit, string $price, string $vat = '20', array $units = [], string $stock = '0'): int
    {
        $id = Db::insert('products', ['code' => $code, 'name' => "Ürün $code", 'category' => 'Test', 'base_unit' => $unit,
            'sale_price' => $price, 'purchase_price' => '1', 'avg_cost' => '1', 'vat_rate' => $vat]);
        foreach ($units as $u => $f) {
            Db::insert('product_units', ['product_id' => $id, 'unit' => $u, 'factor' => $f]);
        }
        if ($stock !== '0') {
            Db::insert('stock_movements', ['product_id' => $id, 'warehouse_id' => 1, 'movement_at' => '2025-12-31 23:59:00', 'qty' => $stock, 'type' => 'opening', 'unit_cost' => '1']);
        }
        return $id;
    }

    protected function stock(int $productId, int $wh = 1): string
    {
        return (string) Db::value('SELECT COALESCE(SUM(qty),0) FROM stock_movements WHERE product_id = ? AND warehouse_id = ?', [$productId, $wh]);
    }

    protected function balance(int $accountId): string
    {
        return (string) Db::value('SELECT COALESCE(SUM(debit_try - credit_try),0) FROM account_movements WHERE account_id = ?', [$accountId]);
    }
}
