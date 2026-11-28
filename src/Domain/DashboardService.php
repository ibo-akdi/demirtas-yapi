<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Db;
use App\Core\Money;

/** Patron paneli: tek ekranda günün durumu. */
final class DashboardService
{
    public static function summary(?string $date = null): array
    {
        $date ??= date('Y-m-d');
        $month = substr($date, 0, 7) . '-01';
        $sales = Db::one("SELECT COUNT(*) n, COALESCE(SUM(net_total),0) net, COALESCE(SUM(payable_total),0) gross
                          FROM invoices WHERE direction='sales' AND status='active' AND invoice_date = ?", [$date]);
        $salesMonth = Db::one("SELECT COALESCE(SUM(net_total),0) net, COALESCE(SUM(payable_total),0) gross
                               FROM invoices WHERE direction='sales' AND status='active' AND invoice_date BETWEEN ? AND ?", [$month, $date]);
        $coll = Db::all("SELECT method, COUNT(*) n, COALESCE(SUM(amount_try),0) total FROM payments WHERE direction='in' AND payment_date = ? GROUP BY method", [$date]);
        $collTotal = array_sum(array_map(static fn($r) => Money::toInt($r['total'], 2), $coll));
        $collMonth = (string) Db::value("SELECT COALESCE(SUM(amount_try),0) FROM payments WHERE direction='in' AND payment_date BETWEEN ? AND ?", [$month, $date]);
        $orders = Db::one("SELECT COUNT(*) n, COALESCE(SUM(grand_total),0) total FROM orders WHERE order_date = ? AND status NOT IN ('rejected','cancelled')", [$date]);

        $aging = AccountService::agingReport($date, 'due', 'customer');
        $overdue = 0;
        foreach (['d0_30', 'd31_60', 'd61_90', 'd90p'] as $b) {
            $overdue += Money::toInt($aging['totals'][$b], 2);
        }
        $topOverdue = array_slice(array_map(static function ($r) {
            $od = 0;
            foreach (['d0_30', 'd31_60', 'd61_90', 'd90p'] as $b) {
                $od += Money::toInt($r['buckets'][$b], 2);
            }
            return $r + ['overdue' => Money::toStr($od, 2)];
        }, $aging['rows']), 0, 50);
        usort($topOverdue, static fn($a, $b) => Money::toInt($b['overdue'], 2) <=> Money::toInt($a['overdue'], 2));

        return [
            'date' => $date,
            'sales_today' => $sales,
            'sales_month' => $salesMonth,
            'collections_today' => ['by_method' => $coll, 'total' => Money::toStr($collTotal, 2)],
            'collections_month' => $collMonth,
            'orders_today' => $orders,
            'pending_approvals' => (int) Db::value("SELECT COUNT(*) FROM orders WHERE status='pending_approval'"),
            'critical_stock' => StockService::criticalCount(),
            'overdue_total' => Money::toStr($overdue, 2),
            'aging_totals' => $aging['totals'],
            'top_overdue' => array_slice($topOverdue, 0, 10),
            'cashflow' => CashFlowService::forecast(30, $date),
            'profitability' => self::profitability($month, $date),
            'sales_last_14' => Db::all("SELECT invoice_date d, SUM(net_total) net FROM invoices WHERE direction='sales' AND status='active'
                                        AND invoice_date > DATE_SUB(?, INTERVAL 14 DAY) AND invoice_date <= ? GROUP BY invoice_date ORDER BY invoice_date", [$date, $date]),
        ];
    }

    /**
     * Ürün bazında kârlılık: satış matrahı (tüm iskontolar düşülmüş, KDV hariç) − satılan malın maliyeti.
     * Maliyet = satış anındaki ağırlıklı ortalama birim maliyet × temel birim miktarı.
     */
    public static function profitability(string $from, string $to, int $limit = 20): array
    {
        $rows = Db::all(
            "SELECT p.id, p.code, p.name, p.category, p.base_unit, SUM(il.qty_base) qty,
                    SUM(il.net_amount) revenue,
                    SUM(ROUND(il.qty_base * COALESCE(il.unit_cost, 0), 2)) cost,
                    SUM(il.unit_cost IS NULL) missing_cost
             FROM invoice_lines il JOIN invoices i ON i.id = il.invoice_id JOIN products p ON p.id = il.product_id
             WHERE i.direction = 'sales' AND i.status = 'active' AND i.invoice_date BETWEEN ? AND ?
             GROUP BY p.id ORDER BY (SUM(il.net_amount) - SUM(ROUND(il.qty_base * COALESCE(il.unit_cost,0), 2))) DESC LIMIT $limit",
            [$from, $to]
        );
        foreach ($rows as &$r) {
            $rev = Money::toInt($r['revenue'], 2);
            $profit = $rev - Money::toInt($r['cost'], 2);
            $r['profit'] = Money::toStr($profit, 2);
            $r['margin'] = $rev > 0 ? Money::toStr(Money::divRound($profit * 10000, $rev), 2) : null;
        }
        return $rows;
    }
}
