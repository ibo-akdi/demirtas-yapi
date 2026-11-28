<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Db;
use App\Core\Money;
use DOMDocument;
use DOMElement;

/**
 * GİB UBL-TR 1.2 e-Fatura / e-Arşiv XML üreticisi (imzasız).
 *  - UBLVersionID 2.1, CustomizationID TR1.2, ProfileID TEMELFATURA (e-Fatura mükellefi) / EARSIVFATURA
 *  - Fatura no: 3 karakter seri + yıl + 9 hane (GİB kuralı)
 *  - Satır iskontosu ve satıra dağıtılmış genel iskonto, satır düzeyinde AllowanceCharge olarak yazılır;
 *    satır LineExtensionAmount = tüm iskontolar düşülmüş net tutar; KDV satır bazında ve oran bazında özetlenir.
 * Element sırası UBL 2.1 XSD sırasına uyar; testler çıktıyı UBL-Invoice-2.1.xsd ile doğrular.
 * Mali mühür imzası (ext:UBLExtensions) entegratör tarafından eklenir — brif gereği gönderim yapılmaz.
 */
final class UblInvoiceBuilder
{
    private const NS_INV = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    private const NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /** Sistem birimi => UN/ECE Rec.20 birim kodu (GİB birim kod listesi) */
    public const UNIT_CODES = ['KG' => 'KGM', 'TON' => 'TNE', 'ADET' => 'C62', 'M' => 'MTR', 'M2' => 'MTK', 'KUTU' => 'BX',
        'PAKET' => 'PA', 'TORBA' => 'C62', 'KOVA' => 'C62', 'RULO' => 'C62', 'MAKARA' => 'C62', 'BOY' => 'C62'];

    private DOMDocument $doc;
    private string $cur;

    public static function forInvoice(int $invoiceId): string
    {
        $inv = InvoiceService::find($invoiceId);
        if ($inv['direction'] !== 'sales') {
            throw new \App\Core\ValidationException('e-Fatura XML yalnızca satış faturası için üretilir.');
        }
        $settings = [];
        foreach (Db::all('SELECT `key`, `value` FROM settings') as $s) {
            $settings[$s['key']] = $s['value'];
        }
        return (new self())->build($inv, $settings);
    }

    public function build(array $inv, array $company): string
    {
        $this->doc = new DOMDocument('1.0', 'UTF-8');
        $this->doc->formatOutput = true;
        $this->cur = $inv['currency'] ?: 'TRY';
        $root = $this->doc->createElementNS(self::NS_INV, 'Invoice');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', self::NS_CAC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', self::NS_CBC);
        $this->doc->appendChild($root);

        $this->cbc($root, 'UBLVersionID', '2.1');
        $this->cbc($root, 'CustomizationID', 'TR1.2');
        $this->cbc($root, 'ProfileID', $inv['profile']);
        $this->cbc($root, 'ID', $inv['invoice_no']);
        $this->cbc($root, 'CopyIndicator', 'false');
        $this->cbc($root, 'UUID', $inv['uuid']);
        $this->cbc($root, 'IssueDate', $inv['invoice_date']);
        $this->cbc($root, 'IssueTime', $inv['invoice_time']);
        $this->cbc($root, 'InvoiceTypeCode', 'SATIS');
        $this->cbc($root, 'Note', 'Yalnız: ' . self::amountInWords($inv['payable_total']));
        if (!empty($inv['notes'])) {
            $this->cbc($root, 'Note', $inv['notes']);
        }
        $this->cbc($root, 'DocumentCurrencyCode', $this->cur);
        $this->cbc($root, 'LineCountNumeric', (string) count($inv['lines']));

        foreach ($inv['dispatches'] ?? [] as $d) {
            $ref = $this->cac($root, 'DespatchDocumentReference');
            $this->cbc($ref, 'ID', $d['dispatch_no']);
            $this->cbc($ref, 'IssueDate', $d['dispatch_date']);
        }

        // GİB: imza bilgisini gösteren Signature elemanı (mali mühür entegratörde eklenir)
        $sig = $this->cac($root, 'Signature');
        $this->cbc($sig, 'ID', $company['company_vkn'] ?? '', ['schemeID' => 'VKN_TCKN']);
        $sp = $this->cac($sig, 'SignatoryParty');
        $pid = $this->cac($sp, 'PartyIdentification');
        $this->cbc($pid, 'ID', $company['company_vkn'] ?? '', ['schemeID' => 'VKN']);
        $this->address($sp, $company['company_address'] ?? '', $company['company_district'] ?? '', $company['company_city'] ?? '');
        $att = $this->cac($sig, 'DigitalSignatureAttachment');
        $ext = $this->cac($att, 'ExternalReference');
        $this->cbc($ext, 'URI', '#Signature_' . $inv['invoice_no']);

