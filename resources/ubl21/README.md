OASIS UBL 2.1 şemaları (Invoice + ortak bileşenler). Kaynak: github.com/phax/ph-ubl ve github.com/phax/ph-xsds (Apache-2.0 / OASIS lisansı).
GİB UBL-TR 1.2 paketi aynı UBL 2.1 XSD'lerini kullanır; GİB'e özgü kurallar schematron ile ayrıca denetlenir.
CCTS ve xmldsig import'larına yerel schemaLocation eklendi (ağsız doğrulama için). Testler: tests/Unit/UblInvoiceBuilderTest.php
