<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;

/** Đăng nhập / đăng xuất. Danh sách tài khoản nằm ở config, không ở CSDL ZKTime. */
final class AuthController
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    /** Trang đăng nhập (GET); vẫn nhận POST cho trình duyệt tắt JavaScript. */
    public function login(): void
    {
        if ($this->auth->check()) {
            redirect('/ZK_Attendance_Report_View/HoaiHoai');
            return;
        }

        $error = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if ($this->auth->login(login_username(), login_password(), login_remember())) {
                redirect(login_redirect());
                return;
            }
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }

        echo render('login', ['error' => $error, 'next' => login_next()]);
    }

    /** Điểm cuối JSON cho login.js — không tải lại trang khi sai mật khẩu. */
    public function apiLogin(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['ok' => false, 'error' => 'Phương thức không hợp lệ.'], 405);
            return;
        }

        if (!$this->auth->login(login_username(), login_password(), login_remember())) {
            json_response(['ok' => false, 'error' => 'Tên đăng nhập hoặc mật khẩu không đúng.'], 401);
            return;
        }

        json_response(['ok' => true, 'redirect' => url(login_redirect())]);
    }

    public function logout(): void
    {
        $this->auth->logout();
        redirect('/ZK_Attendance_Report_View/Login');
    }
}
