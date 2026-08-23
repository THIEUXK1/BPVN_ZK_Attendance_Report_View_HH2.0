<?php
/** @var string|null $error */
/** @var int $maxDays số ngày tối đa cho một lần xuất, do ExportController truyền vào */

$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$monthStart = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');
$maxDays = $maxDays ?? 92;
?>

<div class="page-head">
    <h1 class="page-title">📊 Xuất báo cáo chấm công</h1>
    <p class="page-sub">Chọn khoảng ngày rồi tải file Excel</p>
</div>

<?php if (!empty($error)): ?>
<div class="note is-error"><?= e($error) ?></div>
<?php endif; ?>

<form class="toolbar" method="get" action="<?= url('/ZK_Attendance_Report_View/Attendance/ExportExcel') ?>">
    <div class="field">
        <label for="fromDate">Từ ngày</label>
        <input type="date" id="fromDate" name="fromDate" value="<?= e($monthStart) ?>" required>
    </div>

    <div class="field">
        <label for="toDate">Đến ngày</label>
        <input type="date" id="toDate" name="toDate" value="<?= e($today) ?>" required>
    </div>

    <button type="submit" class="btn-c is-primary">📥 Tải file Excel</button>
</form>

<div class="note">
    File gồm 10 cột: SSN · Name · Check Time · Dept Name · Sensor ID · User ID · Date · Month/Year · Hour · Shift Type.
    Ngày kết thúc được tính trọn cả ngày. Bắt buộc chọn đủ hai mốc ngày và mỗi lần xuất
    tối đa <strong><?= e($maxDays) ?> ngày</strong> để không làm nặng máy chủ chấm công.
    Muốn xem nhanh không cần tải file, dùng
    <a href="<?= url('/ZK_Attendance_Report_View/Daily') ?>">Chấm công theo ngày</a>.
</div>
