<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Db;
use App\Core\Money;

/**
 * Önümüzdeki N günün nakit akışı tahmini.
 *  Girişler : portföydeki müşteri çekleri (vade günü) + açık satış faturalarının kalan tutarı (vade günü)
 *  Çıkışlar : verdiğimiz çekler (vade günü) + açık alış faturalarının kalan tutarı (vade günü)
 * Açık fatura kalanı FIFO ile bulunur (yaşlandırmayla aynı yöntem). Çekle ödenmiş fatura zaten kapandığı için
 * çifte sayım olmaz: tutar fatura yerine çek vadesinde görünür.
 * Vadesi GEÇMİŞ açık alacak/borç günlük seriye konmaz, ayrı "gecikmiş" kalemi olarak gösterilir
 * (ne zaman tahsil edileceği belirsizdir; tahmine katmak iyimser olur).
 */
final class CashFlowService
{
    public static function forecast(int $days = 30, ?string $from = null): array
    {
        $from ??= date('Y-m-d');
        $to = date('Y-m-d', strtotime("$from +" . ($days - 1) . ' days'));
        $daysMap = [];
        for ($d = 0; $d < $days; $d++) {
            $k = date('Y-m-d', strtotime("$from +$d days"));
            $daysMap[$k] = ['in_cheque' => 0, 'in_invoice' => 0, 'out_cheque' => 0, 'out_invoice' => 0];
        }
        $overdueIn = 0;
        $overdueOut = 0;

        foreach (Db::all("SELECT direction, due_date, amount FROM cheques WHERE status = 'portfolio' AND due_date <= ?", [$to]) as $c) {
            $k = $c['due_date'] < $from ? null : $c['due_date'];
            $amt = Money::toInt($c['amount'], 2);
            if ($k === null) {
                $c['direction'] === 'in' ? $overdueIn += $amt : $overdueOut += $amt;
                continue;
            }
            $daysMap[$k][$c['direction'] === 'in' ? 'in_cheque' : 'out_cheque'] += $amt;
        }

        foreach (['customer' => 'in_invoice', 'supplier' => 'out_invoice'] as $type => $col) {
            $movs = Db::all('SELECT m.id, m.account_id, m.movement_date, m.due_date, m.description, m.debit_try, m.credit_try
                             FROM account_movements m JOIN accounts a ON a.id = m.account_id WHERE a.type = ? ORDER BY m.account_id, m.movement_date, m.id', [$type]);
            $by = [];
            foreach ($movs as $m) {
                $by[$m['account_id']][] = $type === 'customer'
                    ? ['id' => $m['id'], 'movement_date' => $m['movement_date'], 'due_date' => $m['due_date'], 'debit' => $m['debit_try'], 'credit' => $m['credit_try']]
                    : ['id' => $m['id'], 'movement_date' => $m['movement_date'], 'due_date' => $m['due_date'], 'debit' => $m['credit_try'], 'credit' => $m['debit_try']];
            }
            foreach ($by as $list) {
                $ag = AgingCalculator::forAccount($list, $from, 'due');
                foreach ($ag['open_items'] as $it) {
                    $amt = Money::toInt($it['amount'], 2);
                    if ($it['due'] < $from) {
                        $type === 'customer' ? $overdueIn += $amt : $overdueOut += $amt;
                    } elseif ($it['due'] <= $to) {
                        $daysMap[$it['due']][$col] += $amt;
                    }
                }
            }
        }

        $rows = [];
        $cum = 0;
        $tot = ['in' => 0, 'out' => 0];
        foreach ($daysMap as $date => $v) {
            $in = $v['in_cheque'] + $v['in_invoice'];
            $out = $v['out_cheque'] + $v['out_invoice'];
            $cum += $in - $out;
            $tot['in'] += $in;
            $tot['out'] += $out;
            $rows[] = ['date' => $date] + array_map(static fn($x) => Money::toStr($x, 2), $v)
                + ['in' => Money::toStr($in, 2), 'out' => Money::toStr($out, 2), 'net' => Money::toStr($in - $out, 2), 'cumulative' => Money::toStr($cum, 2)];
        }
        return [
            'from' => $from, 'to' => $to, 'rows' => $rows,
            'total_in' => Money::toStr($tot['in'], 2), 'total_out' => Money::toStr($tot['out'], 2),
            'net' => Money::toStr($tot['in'] - $tot['out'], 2),
            'overdue_receivable' => Money::toStr($overdueIn, 2), 'overdue_payable' => Money::toStr($overdueOut, 2),
        ];
    }
}
