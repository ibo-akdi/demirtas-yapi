<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Import\Normalizer as N;
use PHPUnit\Framework\TestCase;

/** Eski Excel'deki gerçek hatalı değer örnekleriyle. */
final class NormalizerTest extends TestCase
{
    public function testDecimalFormats(): void
    {
        $this->assertSame('16650.41', N::decimal('16.650,41')[0]);
        $this->assertSame('115101.47', N::decimal('115101.47')[0]);
        $this->assertSame('49745.87', N::decimal('₺49.745,87')[0]);
        $this->assertSame('224164.61', N::decimal('224.164,61 TL')[0]);
        $this->assertSame('25000', N::decimal('25 bin')[0]);
        $this->assertSame('200000', N::decimal('200.000')[0]);
        $this->assertSame('125081.7', N::decimal(125081.7)[0]);
        $this->assertSame('-18390.45', N::decimal('-18.390,45')[0]);
    }

    public function testAmbiguousNumbersAreFlagged(): void
    {
        [$v, $note] = N::decimal('12,500,00');
        $this->assertSame('12500', $v);
        $this->assertNotNull($note);
        [$v, $note] = N::decimal('1.250.50');   // 125.050 DEĞİL
        $this->assertSame('1250.5', $v);
        $this->assertNotNull($note);
        [$v, $note] = N::decimal('123.100');
        $this->assertSame('123100', $v);
        $this->assertNotNull($note);
    }

    public function testUnreadableAndApproximateValuesRejected(): void
    {
        $this->assertNull(N::decimal('?')[0]);
        $this->assertNull(N::decimal('yaklaşık 15 bin')[0]);
        $this->assertNull(N::decimal('sorulacak')[0]);
        $this->assertNull(N::decimal('-')[0]);
    }

    public function testVatIncludedDetection(): void
    {
        [$v, , $inc] = N::decimal('33,44 KDV dahil');
        $this->assertSame('33.44', $v);
        $this->assertTrue($inc);
        $this->assertFalse(N::decimal('152,50 + KDV')[2]);
    }

    public function testVatRates(): void
    {
        $this->assertSame('20', N::vat('%20')[0]);
        $this->assertSame('20', N::vat('0,20')[0]);
        $this->assertSame('20', N::vat(20)[0]);
        $this->assertSame('1', N::vat('%1')[0]);
        $this->assertSame('10', N::vat('10')[0]);
        [$v, $note] = N::vat('%18');
        $this->assertSame('20', $v);
        $this->assertNotNull($note);
    }

    public function testDates(): void
    {
        $this->assertSame('2025-10-05', N::date('05.10.2025')[0]);
        $this->assertSame('2025-10-17', N::date('17/10/25')[0]);
        $this->assertSame('2025-03-05', N::date('5.3.2025')[0]);
        $this->assertSame('2025-10-25', N::date('25-10-2025')[0]);
        $this->assertSame('2025-12-14', N::date('2025-12-14')[0]);
        $this->assertSame('2025-10-13', N::date('10/13/2025')[0]);   // ABD biçimi
        $this->assertNull(N::date('31.02.2025')[0]);
        $this->assertNull(N::date('geçen yıl')[0]);
    }

    public function testTaxNumbers(): void
    {
        [$v, $note, $ok] = N::taxNumber(371606023);           // Excel baştaki sıfırı silmiş
        $this->assertSame('0371606023', $v);
        $this->assertTrue($ok);
        $this->assertNotNull($note);
        $this->assertTrue(N::taxNumber('7279206511')[2]);
        $this->assertTrue(N::taxNumber('33917170214')[2]);      // geçerli TCKN
        $this->assertFalse(N::taxNumber('98456657262')[2]);     // geçersiz TCKN
        $this->assertSame('2682049170', N::taxNumber('2682049170 ')[0]);
    }

    public function testTypesSidesCurrencies(): void
    {
        foreach (['Müşteri', 'MÜŞTERİ', 'musteri', 'M'] as $t) {
            $this->assertSame('customer', N::accountType($t));
        }
        foreach (['tedarikci', 'T', 'Tedarikçi', 'TEDARİKÇİ'] as $t) {
            $this->assertSame('supplier', N::accountType($t));
        }
        foreach (['B', 'b', 'Borç', 'borçlu'] as $s) {
            $this->assertSame('debit', N::side($s));
        }
        foreach (['A', 'alacaklı', 'Alacak'] as $s) {
            $this->assertSame('credit', N::side($s));
        }
        $this->assertNull(N::side('-'));
        $this->assertSame('TRY', N::currency('₺')[0]);
        $this->assertSame('EUR', N::currency('Euro')[0]);
        $this->assertSame('EUR', N::currency('€')[0]);
    }

    public function testCitiesSalespeopleUnitsCategories(): void
    {
        $this->assertSame('Sivas', N::city('Sıvas')[0]);
        $this->assertSame('Kayseri', N::city('KAYSERI')[0]);
        $this->assertSame('Emre Doğan', N::salesperson('E. Doğan')[0]);
        $this->assertSame('Mehmet Kaya', N::salesperson('MEHMET')[0]);
        $this->assertSame('Serkan Öztürk', N::salesperson('Serkan Ö.')[0]);
        $this->assertNull(N::salesperson('Hakan Bey (ayrıldı)')[0]);
        $this->assertSame('ADET', N::unit('ad.')[0]);
        $this->assertSame('M2', N::unit('m²')[0]);
        $this->assertSame('KG', N::unit('kilo')[0]);
        $this->assertSame('İnşaat Demiri', N::category('i̇nşaat demiri')[0]);
        $this->assertSame(['TORBA', '50', 'KG'], N::conversion('1 torba = 50 kg'));
        $this->assertSame(['KUTU', '1.44', 'M2'], N::conversion('1 kutu = 1,44 m²'));
        $this->assertNull(N::conversion('torba'));
    }

    public function testPhoneAndEmail(): void
    {
        $this->assertSame('+905430787341', N::phone('0543-078-73-41')[0]);
        $this->assertSame('+905339731796', N::phone('905339731796')[0]);
        $this->assertSame('+903462238243', N::phone('(0346) 223 82 43')[0]);
        $this->assertNull(N::phone('0346 22')[0]);
        $this->assertNull(N::email('muhasebe@@yapi.com')[0]);
        $this->assertNull(N::email('-')[0]);
    }

    public function testEan13(): void
    {
        $this->assertTrue(N::validEan13('8693060641898'));
        $this->assertFalse(N::validEan13('8,60E+12'));
    }
}
