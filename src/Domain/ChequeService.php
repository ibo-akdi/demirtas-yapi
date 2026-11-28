<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Audit;
use App\Core\Db;
use App\Core\ValidationException;

/** Çek takibi: portföy → tahsil / ciro / karşılıksız ; verilen çek → ödendi. */
final class ChequeService
{
    public static function list(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['status'])) {
            $w[] = 'c.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['direction'])) {
            $w[] = 'c.direction = ?';
            $p[] = $f['direction'];
        }
        return Db::all('SELECT c.*, a.title account_title, a.code account_code, e.title endorsed_to, DATEDIFF(c.due_date, CURDATE()) days_left
                        FROM cheques c JOIN accounts a ON a.id = c.account_id LEFT JOIN accounts e ON e.id = c.endorsed_to_account_id
                        WHERE ' . implode(' AND ', $w) . ' ORDER BY c.due_date, c.id LIMIT 500', $p);
    }

    public static function setStatus(int $id, string $status): void
    {
        Db::transaction(function () use ($id, $status) {
            $c = Db::one('SELECT * FROM cheques WHERE id = ? FOR UPDATE', [$id]);
            if (!$c) {
                throw new ValidationException('Çek bulunamadı.');
            }
            $allowed = $c['direction'] === 'in' ? ['portfolio' => ['collected', 'bounced']] : ['portfolio' => ['paid']];
            if (!in_array($status, $allowed[$c['status']] ?? [], true)) {
                throw new ValidationException('Bu çek için geçersiz durum değişikliği.');
            }
            Db::update('cheques', ['status' => $status, 'status_changed_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
            if ($status === 'bounced') {
                // karşılıksız: müşterinin borcu geri gelir
                AccountService::post([
                    'account_id' => $c['account_id'], 'movement_date' => date('Y-m-d'), 'due_date' => date('Y-m-d'),
                    'type' => 'cheque_return', 'source_type' => 'cheque', 'source_id' => $id,
                    'description' => "Karşılıksız çek {$c['bank_name']} {$c['cheque_no']}", 'debit' => $c['amount'],
                ]);
            }
            Audit::log('update', 'cheque', $id, ['status' => $c['status']], ['status' => $status]);
        });
    }
}
