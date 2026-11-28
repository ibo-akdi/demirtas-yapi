<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Money;
use App\Core\ValidationException;

/**
 * İrsaliye (sevk). Kısmi sevk: 100 torbalık siparişin 60'ı bugün, 40'ı sonra.
 * Mal depodan fiziken çıktığı an irsaliyedir; stok hareketi burada yazılır.
 * İrsaliyeden kesilen fatura stoğu ikinci kez düşürmez. (İrsaliyesiz kesilen fatura stoğu kendisi düşürür.)
 */
final class DispatchService
{
    /**
     * @param array<int,string> $qtyByLine order_line_id => sipariş birimindeki sevk miktarı
     */
    public static function createFromOrder(int $orderId, array $qtyByLine, ?int $warehouseId = null, ?string $date = null, ?string $notes = null): int
    {
        return Db::transaction(function () use ($orderId, $qtyByLine, $warehouseId, $date, $notes) {
            $o = Db::one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$o) {
                throw new ValidationException('Sipariş bulunamadı.');
            }
            if (!in_array($o['status'], ['approved', 'partially_shipped'], true)) {
                throw new ValidationException($o['status'] === 'pending_approval'
                    ? 'Sipariş patron onayı bekliyor; onaylanmadan sevk edilemez.'
                    : 'Bu sipariş sevk edilemez (durum: ' . status_label($o['status']) . ').');
            }
            $warehouseId ??= (int) $o['warehouse_id'];
            $date ??= date('Y-m-d');
            $lines = Db::all('SELECT * FROM order_lines WHERE order_id = ? FOR UPDATE', [$orderId]);
            $toShip = [];
            foreach ($lines as $l) {
                $q = Money::normalizeInput((string) ($qtyByLine[$l['id']] ?? '')) ?? '0';
                $qi = Money::toInt($q, 3);
                if ($qi === 0) {
                    continue;
                }
                if ($qi < 0) {
                    throw new ValidationException('Sevk miktarı negatif olamaz.');
                }
                $conv = new UnitConverter('__', [$l['unit'] => $l['unit_factor']]);
                $base = $conv->toBase($q, $l['unit']);
                $remaining = Money::toInt($l['qty_base'], 3) - Money::toInt($l['shipped_qty_base'], 3);
                if (Money::toInt($base, 3) > $remaining) {
                    throw new ValidationException(sprintf('Satır %d: kalan miktardan fazla sevk edilemez (kalan %s %s).',
                        $l['line_no'], Money::fmtQty($conv->fromBase(Money::toStr($remaining, 3), $l['unit'])), $l['unit']));
                }
                $toShip[] = [$l, $q, $base];
            }
            if (!$toShip) {
                throw new ValidationException('Sevk edilecek miktar girilmedi.');
            }
            $no = Sequence::doc('IRS', $date);
            $did = Db::insert('dispatches', ['dispatch_no' => $no, 'order_id' => $orderId, 'account_id' => $o['account_id'],
                'warehouse_id' => $warehouseId, 'dispatch_date' => $date, 'notes' => $notes, 'created_by' => Auth::id()]);
            foreach ($toShip as [$l, $q, $base]) {
                $cost = Db::value('SELECT avg_cost FROM products WHERE id = ?', [$l['product_id']]);
                $dl = Db::insert('dispatch_lines', ['dispatch_id' => $did, 'order_line_id' => $l['id'], 'product_id' => $l['product_id'],
                    'unit' => $l['unit'], 'unit_factor' => $l['unit_factor'], 'qty' => $q, 'qty_base' => $base, 'unit_cost' => $cost]);
                StockService::move((int) $l['product_id'], $warehouseId, '-' . $base, 'sale', [
                    'source_type' => 'dispatch', 'source_id' => $did, 'unit_cost' => $cost,
                    'movement_at' => $date . ' ' . date('H:i:s'), 'note' => "$no / {$o['order_no']}"]);
                Db::exec('UPDATE order_lines SET shipped_qty_base = shipped_qty_base + ? WHERE id = ?', [$base, $l['id']]);
            }
            OrderService::refreshStatus($orderId);
            Audit::log('create', 'dispatch', $did, null, ['dispatch_no' => $no, 'order_id' => $orderId, 'lines' => count($toShip)]);
            return $did;
        });
    }

    public static function find(int $id): array
    {
        $d = Db::one('SELECT d.*, a.title account_title, a.code account_code, o.order_no, w.name warehouse_name, i.invoice_no
                      FROM dispatches d JOIN accounts a ON a.id = d.account_id LEFT JOIN orders o ON o.id = d.order_id
                      JOIN warehouses w ON w.id = d.warehouse_id LEFT JOIN invoices i ON i.id = d.invoice_id WHERE d.id = ?', [$id]);
        if (!$d) {
            throw new ValidationException('İrsaliye bulunamadı.');
        }
        $d['lines'] = Db::all('SELECT dl.*, p.code product_code, p.name product_name FROM dispatch_lines dl JOIN products p ON p.id = dl.product_id WHERE dl.dispatch_id = ?', [$id]);
        return $d;
    }

    public static function list(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['uninvoiced'])) {
            $w[] = 'd.invoice_id IS NULL';
        }
        if (!empty($f['account_id'])) {
            $w[] = 'd.account_id = ?';
            $p[] = (int) $f['account_id'];
        }
        return Db::all('SELECT d.*, a.title account_title, o.order_no, i.invoice_no FROM dispatches d JOIN accounts a ON a.id = d.account_id
                        LEFT JOIN orders o ON o.id = d.order_id LEFT JOIN invoices i ON i.id = d.invoice_id
                        WHERE ' . implode(' AND ', $w) . ' ORDER BY d.id DESC LIMIT 300', $p);
    }
}
