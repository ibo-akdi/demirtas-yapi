<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Money;

/**
 * Alacak yaşlandırma. Saf fonksiyon.
 *
 * Yöntem: FIFO kapama. Hesabın alacak hareketleri (tahsilat, iade vb.) en eski borç
 * kaleminden başlayarak kapatılır; kalan açık borç kalemleri gün dilimlerine dağıtılır.
 *   basis = 'due'  : gün = rapor tarihi − vade tarihi  (vadesi gelmemişler ayrı sütunda)
 *   basis = 'date' : gün = rapor tarihi − belge tarihi
 * Dilimler: 0–30, 31–60, 61–90, 90+  (0–30 = vadesi bugün ile 30 gün önce arasında geçmiş).
 */
final class AgingCalculator
{
    public const BUCKETS = ['not_due', 'd0_30', 'd31_60', 'd61_90', 'd90p'];

    /**
     * @param array<int,array{movement_date:string,due_date:?string,debit:string,credit:string}> $movements
     *        Tek bir cari hesabın TL hareketleri (sıra önemsiz; tarih + id sırasına sokulur).
     * @return array{buckets:array<string,string>,total:string,open_items:array}
     */
    public static function forAccount(array $movements, string $asOf, string $basis = 'due'): array
    {
        usort($movements, static fn($a, $b) =>
            [$a['movement_date'], $a['id'] ?? 0] <=> [$b['movement_date'], $b['id'] ?? 0]);

        $open = [];   // borç kalemleri: [date, due, remaining]
        $credit = 0;  // dağıtılmamış alacak havuzu
        foreach ($movements as $m) {
            $d = Money::toInt($m['debit'], 2);
            $c = Money::toInt($m['credit'], 2);
            if ($d > 0) {
                $open[] = ['date' => $m['movement_date'], 'due' => $m['due_date'] ?: $m['movement_date'], 'remaining' => $d, 'ref' => $m['description'] ?? ''];
            }
            if ($c > 0) {
                $credit += $c;
            }
        }
        // FIFO: alacakları en eski borçtan düş
        foreach ($open as &$o) {
            if ($credit <= 0) {
                break;
            }
            $use = min($credit, $o['remaining']);
            $o['remaining'] -= $use;
            $credit -= $use;
        }
        unset($o);

        $buckets = array_fill_keys(self::BUCKETS, 0);
        $items = [];
        $asOfTs = strtotime($asOf);
        foreach ($open as $o) {
            if ($o['remaining'] <= 0) {
                continue;
            }
            $ref = $basis === 'date' ? $o['date'] : $o['due'];
            $days = (int) floor(($asOfTs - strtotime($ref)) / 86400);
            $b = self::bucketFor($days, $basis);
            $buckets[$b] += $o['remaining'];
            $items[] = ['date' => $o['date'], 'due' => $o['due'], 'days' => $days, 'bucket' => $b,
                        'amount' => Money::toStr($o['remaining'], 2), 'ref' => $o['ref']];
        }
        $total = array_sum($buckets);
        return [
            'buckets' => array_map(static fn($v) => Money::toStr($v, 2), $buckets),
            'total' => Money::toStr($total, 2),
            'unapplied_credit' => Money::toStr($credit, 2), // müşteri avansı (fazla ödeme)
            'open_items' => $items,
        ];
    }

    public static function bucketFor(int $days, string $basis = 'due'): string
    {
        if ($basis === 'due' && $days < 0) {
            return 'not_due';
        }
        $days = max(0, $days);
        return match (true) {
            $days <= 30 => 'd0_30',
            $days <= 60 => 'd31_60',
            $days <= 90 => 'd61_90',
            default => 'd90p',
        };
    }
}
