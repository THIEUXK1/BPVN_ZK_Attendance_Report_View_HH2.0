<?php
/**
 * Trang đăng nhập — trang độc lập, không dùng khung sidebar của layout.
 *
 * @var string|null $error  thông báo lỗi khi truy cập trực tiếp (JS xử lý phần còn lại)
 * @var string      $next   đường dẫn quay lại sau khi đăng nhập
 */
$next = (string) ($next ?? '');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập · HoaiHoaiHR</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🌱</text></svg>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asset('/assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="app is-login">

<main class="login-wrap">
    <div class="login-aurora" aria-hidden="true">
        <span class="aurora-blob blob-1"></span>
        <span class="aurora-blob blob-2"></span>
        <span class="aurora-blob blob-3"></span>
    </div>

    <button type="button" class="login-theme" data-js="theme-toggle"
            title="Đổi giao diện sáng / tối" aria-pressed="false">
        <span class="theme-icon-dark">🌙</span>
        <span class="theme-icon-light">☀️</span>
    </button>

    <section class="login-card">
        <aside class="login-brand">
            <span class="login-mark">🌱</span>
            <h1 class="login-title">HoaiHoaiHR</h1>
            <p class="login-sub">Hệ thống báo cáo chấm công nội bộ</p>
            <ul class="login-points">
                <li>Xem chấm công theo ngày, lọc theo bộ phận &amp; ca</li>
                <li>Bảng công tháng và thống kê nhanh</li>
                <li>Xuất báo cáo Excel đúng mẫu</li>
            </ul>
            <p class="login-brand-foot">Chỉ dùng trong mạng nội bộ công ty</p>
        </aside>

        <div class="login-panel">
            <header class="login-panel-head">
                <h2>Đăng nhập</h2>
                <p>Nhập tài khoản nội bộ để tiếp tục</p>
            </header>

            <div class="note is-error<?= empty($error) ? ' is-hidden' : '' ?>" data-js="login-error" role="alert">
                <?= e((string) ($error ?? '')) ?>
            </div>

            <form class="login-form" method="post"
                  action="<?= url('/ZK_Attendance_Report_View/Login') ?>"
                  data-js-login-form
                  data-endpoint="<?= url('/ZK_Attendance_Report_View/Api/Login') ?>">
                <input type="hidden" name="next" value="<?= e($next) ?>">

                <div class="field is-block">
                    <label for="username">Tên đăng nhập</label>
                    <div class="input-icon">
                        <span class="input-icon-mark" aria-hidden="true">👤</span>
                        <input type="text" id="username" name="username" autocomplete="username"
                               placeholder="vd: thieuxk" autofocus required spellcheck="false"
                               data-js="login-username">
                    </div>
                </div>

                <div class="field is-block">
                    <label for="password">Mật khẩu</label>
                    <div class="input-icon has-action">
                        <span class="input-icon-mark" aria-hidden="true">🔑</span>
                        <input type="password" id="password" name="password"
                               autocomplete="current-password" placeholder="••••••••" required>
                        <button type="button" class="input-action" data-js="password-toggle"
                                aria-label="Hiện mật khẩu" aria-pressed="false" title="Hiện mật khẩu">👁️</button>
                    </div>
                </div>

                <label class="check-line" for="remember">
                    <input type="checkbox" id="remember" name="remember" value="1"
                           checked data-js="login-remember">
                    <span class="check-box" aria-hidden="true"></span>
                    <span class="check-text">
                        Ghi nhớ đăng nhập
                        <small>Lần sau vào thẳng, không phải nhập lại mật khẩu</small>
                    </span>
                </label>

                <button type="submit" class="btn-c is-primary login-submit" data-js="login-submit">
                    <span data-js="login-submit-text">Đăng nhập</span>
                </button>
            </form>

            <footer class="login-foot">HoaiHoaiHR · © 2025 v1.0.0</footer>
        </div>
    </section>
</main>

<script src="<?= asset('/assets/js/login.js') ?>" defer></script>
</body>
</html>
