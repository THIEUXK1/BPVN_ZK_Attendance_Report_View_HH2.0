<!-- Tiêu đề căn giữa, bo tròn, bóng nhẹ -->
<h1 style="border: 2px solid #4CAF50;
           background-color: rgba(76, 175, 80, 0.1);
           padding: 20px;
           text-align: center;
           border-radius: 12px;
           margin-bottom: 30px;
           font-size: 2.5rem;
           box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
    📊 Báo cáo chấm công
</h1>

<?php if (!empty($error)): ?>
<div class="alert alert-danger" style="border-radius:12px;">
    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>

<!-- Form lọc ngày và xuất Excel -->
<form method="get" action="<?= url('/ZK_Attendance_Report_View/Attendance/ExportExcel') ?>"
      class="row g-3 align-items-center p-4"
      style="background-color: rgba(255, 255, 255, 0.8);
             border: 2px solid #4CAF50;
             padding: 25px;
             border-radius: 12px;
             box-shadow: 0 6px 12px rgba(0,0,0,0.1);">

    <div class="col-auto" style="margin-bottom: 15px;">
        <label for="fromDate" class="col-form-label"
               style="font-weight: 600; color: #2e7d32;">Từ ngày:</label>
        <input type="date" id="fromDate" name="fromDate" class="form-control"
               style="border: 1px solid #4CAF50; border-radius: 8px; padding: 8px;
                      transition: 0.3s;" />
    </div>

    <div class="col-auto" style="margin-bottom: 15px;">
        <label for="toDate" class="col-form-label"
               style="font-weight: 600; color: #2e7d32;">Đến ngày:</label>
        <input type="date" id="toDate" name="toDate" class="form-control"
               style="border: 1px solid #4CAF50; border-radius: 8px; padding: 8px;
                      transition: 0.3s;" />
    </div>

    <div class="col-auto">
        <button type="submit" class="btn btn-success"
                style="background-color: #4CAF50; color: white; border: none;
                       border-radius: 8px; padding: 10px 20px; cursor: pointer;
                       font-weight: 600; transition: 0.3s;">
            📥 Tải file Excel
        </button>
    </div>

</form>
