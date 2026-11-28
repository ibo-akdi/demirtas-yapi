<?php
declare(strict_types=1);

namespace App\Core;

/**
 * İşlem kaydı. Tüm servisler kayıt ekleme/değiştirme/silme işlemlerinde buraya yazar.
 * Eski ve yeni değerler JSON olarak saklanır; yalnızca değişen alanlar tutulur.
 */
final class Audit
{
    public static function log(
        string $action,
        string $entity,
        int|string|null $entityId,
        ?array $old,
        ?array $new,
        ?int $userId = null
    ): void {
        if ($old !== null && $new !== null) {
            // yalnızca farkları sakla
            $changedOld = [];
            $changedNew = [];
            foreach ($new as $k => $v) {
                if (!array_key_exists($k, $old) || (string) $old[$k] !== (string) $v) {
                    $changedOld[$k] = $old[$k] ?? null;
                    $changedNew[$k] = $v;
                }
            }
            if (!$changedNew) {
                return;
            }
            [$old, $new] = [$changedOld, $changedNew];
        }
        foreach (['password_hash', 'token_hash'] as $secret) {
            unset($old[$secret], $new[$secret]);
        }
        Db::insert('audit_logs', [
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId === null ? null : (string) $entityId,
            'old_values' => $old === null ? null : json_encode($old, JSON_UNESCAPED_UNICODE),
            'new_values' => $new === null ? null : json_encode($new, JSON_UNESCAPED_UNICODE),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
        ]);
    }
}
