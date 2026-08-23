<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AttendanceRepository;
use App\Services\AttendanceExcelExporter;
use App\Services\MonthlyGridExcelExporter;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Xuất Excel — ngoại lệ duy nhất của quy tắc "không tải lại trang":
 * đây là điều hướng tải file, không phải render lại giao diện.
 */
final class ExportController
{
    public function __construct(private readonly AttendanceRepository $repository = new AttendanceRepository())
    {
    }

    /** Form chọn khoảng ngày để xuất báo cáo chi tiết. */
    public function form(): void
    {
        view('report', [
            'title'   => 'Xuất báo cáo Excel',
            'active'  => 'export',
            'error'   => isset($_GET['error']) ? trim((string) $_GET['error']) : null,
            'maxDays' => AttendanceRepository::MAX_REPORT_DAYS,
        ]);
    }

    /** Báo cáo chi tiết theo khoảng ngày; bắt buộc có ngày và không quá MAX_REPORT_DAYS. */
    public function attendance(): void
    {
        try {
            $from = date_param('fromDate');
            $to   = date_param('toDate');

            // Chốt chặn bảo vệ máy chủ ZKTime, kiểm trước khi chạm tới CSDL
            $this->repository->assertReportRange($from, $to);

            $rows = $this->repository->report($from, $to);
            (new AttendanceExcelExporter())->export($rows, $from, $to);
        } catch (Throwable $e) {
            redirect('/ZK_Attendance_Report_View/IndexA?error=' . rawurlencode($this->message($e)));
        }
    }

    /** Xuất chính lưới đang xem — cùng bộ lọc, cùng thứ tự sắp xếp. */
    public function grid(): void
    {
        try {
            $data = (new GridController())->present();

            if ($data['error'] !== null) {
                throw new RuntimeException((string) $data['error']);
            }

            (new MonthlyGridExcelExporter())->export($data);
        } catch (Throwable $e) {
            redirect('/ZK_Attendance_Report_View/Grid'
                . '?month=' . rawurlencode(grid_month())
                . '&error=' . rawurlencode($this->message($e)));
        }
    }

    /**
     * Lỗi do người dùng nhập sai thì nói thẳng; lỗi hệ thống chỉ hiện thông báo chung,
     * chi tiết (kể cả chuỗi kết nối trong thông điệp gốc) chỉ vào error_log.
     */
    private function message(Throwable $e): string
    {
        error_log('Export Excel failed: ' . $e->getMessage());

        return $e instanceof InvalidArgumentException
            ? $e->getMessage()
            : 'Không xuất được Excel. Vui lòng thử lại hoặc thu hẹp khoảng ngày.';
    }
}
