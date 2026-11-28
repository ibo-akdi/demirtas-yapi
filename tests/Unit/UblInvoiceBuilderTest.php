<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\InvoiceCalculator;
use App\Domain\UblInvoiceBuilder;
use PHPUnit\Framework\TestCase;

/** e-Fatura XML: UBL 2.1 XSD geçerliliği ve GİB UBL-TR alanları. */
final class UblInvoiceBuilderTest extends TestCase
{
    private function invoice(): array
    {
        $lines = [
            ['qty' => '100', 'unit_price' => '310.03', 'discount_rate' => '5', 'vat_rate' => '20'],
            ['qty' => '40', 'unit_price' => '295.44', 'discount_rate' => '0', 'vat_rate' => '1'],
            ['qty' => '3', 'unit_price' => '442.80', 'discount_rate' => '10', 'vat_rate' => '10'],
        ];
        $c = InvoiceCalculator::calculate($lines, 'amount', '250');
        $meta = [['CMN-0001', 'Çimento CEM I 42,5 R 50 kg', 'TORBA'], ['KRS-0002', 'Ahşap Kereste 2,5x15 (4 m)', 'ADET'], ['HRD-0063', 'Kapı Kolu Seti', 'ADET']];
        $il = [];
        foreach ($lines as $i => $l) {
            $il[] = $l + $c['lines'][$i] + ['line_no' => $i + 1, 'product_code' => $meta[$i][0], 'description' => $meta[$i][1], 'unit' => $meta[$i][2]];
        }
        return [
            'invoice_no' => 'DMR2026000000042', 'uuid' => '8d1f6a2e-3b44-4c1a-9d7e-0f2b6c9a1e55', 'profile' => 'TEMELFATURA',
            'invoice_date' => '2026-11-28', 'invoice_time' => '14:30:00', 'due_date' => '2026-12-28', 'currency' => 'TRY', 'notes' => null,
            'tax_number' => '7279206511', 'account_title' => 'Tekin Boya Ltd. Şti.', 'address' => '', 'district' => 'Merkez', 'city' => 'Sivas',
            'tax_office' => 'Erzincan', 'phone' => '+905430787341', 'email' => null,
            'dispatches' => [['dispatch_no' => 'IRS-2026-000007', 'dispatch_date' => '2026-11-28']],
            'lines' => $il, 'vat_breakdown' => $c['vat_breakdown'],
        ] + $c;
    }

    private function company(): array
    {
        return ['company_vkn' => '2950000007', 'company_title' => 'Demirtaş Yapı Market İnşaat Malzemeleri Tic. Ltd. Şti.',
            'company_address' => 'OSB 3. Cadde No:12', 'company_district' => 'Merkez', 'company_city' => 'Sivas', 'company_tax_office' => 'Sivas Kale'];
    }

    public function testValidAgainstUbl21Xsd(): void
    {
        $xml = (new UblInvoiceBuilder())->build($this->invoice(), $this->company());
        $doc = new \DOMDocument();
        $doc->loadXML($xml);
        libxml_use_internal_errors(true);
        $ok = $doc->schemaValidate(dirname(__DIR__, 2) . '/resources/ubl21/maindoc/UBL-Invoice-2.1.xsd');
        $errors = array_map(static fn($e) => trim($e->message), libxml_get_errors());
        libxml_clear_errors();
        $this->assertTrue($ok, implode("\n", $errors));
    }

    public function testGibFieldsAndTotals(): void
    {
        $inv = $this->invoice();
        $x = new \SimpleXMLElement((new UblInvoiceBuilder())->build($inv, $this->company()));
        $x->registerXPathNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $x->registerXPathNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $v = fn($p) => (string) $x->xpath($p)[0];
        $this->assertSame('TR1.2', $v('//cbc:CustomizationID'));
        $this->assertSame('TEMELFATURA', $v('//cbc:ProfileID'));
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{3}20\d{2}\d{9}$/', $v('/*/cbc:ID'));
        $this->assertSame('SATIS', $v('//cbc:InvoiceTypeCode'));
        $this->assertSame('3', $v('//cbc:LineCountNumeric'));
        $this->assertSame($inv['payable_total'], $v('//cac:LegalMonetaryTotal/cbc:PayableAmount'));
        $this->assertSame($inv['vat_total'], $v('/*/cac:TaxTotal/cbc:TaxAmount'));
        $this->assertCount(3, $x->xpath('/*/cac:TaxTotal/cac:TaxSubtotal'));          // %20, %10, %1
        $this->assertSame('0015', $v('//cac:TaxScheme/cbc:TaxTypeCode'));
        $this->assertSame('C62', (string) $x->xpath('//cac:InvoiceLine/cbc:InvoicedQuantity/@unitCode')[0]);
        $sumLines = 0;
        foreach ($x->xpath('//cac:InvoiceLine/cbc:LineExtensionAmount') as $a) {
            $sumLines += (int) round(((float) (string) $a) * 100);
        }
        $this->assertSame((int) round((float) $inv['net_total'] * 100), $sumLines);
    }

    public function testAmountInWords(): void
    {
        $this->assertSame('BinİkiYüzOtuzDörtTürkLirasıElliAltıKuruş', UblInvoiceBuilder::amountInWords('1234.56'));
        $this->assertSame('YüzTürkLirası', UblInvoiceBuilder::amountInWords('100'));
        $this->assertSame('İkiBinTürkLirası', UblInvoiceBuilder::amountInWords('2000'));
        $this->assertSame('SıfırTürkLirasıOnKuruş', UblInvoiceBuilder::amountInWords('0.10'));
    }
}
