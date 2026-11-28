<?php
declare(strict_types=1);

use App\Controllers\AccountController as Acc;
use App\Controllers\AdminController as Adm;
use App\Controllers\ApiController as Api;
use App\Controllers\AuthController as Au;
use App\Controllers\DashboardController as Dash;
use App\Controllers\FinanceController as Fin;
use App\Controllers\SalesController as Sal;
use App\Controllers\StockController as Stk;
use App\Core\Router;

$r = new Router();

// ---- kimlik
$r->get('/login', [Au::class, 'form'], null, ['public' => true]);
$r->post('/login', [Au::class, 'login'], null, ['public' => true]);
$r->post('/logout', [Au::class, 'logout']);
$r->get('/', [Au::class, 'home']);
$r->get('/health', fn() => ['ok' => true, 'time' => date('c')], null, ['public' => true]);

// ---- patron
$r->get('/dashboard', [Dash::class, 'index'], 'dashboard.view');
$r->get('/assistant', [Dash::class, 'assistant'], 'ai.use');
$r->post('/assistant', [Dash::class, 'ask'], 'ai.use');

// ---- cari
$r->get('/accounts', [Acc::class, 'index'], 'accounts.view');
$r->get('/accounts/new', [Acc::class, 'form'], 'accounts.edit');
$r->post('/accounts/new', [Acc::class, 'save'], 'accounts.edit');
$r->get('/accounts/{id}', [Acc::class, 'show'], 'accounts.view');
$r->get('/accounts/{id}/edit', [Acc::class, 'form'], 'accounts.edit');
$r->post('/accounts/{id}/edit', [Acc::class, 'save'], 'accounts.edit');
$r->get('/accounts/{id}/statement', [Acc::class, 'statement'], 'accounts.statement');
$r->get('/accounts/{id}/statement.pdf', [Acc::class, 'statementPdf'], 'accounts.statement');
$r->get('/reports/aging', [Acc::class, 'aging'], 'reports.aging');
$r->get('/reports/fx', [Fin::class, 'fx'], 'reports.fx');
$r->post('/reports/fx/{id}/post', [Fin::class, 'postFx'], 'reports.fx');
$r->get('/reports/cashflow', [Fin::class, 'cashflow'], 'reports.cashflow');
$r->get('/reports/profit', [Dash::class, 'profit'], 'dashboard.view');

// ---- ürün / stok
$r->get('/products', [Stk::class, 'products'], 'products.view');
$r->get('/products/search', [Stk::class, 'search'], 'products.view');
$r->get('/products/{id}', [Stk::class, 'product'], 'products.view');
$r->post('/products/{id}', [Stk::class, 'saveProduct'], 'products.edit');
$r->get('/stock', [Stk::class, 'levels'], 'stock.view');
$r->get('/stock/transfer', [Stk::class, 'transferForm'], 'stock.transfer');
$r->post('/stock/transfer', [Stk::class, 'transfer'], 'stock.transfer');
$r->get('/stock/count', [Stk::class, 'countForm'], 'stock.count');
$r->post('/stock/count', [Stk::class, 'count'], 'stock.count');

// ---- satış akışı
$r->get('/orders', [Sal::class, 'orders'], 'orders.view');
$r->get('/orders/new', [Sal::class, 'orderForm'], 'orders.create');
$r->post('/orders/new', [Sal::class, 'createOrder'], 'orders.create');
$r->post('/orders/preview', [Sal::class, 'preview'], 'orders.create');
$r->get('/orders/{id}', [Sal::class, 'order'], 'orders.view');
$r->post('/orders/{id}/approve', [Sal::class, 'approve'], 'orders.approve');
$r->post('/orders/{id}/reject', [Sal::class, 'reject'], 'orders.approve');
$r->post('/orders/{id}/cancel', [Sal::class, 'cancel'], 'orders.cancel');
$r->post('/orders/{id}/dispatch', [Sal::class, 'dispatch'], 'dispatch.create');
$r->get('/dispatches', [Sal::class, 'dispatches'], 'dispatch.view');
$r->get('/dispatches/{id}', [Sal::class, 'dispatchShow'], 'dispatch.view');
$r->get('/invoices', [Sal::class, 'invoices'], 'invoices.view');
$r->post('/invoices/from-dispatches', [Sal::class, 'invoiceFromDispatches'], 'invoices.create');
$r->get('/invoices/new', [Sal::class, 'invoiceForm'], 'invoices.create');
$r->post('/invoices/new', [Sal::class, 'createInvoice'], 'invoices.create');
$r->get('/invoices/purchase', [Sal::class, 'purchaseForm'], 'invoices.create');
$r->post('/invoices/purchase', [Sal::class, 'createPurchase'], 'invoices.create');
$r->get('/invoices/{id}', [Sal::class, 'invoice'], 'invoices.view');
$r->get('/invoices/{id}/ubl.xml', [Sal::class, 'ubl'], 'invoices.view');

// ---- tahsilat / çek / kur
$r->get('/payments', [Fin::class, 'payments'], 'payments.view');
$r->get('/payments/new', [Fin::class, 'paymentForm'], 'payments.create');
$r->post('/payments/new', [Fin::class, 'createPayment'], 'payments.create');
$r->get('/cheques', [Fin::class, 'cheques'], 'cheques.manage');
$r->post('/cheques/{id}/status', [Fin::class, 'chequeStatus'], 'cheques.manage');
$r->get('/rates', [Fin::class, 'rates'], 'rates.manage');
$r->post('/rates/fetch', [Fin::class, 'fetchRates'], 'rates.manage');

// ---- yönetim
$r->get('/import', [Adm::class, 'import'], 'import.run');
$r->post('/import', [Adm::class, 'runImport'], 'import.run');
$r->get('/import/report.csv', [Adm::class, 'importCsv'], 'import.run');
$r->get('/audit', [Adm::class, 'audit'], 'audit.view');
$r->get('/users', [Adm::class, 'users'], 'users.manage');
$r->post('/users', [Adm::class, 'saveUser'], 'users.manage');
$r->get('/demo-requests', [Adm::class, 'demoRequests'], 'demo_requests.view');

// ---- mobil API (Bearer token)
$r->post('/api/v1/login', [Api::class, 'login'], null, ['api' => true, 'public' => true]);
$r->get('/api/v1/me', [Api::class, 'me'], null, ['api' => true]);
$r->get('/api/v1/customers', [Api::class, 'customers'], 'accounts.view', ['api' => true]);
$r->get('/api/v1/products', [Api::class, 'products'], 'products.view', ['api' => true]);
$r->get('/api/v1/orders', [Api::class, 'orders'], 'orders.view', ['api' => true]);
$r->post('/api/v1/orders', [Api::class, 'createOrder'], 'orders.create', ['api' => true]);

// ---- tanıtım sitesi demo formu (CORS, oturumsuz)
$r->add('OPTIONS', '/api/public/demo-request', [Api::class, 'demoPreflight'], null, ['api' => true, 'public' => true]);
$r->post('/api/public/demo-request', [Api::class, 'demoRequest'], null, ['api' => true, 'public' => true]);

return $r;
