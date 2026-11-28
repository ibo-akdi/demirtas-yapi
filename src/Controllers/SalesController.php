<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Money;
use App\Core\Rbac;
use App\Domain\AccountService;
use App\Domain\DispatchService;
use App\Domain\InvoiceCalculator;
use App\Domain\InvoiceService;
use App\Domain\OrderService;
use App\Domain\RiskService;
use App\Domain\StockService;
use App\Domain\UblInvoiceBuilder;

final class SalesController extends Controller
{
    // ------------------------------------------------------------ sipariş
    public function orders(): string
    {
        $f = ['status' => $this->q('status'), 'account_id' => $this->q('account_id')];
        return $this->view('orders/index', ['title' => 'Siparişler', 'rows' => OrderService::list($f, $this->user()), 'f' => $f]);
    }

    public function orderForm(): string
    {
        $u = $this->user();
        $customers = AccountService::list(['type' => 'customer'], $u);
        return $this->view('orders/form', ['title' => 'Yeni Sipariş', 'customers' => $customers, 'warehouses' => StockService::warehouses(),
            'selected' => (int) $this->q('account_id', '0'), 'canPrice' => $u['role'] !== 'satisci', 'mode' => 'order']);
    }

    /** Form üzerinde canlı hesap ve risk önizlemesi (JSON). Sunucu tarafı hesap, istemcide tekrar yazılmaz. */
    public function preview(): array
    {
        $lines = OrderService::buildLines($_POST['lines'] ?? [], $this->user());
        $gType = (string) $this->p('general_discount_type', 'rate');
        $gVal = Money::normalizeInput((string) $this->p('general_discount_value', '0')) ?? '0';
        $calc = InvoiceCalculator::calculate($lines, Money::toInt($gVal, 2) > 0 ? $gType : 'none', $gVal);
        $risk = null;
        if ($this->p('account_id')) {
            $a = AccountService::find((int) $this->p('account_id'));
            AccountService::assertVisible($a, $this->user());
            $risk = RiskService::evaluate($a, $calc['payable_total']);
        }
        return ['calc' => $calc, 'lines' => $lines, 'risk' => $risk];
    }

    public function createOrder(): string
    {
        $res = OrderService::create([
            'account_id' => (int) $this->p('account_id'),
            'warehouse_id' => (int) $this->p('warehouse_id', 1),
            'general_discount_rate' => (string) $this->p('general_discount_value', '0'),
            'notes' => (string) $this->p('notes', ''),
            'lines' => $_POST['lines'] ?? [],
        ], $this->user(), 'web', $this->p('client_uuid') ?: null);
        $o = $res['order'];
        return $this->redirect('/orders/' . $o['id'], $o['status'] === 'pending_approval'
            ? "Sipariş {$o['order_no']} oluşturuldu ve risk kontrolü nedeniyle PATRON ONAYINA düştü."
            : "Sipariş {$o['order_no']} oluşturuldu ve onaylandı.", $o['status'] === 'pending_approval' ? 'warning' : 'success');
    }

    public function order(string $id): string
    {
        $o = OrderService::find((int) $id);
        $u = $this->user();
        if ($u['role'] === 'satisci' && (int) $o['salesperson_id'] !== (int) $u['id']) {
            throw new \App\Core\HttpException(403);
        }
        return $this->view('orders/show', ['title' => 'Sipariş ' . $o['order_no'], 'o' => $o,
            'dispatches' => Db::all('SELECT d.*, i.invoice_no FROM dispatches d LEFT JOIN invoices i ON i.id = d.invoice_id WHERE d.order_id = ? ORDER BY d.id', [$id]),
            'risk' => RiskService::evaluate(AccountService::find((int) $o['account_id']), '0', (int) $id),
            'warehouses' => StockService::warehouses(),
            'can' => fn($p) => Rbac::can($u, $p)]);
    }

    public function approve(string $id): string
    {
        OrderService::decide((int) $id, true, $this->user(), (string) $this->p('note', ''));
        return $this->redirect('/orders/' . $id, 'Sipariş onaylandı.');
    }

    public function reject(string $id): string
    {
        OrderService::decide((int) $id, false, $this->user(), (string) $this->p('note', ''));
        return $this->redirect('/orders/' . $id, 'Sipariş reddedildi.', 'warning');
    }

    public function cancel(string $id): string
    {
        OrderService::cancel((int) $id, (string) $this->p('note', ''));
        return $this->redirect('/orders/' . $id, 'Sipariş iptal edildi.', 'warning');
    }

