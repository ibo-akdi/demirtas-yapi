<?php
declare(strict_types=1);

namespace App\Import;

use ZipArchive;

/**
 * Bağımlılıksız XLSX okuyucu (ZipArchive + SimpleXML).
 * Sayısal hücreler XML'deki metin olarak döner (float'a çevrilmez → kuruş kaybı olmaz).
 * Tarih biçimli hücreler 'Y-m-d' string'e çevrilir.
 */
final class XlsxReader
{
    private array $shared = [];
    private array $dateStyles = [];
    private array $sheets = [];
    private ZipArchive $zip;

    public function __construct(string $path)
    {
        $this->zip = new ZipArchive();
        if ($this->zip->open($path) !== true) {
            throw new \RuntimeException("XLSX açılamadı: $path");
        }
        $this->loadSharedStrings();
        $this->loadStyles();
        $this->loadWorkbook();
    }

    public function sheetNames(): array
    {
        return array_keys($this->sheets);
    }

    /** @return array<int,array<int,mixed>> 1 tabanlı satır no => [sütun index => değer] */
    public function rows(string $sheet): array
    {
        if (!isset($this->sheets[$sheet])) {
            throw new \RuntimeException("Sayfa yok: $sheet");
        }
        $xml = $this->xml($this->sheets[$sheet]);
        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $r = (int) $row['r'];
            $cells = [];
            foreach ($row->c as $c) {
                $col = self::colIndex((string) $c['r']);
                $t = (string) $c['t'];
                $s = (int) $c['s'];
                $v = isset($c->v) ? (string) $c->v : null;
                if ($t === 's') {
                    $val = $this->shared[(int) $v] ?? '';
                } elseif ($t === 'inlineStr') {
                    $val = self::text($c->is);
                } elseif ($t === 'str' || $t === 'e') {
                    $val = $v;
                } elseif ($t === 'b') {
                    $val = $v === '1';
                } else {
                    $val = $v;
                    if ($v !== null && isset($this->dateStyles[$s]) && is_numeric($v)) {
                        $val = self::serialToDate($v);
                    }
                }
                $cells[$col] = $val;
            }
            $rows[$r] = $cells;
        }
        return $rows;
    }

    /** Başlık satırını anahtar yaparak ilişkisel dizi döndürür. */
    public function assoc(string $sheet): array
    {
        $rows = $this->rows($sheet);
        $headerRowNo = array_key_first($rows);
        $header = $rows[$headerRowNo];
        unset($rows[$headerRowNo]);
        $out = [];
        foreach ($rows as $no => $cells) {
            $rec = [];
            $empty = true;
            foreach ($header as $ci => $name) {
                $v = $cells[$ci] ?? null;
                if ($v !== null && $v !== '') {
                    $empty = false;
                }
                $rec[trim((string) $name)] = $v;
            }
            if (!$empty) {
                $out[$no] = $rec;
            }
        }
        return $out;
    }

    public static function serialToDate(string $serial): string
    {
        $days = (int) floor((float) $serial);
        // Excel 1900 sistemi: 25569 = 1970-01-01
        return gmdate('Y-m-d', ($days - 25569) * 86400);
    }

    private static function colIndex(string $ref): int
    {
        preg_match('/^([A-Z]+)/', $ref, $m);
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }

    private static function text(\SimpleXMLElement $node): string
    {
        $s = '';
        $children = $node->children();
        if ($children === null) {
            return '';
        }
        foreach ($children as $ch) {
            $name = $ch->getName();
            if ($name === 't') {
                $s .= (string) $ch;
            } elseif ($name === 'r') {
                foreach ($ch->children() as $rc) {
                    if ($rc->getName() === 't') {
                        $s .= (string) $rc;
                    }
                }
            }
        }
        return $s;
    }

    private function xml(string $name): \SimpleXMLElement
    {
        $data = $this->zip->getFromName($name);
        if ($data === false) {
            throw new \RuntimeException("XLSX içinde dosya yok: $name");
        }
        // XXE'ye karşı: harici varlıklar yüklenmez (PHP 8'de varsayılan), LIBXML_NONET ile ağ erişimi kapalı.
        $x = simplexml_load_string($data, \SimpleXMLElement::class, LIBXML_NONET);
        if ($x === false) {
            throw new \RuntimeException("XML okunamadı: $name");
        }
        return $x;
    }

    private function loadSharedStrings(): void
    {
        if ($this->zip->locateName('xl/sharedStrings.xml') === false) {
            return;
        }
        foreach ($this->xml('xl/sharedStrings.xml')->si as $si) {
            $this->shared[] = self::text($si);
        }
    }

    private function loadStyles(): void
    {
        if ($this->zip->locateName('xl/styles.xml') === false) {
            return;
        }
        $x = $this->xml('xl/styles.xml');
        $custom = [];
        if (isset($x->numFmts)) {
            foreach ($x->numFmts->numFmt as $f) {
                $custom[(int) $f['numFmtId']] = (string) $f['formatCode'];
            }
        }
        $builtinDates = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];
        $i = 0;
        foreach ($x->cellXfs->xf as $xf) {
            $id = (int) $xf['numFmtId'];
            $isDate = in_array($id, $builtinDates, true)
                || (isset($custom[$id]) && preg_match('/[dmyhs]/i', preg_replace('/"[^"]*"|\[[^\]]*\]/', '', $custom[$id])));
            if ($isDate) {
                $this->dateStyles[$i] = true;
            }
            $i++;
        }
    }

    private function loadWorkbook(): void
    {
        $wb = $this->xml('xl/workbook.xml');
        $rels = $this->xml('xl/_rels/workbook.xml.rels');
        $map = [];
        foreach ($rels->Relationship as $r) {
            $map[(string) $r['Id']] = (string) $r['Target'];
        }
        foreach ($wb->sheets->sheet as $s) {
            $rid = (string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $target = $map[$rid];
            $target = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
            $this->sheets[(string) $s['name']] = $target;
        }
    }
}