        // Satıcı
        $sup = $this->cac($this->cac($root, 'AccountingSupplierParty'), 'Party');
        $this->party($sup, $company['company_vkn'] ?? '', $company['company_title'] ?? '', $company['company_address'] ?? '',
            $company['company_district'] ?? '', $company['company_city'] ?? '', $company['company_tax_office'] ?? '',
            $company['company_phone'] ?? null, $company['company_email'] ?? null);

        // Alıcı
        $cus = $this->cac($this->cac($root, 'AccountingCustomerParty'), 'Party');
        $this->party($cus, (string) $inv['tax_number'], $inv['account_title'], (string) $inv['address'], (string) $inv['district'],
            (string) $inv['city'], (string) $inv['tax_office'], $inv['phone'], $inv['email']);

        // Ödeme vadesi
        $pm = $this->cac($root, 'PaymentMeans');
        $this->cbc($pm, 'PaymentMeansCode', 'ZZZ'); // GİB: ZZZ = diğer / vadeli
        $this->cbc($pm, 'PaymentDueDate', $inv['due_date']);

        // KDV toplamı (oran bazında)
        $tt = $this->cac($root, 'TaxTotal');
        $this->amount($tt, 'TaxAmount', $inv['vat_total']);
        foreach ($inv['vat_breakdown'] as $rate => $b) {
            $this->taxSubtotal($tt, $b['base'], $b['vat'], (string) $rate);
        }

        $lmt = $this->cac($root, 'LegalMonetaryTotal');
        $this->amount($lmt, 'LineExtensionAmount', $inv['net_total']);
        $this->amount($lmt, 'TaxExclusiveAmount', $inv['net_total']);
        $this->amount($lmt, 'TaxInclusiveAmount', $inv['payable_total']);
        $this->amount($lmt, 'AllowanceTotalAmount', Money::toStr(Money::toInt($inv['line_discount_total'], 2) + Money::toInt($inv['general_discount_total'], 2), 2));
        $this->amount($lmt, 'PayableAmount', $inv['payable_total']);

