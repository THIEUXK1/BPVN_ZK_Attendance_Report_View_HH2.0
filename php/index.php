<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\DailyController;
use App\Controllers\DashboardController;
use App\Controllers\ExportController;
use App\Controllers\GridController;
use App\Services\AuthService;

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Ho_Chi_Minh');

const ROUTE_PREFIX = '/ZK_Attendance_Report_View';

/** Những đường dẫn xem được khi chưa đăng nhập. */
const PUBLIC_PATHS = [ROUTE_PREFIX . '/Login', ROUTE_PREFIX . '/Api/Login'];

// ================= Đường dẫn =================
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim($path, '/');
$path = $path === '/index.php' ? '/' : $path; // cho phép gọi thẳng /index.php

// ================= Xác thực =================
$auth = new AuthService();
$auth->start();
auth_service($auth);

if (!in_array($path, PUBLIC_PATHS, true) && !$auth->check()) {
    if (str_starts_with($path, ROUTE_PREFIX . '/Api/')) {
        // Endpoint JSON trả 401 để JavaScript biết đường hiện thông báo
        json_response(['error' => 'Bạn chưa đăng nhập.'], 401);
        exit;
    }

    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $next  = $path === '/' ? '' : $path . ($query !== '' ? '?' . $query : '');
    redirect(ROUTE_PREFIX . '/Login' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
    exit;
}

// ================= Router =================
// Chỉ điều phối: mọi xử lý nằm trong App\Controllers.
$routes = [
    ROUTE_PREFIX . '/Login'                  => fn () => (new AuthController($auth))->login(),
    ROUTE_PREFIX . '/Api/Login'              => fn () => (new AuthController($auth))->apiLogin(),
    ROUTE_PREFIX . '/Logout'                 => fn () => (new AuthController($auth))->logout(),
    ROUTE_PREFIX . '/HoaiHoai'               => fn () => (new DashboardController())->home(),
    ROUTE_PREFIX . '/Api/Home'               => fn () => (new DashboardController())->apiHome(),
    ROUTE_PREFIX . '/Api/Home/Day'           => fn () => (new DashboardController())->apiDay(),
    ROUTE_PREFIX . '/Logo'                   => fn () => (new DashboardController())->logo(),
    ROUTE_PREFIX . '/Daily'                  => fn () => (new DailyController())->index(),
    ROUTE_PREFIX . '/Api/Daily'              => fn () => (new DailyController())->api(),
    ROUTE_PREFIX . '/Grid'                   => fn () => (new GridController())->index(),
    ROUTE_PREFIX . '/Api/Grid'               => fn () => (new GridController())->api(),
    ROUTE_PREFIX . '/IndexA'                 => fn () => (new ExportController())->form(),
    ROUTE_PREFIX . '/Grid/ExportExcel'       => fn () => (new ExportController())->grid(),
    ROUTE_PREFIX . '/Attendance/ExportExcel' => fn () => (new ExportController())->attendance(),
    // Giống app.MapGet("/") bên .NET
    '/'                                      => fn () => redirect(ROUTE_PREFIX . '/HoaiHoai'),
];

try {
    if (!isset($routes[$path])) {
        http_response_code(404);
        echo '404 - Not Found';
        return;
    }

    $routes[$path]();
} catch (Throwable $e) {
    error_log('Request failed (' . $path . '): ' . $e->getMessage());
    http_response_code(500);
    echo 'Đã có lỗi xảy ra. Vui lòng thử lại.';
}
