<?php /** @var string $title @var string $content */ ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HoaiHoaiHR</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🌱</text></svg>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
</head>
<body style="min-height: 100vh; display: flex; background-color: #f0f2f5; font-family: 'Inter', sans-serif; margin: 0;">

    <div style="width: 260px; height: 100vh; position: fixed; top: 0; left: 0; background: linear-gradient(180deg, #11998e 0%, #38ef7d 100%); color: white; display: flex; flex-direction: column; padding: 20px 0; box-shadow: 4px 0 15px rgba(0,0,0,0.1); z-index: 1000;">

        <a href="<?= url('/ZK_Attendance_Report_View/HoaiHoai') ?>"
           style="display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.5rem; text-decoration: none; color: white; margin-bottom: 30px; padding: 15px; background: rgba(255, 255, 255, 0.2); border-radius: 15px; margin-left: 15px; margin-right: 15px; backdrop-filter: blur(5px); border: 1px solid rgba(255, 255, 255, 0.3); transition: all 0.3s ease;">
            🌱 HoaiHoaiHR
        </a>

        <div style="flex-grow: 1; padding: 0 15px;">
            <p style="text-transform: uppercase; font-size: 0.7rem; letter-spacing: 1px; font-weight: bold; opacity: 0.8; margin-bottom: 15px; padding-left: 10px;">Main Menu</p>

            <a href="<?= url('/ZK_Attendance_Report_View/Daily') ?>"
               style="color: white; text-decoration: none; padding: 12px 15px; display: flex; align-items: center; border-radius: 12px; margin-bottom: 8px; background: rgba(255, 255, 255, <?= ($active ?? '') === 'daily' ? '0.28' : '0.1' ?>); transition: background 0.2s;">
                <span style="margin-right: 10px;">📅</span> Chấm công theo ngày
            </a>

            <a href="<?= url('/ZK_Attendance_Report_View/IndexA') ?>"
               style="color: white; text-decoration: none; padding: 12px 15px; display: flex; align-items: center; border-radius: 12px; margin-bottom: 8px; background: rgba(255, 255, 255, <?= ($active ?? '') === 'export' ? '0.28' : '0.1' ?>); transition: background 0.2s;">
                <span style="margin-right: 10px;">📊</span> Xuất báo cáo Excel
            </a>

            <a href="#"
               style="color: white; text-decoration: none; padding: 12px 15px; display: flex; align-items: center; border-radius: 12px; margin-bottom: 8px; opacity: 0.8;">
                <span style="margin-right: 10px;">👤</span> Quản lý nhân sự
            </a>
        </div>

        <footer style="padding: 20px; text-align: center; font-size: 0.8rem; border-top: 1px solid rgba(255,255,255,0.1);">
            <div style="font-weight: 600;">HoaiHoaiHR System</div>
            <div style="opacity: 0.7;">© 2025 v1.0.0</div>
        </footer>
    </div>

    <div style="margin-left: 260px; padding: 30px; flex-grow: 1; min-height: 100vh;">

        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); min-height: 80vh;">
            <?= $content ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
