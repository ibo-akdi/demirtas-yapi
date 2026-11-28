<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Money;
use App\Core\ValidationException;

/**
 * Fatura / sipariş tutar hesabı. Saf fonksiyon: veritabanına dokunmaz, birim testlerle doğrulanır.
 *
 * Kurallar (README "Hesap kuralları" bölümünde de yazılı):
 *  1. Satır brüt      = yuvarla(miktar × birim fiyat)                         (kuruş)
 *  2. Satır iskontosu = yuvarla(brüt × satır iskonto %)
 *  3. Satır net₁      = brüt − satır iskontosu
 *  4. Genel iskonto   = oran ise yuvarla(Σnet₁ × %), tutar ise girilen tutar (Σnet₁'i aşamaz)
 *  5. Genel iskonto satırlara net₁ oranında dağıtılır; kuruş artıkları en büyük kalan yöntemiyle
 *     verilir → satır paylarının toplamı genel iskontoya kuruşu kuruşuna eşittir.
 *  6. Satır matrahı   = net₁ − genel iskonto payı
 *  7. KDV           = oran bazında yuvarla(Σmatrah × KDV %) — karışık oranlar ayrı ayrı hesaplanır
 *  8. Satır KDV'si   = oran grubunun KDV'si satır matrahları oranında dağıtılır (Σsatır KDV = grup KDV)
 *     Ödenecek = Σmatrah + ΣKDV.  (Satır satır yuvarlama 200,00 matrahta 39,99 KDV verebilirdi.)
 * Genel iskonto KDV'den ÖNCE düşülür (KDV Kanunu md. 25/a: iskontolar matraha dahil edilmez).
 */
