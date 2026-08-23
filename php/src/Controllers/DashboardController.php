<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AttendanceRepository;
use App\Services\DashboardPresenter;
use App\Services\MonthlyGridPresenter;
use DateTimeImmutable;

/** Trang chủ: thống kê chấm công của kỳ đang chọn, cùng trang Logo bản cũ. */
final class DashboardController
{
    private readonly DashboardPresenter $dashboard;

    public function __construct(?DashboardPresenter $dashboard = null)
    {
        if ($dashboard === null) {
            $repository = new AttendanceRepository();
            $dashboard  = new DashboardPresenter($repository, new MonthlyGridPresenter($repository));
        }

        $this->dashboard = $dashboard;
    }

    public function home(): void
    {
        $data = $this->dashboard->present(grid_month(), ['dept' => dept_param()]);

        view('home', $data + [
            'title'  => 'Thống kê ' . $data['monthLabel'],
            'active' => 'home',
            'bare'   => true,
            'script' => '/assets/js/home.js',
        ]);
    }

    /** Cùng dữ liệu với trang chủ nhưng trả JSON, để đổi kỳ mà không tải lại trang. */
    public function apiHome(): void
    {
        json_response($this->dashboard->present(grid_month(), ['dept' => dept_param()]));
    }

    /** Danh sách người đi làm của một ngày — hộp thoại khi bấm cột biểu đồ. */
    public function apiDay(): void
    {
        $date = (date_param('date') ?? new DateTimeImmutable('today'))->format('Y-m-d');

        json_response($this->dashboard->day($date, ['dept' => dept_param()]));
    }

    /** Trang logo phiên bản cũ, mở từ footer sidebar. */
    public function logo(): void
    {
        view('logo', [
            'title'  => 'Logo bản cũ',
            'active' => 'home',
            'bare'   => true,
        ]);
    }
}
