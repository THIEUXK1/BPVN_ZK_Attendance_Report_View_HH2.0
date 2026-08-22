<?php
/**
 * @var DateTimeImmutable $date
 * @var string $keyword
 * @var array<int, array<string, mixed>> $rows
 * @var array<string, int> $summary
 * @var string|null $error
 */
$e = static fn (?string $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<h1 style="border: 2px solid #4CAF50;
           background-color: rgba(76, 175, 80, 0.1);
           padding: 20px;
           text-align: center;
           border-radius: 12px;
           margin-bottom: 25px;
           font-size: 2.2rem;
           box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
    📅 Chấm công theo ngày
</h1>

<?php if (!empty($error)): ?>
<div class="alert alert-danger" style="border-radius:12px;"><?= $e($error) ?></div>
<?php endif; ?>

<!-- Bộ lọc -->
<form method="get" action="<?= url('/ZK_Attendance_Report_View/Daily') ?>"
      class="row g-3 align-items-end"
      style="background-color: rgba(255,255,255,0.8);
             border: 2px solid #4CAF50;
             padding: 20px 25px;
             border-radius: 12px;
             box-shadow: 0 6px 12px rgba(0,0,0,0.08);
             margin-bottom: 25px;">

    <div class="col-auto">
        <label for="date" class="form-label" style="font-weight:600; color:#2e7d32;">Ngày:</label>
        <input type="date" id="date" name="date" value="<?= $e($date->format('Y-m-d')) ?>"
               class="form-control" style="border:1px solid #4CAF50; border-radius:8px; padding:8px;" />
    </div>

    <div class="col-auto">
        <label for="q" class="form-label" style="font-weight:600; color:#2e7d32;">Tìm (SSN / tên / bộ phận):</label>
        <input type="text" id="q" name="q" value="<?= $e($keyword) ?>" placeholder="vd: TV0295"
               class="form-control" style="border:1px solid #4CAF50; border-radius:8px; padding:8px; min-width:240px;" />
    </div>

    <div class="col-auto">
        <button type="submit" class="btn btn-success"
                style="background-color:#4CAF50; border:none; border-radius:8px; padding:9px 20px; font-weight:600;">
            🔍 Xem
        </button>
    </div>

    <div class="col-auto">
        <a class="btn btn-outline-secondary"
           href="<?= url('/ZK_Attendance_Report_View/Daily') ?>?date=<?= $e($date->modify('-1 day')->format('Y-m-d')) ?>&q=<?= rawurlencode($keyword) ?>"
           style="border-radius:8px; padding:9px 14px;">← Hôm trước</a>
        <a class="btn btn-outline-secondary"
           href="<?= url('/ZK_Attendance_Report_View/Daily') ?>?date=<?= $e($date->modify('+1 day')->format('Y-m-d')) ?>&q=<?= rawurlencode($keyword) ?>"
           style="border-radius:8px; padding:9px 14px;">Hôm sau →</a>
    </div>

    <div class="col-auto ms-auto">
        <a class="btn btn-success"
           href="<?= url('/ZK_Attendance_Report_View/Attendance/ExportExcel') ?>?fromDate=<?= $e($date->format('Y-m-d')) ?>&toDate=<?= $e($date->format('Y-m-d')) ?>"
           style="background-color:#2e7d32; border:none; border-radius:8px; padding:9px 20px; font-weight:600;">
            📥 Xuất Excel ngày này
        </a>
    </div>
</form>

<!-- Thống kê nhanh -->
<div style="display:flex; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div style="background:#f1f8f4; border:1px solid #cfe8d8; border-radius:10px; padding:12px 18px;">
        <div style="font-size:0.8rem; color:#557; text-transform:uppercase;">Lượt chấm công</div>
        <div style="font-size:1.6rem; font-weight:700; color:#1b5e20;"><?= count($rows) ?></div>
    </div>
    <div style="background:#f1f8f4; border:1px solid #cfe8d8; border-radius:10px; padding:12px 18px;">
        <div style="font-size:0.8rem; color:#557; text-transform:uppercase;">Số người</div>
        <div style="font-size:1.6rem; font-weight:700; color:#1b5e20;"><?= $summary['people'] ?></div>
    </div>
    <?php foreach (App\ShiftClassifier::legend() as $shift): ?>
    <div style="background:#fff; border:1px solid #e3e3e3; border-radius:10px; padding:12px 18px; display:flex; align-items:center; gap:10px;">
        <span style="width:16px; height:16px; border-radius:4px; border:1px solid #bbb; background:<?= $e($shift['css']) ?>; display:inline-block;"></span>
        <span>
            <span style="font-size:0.8rem; color:#557;"><?= $e($shift['label']) ?></span><br>
            <strong style="font-size:1.1rem;"><?= (int) ($summary['shifts'][$shift['label']] ?? 0) ?></strong>
        </span>
    </div>
    <?php endforeach; ?>
</div>

<!-- Bảng dữ liệu -->
<?php if ($rows === []): ?>
<div class="alert alert-warning" style="border-radius:12px;">
    Không có dữ liệu chấm công cho ngày <strong><?= $e($date->format('d/m/Y')) ?></strong><?= $keyword !== '' ? ' với từ khoá "' . $e($keyword) . '"' : '' ?>.
</div>
<?php else: ?>
<div style="overflow-x:auto; border-radius:12px; border:1px solid #dfe6e0;">
    <table class="table table-hover table-sm mb-0" style="min-width:900px;">
        <thead>
            <tr style="background:#0078D7; color:#fff;">
                <th style="padding:10px; text-align:center;">#</th>
                <th style="padding:10px;">SSN</th>
                <th style="padding:10px;">Họ tên</th>
                <th style="padding:10px;">Bộ phận</th>
                <th style="padding:10px; text-align:center;">Giờ</th>
                <th style="padding:10px;">Loại ca</th>
                <th style="padding:10px; text-align:center;">Sensor</th>
                <th style="padding:10px; text-align:center;">User ID</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $row): ?>
            <?php
            $checktime = $row['CHECKTIME'] instanceof DateTimeInterface
                ? $row['CHECKTIME']
                : new DateTimeImmutable((string) $row['CHECKTIME']);
            $shift = App\ShiftClassifier::classify((string) $row['SSN'], $checktime);
            ?>
            <tr>
                <td style="text-align:center; color:#888;"><?= $i + 1 ?></td>
                <td style="font-weight:600;"><?= $e($row['SSN']) ?></td>
                <td><?= $e($row['NAME']) ?></td>
                <td><?= $e($row['DEPTNAME']) ?></td>
                <td style="text-align:center; font-weight:700; background:<?= $e($shift['css']) ?>; color:<?= $e($shift['text']) ?>;">
                    <?= $e($checktime->format('H:i:s')) ?>
                </td>
                <td><?= $e($shift['label']) ?></td>
                <td style="text-align:center;"><?= $e($row['SENSORID']) ?></td>
                <td style="text-align:center;"><?= (int) $row['USERID'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
