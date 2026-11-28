<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Domain\AccountService;
use App\Domain\OrderService;
use App\Domain\RiskService;

/**
 * Saha satış mobil uygulaması için JSON API (Bearer token).
 * Mobil uygulama çevrimdışıyken siparişleri cihazda kuyruğa alır; bağlantı gelince her siparişi
 * cihazda üretilmiş client_uuid ile POST eder. Sunucu aynı UUID'yi ikinci kez kabul etmez (200 + mevcut sipariş).
 */
final class ApiController extends Controller
{
    private function body(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        $d = json_decode($raw, true);
        return is_array($d) ? $d : $_POST;
    }

    public function login(): array
    {
        $b = $this->body();
        [$ok, $res] = Auth::attempt((string) ($b['username'] ?? ''), (string) ($b['password'] ?? ''), $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        if (!$ok) {
            return $this->json(['error' => $res], 401);
        }
        if (!in_array($res['role'], ['satisci', 'patron'], true)) {
            return $this->json(['error' => 'Mobil uygulama yalnızca satışçı ve patron içindir.'], 403);
        }
        Auth::setUser($res);
        \App\Core\Audit::log('login', 'user', $res['id'], null, ['channel' => 'mobile'], (int) $res['id']);
        return ['token' => Auth::issueToken((int) $res['id'], (string) ($b['device'] ?? 'mobil')),
                'user' => ['id' => (int) $res['id'], 'name' => $res['full_name'], 'role' => $res['role']]];
    }

    public function me(): array
    {
        return ['user' => Auth::user()];
    }

    public function customers(): array
    {
        $out = [];
        foreach (AccountService::list(['type' => 'customer'], $this->user()) as $a) {
            $acc = AccountService::find((int) $a['id']);
            $r = RiskService::status($acc);
            $out[] = ['id' => (int) $a['id'], 'code' => $a['code'], 'title' => $a['title'], 'city' => $a['city'], 'district' => $a['district'],
                'balance' => $a['balance_try'], 'risk_limit' => $acc['risk_limit'], 'risk_unlimited' => (bool) $acc['risk_unlimited'],
                'risk_total' => $r['total'], 'available' => $r['available'], 'overdue' => $r['overdue'], 'risk_state' => $r['state'],
                'blocked' => (bool) $acc['sales_blocked'], 'block_reason' => $acc['block_reason'], 'phone' => $acc['phone']];
        }
        return ['customers' => $out, 'synced_at' => date('c')];
    }

    public function products(): array
    {
        return (new StockController())->search() + ['synced_at' => date('c')];
    }

    public function orders(): array
    {
        return ['orders' => array_map(static fn($o) => [
            'id' => (int) $o['id'], 'order_no' => $o['order_no'], 'client_uuid' => $o['client_uuid'], 'account_title' => $o['account_title'],
            'order_date' => $o['order_date'], 'status' => $o['status'], 'status_label' => status_label($o['status']),
            'grand_total' => $o['grand_total'], 'approval_reason' => $o['approval_reason'],
        ], OrderService::list([], $this->user()))];
    }

    public function createOrder(): array
    {
        $b = $this->body();
        $uuid = (string) ($b['client_uuid'] ?? '');
        if ($uuid === '') {
            throw new ValidationException('client_uuid zorunlu (çevrimdışı tekrar gönderimde mükerrer kaydı önler).');
        }
        $res = OrderService::create([
            'account_id' => (int) ($b['account_id'] ?? 0),
            'warehouse_id' => (int) ($b['warehouse_id'] ?? 1),
            'order_date' => isset($b['order_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $b['order_date']) ? $b['order_date'] : date('Y-m-d'),
            'general_discount_rate' => (string) ($b['general_discount_rate'] ?? '0'),
            'notes' => (string) ($b['notes'] ?? ''),
            'lines' => (array) ($b['lines'] ?? []),
        ], $this->user(), 'mobile', $uuid);
        $o = $res['order'];
        return $this->json(['created' => $res['created'], 'order' => [
            'id' => (int) $o['id'], 'order_no' => $o['order_no'], 'client_uuid' => $o['client_uuid'], 'status' => $o['status'],
            'status_label' => status_label($o['status']), 'grand_total' => $o['grand_total'], 'approval_reason' => $o['approval_reason']]],
            $res['created'] ? 201 : 200);
    }

    // ------------------------------------------------------------ tanıtım sitesi
    private function cors(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowed = array_map('trim', explode(',', (string) Env::get('SITE_ORIGIN', '')));
        if ($origin && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type');
        }
    }

    public function demoPreflight(): string
    {
        $this->cors();
        http_response_code(204);
        return '';
    }

    public function demoRequest(): array
    {
        $this->cors();
        $b = $this->body();
        if (!empty($b['website'])) { // bal küpü (honeypot) alanı: bot
            return ['ok' => true];
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if ((int) Db::value('SELECT COUNT(*) FROM demo_requests WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip]) >= 5) {
            throw new HttpException(429, 'Çok fazla talep. Lütfen daha sonra deneyin.');
        }
        $name = trim((string) ($b['full_name'] ?? ''));
        $company = trim((string) ($b['company'] ?? ''));
        $phone = preg_replace('/[^\d+]/', '', (string) ($b['phone'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($company) < 2 || strlen($phone) < 10) {
            throw new ValidationException('Ad soyad, firma ve telefon zorunlu.');
        }
        $email = trim((string) ($b['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('E-posta geçersiz.');
        }
        $id = Db::insert('demo_requests', [
            'full_name' => mb_substr($name, 0, 120), 'company' => mb_substr($company, 0, 160), 'phone' => mb_substr($phone, 0, 30),
            'email' => $email ?: null, 'city' => mb_substr(trim((string) ($b['city'] ?? '')), 0, 40) ?: null,
            'message' => mb_substr(trim((string) ($b['message'] ?? '')), 0, 1000) ?: null,
            'utm_source' => mb_substr((string) ($b['utm_source'] ?? ''), 0, 60) ?: null,
            'utm_medium' => mb_substr((string) ($b['utm_medium'] ?? ''), 0, 60) ?: null,
            'utm_campaign' => mb_substr((string) ($b['utm_campaign'] ?? ''), 0, 100) ?: null,
            'ip' => $ip,
        ]);
        return $this->json(['ok' => true, 'id' => $id], 201);
    }
}
