<?php
declare(strict_types=1);

namespace App\Services;

use App\Config;

/**
 * Xác thực người dùng cho ứng dụng nội bộ.
 *
 * CSDL ZKTime là read-only (xem rules/database-safety.md) nên danh sách tài khoản
 * lấy từ `php/config.php`, phiên đăng nhập lưu trong session của PHP.
 *
 * Đăng nhập một lần là nhớ vĩnh viễn: ngoài session còn phát một cookie "ghi nhớ"
 * có chữ ký HMAC. Session của PHP bị dọn rác sau vài giờ, cookie này thì không —
 * mỗi request nếu session trống mà cookie còn hợp lệ thì phiên được dựng lại
 * và cookie được gia hạn.
 */
final class AuthService
{
    private const SESSION_KEY = 'auth_user';
    private const COOKIE_NAME = 'zk_remember';

    /** @var array<string, array{name?: string, role?: string, password_hash: string}> */
    private array $users;

    /** Thời gian sống của cookie ghi nhớ, tính bằng giây. */
    private int $lifetime;

    private string $secretFile;

    private bool $started = false;

    public function __construct(?array $config = null)
    {
        $auth = $config !== null ? ($config['auth'] ?? []) : Config::auth();

        $this->users      = $auth['users'] ?? [];
        $this->lifetime   = (int) ($auth['remember_days'] ?? 3650) * 86400;
        $this->secretFile = (string) ($auth['secret_file'] ?? dirname(__DIR__, 2) . '/storage/auth_secret.key');
    }

    /** Mở session một lần cho mỗi request, cookie chỉ dùng nội bộ nên không ép Secure. */
    public function start(): void
    {
        if ($this->started) {
            return;
        }
        $this->started = true;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            // Session sống lâu bằng cookie ghi nhớ để không bị đăng xuất giữa chừng
            ini_set('session.gc_maxlifetime', (string) $this->lifetime);

            session_set_cookie_params([
                'lifetime' => $this->lifetime,
                'httponly' => true,
                'samesite' => 'Lax',
                'path'     => '/',
            ]);
            session_start();
        }

        if (!isset($_SESSION[self::SESSION_KEY])) {
            $this->restoreFromCookie();
        }
    }

    /**
     * Kiểm tra tài khoản. Trả về true nếu đúng và đã ghi phiên.
     * Luôn chạy hết một lần password_verify để thời gian phản hồi không lộ
     * việc tên đăng nhập có tồn tại hay không.
     */
    public function login(string $username, string $password, bool $remember = true): bool
    {
        $this->start();

        $key  = strtolower(trim($username));
        $user = $this->users[$key] ?? null;
        $hash = $user['password_hash'] ?? '$2y$10$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidi';

        if (!password_verify($password, $hash) || $user === null) {
            return false;
        }

        // Chống session fixation: cấp ID mới ngay khi nâng quyền
        session_regenerate_id(true);

        $this->remember($key, $remember);

        return true;
    }

    public function logout(): void
    {
        $this->start();

        $_SESSION = [];
        $this->clearCookie(self::COOKIE_NAME);
        if (ini_get('session.use_cookies')) {
            $this->clearCookie(session_name());
        }
        session_destroy();
    }

    public function check(): bool
    {
        $this->start();

        return isset($_SESSION[self::SESSION_KEY]);
    }

    /** @return array{username: string, name: string, role: string}|null */
    public function user(): ?array
    {
        $this->start();

        return $_SESSION[self::SESSION_KEY] ?? null;
    }

    /**
     * Ghi phiên cho một tài khoản đã xác thực và phát lại cookie ghi nhớ.
     *
     * `$persistent = false` (người dùng bỏ tích "ghi nhớ đăng nhập") thì phiên chỉ
     * sống trong lần mở trình duyệt này: gỡ luôn cookie ghi nhớ cũ nếu còn.
     */
    private function remember(string $key, bool $persistent = true): void
    {
        $user = $this->users[$key];

        $_SESSION[self::SESSION_KEY] = [
            'username' => $key,
            'name'     => $user['name'] ?? $key,
            'role'     => $user['role'] ?? 'user',
        ];

        if (!$persistent) {
            $this->clearCookie(self::COOKIE_NAME);
            return;
        }

        $expires = time() + $this->lifetime;
        $token   = $key . '|' . $expires . '|' . $this->sign($key, $expires);

        setcookie(self::COOKIE_NAME, $token, [
            'expires'  => $expires,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $token;
    }

    /** Session hết nhưng cookie còn hợp lệ thì dựng lại phiên, không bắt đăng nhập lại. */
    private function restoreFromCookie(): void
    {
        $raw = (string) ($_COOKIE[self::COOKIE_NAME] ?? '');
        if ($raw === '' || substr_count($raw, '|') !== 2) {
            return;
        }

        [$key, $expires, $signature] = explode('|', $raw);
        $expires = (int) $expires;

        // Tài khoản có thể đã bị gỡ khỏi config kể từ lần đăng nhập trước
        if (!isset($this->users[$key]) || $expires < time()) {
            $this->clearCookie(self::COOKIE_NAME);
            return;
        }

        if (!hash_equals($this->sign($key, $expires), $signature)) {
            $this->clearCookie(self::COOKIE_NAME);
            return;
        }

        $this->remember($key);
    }

    private function sign(string $key, int $expires): string
    {
        return hash_hmac('sha256', $key . '|' . $expires, $this->secret());
    }

    /**
     * Khoá ký cookie, sinh ngẫu nhiên ở lần chạy đầu tiên và giữ nguyên về sau
     * (đổi khoá = mọi cookie ghi nhớ mất hiệu lực). Nằm trong `php/storage/` đã .gitignore.
     */
    private function secret(): string
    {
        static $secret = null;
        if ($secret !== null) {
            return $secret;
        }

        if (is_file($this->secretFile)) {
            $secret = trim((string) file_get_contents($this->secretFile));
            if ($secret !== '') {
                return $secret;
            }
        }

        $dir = dirname($this->secretFile);
        if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
            throw new \RuntimeException('Không tạo được thư mục lưu khoá: ' . $dir);
        }

        $secret = bin2hex(random_bytes(32));
        if (file_put_contents($this->secretFile, $secret, LOCK_EX) === false) {
            throw new \RuntimeException('Không ghi được khoá ký cookie: ' . $this->secretFile);
        }
        @chmod($this->secretFile, 0600);

        return $secret;
    }

    private function clearCookie(string $name): void
    {
        setcookie($name, '', [
            'expires'  => time() - 42000,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[$name]);
    }
}
