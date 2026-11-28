<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Money;
use App\Core\ValidationException;

/**
 * Sipariş. Web ve mobil aynı servisi kullanır.
 * İdempotency: mobil her siparişe cihazda bir UUID verir (client_uuid, UNIQUE).
 * Aynı UUID ikinci kez gelirse yeni sipariş açılmaz, mevcut sipariş döner.
 */
final class OrderService
{
    /**
     * @param array{account_id:int,warehouse_id?:int,order_date?:string,general_discount_rate?:string,notes?:string,
     *              lines:array<int,array{product_id:int,unit:string,qty:string,unit_price?:string,discount_rate?:string}>} $in
     * @return array{order:array,created:bool}
     */
    public static function create(array $in, array $user, string $source = 'web', ?string $clientUuid = null): array
    {
        if ($clientUuid !== null) {
            if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $clientUuid)) {
                throw new ValidationException('Geçersiz sipariş kimliği (UUID).');
            }
            $existing = Db::one('SELECT * FROM orders WHERE client_uuid = ?', [strtolower($clientUuid)]);
            if ($existing) {
                return ['order' => $existing, 'created' => false];
            }
        }
        $account = AccountService::find((int) ($in['account_id'] ?? 0));
        AccountService::assertVisible($account, $user);
        if ($account['type'] !== 'customer') {
            throw new ValidationException('Sipariş yalnızca müşteri carisine girilebilir.');
        }
        $lines = self::buildLines($in['lines'] ?? [], $user);
        $gdr = Money::normalizeInput((string) ($in['general_discount_rate'] ?? '0')) ?? '0';
        $calc = InvoiceCalculator::calculate($lines, Money::toInt($gdr, 2) > 0 ? 'rate' : 'none', $gdr);
        $risk = RiskService::evaluate($account, $calc['payable_total']);

        try {
            return Db::transaction(function () use ($in, $user, $source, $clientUuid, $account, $lines, $calc, $risk, $gdr) {
                $date = $in['order_date'] ?? date('Y-m-d');
                $order = [
                    'order_no' => Sequence::doc('SIP', $date),
                    'client_uuid' => $clientUuid ? strtolower($clientUuid) : null,
                    'account_id' => $account['id'],
                    'salesperson_id' => $user['role'] === 'satisci' ? $user['id'] : ($account['salesperson_id'] ?: null),
                    'warehouse_id' => (int) ($in['warehouse_id'] ?? 1),
                    'order_date' => $date,
                    'status' => $risk['needs_approval'] ? 'pending_approval' : 'approved',
                    'source' => $source,
                    'general_discount_rate' => $gdr,
                    'subtotal' => $calc['gross_total'],
                    'discount_total' => Money::toStr(Money::toInt($calc['line_discount_total'], 2) + Money::toInt($calc['general_discount_total'], 2), 2),
                    'vat_total' => $calc['vat_total'],
                    'grand_total' => $calc['payable_total'],
                    'approval_reason' => $risk['reasons'] ? implode(' ', $risk['reasons']) : null,
                    'notes' => isset($in['notes']) ? mb_substr((string) $in['notes'], 0, 500) : null,
                    'created_by' => $user['id'],
                ];
                $id = Db::insert('orders', $order);
                foreach ($lines as $i => $l) {
                    Db::insert('order_lines', [
                        'order_id' => $id, 'line_no' => $i + 1, 'product_id' => $l['product_id'], 'unit' => $l['unit'],
                        'unit_factor' => $l['unit_factor'], 'qty' => $l['qty'], 'qty_base' => $l['qty_base'],
                        'unit_price' => $l['unit_price'], 'discount_rate' => $l['discount_rate'], 'vat_rate' => $l['vat_rate'],
                        'line_net' => $calc['lines'][$i]['net_amount'], 'line_total' => $calc['lines'][$i]['line_total'],
                    ]);
                }
                Audit::log('create', 'order', $id, null, $order + ['lines' => $lines]);
                return ['order' => Db::one('SELECT * FROM orders WHERE id = ?', [$id]), 'created' => true];
            });
        } catch (\PDOException $e) {
            // iki eşzamanlı istek aynı UUID ile geldiyse UNIQUE ihlali: mevcut siparişi döndür
            if ($clientUuid && str_contains($e->getMessage(), 'Duplicate')) {
                return ['order' => Db::one('SELECT * FROM orders WHERE client_uuid = ?', [strtolower($clientUuid)]), 'created' => false];
            }
            throw $e;
        }
    }

    /** Satırları ürün kartından doğrular; birim dönüşümü ve liste fiyatını uygular. */
    public static function buildLines(array $raw, array $user): array
    {
        $out = [];
        foreach (array_values($raw) as $i => $l) {
            if (empty($l['product_id']) && empty($l['qty'])) {
                continue;
            }
            $p = StockService::product((int) $l['product_id']);
            if (!(int) $p['is_active']) {
                throw new ValidationException("{$p['code']} pasif ürün; satılamaz.");
            }
            $conv = StockService::converter($p);
            $unit = $l['unit'] ?? $p['base_unit'];
            $qty = Money::normalizeInput((string) ($l['qty'] ?? ''));
            if ($qty === null || Money::toInt($qty, 3) <= 0) {
                throw new ValidationException('Satır ' . ($i + 1) . ': miktar geçersiz.');
            }
            $listPrice = $p['sale_price'] !== null ? $conv->priceFor($p['sale_price'], $unit) : null;
            $price = Money::normalizeInput((string) ($l['unit_price'] ?? ''));
            if ($user['role'] === 'satisci' && $listPrice !== null) {
                $price = $listPrice; // satışçı liste fiyatını değiştiremez, yalnızca iskonto verir
            }
            $price ??= $listPrice;
            if ($price === null) {
                throw new ValidationException("{$p['code']} {$p['name']}: liste fiyatı yok, birim fiyat girilmeli.");
            }
            $out[] = [
                'product_id' => (int) $p['id'],
                'description' => $p['name'],
                'unit' => $unit,
                'unit_factor' => $conv->factor($unit),
                'qty' => $qty,
                'qty_base' => $conv->toBase($qty, $unit),
                'unit_price' => $price,
                'discount_rate' => Money::normalizeInput((string) ($l['discount_rate'] ?? '0')) ?? '0',
                'vat_rate' => $p['vat_rate'],
            ];
        }
        if (!$out) {
            throw new ValidationException('Siparişte en az bir ürün satırı olmalı.');
        }
        return $out;
    }

    public static function find(int $id): array
    {
        $o = Db::one('SELECT o.*, a.code account_code, a.title account_title, u.full_name salesperson_name, w.name warehouse_name,
                             d.full_name decided_by_name
                      FROM orders o JOIN accounts a ON a.id = o.account_id LEFT JOIN users u ON u.id = o.salesperson_id
                      JOIN warehouses w ON w.id = o.warehouse_id LEFT JOIN users d ON d.id = o.decided_by WHERE o.id = ?', [$id]);
        if (!$o) {
            throw new ValidationException('Sipariş bulunamadı.');
        }
        $o['lines'] = Db::all('SELECT ol.*, p.code product_code, p.name product_name, p.base_unit FROM order_lines ol
                               JOIN products p ON p.id = ol.product_id WHERE ol.order_id = ? ORDER BY ol.line_no', [$id]);
        return $o;
    }

    public static function decide(int $id, bool $approve, array $user, ?string $note): void
    {
        Db::transaction(function () use ($id, $approve, $user, $note) {
            $o = Db::one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$o || $o['status'] !== 'pending_approval') {
                throw new ValidationException('Sipariş onay beklemiyor.');
            }
            $d = ['status' => $approve ? 'approved' : 'rejected', 'decided_by' => $user['id'], 'decided_at' => date('Y-m-d H:i:s'),
                  'decision_note' => $note ? mb_substr($note, 0, 255) : null];
            Db::update('orders', $d, 'id = ?', [$id]);
            Audit::log($approve ? 'approve' : 'reject', 'order', $id, $o, $d);
        });
    }

    public static function cancel(int $id, ?string $note): void
    {
        Db::transaction(function () use ($id, $note) {
            $o = Db::one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$o || !in_array($o['status'], ['pending_approval', 'approved'], true)) {
                throw new ValidationException('Yalnızca sevkiyatı başlamamış sipariş iptal edilebilir.');
            }
            Db::update('orders', ['status' => 'cancelled', 'decision_note' => $note], 'id = ?', [$id]);
            Audit::log('update', 'order', $id, $o, ['status' => 'cancelled', 'decision_note' => $note]);
        });
    }

    public static function refreshStatus(int $orderId): void
    {
        $l = Db::one('SELECT SUM(qty_base) q, SUM(shipped_qty_base) s FROM order_lines WHERE order_id = ?', [$orderId]);
        $q = Money::toInt($l['q'], 3);
        $s = Money::toInt($l['s'], 3);
        $status = $s <= 0 ? 'approved' : ($s >= $q ? 'shipped' : 'partially_shipped');
        Db::update('orders', ['status' => $status], 'id = ?', [$orderId]);
    }

    public static function list(array $f, array $user): array
    {
        $w = ['1=1'];
        $p = [];
        if ($user['role'] === 'satisci') {
            $w[] = 'o.salesperson_id = ?';
            $p[] = $user['id'];
        }
        if (!empty($f['status'])) {
            $w[] = 'o.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['account_id'])) {
            $w[] = 'o.account_id = ?';
            $p[] = (int) $f['account_id'];
        }
        return Db::all('SELECT o.*, a.title account_title, a.code account_code, u.full_name salesperson_name
                        FROM orders o JOIN accounts a ON a.id = o.account_id LEFT JOIN users u ON u.id = o.salesperson_id
                        WHERE ' . implode(' AND ', $w) . ' ORDER BY o.id DESC LIMIT 300', $p);
    }
}
