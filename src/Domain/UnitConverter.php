<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Money;
use App\Core\ValidationException;

/**
 * Birim dönüşümü. Her ürünün bir temel birimi vardır (stok bu birimde tutulur) ve
 * "1 <birim> = factor <temel birim>" şeklinde alternatif birimleri olur.
 *   Çimento 50 kg : temel TORBA, KG => 0.02     (1 kg = 0,02 torba)
 *   İnşaat demiri : temel KG,    TON => 1000    (1 ton = 1000 kg)
 */
final class UnitConverter
{
    /** @param array<string,string> $units birim => faktör (temel birim için '1') */
    public function __construct(private string $baseUnit, private array $units)
    {
        $this->units[$baseUnit] = '1';
    }

    public static function forProduct(array $product, array $unitRows): self
    {
        $u = [];
        foreach ($unitRows as $r) {
            $u[$r['unit']] = (string) $r['factor'];
        }
        return new self($product['base_unit'], $u);
    }

    public function units(): array
    {
        return array_keys($this->units);
    }

    public function factor(string $unit): string
    {
        if (!isset($this->units[$unit])) {
            throw new ValidationException("Bu ürün için '$unit' birimi tanımlı değil. Geçerli birimler: " . implode(', ', $this->units()));
        }
        return $this->units[$unit];
    }

    /** satış birimindeki miktarı temel birime çevirir (3 ondalık, yarım yukarı). */
    public function toBase(string $qty, string $unit): string
    {
        $f8 = Money::toInt($this->factor($unit), 8);
        $q3 = Money::toInt($qty, 3);
        return Money::toStr(Money::divRound($q3 * $f8, 100000000), 3);
    }

    /** temel birimdeki miktarı hedef birime çevirir. */
    public function fromBase(string $qtyBase, string $unit): string
    {
        $f8 = Money::toInt($this->factor($unit), 8);
        $q3 = Money::toInt($qtyBase, 3);
        return Money::toStr(Money::divRound($q3 * 100000000, $f8), 3);
    }

    /** Temel birim fiyatından hedef birim fiyatı: 1 torba 310 TL ise 1 kg = 6,2 TL. */
    public function priceFor(string $basePrice, string $unit): string
    {
        $f8 = Money::toInt($this->factor($unit), 8);
        $p4 = Money::toInt($basePrice, 4);
        return Money::toStr(Money::divRound($p4 * $f8, 100000000), 4);
    }

    /** Satış birimi fiyatından temel birim fiyatı (alış faturasında ton fiyatı => kg maliyeti). */
    public function basePriceFrom(string $unitPrice, string $unit): string
    {
        $f8 = Money::toInt($this->factor($unit), 8);
        $p4 = Money::toInt($unitPrice, 4);
        return Money::toStr(Money::divRound($p4 * 100000000, $f8), 4);
    }
}
