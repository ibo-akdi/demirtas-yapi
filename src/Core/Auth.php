<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Oturum ve kimlik doğrulama.
 *  - Parolalar password_hash (bcrypt / argon2id) ile saklanır.
 *  - Girişte session_regenerate_id (session fixation koruması).
 *  - 15 dakikada aynı IP'den 10 başarısız denemede geçici engel (brute force).
 *  - Mobil API için Bearer token: veritabanında yalnızca SHA-256 özeti tutulur.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $resolved = false;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = Env::bool('APP_HTTPS', true);
        session_name('DMRSESS');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
        // 8 saat hareketsizlikte oturumu düşür
        $now = time();
        if (isset($_SESSION['last_seen']) && $now - $_SESSION['last_seen'] > 8 * 3600) {
            self::logout();
            session_start();
        }
        $_SESSION['last_seen'] = $now;
    }

    public static function attempt(string $username, string $password, string $ip): array
    {
        $recent = (int) Db::value(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)',
            [$ip]
        );
        if ($recent >= 10) {
            return [false, 'Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.'];
        }
        $u = Db::one('SELECT * FROM users WHERE username = ? AND is_active = 1', [$username]);
        // Kullanıcı yoksa da hash doğrulaması yap: zamanlama ile kullanıcı adı tahminini zorlaştırır.
        $hash = $u['password_hash'] ?? password_hash('zamanlama-esitleme', PASSWORD_DEFAULT);
        $ok = password_verify($password, $hash) && $u !== null;
        if ($u && $u['locked_until'] !== null && strtotime($u['locked_until']) > time()) {
            return [false, 'Hesap çok sayıda hatalı deneme nedeniyle 15 dakika kilitli.'];
        }
        if (!$ok) {
            Db::insert('login_attempts', ['ip' => $ip, 'username' => mb_substr($username, 0, 50)]);
            if ($u) {
                Db::exec('UPDATE users SET failed_logins = failed_logins + 1,
                          locked_until = IF(failed_logins + 1 >= 5, NOW() + INTERVAL 15 MINUTE, locked_until) WHERE id = ?', [$u['id']]);
            }
            Audit::log('login_failed', 'user', $u['id'] ?? null, null, ['username' => $username], null);
            return [false, 'Kullanıcı adı veya parola hatalı.'];
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Db::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        }
        Db::exec('UPDATE users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$u['id']]);
        return [true, $u];
    }

    public static function loginSession(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$user = null;
        self::$resolved = false;
        Audit::log('login', 'user', $u['id'], null, null, (int) $u['id']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
            session_destroy();
        }
        self::$user = null;
        self::$resolved = true;
    }

    public static function user(): ?array
    {
        if (!self::$resolved) {
            self::$resolved = true;
            $uid = $_SESSION['uid'] ?? null;
            if ($uid) {
                self::$user = Db::one('SELECT id, username, full_name, role FROM users WHERE id = ? AND is_active = 1', [$uid]);
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    /** Testler ve API için oturumu doğrudan ayarlar. */
    public static function setUser(?array $user): void
    {
        self::$user = $user;
        self::$resolved = true;
    }

    // ------------------------------------------------------------------ API token

    public static function issueToken(int $userId, string $device): string
    {
        $token = bin2hex(random_bytes(32));
        Db::insert('api_tokens', [
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'device_name' => mb_substr($device, 0, 100),
            'expires_at' => date('Y-m-d H:i:s', time() + 30 * 86400),
        ]);
        return $token;
    }

    public static function userFromBearer(?string $header): ?array
    {
        if (!$header || !preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($header), $m)) {
            return null;
        }
        $row = Db::one(
            'SELECT u.id, u.username, u.full_name, u.role, t.id AS token_id FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.revoked = 0 AND t.expires_at > NOW() AND u.is_active = 1',
            [hash('sha256', strtolower($m[1]))]
        );
        if ($row) {
            Db::exec('UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?', [$row['token_id']]);
            unset($row['token_id']);
        }
        return $row;
    }
}
