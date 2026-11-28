<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Money;
use App\Core\Rbac;
use App\Core\ValidationException;
use App\Domain\StockService;

final class StockController extends Controller
{
    public function products(): string
    {
        $f = ['q' => $this->q('q'), 'category' => $this->q('category'), 'all' => $this->q('all')];
        return $this->view('products/index', ['title' => 'Ürünler', 'rows' => StockService::levels($f), 'f' => $f,
            'categories' => array_column(Db::all('SELECT DISTINCT category FROM products ORDER BY category'), 'category')]);
    }

    /** Sipariş/fatura formları için JSON ürün listesi (birimler ve depo stoklarıyla). */
    public function search(): array
    {
        $rows = Db::all("SELECT p.id, p.code, p.name, p.base_unit, p.sale_price, p.vat_rate, p.purchase_price FROM products p WHERE p.is_active = 1 ORDER BY p.code");
        $units = [];
        foreach (Db::all('SELECT product_id, unit, factor FROM product_units') as $u) {
            $units[$u['product_id']][$u['unit']] = $u['factor'];
        }
        $stock = [];
        foreach (Db::all('SELECT product_id, warehouse_id, SUM(qty) q FROM stock_movements GROUP BY product_id, warehouse_id') as $s) {
            $stock[$s['product_id']][$s['warehouse_id']] = $s['q'];
        }
        foreach ($rows as &$r) {
            $r['units'] = [$r['base_unit'] => '1'] + ($units[$r['id']] ?? []);
            $r['stock'] = $stock[$r['id']] ?? new \stdClass();
        }
        return ['products' => $rows];
    }

    public function product(string $id): string
    {
        $p = StockService::product((int) $id);
        $wh = StockService::warehouses();
        $at = $this->date($this->q('at'), '');
        $levels = [];
        foreach ($wh as $w) {
            $levels[] = ['warehouse' => $w['name'], 'now' => StockService::qty((int) $id, (int) $w['id']),
                         'at' => $at ? StockService::qty((int) $id, (int) $w['id'], $at) : null];
        }
        return $this->view('products/show', ['title' => $p['name'], 'p' => $p, 'levels' => $levels, 'at' => $at,
            'units' => Db::all('SELECT * FROM product_units WHERE product_id = ?', [$id]),
            'history' => StockService::history((int) $id),
            'supplier' => $p['supplier_id'] ? Db::one('SELECT id, code, title FROM accounts WHERE id = ?', [$p['supplier_id']]) : null,
            'suppliers' => Db::all("SELECT id, code, title FROM accounts WHERE type='supplier' ORDER BY title"),
            'canEdit' => Rbac::can($this->user(), 'products.edit')]);
    }

    public function saveProduct(string $id): string
    {
        $old = StockService::product((int) $id);
        $d = [];
        foreach (['sale_price', 'purchase_price', 'critical_stock'] as $k) {
            $v = $this->p($k, '');
            $d[$k] = $v === '' ? null : Money::normalizeInput((string) $v);
            if ($v !== '' && $d[$k] === null) {
                throw new ValidationException("$k geçersiz sayı.");
            }
        }
        $vat = (string) $this->p('vat_rate', '20');
        if (!in_array($vat, ['0', '1', '10', '20'], true)) {
            throw new ValidationException('KDV %0, %1, %10 veya %20 olmalı.');
        }
        $d['vat_rate'] = $vat;
        $d['name'] = (string) $this->p('name', $old['name']);
        $d['supplier_id'] = $this->p('supplier_id') ? (int) $this->p('supplier_id') : null;
        $d['is_active'] = $this->p('is_active') ? 1 : 0;
        $bc = (string) $this->p('barcode', '');
        $d['barcode'] = $bc === '' ? null : $bc;
        Db::transaction(function () use ($id, $d, $old) {
            Db::update('products', $d, 'id = ?', [(int) $id]);
            Audit::log('update', 'product', (int) $id, $old, $d);
            // birim çevrimleri: unit[]/factor[]
            $units = (array) ($_POST['unit'] ?? []);
            $factors = (array) ($_POST['factor'] ?? []);
            if ($units) {
                $oldUnits = Db::all('SELECT unit, factor FROM product_units WHERE product_id = ?', [(int) $id]);
                Db::exec('DELETE FROM product_units WHERE product_id = ?', [(int) $id]);
                foreach ($units as $i => $u) {
                    $u = strtoupper(trim((string) $u));
                    $f = Money::normalizeInput((string) ($factors[$i] ?? ''));
                    if ($u === '' || $u === $old['base_unit']) {
                        continue;
                    }
                    if ($f === null || Money::toInt($f, 8) <= 0) {
                        throw new ValidationException("$u birimi için çevrim katsayısı geçersiz.");
                    }
                    Db::insert('product_units', ['product_id' => (int) $id, 'unit' => $u, 'factor' => $f]);
                }
                Audit::log('update', 'product_units', (int) $id, ['units' => $oldUnits], ['units' => array_combine($units, $factors)]);
            }
        });
        return $this->redirect('/products/' . $id, 'Ürün kaydedildi.');
    }

    public function levels(): string
    {
        $f = ['q' => $this->q('q'), 'category' => $this->q('category'), 'critical' => $this->q('critical'), 'at' => $this->date($this->q('at'), '')];
        return $this->view('stock/index', ['title' => 'Stok Durumu', 'rows' => StockService::levels($f), 'f' => $f,
            'categories' => array_column(Db::all('SELECT DISTINCT category FROM products ORDER BY category'), 'category')]);
    }

    public function transferForm(): string
    {
        return $this->view('stock/transfer', ['title' => 'Depolar Arası Transfer', 'warehouses' => StockService::warehouses()]);
    }

    public function transfer(): string
    {
        StockService::transfer((int) $this->p('product_id'), (int) $this->p('from'), (int) $this->p('to'),
            Money::normalizeInput((string) $this->p('qty')) ?? '0', (string) $this->p('unit'), (string) $this->p('note', ''));
        return $this->redirect('/products/' . (int) $this->p('product_id'), 'Transfer yapıldı.');
    }

    public function countForm(): string
    {
        return $this->view('stock/count', ['title' => 'Stok Sayımı', 'warehouses' => StockService::warehouses()]);
    }

    public function count(): string
    {
        $diff = StockService::count((int) $this->p('product_id'), (int) $this->p('warehouse_id'),
            Money::normalizeInput((string) $this->p('qty')) ?? '-1', (string) $this->p('unit'), (string) $this->p('note', ''));
        return $this->redirect('/stock/count', $diff === null ? 'Sayım sistemle aynı; düzeltme gerekmedi.' : 'Sayım farkı işlendi: ' . Money::fmtQty($diff));
    }
}
