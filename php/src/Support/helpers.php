<?php
declare(strict_types=1);

/**
 * Hàm dùng chung của ứng dụng (nạp qua khoá "files" của Composer).
 *
 * Đây là những tiện ích thuần: đọc tham số từ query string, dựng URL, escape HTML,
 * render view. Không có quy tắc nghiệp vụ nào ở đây — nghiệp vụ nằm ở App\Services.
 */

use App\Services\AuthService;

/** Thư mục gốc của php/ — nơi chứa views/ và assets/. */
function app_path(string $path = ''): string
{
    return dirname(__DIR__, 2) . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

/** Thư mục gốc của ứng dụng khi chạy trong sub-folder (vd: /BPVN.../php). */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(strtr(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '\\', '/'), '/');
    }

    return $base;
}

function url(string $path): string
{
    return base_path() . $path;
}

/** URL của file tĩnh, kèm ?v=<mtime> để trình duyệt không dùng bản cache cũ. */
function asset(string $path): string
{
    $file = app_path($path);
    $version = is_file($file) ? (string) filemtime($file) : '0';

    return url($path) . '?v=' . $version;
}

/** Escape nội dung trước khi in ra HTML. */
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Giữ (hoặc đọc) AuthService của request hiện tại để layout biết ai đang đăng nhập.
 * Truyền tham số để đặt, gọi không tham số để lấy.
 */
function auth_service(?AuthService $auth = null): ?AuthService
{
    static $instance = null;

    if ($auth !== null) {
        $instance = $auth;
    }

    return $instance;
}

/** Người dùng của phiên hiện tại, để layout hiện tên và nút đăng xuất. */
function current_user(): ?array
{
    return auth_service()?->user();
}

/** @param array<string, mixed> $data */
function render(string $view, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require app_path('views/' . $view . '.php');

    return (string) ob_get_clean();
}

/** @param array<string, mixed> $data */
function view(string $viewName, array $data = []): void
{
    $content = render($viewName, $data);
    echo render('layout', ['content' => $content, 'user' => current_user()] + $data);
}

/**
 * Trả JSON cho JavaScript — mọi endpoint /Api/ đi qua đây để header và cách
 * mã hoá tiếng Việt luôn giống nhau.
 */
function json_response(mixed $data, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
}

/** Đọc tham số ngày dạng yyyy-mm-dd từ query string. */
function date_param(string $name): ?DateTimeImmutable
{
    $raw = trim((string) ($_GET[$name] ?? ''));
    if ($raw === '') {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);

    return $date instanceof DateTimeImmutable ? $date : null;
}

/** Bộ phận đang lọc; dùng chung cho trang Thống kê và Bảng công. */
function dept_param(): string
{
    return trim((string) ($_GET['dept'] ?? ''));
}

/**
 * Tham số lọc của trang "Chấm công theo ngày".
 * Presenter tự làm sạch, ở đây chỉ gom lại từ query string.
 *
 * @return array<string, string>
 */
function daily_filters(): array
{
    $filters = [];
    foreach (['dept', 'shift', 'sensor', 'timeFrom', 'timeTo'] as $name) {
        $filters[$name] = trim((string) ($_GET[$name] ?? ''));
    }

    return $filters;
}

/**
 * Tham số sắp xếp của trang "Chấm công theo ngày".
 *
 * @return array{by: string, dir: string}
 */
function daily_sort(): array
{
    return [
        'by'  => trim((string) ($_GET['sort'] ?? '')),
        'dir' => trim((string) ($_GET['dir'] ?? '')),
    ];
}

/** Kỳ tính công dạng yyyy-mm; rỗng/sai thì lấy tháng hiện tại. */
function grid_month(): string
{
    $raw = trim((string) ($_GET['month'] ?? ''));

    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $raw) === 1
        ? $raw
        : (new DateTimeImmutable('today'))->format('Y-m');
}

function grid_keyword(): string
{
    return trim((string) ($_GET['q'] ?? ''));
}

function login_username(): string
{
    return trim((string) ($_POST['username'] ?? ''));
}

function login_password(): string
{
    return (string) ($_POST['password'] ?? '');
}

/** Người dùng có tích "ghi nhớ đăng nhập" hay không (mặc định: có). */
function login_remember(): bool
{
    $raw = (string) ($_POST['remember'] ?? '');

    return $raw !== '' && $raw !== '0';
}

/** Đường dẫn muốn quay lại sau khi đăng nhập; chỉ chấp nhận đường dẫn nội bộ. */
function login_next(): string
{
    $next = trim((string) ($_POST['next'] ?? $_GET['next'] ?? ''));

    return preg_match('#^/[A-Za-z0-9_\-/]*(\?[^\s"<>]*)?$#', $next) === 1 ? $next : '';
}

/** Đường dẫn (chưa gắn base) sẽ tới sau khi đăng nhập thành công. */
function login_redirect(): string
{
    $next = login_next();

    return $next !== '' ? $next : '/ZK_Attendance_Report_View/HoaiHoai';
}

/** Chuyển hướng tới một đường dẫn nội bộ (base được tự gắn thêm). */
function redirect(string $path, int $status = 302): void
{
    if (!headers_sent()) {
        header('Location: ' . url($path), true, $status);
    }
}
