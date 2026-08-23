<?php
declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Điểm nạp cấu hình duy nhất của ứng dụng.
 *
 * Trước đây mỗi nơi cần cấu hình lại `require config.php` riêng (Database, AuthService và
 * ba phương thức của AttendanceRepository) — mỗi lần gọi là một lần opcode cache trả lại
 * mảng mới. Gom vào đây thì file chỉ được nạp một lần cho mỗi request.
 */
final class Config
{
    /** @var array<string, mixed>|null */
    private static ?array $values = null;

    /** Nạp cấu hình một lần duy nhất cho mỗi request. */
    private static function all(): array
    {
        if (self::$values !== null) {
            return self::$values;
        }

        $file = dirname(__DIR__) . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Không tìm thấy file cấu hình: php/config.php');
        }

        $values = require $file;
        if (!is_array($values)) {
            throw new RuntimeException('php/config.php phải trả về một mảng cấu hình.');
        }

        return self::$values = $values;
    }

    /**
     * Đọc cấu hình theo đường dẫn chấm: `Config::get('db.host')`.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all();

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /** @return array<string, mixed> */
    public static function db(): array
    {
        $db = self::get('db');
        if (!is_array($db)) {
            throw new RuntimeException('Thiếu khối cấu hình [db] trong php/config.php.');
        }

        return $db;
    }

    /** Tên view chấm công trong SQL Server. */
    public static function view(): string
    {
        $view = (string) self::get('view', '');
        if ($view === '') {
            throw new RuntimeException('Thiếu tên view chấm công trong php/config.php.');
        }

        return $view;
    }

    /** @return array<string, mixed> */
    public static function auth(): array
    {
        $auth = self::get('auth');

        return is_array($auth) ? $auth : [];
    }

    /**
     * Đường dẫn thư mục ghi tạm (cache, khoá HMAC). Thư mục đã nằm trong .gitignore.
     */
    public static function storagePath(string $sub = ''): string
    {
        $path = dirname(__DIR__) . '/storage' . ($sub !== '' ? '/' . trim($sub, '/') : '');

        return $path;
    }

    /** Chỉ dùng cho test: buộc nạp lại cấu hình. */
    public static function reset(): void
    {
        self::$values = null;
    }
}
