<?php
/**
 * View thuần — trang thống kê báo cáo chấm công theo kỳ.
 * Mọi con số, phần trăm và chiều cao cột đều do App\Services\DashboardPresenter tính sẵn.
 *
 * @var string $month
 * @var string $monthLabel
 * @var string $prevMonth
 * @var string $nextMonth
 * @var array  $filters
 * @var array  $deptOptions
 * @var array  $kpis
 * @var array  $chart
 * @var array  $shifts
 * @var array  $depts
 * @var array  $topPeople
 * @var array  $partial
 * @var bool   $hasData
 * @var string|null $error
 */
?>

<section class="dash" data-js="dash"
         data-endpoint="<?= url('/ZK_Attendance_Report_View/Api/Home') ?>"
         data-day-endpoint="<?= url('/ZK_Attendance_Report_View/Api/Home/Day') ?>"
         data-daily-page="<?= url('/ZK_Attendance_Report_View/Daily') ?>"
         data-page="<?= url('/ZK_Attendance_Report_View/HoaiHoai') ?>">

    <header class="dash-head">
        <div>
            <h1 class="page-title">📈 Thống kê chấm công</h1>
            <p class="page-sub" data-js="month-label"><?= e($monthLabel) ?></p>
        </div>

        <div class="dash-tools">
            <button type="button" class="btn-c is-icon" data-js="prev-month" title="Kỳ trước (phím ←)">◀</button>

            <div class="field">
                <input type="month" id="dash-month" value="<?= e($month) ?>" data-js="month">
            </div>

            <button type="button" class="btn-c is-icon" data-js="next-month" title="Kỳ sau (phím →)">▶</button>

            <div class="field">
                <select id="dash-dept" data-js="dept">
                    <option value="">Tất cả bộ phận</option>
                    <?php foreach ($deptOptions as $dept): ?>
                    <option value="<?= e($dept) ?>"<?= $dept === $filters['dept'] ? ' selected' : '' ?>>
                        <?= e($dept) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <a class="btn-c" href="<?= url('/ZK_Attendance_Report_View/Grid') ?>?month=<?= e($month) ?>"
               data-js="grid-link" title="Mở bảng công chi tiết của kỳ này">📋 Bảng công</a>
        </div>
    </header>

    <div class="note is-error<?= $error === null ? ' is-hidden' : '' ?>" data-js="error"><?= e((string) $error) ?></div>
    <div class="note is-hidden" data-js="loading">Đang tải số liệu…</div>
    <div class="note is-warn<?= $hasData ? ' is-hidden' : '' ?>" data-js="empty">
        Kỳ này không có dữ liệu chấm công.
    </div>

    <!-- Sáu con số tổng quan -->
    <div class="kpis" data-js="kpis">
        <?php foreach ($kpis as $kpi): ?>
        <div class="kpi is-<?= e($kpi['key']) ?>" title="<?= e($kpi['hint']) ?>">
            <span class="kpi-label"><?= e($kpi['label']) ?></span>
            <strong class="kpi-value"><?= e($kpi['value']) ?></strong>
            <span class="kpi-hint"><?= e($kpi['hint']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="dash-grid">

        <!-- Biểu đồ cột: số người đi làm mỗi ngày -->
        <section class="card is-wide">
            <header class="card-head">
                <h2 class="card-title">Số người đi làm theo ngày</h2>
                <span class="card-note">Cao nhất: <strong data-js="chart-max"><?= e((string) $chart['max']) ?></strong> người</span>
            </header>

            <div class="chart" data-js="chart">
                <?php foreach ($chart['bars'] as $bar): ?>
                <button type="button"
                        class="chart-col<?= $bar['isWeekend'] ? ' is-weekend' : '' ?><?= $bar['isToday'] ? ' is-today' : '' ?>"
                        data-date="<?= e($bar['date']) ?>"
                        title="<?= e($bar['title']) ?> — bấm để xem danh sách">
                    <span class="chart-value"><?= $bar['people'] > 0 ? e((string) $bar['people']) : '' ?></span>
                    <span class="chart-bar" style="height: <?= e((string) $bar['heightPct']) ?>%"></span>
                    <span class="chart-day"><?= e((string) $bar['day']) ?></span>
                </button>
                <?php endforeach; ?>
            </div>

            <p class="card-foot">Bấm vào một cột để xem danh sách người đi làm hôm đó ·
                cột xám nhạt là Thứ 7 / Chủ nhật · cột viền đậm là hôm nay.</p>
        </section>

        <!-- Phân bố lượt quẹt theo khung ca -->
        <section class="card">
            <header class="card-head">
                <h2 class="card-title">Lượt quẹt theo khung ca</h2>
            </header>

            <ul class="bars" data-js="shifts">
                <?php foreach ($shifts as $shift): ?>
                <li class="bar-row">
                    <span class="bar-label">
                        <i class="bar-dot" style="background: <?= e($shift['css']) ?>"></i><?= e($shift['label']) ?>
                    </span>
                    <span class="bar-track">
                        <span class="bar-fill" style="width: <?= e((string) $shift['pct']) ?>%; background: <?= e($shift['css']) ?>"></span>
                    </span>
                    <span class="bar-num"><?= e(number_format($shift['count'], 0, ',', '.')) ?> · <?= e((string) $shift['pct']) ?>%</span>
                </li>
                <?php endforeach; ?>
            </ul>

            <p class="card-foot">Khung giờ theo quy tắc phân ca đang dùng cho cả web và file Excel.</p>
        </section>

        <!-- Xếp hạng bộ phận -->
        <section class="card">
            <header class="card-head">
                <h2 class="card-title">Bộ phận theo tổng giờ có mặt</h2>
            </header>

            <ul class="bars" data-js="depts">
                <?php foreach ($depts as $dept): ?>
                <li class="bar-row">
                    <span class="bar-label" title="<?= e($dept['name']) ?>"><?= e($dept['name']) ?></span>
                    <span class="bar-track">
                        <span class="bar-fill is-brand" style="width: <?= e((string) $dept['pct']) ?>%"></span>
                    </span>
                    <span class="bar-num"><?= e($dept['hoursLabel']) ?> · <?= e((string) $dept['people']) ?> người</span>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <!-- Top nhân viên -->
        <section class="card">
            <header class="card-head">
                <h2 class="card-title">Đi làm nhiều nhất</h2>
            </header>

            <table class="table-c">
                <thead>
                    <tr><th>SSN</th><th>Họ tên</th><th class="is-num">Ngày công</th><th class="is-num">Giờ</th><th class="is-num">TC</th></tr>
                </thead>
                <tbody data-js="top-people">
                    <?php foreach ($topPeople as $person): ?>
                    <tr>
                        <td class="is-mono"><?= e($person['ssn']) ?></td>
                        <td title="<?= e($person['dept']) ?>"><?= e($person['name']) ?></td>
                        <td class="is-num"><?= e((string) $person['daysPresent']) ?></td>
                        <td class="is-num"><?= e($person['hoursLabel']) ?></td>
                        <td class="is-num"><?= e((string) $person['daysOt']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <!-- Dữ liệu cần rà lại -->
        <section class="card">
            <header class="card-head">
                <h2 class="card-title">Ngày chỉ có 1 lượt quẹt</h2>
                <span class="card-note"><strong data-js="partial-total"><?= e((string) $partial['total']) ?></strong> người</span>
            </header>

            <table class="table-c">
                <thead>
                    <tr><th>SSN</th><th>Họ tên</th><th class="is-num">Ngày thiếu</th><th class="is-num">Ngày công</th></tr>
                </thead>
                <tbody data-js="partial">
                    <?php foreach ($partial['rows'] as $person): ?>
                    <tr>
                        <td class="is-mono"><?= e($person['ssn']) ?></td>
                        <td title="<?= e($person['dept']) ?>"><?= e($person['name']) ?></td>
                        <td class="is-num is-warn-text"><?= e((string) $person['daysPartial']) ?></td>
                        <td class="is-num"><?= e((string) $person['daysPresent']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p class="card-foot">Thiếu lượt quẹt nên không tính được thời gian có mặt của ngày đó.</p>
        </section>

    </div>
</section>

<!-- Hộp thoại danh sách người đi làm của một ngày; nội dung do home.js nạp qua /Api/Home/Day -->
<div class="modal-backdrop" data-js="modal" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="day-modal-title">
        <header class="modal-head">
            <div>
                <h2 class="modal-title" id="day-modal-title" data-js="modal-title">Người đi làm</h2>
                <p class="modal-sub" data-js="modal-sub"></p>
            </div>
            <button type="button" class="btn-c is-icon" data-js="modal-close" aria-label="Đóng (Esc)">✕</button>
        </header>

        <div class="modal-body" data-js="modal-body"></div>

        <footer class="modal-foot">
            <a class="btn-c" data-js="modal-daily" href="#">📅 Mở trang Chấm công theo ngày</a>
            <button type="button" class="btn-c is-primary" data-js="modal-ok">Đóng</button>
        </footer>
    </div>
</div>
