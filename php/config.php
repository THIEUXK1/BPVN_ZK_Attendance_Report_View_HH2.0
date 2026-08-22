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
];
