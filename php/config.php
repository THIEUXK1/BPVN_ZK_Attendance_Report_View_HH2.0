<?php
declare(strict_types=1);

/**
 * Cấu hình kết nối SQL Server.
 * Ưu tiên biến môi trường; nếu không có thì dùng giá trị mặc định
 * (tương đương connection string cũ trong DBZKTimeAttendanceBPContext.cs).
 */
return [
    'db' => [
        'host'     => getenv('ZK_DB_HOST')     ?: '10.0.60.33',
        'database' => getenv('ZK_DB_NAME')     ?: 'ZKTime',
        'username' => getenv('ZK_DB_USER')     ?: 'sa',
        'password' => getenv('ZK_DB_PASSWORD') ?: 'BestP@cific',
        // Encrypt=True + TrustServerCertificate=True như bản .NET
        'encrypt'                => true,
        'trust_server_certificate' => true,
    ],
    // Tên view trong SQL Server (có khoảng trắng nên phải bọc [])
    'view' => 'Attendance Report',

    /**
     * Tài khoản đăng nhập.
     * CSDL ZKTime là read-only nên danh sách người dùng nằm ở cấu hình, không ở DB.
     * Mật khẩu chỉ lưu dạng băm (password_hash). Đổi mật khẩu:
     *   php -r "echo password_hash('mat-khau-moi', PASSWORD_DEFAULT);"
     * rồi thay vào đây hoặc đặt biến môi trường ZK_ADMIN_PASSWORD_HASH.
     */
    'auth' => [
        'users' => [
            (getenv('ZK_ADMIN_USER') ?: 'thieuxk') => [
                'name'          => 'Thiệu XK',
                'role'          => 'admin',
                // Mặc định: thieuxk
                'password_hash' => getenv('ZK_ADMIN_PASSWORD_HASH')
                    ?: '$2y$10$wJQrVdZQjJgy4.4puQjQJ.DFrehGR/eHAV/lizK8XOfTVodHtxyxy',
            ],
            // Khoá phải viết thường: AuthService::login() hạ chữ tên đăng nhập trước khi tra
            'v241546' => [
                'name'          => 'V241546',
                'role'          => 'admin',
                'password_hash' => getenv('ZK_V241546_PASSWORD_HASH')
                    ?: '$2y$10$jezpxcz3PgZUf1mZPL973uwnBb0AyKVqNLgOfaFrz5Gb./NxY27YO',
            ],
        ],
        // Đăng nhập một lần là nhớ mãi: cookie ghi nhớ sống 10 năm và được
        // gia hạn mỗi lần vào lại, nên coi như không hết hạn.
        'remember_days' => 3650,
        // Khoá HMAC ký cookie ghi nhớ; tự sinh lần chạy đầu, đã .gitignore.
        'secret_file'   => __DIR__ . '/storage/auth_secret.key',
    ],
];