final class InvoiceCalculator
{
    /**
     * @param array<int,array{qty:string,unit_price:string,discount_rate?:string,vat_rate:string}> $lines
     * @param string $generalType 'none' | 'rate' | 'amount'
     */
    public static function calculate(array $lines, string $generalType = 'none', string|int $generalValue = '0'): array
    {
        if (!$lines) {
            throw new ValidationException('Belgede en az bir satır olmalı.');
        }
        $out = [];
        $sumNet1 = 0;
        foreach ($lines as $i => $l) {
            $qty = Money::toInt($l['qty'], 3);
            $price = Money::toInt($l['unit_price'], 4);
            $dr = Money::toInt($l['discount_rate'] ?? '0', 2);
            $vr = Money::toInt($l['vat_rate'], 2);
            if ($qty <= 0) {
                throw new ValidationException('Satır ' . ($i + 1) . ': miktar sıfırdan büyük olmalı.');
            }
            if ($price < 0) {
                throw new ValidationException('Satır ' . ($i + 1) . ': birim fiyat negatif olamaz.');
            }
            if ($dr < 0 || $dr > 10000) {
                throw new ValidationException('Satır ' . ($i + 1) . ': iskonto oranı 0–100 arasında olmalı.');
            }
            if (!in_array($vr, [0, 100, 1000, 2000], true)) {
                throw new ValidationException('Satır ' . ($i + 1) . ': KDV oranı %0, %1, %10 veya %20 olmalı.');
            }
            $gross = Money::lineAmount($qty, $price);
            $disc = Money::percent($gross, $dr);
            $net1 = $gross - $disc;
            $sumNet1 += $net1;
            $out[$i] = compact('qty', 'price', 'dr', 'vr', 'gross', 'disc', 'net1');
        }

        // --- genel (fatura altı) iskonto
        $general = 0;
        if ($generalType === 'rate') {
            $gr = Money::toInt((string) $generalValue, 2);
            if ($gr < 0 || $gr > 10000) {
                throw new ValidationException('Genel iskonto oranı 0–100 arasında olmalı.');
            }
            $general = Money::percent($sumNet1, $gr);
        } elseif ($generalType === 'amount') {
            $general = Money::toInt((string) $generalValue, 2);
            if ($general < 0) {
                throw new ValidationException('Genel iskonto tutarı negatif olamaz.');
            }
            if ($general > $sumNet1) {
                throw new ValidationException('Genel iskonto, iskontolu satır toplamını aşamaz.');
            }
        } elseif ($generalType !== 'none') {
            throw new ValidationException('Geçersiz genel iskonto tipi.');
        }

        $shares = self::allocate($general, array_column($out, 'net1'));

        // KDV oran bazında matrah üzerinden bir kez yuvarlanır (matrah × oran), sonra satırlara dağıtılır.
        // Böylece fatura üzerindeki "KDV %20 matrah 200,00 → 40,00" her zaman kendi içinde tutarlıdır.
        $groupBase = [];
        foreach ($out as $i => $r) {
            $out[$i]['net'] = $r['net1'] - $shares[$i];
            $groupBase[$r['vr']][$i] = $out[$i]['net'];
        }
        $lineVat = [];
        foreach ($groupBase as $vr => $nets) {
            $groupVat = Money::percent(array_sum($nets), $vr);
            $lineVat += self::allocate($groupVat, $nets);
        }

        $tot = ['gross' => 0, 'line_discount' => 0, 'general_discount' => $general, 'net' => 0, 'vat' => 0];
        $breakdown = [];
        $result = [];
        foreach ($out as $i => $r) {
            $share = $shares[$i];
            $net = $r['net'];
            $vat = $lineVat[$i];
            $tot['gross'] += $r['gross'];
            $tot['line_discount'] += $r['disc'];
            $tot['net'] += $net;
            $tot['vat'] += $vat;
            $key = Money::toStr($r['vr'], 2);
            $breakdown[$key]['base'] = ($breakdown[$key]['base'] ?? 0) + $net;
            $breakdown[$key]['vat'] = ($breakdown[$key]['vat'] ?? 0) + $vat;
            $result[$i] = [
                'gross_amount' => Money::toStr($r['gross'], 2),
                'discount_amount' => Money::toStr($r['disc'], 2),
                'general_discount_share' => Money::toStr($share, 2),
                'net_amount' => Money::toStr($net, 2),
                'vat_amount' => Money::toStr($vat, 2),
                'line_total' => Money::toStr($net + $vat, 2),
            ];
        }
        krsort($breakdown, SORT_NUMERIC);
        $bd = [];
        foreach ($breakdown as $rate => $v) {
            $bd[$rate] = ['base' => Money::toStr($v['base'], 2), 'vat' => Money::toStr($v['vat'], 2)];
        }
        return [
            'lines' => $result,
            'gross_total' => Money::toStr($tot['gross'], 2),
            'line_discount_total' => Money::toStr($tot['line_discount'], 2),
            'general_discount_total' => Money::toStr($tot['general_discount'], 2),
            'net_total' => Money::toStr($tot['net'], 2),
            'vat_total' => Money::toStr($tot['vat'], 2),
            'payable_total' => Money::toStr($tot['net'] + $tot['vat'], 2),
            'vat_breakdown' => $bd,
        ];
    }

    /**
     * Bir tutarı ağırlıklara orantılı dağıtır (en büyük kalan yöntemi).
     * Σsonuç == $amount garanti edilir.
     * @param int[] $weights
     * @return int[]
     */
    public static function allocate(int $amount, array $weights): array
    {
        $keys = array_keys($weights);
        $total = array_sum($weights);
        $res = array_fill_keys($keys, 0);
        if ($amount === 0 || $total === 0) {
            return $res;
        }
        $rem = [];
        $given = 0;
        foreach ($weights as $k => $w) {
            $num = $amount * $w;
            $res[$k] = intdiv($num, $total);
            $rem[$k] = $num % $total;
            $given += $res[$k];
        }
        $left = $amount - $given;
        // kalanı büyükten küçüğe; eşitlikte önce gelen satır
        uksort($rem, static fn($a, $b) => [$rem[$b], array_search($a, $keys, true)] <=> [$rem[$a], array_search($b, $keys, true)]);
        foreach (array_keys($rem) as $k) {
            if ($left <= 0) {
                break;
            }
            $res[$k]++;
            $left--;
        }
        return $res;
    }
}