    public function dispatch(string $id): string
    {
        $did = DispatchService::createFromOrder((int) $id, (array) ($_POST['ship'] ?? []), (int) $this->p('warehouse_id') ?: null,
            $this->date($this->p('dispatch_date'), date('Y-m-d')), (string) $this->p('notes', ''));
        return $this->redirect('/dispatches/' . $did, 'İrsaliye oluşturuldu, stok düşüldü.');
    }

    public function dispatches(): string
    {
        return $this->view('dispatches/index', ['title' => 'İrsaliyeler', 'rows' => DispatchService::list(['uninvoiced' => $this->q('uninvoiced')])]);
    }

    public function dispatchShow(string $id): string
    {
        return $this->view('dispatches/show', ['title' => 'İrsaliye', 'd' => DispatchService::find((int) $id),
            'canInvoice' => Rbac::can($this->user(), 'invoices.create'),
            'others' => Db::all('SELECT id, dispatch_no, dispatch_date FROM dispatches WHERE account_id = (SELECT account_id FROM dispatches WHERE id = ?) AND invoice_id IS NULL AND id <> ?', [$id, $id])]);
    }

    // ------------------------------------------------------------ fatura
    public function invoices(): string
    {
        return $this->view('invoices/index', ['title' => 'Faturalar', 'rows' => InvoiceService::list(['direction' => $this->q('direction')])]);
    }

    public function invoiceFromDispatches(): string
    {
        $gType = (string) $this->p('general_discount_type', 'none');
        $opts = ['invoice_date' => $this->date($this->p('invoice_date'), date('Y-m-d')), 'notes' => (string) $this->p('notes', '')];
        if ($gType !== 'order') {
            $opts['general_discount_type'] = $gType;
            $opts['general_discount_value'] = (string) $this->p('general_discount_value', '0');
        }
        $id = InvoiceService::createSalesFromDispatches((array) ($_POST['dispatch_ids'] ?? []), $opts);
        return $this->redirect('/invoices/' . $id, 'Fatura kesildi; müşteri carisi borçlandırıldı.');
    }

    public function invoiceForm(): string
    {
        return $this->view('orders/form', ['title' => 'İrsaliyesiz Satış Faturası', 'customers' => AccountService::list(['type' => 'customer'], $this->user()),
            'warehouses' => StockService::warehouses(), 'selected' => (int) $this->q('account_id', '0'), 'canPrice' => true, 'mode' => 'invoice']);
    }

    public function createInvoice(): string
    {
        $id = InvoiceService::createDirectSales((int) $this->p('account_id'), (int) $this->p('warehouse_id', 1), $_POST['lines'] ?? [], [
            'invoice_date' => $this->date($this->p('invoice_date'), date('Y-m-d')),
            'general_discount_type' => (string) $this->p('general_discount_type', 'none'),
            'general_discount_value' => (string) $this->p('general_discount_value', '0'),
            'notes' => (string) $this->p('notes', ''),
        ], $this->user());
        return $this->redirect('/invoices/' . $id, 'Fatura kesildi: stok düştü, müşteri carisi borçlandırıldı.');
    }

    public function purchaseForm(): string
    {
        return $this->view('invoices/purchase', ['title' => 'Alış Faturası', 'warehouses' => StockService::warehouses(),
            'suppliers' => Db::all("SELECT id, code, title, currency FROM accounts WHERE type='supplier' AND is_active=1 ORDER BY title")]);
    }

    public function createPurchase(): string
    {
        $id = InvoiceService::createPurchase((int) $this->p('account_id'), (int) $this->p('warehouse_id', 1), $_POST['lines'] ?? [], [
            'invoice_date' => $this->date($this->p('invoice_date'), date('Y-m-d')),
            'fx_rate' => $this->p('fx_rate') ?: null,
            'supplier_invoice_no' => (string) $this->p('supplier_invoice_no', ''),
            'general_discount_type' => (string) $this->p('general_discount_type', 'none'),
            'general_discount_value' => (string) $this->p('general_discount_value', '0'),
            'notes' => (string) $this->p('notes', ''),
        ]);
        return $this->redirect('/invoices/' . $id, 'Alış faturası işlendi: stok girdi, tedarikçi alacaklandırıldı.');
    }

    public function invoice(string $id): string
    {
        return $this->view('invoices/show', ['title' => 'Fatura', 'i' => InvoiceService::find((int) $id)]);
    }

    public function ubl(string $id): string
    {
        $xml = UblInvoiceBuilder::forInvoice((int) $id);
        $no = Db::value('SELECT invoice_no FROM invoices WHERE id = ?', [$id]);
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $no . '.xml"');
        return $xml;
    }
}
