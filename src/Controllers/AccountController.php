<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Rbac;
use App\Domain\AccountService;
use App\Domain\RiskService;
use App\Pdf\StatementPdf;

final class AccountController extends Controller
{
    public function index(): string
    {
        $f = ['q' => $this->q('q'), 'type' => $this->q('type'), 'all' => $this->q('all')];
        return $this->view('accounts/index', ['title' => 'Cari Hesaplar', 'rows' => AccountService::list($f, $this->user()), 'f' => $f]);
    }

    public function show(string $id): string
    {
        $a = AccountService::find((int) $id);
        AccountService::assertVisible($a, $this->user());
        $isCustomer = $a['type'] === 'customer';
        return $this->view('accounts/show', [
            'title' => $a['title'],
            'a' => $a,
            'balance' => AccountService::balance((int) $id),
            'risk' => $isCustomer ? RiskService::status($a) : null,
            'aging' => AccountService::aging((int) $id, date('Y-m-d')),
            'movements' => array_reverse(AccountService::statement((int) $id, '2000-01-01', '2999-12-31')['rows']),
            'canEdit' => Rbac::can($this->user(), 'accounts.edit'),
        ]);
    }

    public function form(?string $id = null): string
    {
        $a = $id ? AccountService::find((int) $id) : ['type' => 'customer', 'currency' => 'TRY', 'payment_term_days' => 30, 'is_active' => 1, 'e_invoice_registered' => 1];
        return $this->view('accounts/form', ['title' => $id ? 'Cari düzenle' : 'Yeni cari', 'a' => $a,
            'salespeople' => Db::all("SELECT id, full_name FROM users WHERE role='satisci' AND is_active=1 ORDER BY full_name")]);
    }

    public function save(?string $id = null): string
    {
        $newId = AccountService::save($id ? (int) $id : null, $_POST);
        return $this->redirect('/accounts/' . $newId, 'Cari kaydedildi.');
    }

    public function statement(string $id): string
    {
        $a = AccountService::find((int) $id);
        AccountService::assertVisible($a, $this->user());
        $from = $this->date($this->q('from'), '2025-01-01');
        $to = $this->date($this->q('to'), date('Y-m-d'));
        $try = $this->q('try') === '1';
        return $this->view('accounts/statement', ['title' => 'Cari Ekstre', 'a' => $a, 'from' => $from, 'to' => $to, 'try' => $try,
            's' => AccountService::statement((int) $id, $from, $to, $try)]);
    }

    public function statementPdf(string $id): string
    {
        $a = AccountService::find((int) $id);
        AccountService::assertVisible($a, $this->user());
        $from = $this->date($this->q('from'), '2025-01-01');
        $to = $this->date($this->q('to'), date('Y-m-d'));
        $try = $this->q('try') === '1';
        $pdf = StatementPdf::render($a, AccountService::statement((int) $id, $from, $to, $try), $from, $to, $try);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="ekstre-' . preg_replace('/[^0-9.]/', '', $a['code']) . '-' . $to . '.pdf"');
        return $pdf;
    }

    public function aging(): string
    {
        $asOf = $this->date($this->q('date'), date('Y-m-d'));
        $basis = $this->q('basis') === 'date' ? 'date' : 'due';
        $type = $this->q('type') === 'supplier' ? 'supplier' : 'customer';
        return $this->view('reports/aging', ['title' => 'Yaşlandırma Raporu', 'r' => AccountService::agingReport($asOf, $basis, $type),
            'asOf' => $asOf, 'basis' => $basis, 'type' => $type]);
    }
}
