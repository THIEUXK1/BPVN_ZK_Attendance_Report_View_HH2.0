<?php
/**
 * View thuần — dữ liệu do App\Services\MonthlyGridPresenter chuẩn bị sẵn.
 * Tương tác do assets/js/grid.js xử lý, không tải lại trang.
 *
 * @var string $month
 * @var string $monthLabel
 * @var string $prevMonth
 * @var string $nextMonth
 * @var string $keyword
 * @var array<string, string> $filters
 * @var int $activeFilters
 * @var array<int, string> $deptOptions
 * @var array{by: string, dir: string} $sort
 * @var array<int, array<string, string>> $sortOptions
 * @var bool $sortIsDefault
 * @var array<int, array<string, mixed>> $days
 * @var array<int, array<string, mixed>> $rows
 * @var int $people
 * @var int $totalPunches
 * @var array<int, array<string, string>> $legend
 * @var string|null $error
 */
$gridUrl   = url('/ZK_Attendance_Report_View/Grid');
$apiUrl    = url('/ZK_Attendance_Report_View/Api/Grid');
$exportUrl = url('/ZK_Attendance_Report_View/Grid/ExportExcel');
$q         = rawurlencode($keyword);

/** Cột tổng kết bên phải: [nhãn, khoá dòng, khoá sắp xếp, tooltip, class]. */
$summaryCols = [
    ['Công',   'daysPresent',  'daysPresent',  'Số ngày có ít nhất một lượt quẹt thẻ', ''],
    ['Giờ',    'hoursLabel',   'minutesTotal', 'Tổng thời gian có mặt = lượt cuối trừ lượt đầu của mỗi ngày', ''],
    ['T7/CN',  'daysWeekend',  '',             'Số ngày cuối tuần có đi làm', ''],
    ['TC',     'daysOt',       'daysOt',       'Số ngày có lượt rơi vào khung Tăng ca', ''],
    ['Thiếu',  'daysPartial',  'daysPartial',  'Số ngày chỉ có 1 lượt quẹt', 'is-warn'],
];

$panelOpen = $activeFilters > 0 || !$sortIsDefault;
?>

<div class="app-panel" data-js="grid"
     data-api="<?= $apiUrl ?>"
     data-page="<?= $gridUrl ?>"
     data-month="<?= e($month) ?>"
     data-export="<?= $exportUrl ?>"
     data-daily-api="<?= url('/ZK_Attendance_Report_View/Api/Daily') ?>"
     data-daily-page="<?= url('/ZK_Attendance_Report_View/Daily') ?>">

<div class="page-head">
    <h1 class="page-title">📋 Bảng công theo tháng</h1>
    <p class="page-sub" data-js="page-sub"><?= e($monthLabel) ?> · <?= e($people) ?> người · <?= e($totalPunches) ?> lượt quẹt</p>
    <span class="spinner" data-js="spinner" hidden>đang tải…</span>
</div>

<?php if ($error !== null): ?>
<div class="note is-error"><?= e($error) ?></div>
<?php endif; ?>

