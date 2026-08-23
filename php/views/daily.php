<?php
/**
 * View thuần — mọi dữ liệu đã được App\Services\DailyAttendancePresenter chuẩn bị sẵn.
 * Mọi tương tác (đổi ngày, tìm kiếm, chọn dòng) do assets/js/daily.js xử lý,
 * không tải lại trang.
 *
 * @var string $date        yyyy-mm-dd
 * @var string $dateLabel   dd/mm/yyyy
 * @var string $prevDate
 * @var string $nextDate
 * @var string $keyword
 * @var array<int, array<string, string|int>> $rows
 * @var int $total
 * @var int $people
 * @var array<int, array<string, string|int>> $legend
 * @var array<string, string> $filters
 * @var int $activeFilters
 * @var int $dayTotal
 * @var array<int, string> $deptOptions
 * @var array<int, string> $sensorOptions
 * @var array<int, array<string, string>> $shiftOptions
 * @var array{by: string, dir: string} $sort
 * @var array<int, array<string, string>> $sortOptions
 * @var bool $sortIsDefault
 * @var string|null $error
 */
/** Cột của bảng: [nhãn, khoá sắp xếp ('' = không sắp xếp được), class]. */
$columns = [
    ['#', '', 'num'],
    ['SSN', 'ssn', ''],
    ['Họ tên', 'name', ''],
    ['Bộ phận', 'dept', ''],
    ['Giờ', 'time', 'c'],
    ['Loại ca', 'shiftLabel', ''],
    ['Sensor', 'sensor', 'c'],
    ['User ID', 'userId', 'c'],
];

// Khối lọc mở sẵn khi đang có bộ lọc HOẶC sắp xếp khác mặc định,
// để người mở link thấy ngay vì sao bảng khác thường.
$panelOpen = $activeFilters > 0 || !$sortIsDefault;

$q         = rawurlencode($keyword);
$dailyUrl  = url('/ZK_Attendance_Report_View/Daily');
$apiUrl    = url('/ZK_Attendance_Report_View/Api/Daily');
$exportUrl = url('/ZK_Attendance_Report_View/Attendance/ExportExcel');
?>

<div data-js="daily"
     data-api="<?= $apiUrl ?>"
     data-page="<?= $dailyUrl ?>"
     data-export="<?= $exportUrl ?>"
     data-date="<?= e($date) ?>"
     data-prev="<?= e($prevDate) ?>"
     data-next="<?= e($nextDate) ?>"
     data-q="<?= e($keyword) ?>">

<div class="page-head">
    <h1 class="page-title">📅 Chấm công theo ngày</h1>
    <p class="page-sub" data-js="page-sub"><?= e($dateLabel) ?><?= $keyword !== '' ? ' · lọc “' . e($keyword) . '”' : '' ?></p>
    <span class="spinner" data-js="spinner" hidden>đang tải…</span>
</div>

