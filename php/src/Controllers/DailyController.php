<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AttendanceRepository;
use App\Services\DailyAttendancePresenter;
use DateTimeImmutable;

/** Xem trực tiếp chấm công của một ngày, không cần tải file. */
final class DailyController
{
    private readonly DailyAttendancePresenter $presenter;

    public function __construct(?DailyAttendancePresenter $presenter = null)
    {
        $this->presenter = $presenter ?? new DailyAttendancePresenter(new AttendanceRepository());
    }

    public function index(): void
    {
        $data = $this->present();

        view('daily', $data + [
            'active' => 'daily',
            'title'  => 'Chấm công ngày ' . $data['dateLabel'],
            'script' => '/assets/js/daily.js',
        ]);
    }

    /** Cùng dữ liệu với trang Daily nhưng trả JSON, để JavaScript cập nhật bảng tại chỗ. */
    public function api(): void
    {
        json_response($this->present());
    }

    /** @return array<string, mixed> */
    private function present(): array
    {
        $date    = date_param('date') ?? new DateTimeImmutable('today');
        $keyword = grid_keyword();

        return $this->presenter->present($date, $keyword, daily_filters(), daily_sort());
    }
}
