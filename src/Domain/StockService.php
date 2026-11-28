<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Env;
use App\Core\Money;
use App\Core\ValidationException;

/**
 * Stok. Stok miktarı ayrı bir sütunda tutulmaz; her değişiklik stock_movements'a hareket olarak yazılır.
 * Böylece "hangi gün hangi depoda kaç adet vardı" sorusu SUM(qty) WHERE movement_at <= tarih ile cevaplanır
 * ve sistem stoğu ile hareket geçmişi asla birbirinden kopamaz.
 */
final class StockService
{
    public static function product(int $id): array
    {
        $p = Db::one('SELECT * FROM products WHERE id = ?', [$id]);
        if (!$p) {
            throw new ValidationException('Ürün bulunamadı.');
        }
        return $p;
    }

    public static function converter(array $product): UnitConverter
    {
        return UnitConverter::forProduct($product, Db::all('SELECT unit, factor FROM product_units WHERE product_id = ?', [$product['id']]));
    }

    public static function qty(int $productId, int $warehouseId, ?string $at = null): string
    {
        $sql = 'SELECT COALESCE(SUM(qty),0) FROM stock_movements WHERE product_id = ? AND warehouse_id = ?';
        $p = [$productId, $warehouseId];
        if ($at) {
            $sql .= ' AND movement_at <= ?';
            $p[] = strlen($at) === 10 ? $at . ' 23:59:59' : $at;
        }
        return (string) Db::value($sql, $p);
    }

    /** Ürün listesi + depo bazında stok (isteğe bağlı geçmiş tarih). */
    public static function levels(array $f = []): array
    {
        $at = !empty($f['at']) ? $f['at'] . ' 23:59:59' : '9999-12-31 23:59:59';
        $w = ['1=1'];
        $p = [$at];
        if (!empty($f['q'])) {
            $w[] = '(p.name LIKE ? OR p.code LIKE ? OR p.barcode = ?)';
            array_push($p, '%' . $f['q'] . '%', '%' . $f['q'] . '%', $f['q']);
        }
        if (!empty($f['category'])) {
            $w[] = 'p.category = ?';
            $p[] = $f['category'];
        }
        if (empty($f['all'])) {
            $w[] = 'p.is_active = 1';
        }
        $having = !empty($f['critical']) ? 'HAVING p.critical_stock IS NOT NULL AND total <= p.critical_stock' : '';
        return Db::all(
            "SELECT p.id, p.code, p.name, p.category, p.base_unit, p.sale_price, p.vat_rate, p.critical_stock, p.avg_cost, p.is_active,
                    COALESCE(SUM(CASE WHEN w.code='MRK' THEN s.qty END),0) mrk,
                    COALESCE(SUM(CASE WHEN w.code='OSB' THEN s.qty END),0) osb,
                    COALESCE(SUM(s.qty),0) total
             FROM products p
             LEFT JOIN stock_movements s ON s.product_id = p.id AND s.movement_at <= ?
             LEFT JOIN warehouses w ON w.id = s.warehouse_id
             WHERE " . implode(' AND ', $w) . " GROUP BY p.id $having ORDER BY p.code LIMIT 1000",
            $p
        );
    }

    public static function criticalCount(): int
    {
        return count(self::levels(['critical' => 1]));
    }

