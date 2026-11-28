<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Money;
use App\Core\ValidationException;

/**
 * Fatura.
 *  - Satış faturası irsaliyelerden (kısmi sevkler birleştirilebilir) veya doğrudan kesilir.
 *  - Fatura kesildiğinde müşterinin cari hesabı fatura toplamı kadar BORÇLANIR (vade = fatura tarihi + cari vade günü).
 *  - Stok: irsaliyeli faturada irsaliye anında düşmüştür; irsaliyesiz (doğrudan) faturada fatura anında düşer.
 *  - Alış faturası stok girişi yapar, ağırlıklı ortalama maliyeti günceller, tedarikçiyi ALACAKLANDIRIR.
 *    Dövizli alışta tutar EUR olarak, TL karşılığı TCMB kuruyla tutulur.
 */
final class InvoiceService
{
    public static function createSalesFromDispatches(array $dispatchIds, array $opts = []): int
    {
        $dispatchIds = array_values(array_unique(array_map('intval', $dispatchIds)));
        if (!$dispatchIds) {
            throw new ValidationException('Faturalanacak irsaliye seçilmedi.');
        }
        return Db::transaction(function () use ($dispatchIds, $opts) {
            $in = implode(',', array_fill(0, count($dispatchIds), '?'));
            $ds = Db::all("SELECT * FROM dispatches WHERE id IN ($in) FOR UPDATE", $dispatchIds);
            if (count($ds) !== count($dispatchIds)) {
                throw new ValidationException('İrsaliye bulunamadı.');
            }
            $accountIds = array_unique(array_column($ds, 'account_id'));
            if (count($accountIds) > 1) {
                throw new ValidationException('Farklı carilerin irsaliyeleri tek faturada birleştirilemez.');
            }
            foreach ($ds as $d) {
                if ($d['invoice_id']) {
                    throw new ValidationException("{$d['dispatch_no']} zaten faturalanmış.");
                }
            }
            $rows = Db::all("SELECT dl.*, ol.unit_price, ol.discount_rate, ol.vat_rate, p.name product_name, d.dispatch_no
                             FROM dispatch_lines dl JOIN dispatches d ON d.id = dl.dispatch_id
                             LEFT JOIN order_lines ol ON ol.id = dl.order_line_id JOIN products p ON p.id = dl.product_id
                             WHERE dl.dispatch_id IN ($in) ORDER BY dl.dispatch_id, dl.id", $dispatchIds);
            $lines = [];
            foreach ($rows as $r) {
                $lines[] = ['product_id' => (int) $r['product_id'], 'description' => $r['product_name'], 'unit' => $r['unit'],
                    'unit_factor' => $r['unit_factor'], 'qty' => $r['qty'], 'qty_base' => $r['qty_base'], 'unit_price' => $r['unit_price'],
                    'discount_rate' => $r['discount_rate'], 'vat_rate' => $r['vat_rate'], 'dispatch_line_id' => (int) $r['id'],
                    'order_line_id' => $r['order_line_id'] ? (int) $r['order_line_id'] : null, 'unit_cost' => $r['unit_cost']];
            }
            // genel iskonto: verilmediyse siparişteki oran
            if (!isset($opts['general_discount_type'])) {
                $rate = Db::value("SELECT MAX(o.general_discount_rate) FROM orders o JOIN dispatches d ON d.order_id = o.id WHERE d.id IN ($in)", $dispatchIds);
                $opts['general_discount_type'] = Money::toInt((string) $rate, 2) > 0 ? 'rate' : 'none';
                $opts['general_discount_value'] = (string) $rate;
            }
            $id = self::insertInvoice('sales', (int) $accountIds[0], (int) $ds[0]['warehouse_id'], $lines, $opts);
            foreach ($ds as $d) {
                Db::update('dispatches', ['invoice_id' => $id], 'id = ?', [$d['id']]);
            }
            foreach ($lines as $l) {
                if ($l['order_line_id']) {
                    Db::exec('UPDATE order_lines SET invoiced_qty_base = invoiced_qty_base + ? WHERE id = ?', [$l['qty_base'], $l['order_line_id']]);
                }
            }
            return $id;
        });
    }

    /** İrsaliyesiz satış faturası: stok fatura anında düşer. */
    public static function createDirectSales(int $accountId, int $warehouseId, array $rawLines, array $opts, array $user): int
    {
        $acc = AccountService::find($accountId);
        if ($acc['type'] !== 'customer') {
            throw new ValidationException('Satış faturası müşteri carisine kesilir.');
        }
        $lines = OrderService::buildLines($rawLines, $user);
        return Db::transaction(function () use ($accountId, $warehouseId, $lines, $opts) {
            $id = self::insertInvoice('sales', $accountId, $warehouseId, $lines, $opts);
            $inv = Db::one('SELECT invoice_no, invoice_date FROM invoices WHERE id = ?', [$id]);
            foreach (Db::all('SELECT * FROM invoice_lines WHERE invoice_id = ?', [$id]) as $l) {
                StockService::move((int) $l['product_id'], $warehouseId, '-' . $l['qty_base'], 'sale', [
                    'source_type' => 'invoice', 'source_id' => $id, 'note' => $inv['invoice_no'],
                    'movement_at' => $inv['invoice_date'] . ' ' . date('H:i:s')]);
            }
            return $id;
        });
    }

    /** Alış faturası (tedarikçiden). Birim fiyatlar fatura dövizinde, KDV hariç. */
    public static function createPurchase(int $supplierId, int $warehouseId, array $rawLines, array $opts): int
    {
        $acc = AccountService::find($supplierId);
        if ($acc['type'] !== 'supplier') {
            throw new ValidationException('Alış faturası tedarikçi carisine işlenir.');
        }
        $currency = $acc['currency'];
        $date = $opts['invoice_date'] ?? date('Y-m-d');
        $rate = '1';
        if ($currency !== 'TRY') {
            $rate = Money::normalizeInput((string) ($opts['fx_rate'] ?? '')) ?? ExchangeRateService::rate($currency, $date);
        }
        $lines = [];
        foreach (array_values($rawLines) as $i => $l) {
            if (empty($l['product_id'])) {
                continue;
            }
            $p = StockService::product((int) $l['product_id']);
            $conv = StockService::converter($p);
            $unit = $l['unit'] ?: $p['base_unit'];
            $qty = Money::normalizeInput((string) $l['qty']);
            $price = Money::normalizeInput((string) $l['unit_price']);
            if (!$qty || $price === null) {
                throw new ValidationException('Satır ' . ($i + 1) . ': miktar ve birim fiyat zorunlu.');
            }
            $lines[] = ['product_id' => (int) $p['id'], 'description' => $p['name'], 'unit' => $unit, 'unit_factor' => $conv->factor($unit),
                'qty' => $qty, 'qty_base' => $conv->toBase($qty, $unit), 'unit_price' => $price,
                'discount_rate' => Money::normalizeInput((string) ($l['discount_rate'] ?? '0')) ?? '0', 'vat_rate' => $l['vat_rate'] ?? $p['vat_rate']];
        }
        return Db::transaction(function () use ($supplierId, $warehouseId, $lines, $opts, $currency, $rate, $date) {
            $id = self::insertInvoice('purchase', $supplierId, $warehouseId, $lines, $opts + ['currency' => $currency, 'fx_rate' => $rate, 'invoice_date' => $date]);
            $inv = Db::one('SELECT invoice_no FROM invoices WHERE id = ?', [$id]);
            foreach (Db::all('SELECT * FROM invoice_lines WHERE invoice_id = ?', [$id]) as $l) {
                // maliyet = iskontolar düşülmüş net tutarın TL karşılığı / temel birim miktarı
                $netTry = Money::divRound(Money::toInt($l['net_amount'], 2) * Money::toInt($rate, 6), 1000000);
                $cost = Money::toStr(Money::divRound($netTry * 100 * 1000, Money::toInt($l['qty_base'], 3)), 4);
                Db::update('invoice_lines', ['unit_cost' => $cost], 'id = ?', [$l['id']]);
                StockService::move((int) $l['product_id'], $warehouseId, $l['qty_base'], 'purchase', [
                    'source_type' => 'invoice', 'source_id' => $id, 'unit_cost' => $cost, 'note' => $inv['invoice_no'],
                    'movement_at' => $date . ' ' . date('H:i:s')]);
            }
            return $id;
        });
    }

    private static function insertInvoice(string $direction, int $accountId, int $warehouseId, array $lines, array $opts): int
    {
        $acc = AccountService::find($accountId);
        $date = $opts['invoice_date'] ?? date('Y-m-d');
        $gType = $opts['general_discount_type'] ?? 'none';
        $gVal = Money::normalizeInput((string) ($opts['general_discount_value'] ?? '0')) ?? '0';
        if (Money::toInt($gVal, 2) === 0) {
            $gType = 'none';
        }
        $calc = InvoiceCalculator::calculate($lines, $gType, $gVal);
        $currency = $opts['currency'] ?? 'TRY';
        $rate = $opts['fx_rate'] ?? '1';
        $due = $opts['due_date'] ?? date('Y-m-d', strtotime($date . ' +' . (int) $acc['payment_term_days'] . ' days'));
        $serial = $direction === 'sales' ? (Db::value("SELECT `value` FROM settings WHERE `key`='invoice_prefix'") ?: 'DMR') : 'ALS';
        $inv = [
            'invoice_no' => Sequence::invoiceNo($serial, $date),
            'uuid' => Sequence::uuid(),
            'direction' => $direction,
            'profile' => $direction === 'sales' && (int) $acc['e_invoice_registered'] === 1 ? 'TEMELFATURA' : 'EARSIVFATURA',
            'account_id' => $accountId,
            'warehouse_id' => $warehouseId,
            'invoice_date' => $date,
            'invoice_time' => date('H:i:s'),
            'due_date' => $due,
            'currency' => $currency,
            'fx_rate' => $rate,
            'general_discount_type' => $gType,
            'general_discount_value' => $gVal,
            'gross_total' => $calc['gross_total'],
            'line_discount_total' => $calc['line_discount_total'],
            'general_discount_total' => $calc['general_discount_total'],
            'net_total' => $calc['net_total'],
            'vat_total' => $calc['vat_total'],
            'payable_total' => $calc['payable_total'],
            'vat_breakdown' => json_encode($calc['vat_breakdown']),
            'supplier_invoice_no' => $opts['supplier_invoice_no'] ?? null,
            'notes' => isset($opts['notes']) ? mb_substr((string) $opts['notes'], 0, 500) : null,
            'created_by' => Auth::id(),
        ];
        $id = Db::insert('invoices', $inv);
        foreach ($lines as $i => $l) {
            $c = $calc['lines'][$i];
            $cost = $l['unit_cost'] ?? Db::value('SELECT avg_cost FROM products WHERE id = ?', [$l['product_id']]);
            Db::insert('invoice_lines', [
                'invoice_id' => $id, 'line_no' => $i + 1, 'product_id' => $l['product_id'],
                'dispatch_line_id' => $l['dispatch_line_id'] ?? null, 'order_line_id' => $l['order_line_id'] ?? null,
                'description' => $l['description'], 'unit' => $l['unit'], 'unit_factor' => $l['unit_factor'],
                'qty' => $l['qty'], 'qty_base' => $l['qty_base'], 'unit_price' => $l['unit_price'],
                'gross_amount' => $c['gross_amount'], 'discount_rate' => $l['discount_rate'], 'discount_amount' => $c['discount_amount'],
                'general_discount_share' => $c['general_discount_share'], 'net_amount' => $c['net_amount'],
                'vat_rate' => $l['vat_rate'], 'vat_amount' => $c['vat_amount'], 'unit_cost' => $direction === 'sales' ? $cost : null,
            ]);
        }
        $desc = ($direction === 'sales' ? 'Satış faturası ' : 'Alış faturası ') . $inv['invoice_no'] . (!empty($opts['supplier_invoice_no']) ? ' (' . $opts['supplier_invoice_no'] . ')' : '');
        AccountService::post([
            'account_id' => $accountId, 'movement_date' => $date, 'due_date' => $due,
            'type' => $direction === 'sales' ? 'sales_invoice' : 'purchase_invoice',
            'source_type' => 'invoice', 'source_id' => $id, 'description' => $desc,
            'currency' => $currency, 'fx_rate' => $rate,
            'debit' => $direction === 'sales' ? $calc['payable_total'] : '0',
            'credit' => $direction === 'purchase' ? $calc['payable_total'] : '0',
        ]);
        Audit::log('create', 'invoice', $id, null, $inv);
        return $id;
    }

    public static function find(int $id): array
    {
        $i = Db::one('SELECT i.*, a.code account_code, a.title account_title, a.tax_number, a.tax_office, a.city, a.district, a.address,
                             a.email, a.phone, w.name warehouse_name
                      FROM invoices i JOIN accounts a ON a.id = i.account_id JOIN warehouses w ON w.id = i.warehouse_id WHERE i.id = ?', [$id]);
        if (!$i) {
            throw new ValidationException('Fatura bulunamadı.');
        }
        $i['lines'] = Db::all('SELECT il.*, p.code product_code FROM invoice_lines il JOIN products p ON p.id = il.product_id WHERE il.invoice_id = ? ORDER BY line_no', [$id]);
        $i['dispatches'] = Db::all('SELECT id, dispatch_no, dispatch_date FROM dispatches WHERE invoice_id = ?', [$id]);
        $i['vat_breakdown'] = json_decode($i['vat_breakdown'], true);
        return $i;
    }

    public static function list(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['direction'])) {
            $w[] = 'i.direction = ?';
            $p[] = $f['direction'];
        }
        if (!empty($f['account_id'])) {
            $w[] = 'i.account_id = ?';
            $p[] = (int) $f['account_id'];
        }
        return Db::all('SELECT i.*, a.title account_title, a.code account_code FROM invoices i JOIN accounts a ON a.id = i.account_id
                        WHERE ' . implode(' AND ', $w) . ' ORDER BY i.id DESC LIMIT 300', $p);
    }
}
