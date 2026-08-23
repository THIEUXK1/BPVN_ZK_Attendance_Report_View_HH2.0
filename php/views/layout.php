<?php
/**
 * Khung trang: sidebar trái + thanh trên (topbar) + vùng nội dung.
 *
 * @var string $content
 * @var string|null $title
 * @var string|null $active   daily|export|home
 * @var bool|null   $bare     true = nội dung tự lo khung, không bọc .app-panel
 * @var string|null $script   file JS riêng của trang
 * @var array|null  $user     người dùng đang đăng nhập
 */
$pageTitle = (string) ($title ?? 'Trang chủ');
$todayText = (new DateTimeImmutable('today'))->format('d/m/Y');

// Nhom "Tien ich": cac muc con chua co route, tam thoi de dang chua kha dung.
$utilItems = ['Danh sách nhân viên', 'Bộ phận', 'Hồ sơ chấm công', 'Ngày nghỉ - ngày lễ'];
$utilOpen  = str_starts_with((string) ($active ?? ''), 'util');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · HoaiHoaiHR</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🌱</text></svg>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asset('/assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="app<?= !empty($bodyClass) ? ' ' . e($bodyClass) : '' ?>"
      data-login-url="<?= url('/ZK_Attendance_Report_View/Login') ?>">

<aside class="app-sidebar" data-js="sidebar">
    <a class="app-brand" href="<?= url('/ZK_Attendance_Report_View/HoaiHoai') ?>" title="HoaiHoaiHR">
        <span class="app-brand-mark">🌱</span>
        <span class="nav-text">HoaiHoaiHR</span>
    </a>

    <nav class="app-nav">
        <p class="app-nav-label nav-text">Main menu</p>

        <a href="<?= url('/ZK_Attendance_Report_View/HoaiHoai') ?>" title="Thống kê chấm công"
           class="<?= ($active ?? '') === 'home' ? 'is-active' : '' ?>">
            <span class="nav-icon">📈</span><span class="nav-text">Thống kê</span>
        </a>

        <a href="<?= url('/ZK_Attendance_Report_View/Grid') ?>" title="Bảng công theo tháng"
           class="<?= ($active ?? '') === 'grid' ? 'is-active' : '' ?>">
            <span class="nav-icon">📋</span><span class="nav-text">Bảng công theo tháng</span>
        </a>

        <a href="<?= url('/ZK_Attendance_Report_View/Daily') ?>" title="Chấm công theo ngày"
           class="<?= ($active ?? '') === 'daily' ? 'is-active' : '' ?>">
            <span class="nav-icon">📅</span><span class="nav-text">Chấm công theo ngày</span>
        </a>

        <a href="<?= url('/ZK_Attendance_Report_View/IndexA') ?>" title="Xuất báo cáo Excel"
           class="<?= ($active ?? '') === 'export' ? 'is-active' : '' ?>">
            <span class="nav-icon">📊</span><span class="nav-text">Xuất báo cáo Excel</span>
        </a>

        <div class="nav-group<?= $utilOpen ? ' is-open' : '' ?>" data-js="nav-group" data-key="util">
            <button type="button" class="nav-group-btn<?= $utilOpen ? ' is-active' : '' ?>"
                    data-js="nav-group-btn" aria-expanded="<?= $utilOpen ? 'true' : 'false' ?>"
                    aria-controls="nav-group-util" title="Tiện ích">
                <span class="nav-icon">🧰</span>
                <span class="nav-text">Tiện ích</span>
                <span class="nav-caret nav-text" aria-hidden="true">▸</span>
            </button>

            <div class="nav-sub" id="nav-group-util" data-js="nav-sub"<?= $utilOpen ? '' : ' hidden' ?>>
                <?php foreach ($utilItems as $item): ?>
                <span class="nav-sub-item is-muted" title="Chưa khả dụng">
                    <span class="nav-dot" aria-hidden="true">•</span>
                    <span class="nav-text"><?= e($item) ?></span>
                </span>
                <?php endforeach; ?>
            </div>
        </div>
    </nav>

    <footer class="app-foot nav-text" data-js="foot-status">
        <div class="foot-card">
            <span class="foot-clock" data-js="foot-clock" title="Thời gian hiện tại">
                --:--<span class="foot-sec" data-js="foot-sec">--</span>
            </span>
            <span class="foot-date" data-js="foot-date"><?= e($todayText) ?></span>

            <div class="foot-sep" aria-hidden="true"></div>

            <div class="foot-weather-wrap" data-js="foot-weather-wrap">
                <button type="button" class="foot-weather is-loading" data-js="foot-weather"
                        aria-expanded="false" aria-controls="foot-weather-menu"
                        title="Xem lịch thời tiết · bản đồ thời tiết">
                    <span class="foot-weather-icon" data-js="foot-weather-icon">⏳</span>
                    <span class="foot-weather-body">
                        <span class="foot-weather-temp" data-js="foot-weather-temp">--°C</span>
                        <span class="foot-weather-desc" data-js="foot-weather-desc">Đang lấy thời tiết…</span>
                    </span>
                    <span class="foot-weather-go" aria-hidden="true">↗</span>
                </button>

                <div class="foot-menu" id="foot-weather-menu" data-js="foot-weather-menu" hidden>
                    <button type="button" class="foot-menu-item" data-js="foot-weather-cal">
                        <span class="foot-menu-icon" aria-hidden="true">📅</span>
                        <span>Lịch thời tiết</span>
                    </button>
                    <a class="foot-menu-item" href="https://vndms.gov.vn/"
                       target="_blank" rel="noopener noreferrer">
                        <span class="foot-menu-icon" aria-hidden="true">🗺️</span>
                        <span>Bản đồ thời tiết</span>
                        <span class="foot-menu-go" aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>

            <a class="foot-brand" href="<?= url('/ZK_Attendance_Report_View/Logo') ?>"
               title="HoaiHoaiHR v1.0.0 — xem trang logo bản cũ">
                <span class="foot-brand-mark" aria-hidden="true">🌱</span>
                <span class="foot-brand-name">HH</span>
                <span class="foot-brand-ver">v1.0.0</span>
                <span class="foot-brand-year">© 2026</span>
            </a>
        </div>
    </footer>
</aside>

<div class="app-shell">

    <header class="app-topbar">
        <button type="button" class="topbar-btn is-toggle" data-js="nav-toggle"
                aria-label="Thu gọn / mở rộng menu">☰</button>

        <nav class="crumbs" aria-label="Vị trí hiện tại">
            <a href="<?= url('/ZK_Attendance_Report_View/HoaiHoai') ?>">HoaiHoaiHR</a>
            <span class="crumb-sep">/</span>
            <strong><?= e($pageTitle) ?></strong>
        </nav>

        <div class="topbar-right">
            <span class="topbar-chip" title="Hôm nay">🗓 <?= e($todayText) ?></span>

            <a class="topbar-btn" href="<?= url('/ZK_Attendance_Report_View/Daily') ?>"
               title="Chấm công theo ngày">📅<span class="topbar-btn-text">Theo ngày</span></a>

            <a class="topbar-btn" href="<?= url('/ZK_Attendance_Report_View/IndexA') ?>"
               title="Xuất báo cáo Excel">📥<span class="topbar-btn-text">Xuất Excel</span></a>

            <button type="button" class="topbar-btn is-theme" data-js="theme-toggle"
                    title="Chuyển giao diện sáng / tối" aria-label="Chuyển giao diện sáng / tối">
                <span class="theme-icon-dark">🌙</span><span class="theme-icon-light">☀️</span>
            </button>

            <span class="topbar-user" title="Đang đăng nhập">
                <?= e($user['name'] ?? 'Khách') ?>
            </span>

            <a class="topbar-btn btn-logout" href="<?= url('/ZK_Attendance_Report_View/Logout') ?>"
               title="Đăng xuất">🚪<span class="topbar-btn-text">Đăng xuất</span></a>
        </div>
    </header>

    <main class="app-main">
        <?php if (!empty($bare)): ?>
        <?= $content ?>
        <?php else: ?>
        <div class="app-panel"><?= $content ?></div>
        <?php endif; ?>
    </main>

</div>


<!-- Lich thoi tiet: dung chung cho moi trang, do foot-status.js dieu khien -->
<div class="modal-backdrop" data-js="wx-modal" hidden>
    <div class="modal-box is-wx" role="dialog" aria-modal="true" aria-labelledby="wx-modal-title">
        <header class="modal-head">
            <div>
                <h2 class="modal-title" id="wx-modal-title">📅 Lịch thời tiết</h2>
                <p class="modal-sub" data-js="wx-modal-sub"></p>
            </div>
            <button type="button" class="btn-c is-icon" data-js="wx-modal-close" aria-label="Đóng (Esc)">✕</button>
        </header>

        <div class="modal-body" data-js="wx-modal-body"></div>

        <footer class="modal-foot">
            <a class="btn-c" href="https://vndms.gov.vn/" target="_blank" rel="noopener noreferrer">🗺️ Bản đồ thời tiết ↗</a>
            <button type="button" class="btn-c is-primary" data-js="wx-modal-ok">Đóng</button>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('/assets/js/lib/layout.js') ?>" defer></script>
<script src="<?= asset('/assets/js/lib/table-scroll.js') ?>" defer></script>
<script src="<?= asset('/assets/js/lib/foot-status.js') ?>" defer></script>
<?php if (!empty($script)): ?>
<script src="<?= asset($script) ?>" defer></script>
<?php endif; ?>
</body>
</html>
