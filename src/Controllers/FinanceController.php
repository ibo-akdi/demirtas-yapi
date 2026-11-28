<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Domain\CashFlowService;
use App\Domain\ChequeService;
use App\Domain\ExchangeRateService;
use App\Domain\PaymentService;

final class FinanceController extends Controller
{
    public function payments(): string
    {
        return $this->view('payments/index', ['title' => 'Tahsilat / Ödeme', 'rows' => PaymentService::list(['direction' => $this->q('direction')])]);
    }

    public function paymentForm(): string
    {
        return $this->view('payments/form', ['title' => 'Tahsilat / Ödeme Gir',
            'accounts' => Db::all('SELECT id, code, title, type, currency FROM accounts WHERE is_active = 1 ORDER BY title'),
            'selected' => (int) $this->q('account_id', '0'),
            'portfolio' => ChequeService::list(['status' => 'portfolio', 'direction' => 'in'])]);
    }

    public function createPayment(): string
    {
        $id = PaymentService::record($_POST);
        $p = Db::one('SELECT payment_no, account_id FROM payments WHERE id = ?', [$id]);
        return $this->redirect('/accounts/' . $p['account_id'], "{$p['payment_no']} kaydedildi.");
    }

    public function cheques(): string
    {
        return $this->view('cheques/index', ['title' => 'Çekler', 'rows' => ChequeService::list(['status' => $this->q('status'), 'direction' => $this->q('direction')])]);
    }

    public function chequeStatus(string $id): string
    {
        ChequeService::setStatus((int) $id, (string) $this->p('status'));
        return $this->redirect('/cheques', 'Çek durumu güncellendi.');
    }

    public function rates(): string
    {
        return $this->view('rates/index', ['title' => 'Döviz Kurları (TCMB)', 'rows' => Db::all('SELECT * FROM exchange_rates ORDER BY rate_date DESC, currency LIMIT 120')]);
    }

    public function fetchRates(): string
    {
        $date = $this->date($this->p('date'), date('Y-m-d'));
        try {
            $r = ExchangeRateService::fetch($date);
            return $this->redirect('/rates', 'TCMB kurları alındı (bülten ' . $r['date'] . '): EUR alış ' . ($r['rates']['EUR']['buying'] ?? '-'));
        } catch (\Throwable $e) {
            return $this->redirect('/rates', 'TCMB servisine ulaşılamadı: ' . $e->getMessage(), 'error');
        }
    }

    public function fx(): string
    {
        $date = $this->date($this->q('date'), date('Y-m-d'));
        return $this->view('reports/fx', ['title' => 'Kur Farkı', 'rows' => ExchangeRateService::fxReport($date), 'date' => $date]);
    }

    public function postFx(string $id): string
    {
        $mid = ExchangeRateService::postFxDifference((int) $id, $this->date($this->p('date'), date('Y-m-d')));
        return $this->redirect('/reports/fx', $mid ? 'Kur farkı cariye işlendi.' : 'İşlenecek kur farkı yok.');
    }

    public function cashflow(): string
    {
        $days = max(7, min(90, (int) $this->q('days', '30')));
        return $this->view('reports/cashflow', ['title' => 'Nakit Akışı Tahmini', 'cf' => CashFlowService::forecast($days), 'days' => $days]);
    }
}
