<?php
declare(strict_types=1);

namespace App\Support;

use App\Config;
use RuntimeException;
use Throwable;

/**
 * Bộ nhớ đệm dạng file cho dữ liệu đọc từ view ZKTime.
 *
 * CSDL ZKTime là hệ vận hành thật của máy chấm công (xem rules/database-safety.md), mỗi lần
 * quét view `[Attendance Report]` cho cả tháng là một lần tải nặng lên máy chủ đó. Ứng dụng
 * chỉ ĐỌC nên dữ liệu cũ hoàn toàn có thể tái dùng: đây là lớp đệm để không quét lại
 * cùng một tháng nhiều lần.
 *
 * Ghi bằng file tạm + rename() nên hai request song song không đọc phải file viết dở.
 */
final class FileCache
{
    private static ?self $instance = null;

    public function __construct(private readonly string $directory)
    {
    }

    /** Bộ đệm mặc định của ứng dụng: php/storage/cache. */
    public static function default(): self
    {
        return self::$instance ??= new self(Config::storagePath('cache'));
    }

    /**
     * Trả dữ liệu trong đệm nếu còn hạn, ngược lại gọi $loader rồi lưu lại.
     * $ttl <= 0 nghĩa là không đệm — vẫn gọi $loader như thường.
     */
    public function remember(string $key, int $ttl, callable $loader): mixed
    {
        if ($ttl <= 0) {
            return $loader();
        }

        $cached = $this->get($key);
        if ($cached !== null) {
            return $cached['value'];
        }

        $value = $loader();
        $this->put($key, $value, $ttl);

        return $value;
    }

    /**
     * @return array{value: mixed}|null null khi chưa có hoặc đã hết hạn
     */
    public function get(string $key): ?array
    {
        $file = $this->path($key);
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        try {
            $payload = unserialize($raw, ['allowed_classes' => true]);
        } catch (Throwable $e) {
            error_log('Cache đọc lỗi (' . $key . '): ' . $e->getMessage());
            return null;
        }

        if (!is_array($payload) || !isset($payload['expires_at'], $payload['value'])) {
            return null;
        }

        if ((int) $payload['expires_at'] < time()) {
            @unlink($file);
            return null;
        }

        return ['value' => $payload['value']];
    }

    public function put(string $key, mixed $value, int $ttl): void
    {
        if ($ttl <= 0) {
            return;
        }

        $this->ensureDirectory();

        $file = $this->path($key);
        $temp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';

        $payload = serialize(['expires_at' => time() + $ttl, 'value' => $value]);

        // Hỏng bộ đệm không được làm hỏng request: chỉ ghi log rồi đi tiếp
        if (@file_put_contents($temp, $payload, LOCK_EX) === false || !@rename($temp, $file)) {
            @unlink($temp);
            error_log('Cache ghi lỗi: ' . $file);
        }

        // Dọn rác thưa tay (1% số lần ghi) để thư mục đệm không phình mãi
        if (random_int(1, 100) === 1) {
            $this->purgeExpired();
        }
    }

    public function forget(string $key): void
    {
        @unlink($this->path($key));
    }

    /** Xoá toàn bộ file đệm (dùng khi cần buộc đọc lại từ CSDL). */
    public function flush(): int
    {
        $removed = 0;
        foreach (glob($this->directory . '/*.cache') ?: [] as $file) {
            if (@unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }

    /** Dọn các file đã hết hạn; gọi thưa để thư mục đệm không phình mãi. */
    public function purgeExpired(): int
    {
        $removed = 0;
        foreach (glob($this->directory . '/*.cache') ?: [] as $file) {
            $raw = @file_get_contents($file);
            if ($raw === false) {
                continue;
            }

            $payload = @unserialize($raw, ['allowed_classes' => true]);
            if (!is_array($payload) || (int) ($payload['expires_at'] ?? 0) < time()) {
                $removed += (int) @unlink($file);
            }
        }

        return $removed;
    }

    private function path(string $key): string
    {
        return $this->directory . '/' . hash('sha256', $key) . '.cache';
    }

    private function ensureDirectory(): void
    {
        if (is_dir($this->directory)) {
            return;
        }

        if (!@mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Không tạo được thư mục cache: ' . $this->directory);
        }
    }
}
