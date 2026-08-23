<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AttendanceRepository;
use App\Services\MonthlyGridPresenter;

/** Bảng công theo tháng: mỗi dòng một người, mỗi cột một ngày. */
final class GridController
{
    private readonly MonthlyGridPresenter $grid;

    public function __construct(?MonthlyGridPresenter $grid = null)
    {
        $this->grid = $grid ?? new MonthlyGridPresenter(new AttendanceRepository());
    }

    public function index(): void
    {
        $data = $this->present();

        // Lỗi do lần xuất Excel trước đó chuyển hướng về đây
        $data['error'] ??= ($_GET['error'] ?? null) !== null ? trim((string) $_GET['error']) : null;

        view('grid', $data + [
            'active'    => 'grid',
            'title'     => 'Bảng công ' . $data['monthLabel'],
            'bare'      => true,
            'bodyClass' => 'is-fit',
            'script'    => '/assets/js/grid.js',
        ]);
    }

    public function api(): void
    {
        json_response($this->present());
    }

    /** @return array<string, mixed> */
    public function present(): array
    {
        return $this->grid->present(grid_month(), grid_keyword(), ['dept' => dept_param()], daily_sort());
    }
}