<form class="toolbar is-stacked" method="get" action="<?= $dailyUrl ?>" data-js="filter">

    <div class="toolbar-row">
        <div class="field">
            <label for="date">Ngày</label>
            <input type="date" id="date" name="date" value="<?= e($date) ?>" data-js="date">
        </div>

        <div class="field field-search">
            <label for="q">Tìm SSN / tên / bộ phận</label>
            <input type="text" id="q" name="q" value="<?= e($keyword) ?>" placeholder="vd: TV0295"
                   autocomplete="off" data-js="q">
        </div>

        <button type="submit" class="btn-c is-primary">🔍 Xem</button>

        <a class="btn-c is-icon" title="Hôm trước (←)" data-js="prev"
           href="<?= $dailyUrl ?>?date=<?= e($prevDate) ?>&q=<?= $q ?>">←</a>
        <a class="btn-c is-icon" title="Hôm sau (→)" data-js="next"
           href="<?= $dailyUrl ?>?date=<?= e($nextDate) ?>&q=<?= $q ?>">→</a>
        <a class="btn-c is-icon" title="Về hôm nay (T)" data-js="today"
           href="<?= $dailyUrl ?>?q=<?= $q ?>">Hôm nay</a>

        <button type="button" class="btn-c is-filter-toggle<?= $activeFilters > 0 ? ' is-on' : '' ?><?= $panelOpen ? ' is-open' : '' ?>"
                data-js="filter-toggle" aria-controls="daily-filters"
                aria-expanded="<?= $panelOpen ? 'true' : 'false' ?>"
                title="Hiện / ẩn bộ lọc (F)">
            <span class="filter-caret">▾</span> Bộ lọc<span class="btn-badge" data-js="filter-count"<?= $activeFilters === 0 ? ' hidden' : '' ?>><?= e($activeFilters) ?></span>
        </button>

        <a class="btn-c spacer" data-js="export"
           title="Xuất Excel toàn bộ ngày này — file không áp dụng các bộ lọc bên dưới"
           href="<?= $exportUrl ?>?fromDate=<?= e($date) ?>&toDate=<?= e($date) ?>">📥 Xuất Excel</a>
    </div>

    <div class="toolbar-row is-filters" id="daily-filters" data-js="filters"<?= $panelOpen ? '' : ' hidden' ?>>
        <div class="field">
            <label for="dept">Bộ phận</label>
            <select id="dept" name="dept" data-js="dept">
                <option value="">Tất cả</option>
                <?php foreach ($deptOptions as $option): ?>
                <option value="<?= e($option) ?>"<?= $filters['dept'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="shift">Loại ca</label>
            <select id="shift" name="shift" data-js="shift">
                <option value="">Tất cả</option>
                <?php foreach ($shiftOptions as $option): ?>
                <option value="<?= e($option['value']) ?>"<?= $filters['shift'] === $option['value'] ? ' selected' : '' ?>><?= e($option['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="sensor">Sensor</label>
            <select id="sensor" name="sensor" data-js="sensor">
                <option value="">Tất cả</option>
                <?php foreach ($sensorOptions as $option): ?>
                <option value="<?= e($option) ?>"<?= $filters['sensor'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="timeFrom">Từ giờ</label>
            <input type="time" id="timeFrom" name="timeFrom" value="<?= e($filters['timeFrom']) ?>" data-js="timeFrom">
        </div>

        <div class="field">
            <label for="timeTo">Đến giờ</label>
            <input type="time" id="timeTo" name="timeTo" value="<?= e($filters['timeTo']) ?>" data-js="timeTo">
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
    Phím tắt: <kbd>←</kbd><kbd>→</kbd> đổi ngày · <kbd>↑</kbd><kbd>↓</kbd> chọn dòng ·
    <kbd>Home</kbd><kbd>End</kbd> đầu/cuối · <kbd>PgUp</kbd><kbd>PgDn</kbd> nhảy 10 dòng ·
    <kbd>T</kbd> hôm nay · <kbd>F</kbd> bộ lọc · <kbd>/</kbd> tìm kiếm · <kbd>Esc</kbd> bỏ chọn
</p>

<div data-js="result">
<?php if ($error !== null): ?>
<div class="note is-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="stats">
    <div class="stat is-key">
        <span class="stat-label">Lượt</span>
        <span class="stat-value"><?= e($total) ?><?= $activeFilters > 0 ? ' <small>/ ' . e($dayTotal) . '</small>' : '' ?></span>
    </div>
    <div class="stat is-key">
        <span class="stat-label">Người</span>
        <span class="stat-value"><?= e($people) ?></span>
    </div>
    <?php foreach ($legend as $shift): ?>
    <div class="stat" title="<?= e($shift['label']) ?>">
        <span class="dot" style="background:<?= e($shift['css']) ?>"></span>
        <span class="stat-label"><?= e($shift['label']) ?></span>
        <span class="stat-value"><?= e($shift['count']) ?></span>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($rows === []): ?>
<div class="note is-warn">
    Không có dữ liệu chấm công cho ngày <strong><?= e($dateLabel) ?></strong><?php
        $suffix = $keyword !== '' ? ' với từ khoá “' . e($keyword) . '”' : '';
        if ($activeFilters > 0) {
            $suffix .= ($suffix === '' ? ' với' : ' và') . ' bộ lọc đang chọn';
        }
        echo $suffix;
    ?>.
</div>
<?php else: ?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <?php foreach ($columns as [$label, $sortKey, $class]): ?>
                <?php
                $sorted = $sortKey !== '' && $sort['by'] === $sortKey;
                $th = trim($class . ($sortKey !== '' ? ' is-sortable' : '') . ($sorted ? ' is-sorted' : ''));
                ?>
                <th<?= $th !== '' ? ' class="' . $th . '"' : '' ?><?php
                    if ($sortKey !== '') {
                        echo ' data-sort="' . e($sortKey) . '" title="Bấm để sắp xếp theo ' . e($label) . '"';
                    }
                ?>><?= e($label) ?><?= $sorted ? '<span class="sort-caret">' . ($sort['dir'] === 'desc' ? '↓' : '↑') . '</span>' : '' ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="num"><?= e($row['index']) ?></td>
                <td class="ssn mono"><?= e($row['ssn']) ?></td>
                <td><?= e($row['name']) ?></td>
                <td><?= e($row['dept']) ?></td>
                <td class="time mono<?= $row['shiftLabel'] !== '' ? ' is-shift' : '' ?>" style="--shift:<?= e($row['shiftBg']) ?>;">
                    <?= e($row['time']) ?>
                </td>
                <td>
                    <?php if ($row['shiftLabel'] !== ''): ?>
                    <span class="pill">
                        <span class="dot" style="background:<?= e($row['shiftBg']) ?>"></span><?= e($row['shiftLabel']) ?>
                    </span>
                    <?php else: ?>
                    <span class="pill is-empty">—</span>
                    <?php endif; ?>
                </td>
                <td class="c mono"><?= e($row['sensor']) ?></td>
                <td class="c mono"><?= e($row['userId']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
</div>

</div>
