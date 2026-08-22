<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\AttendanceExcelExporter;
use App\AttendanceRepository;

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Ho_Chi_Minh');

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

function render(string $view, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    return (string) ob_get_clean();
}

function view(string $viewName, array $data = []): void
{
    $content = render($viewName, $data);
    echo render('layout', ['content' => $content] + $data);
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

/**
 * Đếm nhanh số người và số lượt theo từng loại ca, để hiển thị ở đầu trang.
 *
 * @param array<int, array<string, mixed>> $rows
 * @return array{people: int, shifts: array<string, int>}
 */
function summarize(array $rows): array
{
    $people = [];
    $shifts = [];

    foreach ($rows as $row) {
        $ssn = (string) $row['SSN'];
        $people[$ssn] = true;

        $checktime = $row['CHECKTIME'] instanceof DateTimeInterface
            ? $row['CHECKTIME']
            : new DateTimeImmutable((string) $row['CHECKTIME']);

        $label = App\ShiftClassifier::classify($ssn, $checktime)['label'];
        if ($label !== '') {
            $shifts[$label] = ($shifts[$label] ?? 0) + 1;
        }
    }

    return ['people' => count($people), 'shifts' => $shifts];
}

// ================= Router =================
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);

$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim($path, '/');
// Cho phép gọi thẳng /index.php
if ($path === '/index.php') {
    $path = '/';
}

switch ($path) {
    // Chuyển hướng trang chủ, giống app.MapGet("/") bên .NET
    case '/':
        header('Location: ' . url('/ZK_Attendance_Report_View/HoaiHoai'), true, 302);
        break;

    case '/ZK_Attendance_Report_View/HoaiHoai':
        view('home', ['title' => '🌱 Hoài Hoài siêu đẹp']);
        break;

    case '/ZK_Attendance_Report_View/IndexA':
        view('report', ['title' => 'IndexA', 'active' => 'export', 'error' => $_GET['error'] ?? null]);
        break;

    // Xem trực tiếp chấm công của một ngày, không cần tải file
    case '/ZK_Attendance_Report_View/Daily':
        $date    = date_param('date') ?? new DateTimeImmutable('today');
        $keyword = trim((string) ($_GET['q'] ?? ''));
        $rows    = [];
        $error   = null;

        try {
            $rows = (new AttendanceRepository())->daily($date, $keyword);
        } catch (Throwable $e) {
            error_log('Daily view failed: ' . $e->getMessage());
            $error = 'Không đọc được dữ liệu: ' . $e->getMessage();
        }

        view('daily', [
            'active'  => 'daily',
            'title'   => 'Chấm công ngày ' . $date->format('d/m/Y'),
            'date'    => $date,
            'keyword' => $keyword,
            'rows'    => $rows,
            'summary' => summarize($rows),
            'error'   => $error,
        ]);
        break;

    case '/ZK_Attendance_Report_View/Attendance/ExportExcel':
        try {
            $rows = (new AttendanceRepository())->report(date_param('fromDate'), date_param('toDate'));
            (new AttendanceExcelExporter())->export($rows, date_param('fromDate'), date_param('toDate'));
        } catch (Throwable $e) {
            error_log('ExportExcel failed: ' . $e->getMessage());
            header('Location: ' . url('/ZK_Attendance_Report_View/IndexA')
                . '?error=' . rawurlencode('Không xuất được Excel: ' . $e->getMessage()), true, 302);
        }
        break;

    default:
        http_response_code(404);
        echo '404 - Not Found';
}