<form class="toolbar is-stacked" method="get" action="<?= $gridUrl ?>" data-js="filter">

    <div class="toolbar-row">
        <div class="field">
            <label for="month">Kỳ tính công</label>
            <input type="month" id="month" name="month" value="<?= e($month) ?>" data-js="month">
        </div>

        <div class="field field-search">
            <label for="q">Tìm SSN / tên / bộ phận</label>
            <input type="text" id="q" name="q" value="<?= e($keyword) ?>" placeholder="vd: TV0295"
                   autocomplete="off" data-js="q">
        </div>

        <button type="submit" class="btn-c is-primary">🔍 Xem</button>

        <a class="btn-c is-icon" title="Kỳ trước (←)" data-js="prev"
           href="<?= $gridUrl ?>?month=<?= e($prevMonth) ?>&q=<?= $q ?>">←</a>
        <a class="btn-c is-icon" title="Kỳ sau (→)" data-js="next"
           href="<?= $gridUrl ?>?month=<?= e($nextMonth) ?>&q=<?= $q ?>">→</a>
        <a class="btn-c is-icon" title="Về kỳ này (T)" data-js="today"
           href="<?= $gridUrl ?>?q=<?= $q ?>">Kỳ này</a>

        <button type="button" class="btn-c is-filter-toggle<?= $activeFilters > 0 ? ' is-on' : '' ?><?= $panelOpen ? ' is-open' : '' ?>"
                data-js="filter-toggle" aria-controls="grid-filters"
                aria-expanded="<?= $panelOpen ? 'true' : 'false' ?>" title="Hiện / ẩn bộ lọc (F)">
            <span class="filter-caret">▾</span> Bộ lọc<span class="btn-badge" data-js="filter-count"<?= $activeFilters === 0 ? ' hidden' : '' ?>><?= e($activeFilters) ?></span>
        </button>

        <button type="button" class="btn-c spacer" data-js="legend-toggle"
                title="Ẩn / hiện chú thích để lấy thêm chỗ cho bảng (C)">🎨 Chú thích</button>

        <a class="btn-c" data-js="export"
           title="Tải bảng đang xem ra Excel — giữ nguyên bộ lọc và thứ tự sắp xếp"
           href="<?= $exportUrl ?>?month=<?= e($month) ?>&q=<?= $q ?><?= $filters['dept'] !== '' ? '&dept=' . rawurlencode($filters['dept']) : '' ?>&sort=<?= e($sort['by']) ?>&dir=<?= e($sort['dir']) ?>">📥 Xuất Excel</a>
    </div>

    <div class="toolbar-row is-filters" id="grid-filters" data-js="filters"<?= $panelOpen ? '' : ' hidden' ?>>
        <div class="field">
            <label for="dept">Bộ phận</label>
            <select id="dept" name="dept" data-js="dept">
                <option value="">Tất cả</option>
                <?php foreach ($deptOptions as $option): ?>
                <option value="<?= e($option) ?>"<?= $filters['dept'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field field-sort">
            <label for="sort">Sắp xếp theo</label>
            <select id="sort" name="sort" data-js="sort">
                <?php foreach ($sortOptions as $option): ?>
                <option value="<?= e($option['value']) ?>"<?= $sort['by'] === $option['value'] ? ' selected' : '' ?>><?= e($option['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="dir">Thứ tự</label>
            <select id="dir" name="dir" data-js="dir">
                <option value="asc"<?= $sort['dir'] === 'asc' ? ' selected' : '' ?>>↑ Tăng dần</option>
                <option value="desc"<?= $sort['dir'] === 'desc' ? ' selected' : '' ?>>↓ Giảm dần</option>
            </select>
        </div>

        <button type="button" class="btn-c" data-js="reset"<?= $activeFilters === 0 ? ' hidden' : '' ?>>
            ✕ Xoá lọc (<span data-js="reset-count"><?= e($activeFilters) ?></span>)
        </button>
    </div>
</form>

<p class="hint">
    <span class="hint-info" tabindex="0"
          title="Nguồn: máy chấm công ZKTime. Dự án không có bảng phân ca nên bảng chỉ cho biết ngày nào có quẹt thẻ, mấy lượt và thời gian có mặt — không kết luận đi trễ, vắng hay thiếu giờ. Rê chuột lên từng ô để xem chi tiết.">ⓘ</span>
    Phím tắt: <kbd>←</kbd><kbd>→</kbd> đổi kỳ · <kbd>T</kbd> kỳ này ·
    <kbd>↑</kbd><kbd>↓</kbd> chọn dòng · <kbd>Home</kbd><kbd>End</kbd> đầu/cuối ·
    <kbd>F</kbd> bộ lọc · <kbd>C</kbd> chú thích · <kbd>/</kbd> tìm kiếm · <kbd>Esc</kbd> bỏ chọn
</p>

<div data-js="result">
<?php if ($rows === []): ?>
<div class="note is-warn">
    Không có dữ liệu chấm công cho <strong><?= e($monthLabel) ?></strong><?= $keyword !== '' ? ' với từ khoá “' . e($keyword) . '”' : '' ?>.
</div>
<?php else: ?>
<div class="table-wrap grid-scroll">
    <table class="data grid-table">
        <thead>
            <tr class="grid-head-top">
                <th rowspan="2" class="grid-info grid-stt">#</th>
                <th rowspan="2" class="grid-info grid-ssn is-sortable<?= $sort['by'] === 'ssn' ? ' is-sorted' : '' ?>" data-sort="ssn">SSN<?= $sort['by'] === 'ssn' ? '<span class="sort-caret">' . ($sort['dir'] === 'desc' ? '↓' : '↑') . '</span>' : '' ?></th>
                <th rowspan="2" class="grid-info grid-name is-sortable<?= $sort['by'] === 'name' ? ' is-sorted' : '' ?>" data-sort="name">Họ tên<?= $sort['by'] === 'name' ? '<span class="sort-caret">' . ($sort['dir'] === 'desc' ? '↓' : '↑') . '</span>' : '' ?></th>
                <th rowspan="2" class="grid-info grid-dept is-sortable<?= $sort['by'] === 'dept' ? ' is-sorted' : '' ?>" data-sort="dept">Bộ phận<?= $sort['by'] === 'dept' ? '<span class="sort-caret">' . ($sort['dir'] === 'desc' ? '↓' : '↑') . '</span>' : '' ?></th>

                <th colspan="<?= count($days) ?>" class="grid-head-calendar">
                    LỊCH <?= e(mb_strtoupper($monthLabel, 'UTF-8')) ?>
                </th>

                <?php foreach ($summaryCols as [$label, , $sortKey, $tip, $class]): ?>
                <th rowspan="2" class="grid-sum-head <?= $class ?><?= $sortKey !== '' ? ' is-sortable' : '' ?><?= $sortKey !== '' && $sort['by'] === $sortKey ? ' is-sorted' : '' ?>"
                    title="<?= e($tip) ?>"<?= $sortKey !== '' ? ' data-sort="' . e($sortKey) . '"' : '' ?>><?= e($label) ?><?= $sortKey !== '' && $sort['by'] === $sortKey ? '<span class="sort-caret">' . ($sort['dir'] === 'desc' ? '↓' : '↑') . '</span>' : '' ?></th>
                <?php endforeach; ?>
            </tr>

            <tr class="grid-head-days">
                <?php foreach ($days as $day): ?>
                <th class="grid-day<?= $day['isWeekend'] ? ' is-weekend' : '' ?>">
                    <span class="grid-daynum"><?= e($day['day']) ?></span>
                    <span class="grid-dow"><?= e($day['dow']) ?></span>
                </th>
                <?php endforeach; ?>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="grid-info grid-stt"><?= e($row['index']) ?></td>
                <td class="grid-info grid-ssn mono"><?= e($row['ssn']) ?></td>
                <td class="grid-info grid-name" title="<?= e($row['name']) ?>"><?= e($row['name']) ?></td>
                <td class="grid-info grid-dept"><?= e($row['dept']) ?: '—' ?></td>

                <?php foreach ($days as $day): ?>
                <?php
                $cell = $row['cells'][$day['date']];
                $clickable = $cell['punches'] > 0;
                $tip = $day['day'] . '/' . substr($month, 5, 2) . ' (' . $day['dow'] . ') · ' . $cell['title']
                     . ($clickable ? ' — bấm để xem từng lượt' : '');
                ?>
                <td class="grid-cell is-<?= e($cell['state']) ?><?= $clickable ? ' is-clickable' : '' ?>"
                    title="<?= e($tip) ?>"<?php if ($clickable): ?> tabindex="0" role="button"
                    data-ssn="<?= e($row['ssn']) ?>" data-name="<?= e($row['name']) ?>" data-date="<?= e($day['date']) ?>"<?php endif; ?>><?= e($cell['sym']) ?></td>
                <?php endforeach; ?>

                <?php foreach ($summaryCols as [, $key, , , $class]): ?>
                <td class="grid-sum <?= $class ?>"><?= $row[$key] === 0 ? '—' : e($row[$key]) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="grid-legend" data-js="legend">
    <span class="grid-legend-title">Chú thích:</span>
    <?php foreach ($legend as $item): ?>
    <span class="grid-legend-item">
        <b class="grid-key is-<?= e($item['state']) ?>"><?= e($item['sym']) ?></b> <?= e($item['text']) ?>
    </span>
    <?php endforeach; ?>
    <span class="grid-legend-item">
        <b class="grid-key is-ot">TC+</b> tăng ca vào cuối tuần
    </span>
</div>
<?php endif; ?>
</div>

</div>

<!-- Hộp thoại chi tiết một ngày; nội dung do grid.js nạp qua /Api/Daily -->
<div class="modal-backdrop" data-js="modal" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <header class="modal-head">
            <div>
                <h2 class="modal-title" id="modal-title" data-js="modal-title">Chi tiết chấm công</h2>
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
