<?php
declare(strict_types=1);

namespace App\Pdf;

use App\Core\Db;
use App\Core\Money;

/** Cari ekstre PDF'i (tFPDF + DejaVu Sans: Türkçe karakterler için UTF-8 TrueType). */
final class StatementPdf
{
    public static function render(array $a, array $s, string $from, string $to, bool $try): string
    {
        if (!defined('FPDF_FONTPATH')) {
            define('FPDF_FONTPATH', self::fontDir());
        }
        require_once APP_ROOT . '/lib/tfpdf/font/unifont/ttfonts.php';
        require_once APP_ROOT . '/lib/tfpdf/tfpdf.php';
        $company = Db::value("SELECT `value` FROM settings WHERE `key`='company_title'") ?: 'Demirtaş Yapı Market';
        $cur = $try ? 'TL' : ($a['currency'] === 'TRY' ? 'TL' : $a['currency']);

        $pdf = new \tFPDF('P', 'mm', 'A4');
        $pdf->SetTitle('Cari Ekstre ' . $a['code'], true);
        $pdf->SetAuthor($company, true);
        $pdf->AddFont('DejaVu', '', 'DejaVuSansCondensed.ttf', true);
        $pdf->AddFont('DejaVu', 'B', 'DejaVuSansCondensed-Bold.ttf', true);
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AliasNbPages();
        $pdf->AddPage();

        $pdf->SetFont('DejaVu', 'B', 14);
        $pdf->Cell(0, 7, $company, 0, 1);
        $pdf->SetFont('DejaVu', '', 9);
        $pdf->Cell(0, 5, 'CARİ HESAP EKSTRESİ  ·  ' . trdate($from) . ' – ' . trdate($to) . '  ·  Para birimi: ' . $cur, 0, 1);
        $pdf->Ln(2);
        $pdf->SetFillColor(243, 244, 246);
        $pdf->SetFont('DejaVu', 'B', 10);
        $pdf->Cell(0, 6, $a['code'] . '  ' . $a['title'], 0, 1, 'L', true);
        $pdf->SetFont('DejaVu', '', 8.5);
        $pdf->Cell(0, 5, 'VKN/TCKN: ' . ($a['tax_number'] ?: '-') . '   Vergi Dairesi: ' . ($a['tax_office'] ?: '-') . '   ' . trim(($a['district'] ?? '') . ' / ' . ($a['city'] ?? ''), ' /'), 0, 1, 'L', true);
        $pdf->Ln(3);

        $w = [20, 20, 74, 24, 24, 24];
        $pdf->SetFont('DejaVu', 'B', 8.5);
        $pdf->SetFillColor(31, 41, 55);
        $pdf->SetTextColor(255);
        foreach (['Tarih', 'Vade', 'Açıklama', 'Borç', 'Alacak', 'Bakiye'] as $i => $h) {
            $pdf->Cell($w[$i], 6, $h, 0, 0, $i >= 3 ? 'R' : 'L', true);
        }
        $pdf->Ln();
        $pdf->SetTextColor(0);
        $pdf->SetFont('DejaVu', '', 8);
        $pdf->Cell($w[0] + $w[1] + $w[2], 5.5, 'Devir (' . trdate($from) . ' öncesi)', 'B');
        $pdf->Cell($w[3] + $w[4], 5.5, '', 'B');
        $pdf->Cell($w[5], 5.5, self::bal($s['opening']), 'B', 1, 'R');
        $fill = false;
        foreach ($s['rows'] as $r) {
            $pdf->SetFillColor(249, 250, 251);
            $desc = mb_strimwidth((string) $r['description'], 0, 60, '…');
            $pdf->Cell($w[0], 5.5, trdate($r['movement_date']), 0, 0, 'L', $fill);
            $pdf->Cell($w[1], 5.5, trdate($r['due_date']), 0, 0, 'L', $fill);
            $pdf->Cell($w[2], 5.5, $desc, 0, 0, 'L', $fill);
            $pdf->Cell($w[3], 5.5, Money::toInt($r['debit'], 2) ? Money::fmt($r['debit']) : '', 0, 0, 'R', $fill);
            $pdf->Cell($w[4], 5.5, Money::toInt($r['credit'], 2) ? Money::fmt($r['credit']) : '', 0, 0, 'R', $fill);
            $pdf->Cell($w[5], 5.5, self::bal($r['balance']), 0, 1, 'R', $fill);
            $fill = !$fill;
        }
        $pdf->SetFont('DejaVu', 'B', 8.5);
        $pdf->Cell($w[0] + $w[1] + $w[2], 6.5, 'Dönem toplamı / Kapanış bakiyesi', 'T');
        $pdf->Cell($w[3], 6.5, Money::fmt($s['debit']), 'T', 0, 'R');
        $pdf->Cell($w[4], 6.5, Money::fmt($s['credit']), 'T', 0, 'R');
        $pdf->Cell($w[5], 6.5, self::bal($s['closing']), 'T', 1, 'R');
        $pdf->Ln(4);
        $pdf->SetFont('DejaVu', '', 7.5);
        $pdf->MultiCell(0, 4, '(B) bakiye cari hesabın bize borçlu, (A) bakiye alacaklı olduğunu gösterir. Bu ekstre ' . date('d.m.Y H:i')
            . " tarihinde sistemden üretilmiştir. Mutabık değilseniz 15 gün içinde bildiriniz.");
        return $pdf->Output('S');
    }

    private static function bal(string $v): string
    {
        $i = Money::toInt($v, 2);
        return Money::fmt(Money::toStr(abs($i), 2)) . ($i === 0 ? '' : ($i > 0 ? ' (B)' : ' (A)'));
    }

    /** Yazı tipi önbelleği için yazılabilir dizin (paylaşımlı hostingde lib/ salt okunur olabilir). */
    private static function fontDir(): string
    {
        $dst = APP_ROOT . '/storage/cache/fonts/';
        if (!is_dir($dst . 'unifont')) {
            @mkdir($dst . 'unifont', 0775, true);
            foreach (glob(APP_ROOT . '/lib/tfpdf/font/unifont/*.{ttf,php}', GLOB_BRACE) as $f) {
                @copy($f, $dst . 'unifont/' . basename($f));
            }
        }
        return is_writable($dst . 'unifont') ? $dst : APP_ROOT . '/lib/tfpdf/font/';
    }
}