    /**
     * Stok hareketi yazar. Çıkışlarda ürün satırı kilitlenir (FOR UPDATE) ve stok eksiye düşürülmez.
     * $qty temel birimde, işaretli.
     */
    public static function move(int $productId, int $warehouseId, string $qty, string $type, array $extra = []): int
    {
        return Db::transaction(function () use ($productId, $warehouseId, $qty, $type, $extra) {
            $product = Db::one('SELECT * FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                throw new ValidationException('Ürün bulunamadı.');
            }
            $q = Money::toInt($qty, 3);
            if ($q === 0) {
                throw new ValidationException('Miktar sıfır olamaz.');
            }
            if ($q < 0 && !Env::bool('ALLOW_NEGATIVE_STOCK', false)) {
                $cur = Money::toInt(self::qty($productId, $warehouseId), 3);
                if ($cur + $q < 0) {
                    $wh = Db::value('SELECT name FROM warehouses WHERE id = ?', [$warehouseId]);
                    throw new ValidationException(sprintf('%s: %s deposunda yeterli stok yok (mevcut %s %s, istenen %s %s).',
                        $product['code'] . ' ' . $product['name'], $wh, Money::fmtQty(Money::toStr($cur, 3)), $product['base_unit'],
                        Money::fmtQty(Money::toStr(-$q, 3)), $product['base_unit']));
                }
            }
            // Girişlerde ağırlıklı ortalama maliyet güncellenir
            if ($q > 0 && in_array($type, ['purchase'], true) && isset($extra['unit_cost'])) {
                $totalQty = Money::toInt((string) Db::value('SELECT COALESCE(SUM(qty),0) FROM stock_movements WHERE product_id = ?', [$productId]), 3);
                $oldCost = Money::toInt($product['avg_cost'] ?? $extra['unit_cost'], 4);
                $newCost = Money::toInt($extra['unit_cost'], 4);
                $avg = $totalQty <= 0 ? $newCost : Money::divRound($totalQty * $oldCost + $q * $newCost, $totalQty + $q);
                Db::update('products', ['avg_cost' => Money::toStr($avg, 4), 'purchase_price' => $extra['unit_cost']], 'id = ?', [$productId]);
            }
            $row = [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'movement_at' => $extra['movement_at'] ?? date('Y-m-d H:i:s'),
                'qty' => Money::toStr($q, 3),
                'type' => $type,
                'unit_cost' => $extra['unit_cost'] ?? $product['avg_cost'],
                'source_type' => $extra['source_type'] ?? null,
                'source_id' => $extra['source_id'] ?? null,
                'note' => $extra['note'] ?? null,
                'created_by' => Auth::id(),
            ];
            $id = Db::insert('stock_movements', $row);
            Audit::log('create', 'stock_movement', $id, null, $row);
            return $id;
        });
    }

    /** Depolar arası transfer: tek transaction'da çıkış + giriş. */
    public static function transfer(int $productId, int $from, int $to, string $qty, string $unit, ?string $note = null): void
    {
        if ($from === $to) {
            throw new ValidationException('Çıkış ve giriş deposu aynı olamaz.');
        }
        $p = self::product($productId);
        $base = self::converter($p)->toBase($qty, $unit);
        if (Money::toInt($base, 3) <= 0) {
            throw new ValidationException('Transfer miktarı sıfırdan büyük olmalı.');
        }
        Db::transaction(function () use ($productId, $from, $to, $base, $note) {
            $ref = Sequence::doc('TRF');
            $now = date('Y-m-d H:i:s');
            self::move($productId, $from, '-' . $base, 'transfer_out', ['note' => trim("$ref $note"), 'source_type' => 'transfer', 'movement_at' => $now]);
            self::move($productId, $to, $base, 'transfer_in', ['note' => trim("$ref $note"), 'source_type' => 'transfer', 'movement_at' => $now]);
        });
    }

    /** Sayım: sayılan miktar ile sistem farkı kadar düzeltme hareketi. */
    public static function count(int $productId, int $warehouseId, string $countedQty, string $unit, ?string $note = null): ?string
    {
        $p = self::product($productId);
        $counted = Money::toInt(self::converter($p)->toBase($countedQty, $unit), 3);
        if ($counted < 0) {
            throw new ValidationException('Sayım miktarı negatif olamaz.');
        }
        return Db::transaction(function () use ($productId, $warehouseId, $counted, $note) {
            Db::one('SELECT id FROM products WHERE id = ? FOR UPDATE', [$productId]);
            $cur = Money::toInt(self::qty($productId, $warehouseId), 3);
            $diff = $counted - $cur;
            if ($diff === 0) {
                return null;
            }
            self::move($productId, $warehouseId, Money::toStr($diff, 3), 'count_adjust', ['note' => 'Sayım farkı' . ($note ? ": $note" : '')]);
            return Money::toStr($diff, 3);
        });
    }

    public static function history(int $productId, ?int $warehouseId = null, int $limit = 300): array
    {
        $sql = 'SELECT s.*, w.name warehouse, u.full_name user_name FROM stock_movements s JOIN warehouses w ON w.id = s.warehouse_id
                LEFT JOIN users u ON u.id = s.created_by WHERE s.product_id = ?';
        $p = [$productId];
        if ($warehouseId) {
            $sql .= ' AND s.warehouse_id = ?';
            $p[] = $warehouseId;
        }
        $rows = Db::all($sql . ' ORDER BY s.movement_at, s.id', $p);
        $run = [];
        foreach ($rows as &$r) {
            $run[$r['warehouse_id']] = ($run[$r['warehouse_id']] ?? 0) + Money::toInt($r['qty'], 3);
            $r['running'] = Money::toStr($run[$r['warehouse_id']], 3);
        }
        unset($r);
        return array_slice(array_reverse($rows), 0, $limit);
    }

    public static function warehouses(): array
    {
        return Db::all('SELECT * FROM warehouses ORDER BY id');
    }
}