        foreach ($inv['lines'] as $l) {
            $this->line($root, $l);
        }
        return $this->doc->saveXML();
    }

    private function line(DOMElement $root, array $l): void
    {
        $il = $this->cac($root, 'InvoiceLine');
        $this->cbc($il, 'ID', (string) $l['line_no']);
        $this->cbc($il, 'InvoicedQuantity', self::trimQty($l['qty']), ['unitCode' => self::UNIT_CODES[$l['unit']] ?? 'C62']);
        $this->amount($il, 'LineExtensionAmount', $l['net_amount']);
        if (Money::toInt($l['discount_amount'], 2) > 0) {
            $ac = $this->cac($il, 'AllowanceCharge');
            $this->cbc($ac, 'ChargeIndicator', 'false');
            $this->cbc($ac, 'AllowanceChargeReason', 'Satır iskontosu');
            // %5 => 0.0500  (oran/100; scale-2 yüzde tamsayısı scale-4 ondalık olarak yazılır)
            $this->cbc($ac, 'MultiplierFactorNumeric', Money::toStr(Money::toInt($l['discount_rate'], 2), 4));
            $this->amount($ac, 'Amount', $l['discount_amount']);
            $this->amount($ac, 'BaseAmount', $l['gross_amount']);
        }
        if (Money::toInt($l['general_discount_share'], 2) > 0) {
            $ac = $this->cac($il, 'AllowanceCharge');
            $this->cbc($ac, 'ChargeIndicator', 'false');
            $this->cbc($ac, 'AllowanceChargeReason', 'Fatura altı (genel) iskonto payı');
            $this->amount($ac, 'Amount', $l['general_discount_share']);
            $this->amount($ac, 'BaseAmount', Money::toStr(Money::toInt($l['gross_amount'], 2) - Money::toInt($l['discount_amount'], 2), 2));
        }
        $tt = $this->cac($il, 'TaxTotal');
        $this->amount($tt, 'TaxAmount', $l['vat_amount']);
        $this->taxSubtotal($tt, $l['net_amount'], $l['vat_amount'], $l['vat_rate']);
        $item = $this->cac($il, 'Item');
        $this->cbc($item, 'Name', $l['description']);
        $sid = $this->cac($item, 'SellersItemIdentification');
        $this->cbc($sid, 'ID', $l['product_code']);
        $price = $this->cac($il, 'Price');
        $this->amount($price, 'PriceAmount', $l['unit_price'], 4);
    }

    private function taxSubtotal(DOMElement $parent, string $base, string $vat, string $rate): void
    {
        $st = $this->cac($parent, 'TaxSubtotal');
        $this->amount($st, 'TaxableAmount', $base);
        $this->amount($st, 'TaxAmount', $vat);
        $this->cbc($st, 'Percent', self::trimQty($rate));
        $cat = $this->cac($st, 'TaxCategory');
        if (Money::toInt($rate, 2) === 0) {
            $this->cbc($cat, 'TaxExemptionReasonCode', '351');
            $this->cbc($cat, 'TaxExemptionReason', 'Kdv - İstisna Olmayan Diğer');
        }
        $ts = $this->cac($cat, 'TaxScheme');
        $this->cbc($ts, 'Name', 'KDV GERCEK');
        $this->cbc($ts, 'TaxTypeCode', '0015');
    }

    private function party(DOMElement $p, string $taxNo, string $title, string $street, string $district, string $city,
                           string $taxOffice, ?string $phone, ?string $email): void
    {
        $isPerson = strlen($taxNo) === 11;
        $pid = $this->cac($p, 'PartyIdentification');
        $this->cbc($pid, 'ID', $taxNo, ['schemeID' => $isPerson ? 'TCKN' : 'VKN']);
        $pn = $this->cac($p, 'PartyName');
        $this->cbc($pn, 'Name', $title);
        $this->address($p, $street, $district, $city);
        $pts = $this->cac($p, 'PartyTaxScheme');
        $ts = $this->cac($pts, 'TaxScheme');
        $this->cbc($ts, 'Name', $taxOffice !== '' ? $taxOffice : '-');
        if ($phone || $email) {
            $c = $this->cac($p, 'Contact');
            if ($phone) {
                $this->cbc($c, 'Telephone', $phone);
            }
            if ($email) {
                $this->cbc($c, 'ElectronicMail', $email);
            }
        }
        if ($isPerson) {
            // TCKN'li alıcıda GİB Person (ad/soyad) ister: "Ad Soyad - Firma" biçiminden ayrıştır
            $name = trim(explode(' - ', $title)[0]);
            $parts = preg_split('/\s+/', $name);
            $family = count($parts) > 1 ? array_pop($parts) : $name;
            $person = $this->cac($p, 'Person');
            $this->cbc($person, 'FirstName', implode(' ', $parts) ?: $name);
            $this->cbc($person, 'FamilyName', $family);
        }
    }

    private function address(DOMElement $parent, string $street, string $district, string $city): void
    {
        $a = $this->cac($parent, 'PostalAddress');
        if ($street !== '') {
            $this->cbc($a, 'StreetName', $street);
        }
        $this->cbc($a, 'CitySubdivisionName', $district !== '' ? $district : 'Merkez');
        $this->cbc($a, 'CityName', $city !== '' ? $city : '-');
        $c = $this->cac($a, 'Country');
        $this->cbc($c, 'Name', 'Türkiye');
    }

    private function cac(DOMElement $parent, string $name): DOMElement
    {
        $e = $this->doc->createElementNS(self::NS_CAC, 'cac:' . $name);
        $parent->appendChild($e);
        return $e;
    }

    private function cbc(DOMElement $parent, string $name, string $value, array $attrs = []): DOMElement
    {
        $e = $this->doc->createElementNS(self::NS_CBC, 'cbc:' . $name);
        $e->appendChild($this->doc->createTextNode($value));
        foreach ($attrs as $k => $v) {
            $e->setAttribute($k, $v);
        }
        $parent->appendChild($e);
        return $e;
    }

    private function amount(DOMElement $parent, string $name, string $value, int $scale = 2): void
    {
        $this->cbc($parent, $name, Money::toStr(Money::toInt($value, $scale), $scale), ['currencyID' => $this->cur]);
    }

    private static function trimQty(string $q): string
    {
        return str_contains($q, '.') ? rtrim(rtrim($q, '0'), '.') : $q;
    }

    /** 1234.56 => "BinİkiYüzOtuzDörtTürkLirasıElliAltıKuruş" (GİB faturalarındaki yazıyla tutar biçimi) */
    public static function amountInWords(string $amount): string
    {
        $k = Money::toInt($amount, 2);
        $tl = intdiv($k, 100);
        $kr = $k % 100;
        $s = ($tl === 0 ? 'Sıfır' : self::words($tl)) . 'TürkLirası';
        if ($kr > 0) {
            $s .= self::words($kr) . 'Kuruş';
        }
        return $s;
    }

    private static function words(int $n): string
    {
        $ones = ['', 'Bir', 'İki', 'Üç', 'Dört', 'Beş', 'Altı', 'Yedi', 'Sekiz', 'Dokuz'];
        $tens = ['', 'On', 'Yirmi', 'Otuz', 'Kırk', 'Elli', 'Altmış', 'Yetmiş', 'Seksen', 'Doksan'];
        $groups = ['', 'Bin', 'Milyon', 'Milyar', 'Trilyon'];
        $out = '';
        $g = 0;
        while ($n > 0) {
            $chunk = $n % 1000;
            $n = intdiv($n, 1000);
            if ($chunk > 0) {
                $h = intdiv($chunk, 100);
                $t = intdiv($chunk % 100, 10);
                $o = $chunk % 10;
                $w = ($h > 0 ? ($h === 1 ? '' : $ones[$h]) . 'Yüz' : '') . $tens[$t] . $ones[$o];
                if ($g === 1 && $chunk === 1) {
                    $w = ''; // "BirBin" değil "Bin"
                }
                $out = $w . $groups[$g] . $out;
            }
            $g++;
        }
        return $out;
    }
}
