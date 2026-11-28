<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Ai\Assistant;
use App\Ai\LlmClient;
use App\Domain\DashboardService;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $date = $this->date($this->q('date'), date('Y-m-d'));
        return $this->view('dashboard/index', ['title' => 'Patron Paneli', 'd' => DashboardService::summary($date)]);
    }

    public function profit(): string
    {
        $from = $this->date($this->q('from'), date('Y-m-01'));
        $to = $this->date($this->q('to'), date('Y-m-d'));
        return $this->view('dashboard/profit', ['title' => 'Ürün Kârlılığı', 'rows' => DashboardService::profitability($from, $to, 200), 'from' => $from, 'to' => $to]);
    }

    public function assistant(): string
    {
        return $this->view('ai/index', ['title' => 'Yapay Zekâ Asistanı', 'result' => null, 'question' => '', 'llm' => LlmClient::configured()]);
    }

    public function ask(): string
    {
        $q = (string) $this->p('question', '');
        return $this->view('ai/index', ['title' => 'Yapay Zekâ Asistanı', 'result' => Assistant::ask($q, (int) $this->user()['id']), 'question' => $q, 'llm' => LlmClient::configured()]);
    }
}
