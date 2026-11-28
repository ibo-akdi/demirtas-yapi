<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Db;
use App\Core\Money;

/**
 * Risk limiti kontrolü.
 *   Risk = cari bakiye (TL)
 *        + faturalanmamış sipariş tutarı (onaylı / kısmi sevkli / sevkli siparişlerin faturalanmamış kısmı, KDV dahil)
 *        + portföydeki müşteri çekleri (vadesi gelmemiş çek henüz para değildir; karşılıksız çıkabilir)
 * Yeni sipariş: Risk + sipariş tutarı > limit  =>  patron onayına düşer.
 * Limit tanımsız => onay; "limitsiz" => kontrol yok; satış blokesi (konkordato vb.) / pasif cari => onay.
 */
final class RiskService
{
    public static function exposure(int $accountId, ?int $excludeOrderId = null): array
    {
        $balance = (string) Db::value('SELECT COALESCE(SUM(debit_try - credit_try),0) FROM account_movements WHERE account_id = ?', [$accountId]);
        $lines = Db::all(
            "SELECT ol.line_total, ol.qty_base, ol.invoiced_qty_base FROM order_lines ol JOIN orders o ON o.id = ol.order_id
             WHERE o.account_id = ? AND o.status IN ('approved','partially_shipped','shipped','pending_approval') AND o.id <> ?",
            [$accountId, $excludeOrderId ?? 0]
        );
        $open = 0;
        foreach ($lines as $l) {
            $q = Money::toInt($l['qty_base'], 3);
            $rem = $q - Money::toInt($l['invoiced_qty_base'], 3);
            if ($q > 0 && $rem > 0) {
                $open += Money::divRound(Money::toInt($l['line_total'], 2) * $rem, $q);
            }
        }
        $cheques = (string) Db::value("SELECT COALESCE(SUM(amount),0) FROM cheques WHERE account_id = ? AND direction = 'in' AND status = 'portfolio'", [$accountId]);
        $total = Money::toInt($balance, 2) + $open + Money::toInt($cheques, 2);
        return [
            'balance' => $balance,
            'open_orders' => Money::toStr($open, 2),
            'portfolio_cheques' => $cheques,
            'total' => Money::toStr($total, 2),
        ];
    }

    /**
     * @return array{needs_approval:bool,reasons:string[],exposure:array,limit:?string,available:?string}
     */
    public static function evaluate(array $account, string $orderTotal, ?int $excludeOrderId = null): array
    {
        $exp = self::exposure((int) $account['id'], $excludeOrderId);
        $reasons = [];
        if ((int) $account['sales_blocked'] === 1) {
            $reasons[] = 'Satış blokesi: ' . ($account['block_reason'] ?: 'cari satışa kapalı');
        }
        if ((int) $account['is_active'] === 0) {
            $reasons[] = 'Cari pasif (kapalı hesap).';
        }
        $limit = $account['risk_limit'];
        $available = null;
        if ((int) $account['risk_unlimited'] !== 1) {
            if ($limit === null) {
                $reasons[] = 'Risk limiti tanımlı değil.';
            } else {
                $after = Money::toInt($exp['total'], 2) + Money::toInt($orderTotal, 2);
                $available = Money::toStr(Money::toInt($limit, 2) - Money::toInt($exp['total'], 2), 2);
                if ($after > Money::toInt($limit, 2)) {
                    $reasons[] = sprintf('Risk limiti aşılıyor: limit %s TL, mevcut risk %s TL, sipariş %s TL, aşım %s TL.',
                        Money::fmt($limit), Money::fmt($exp['total']), Money::fmt($orderTotal),
                        Money::fmt(Money::toStr($after - Money::toInt($limit, 2), 2)));
                }
            }
        }
        return ['needs_approval' => (bool) $reasons, 'reasons' => $reasons, 'exposure' => $exp, 'limit' => $limit, 'available' => $available];
    }

    /** Mobil/web ekranı için kısa risk özeti. */
    public static function status(array $account): array
    {
        $exp = self::exposure((int) $account['id']);
        if ((int) $account['sales_blocked'] === 1) {
            $state = 'blocked';
        } elseif ((int) $account['risk_unlimited'] === 1) {
            $state = 'ok';
        } elseif ($account['risk_limit'] === null) {
            $state = 'undefined';
        } else {
            $ratio = Money::toInt($account['risk_limit'], 2) > 0
                ? intdiv(Money::toInt($exp['total'], 2) * 100, Money::toInt($account['risk_limit'], 2)) : 999;
            $state = $ratio >= 100 ? 'over' : ($ratio >= 80 ? 'warning' : 'ok');
        }
        $overdue = AccountService::aging((int) $account['id'], date('Y-m-d'));
        $od = 0;
        foreach (['d0_30', 'd31_60', 'd61_90', 'd90p'] as $b) {
            $od += Money::toInt($overdue['buckets'][$b], 2);
        }
        return $exp + ['state' => $state, 'limit' => $account['risk_limit'], 'unlimited' => (int) $account['risk_unlimited'] === 1,
                       'overdue' => Money::toStr($od, 2),
                       'available' => $account['risk_limit'] !== null ? Money::toStr(Money::toInt($account['risk_limit'], 2) - Money::toInt($exp['total'], 2), 2) : null];
    }
}
