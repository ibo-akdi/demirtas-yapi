<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ExchangeRateService;
use PHPUnit\Framework\TestCase;

final class ExchangeRateParseTest extends TestCase
{
    public function testParsesTcmbXml(): void
    {
        // tcmb.gov.tr/kurlar/202512/31122025.xml (bülten 2025/249) biçiminde örnek
        $xml = '<?xml version="1.0" encoding="UTF-8"?><Tarih_Date Tarih="31.12.2025" Date="12/31/2025" Bulten_No="2025/249">'
            . '<Currency CrossOrder="0" Kod="USD" CurrencyCode="USD"><Unit>1</Unit><Isim>ABD DOLARI</Isim><ForexBuying>42.9000</ForexBuying><ForexSelling>42.9773</ForexSelling></Currency>'
            . '<Currency CrossOrder="9" Kod="EUR" CurrencyCode="EUR"><Unit>1</Unit><Isim>EURO</Isim><ForexBuying>50.2859</ForexBuying><ForexSelling>50.3765</ForexSelling></Currency>'
            . '<Currency CrossOrder="12" Kod="JPY" CurrencyCode="JPY"><Unit>100</Unit><Isim>JAPON YENİ</Isim><ForexBuying>27.4</ForexBuying><ForexSelling>27.5</ForexSelling></Currency>'
            . '</Tarih_Date>';
        $r = ExchangeRateService::parse($xml);
        $this->assertSame('2025-12-31', $r['date']);
        $this->assertSame('50.285900', $r['rates']['EUR']['buying']);
        $this->assertSame('50.376500', $r['rates']['EUR']['selling']);
        $this->assertArrayNotHasKey('JPY', $r['rates']);
    }
}
