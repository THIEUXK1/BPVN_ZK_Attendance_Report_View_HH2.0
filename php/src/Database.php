<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = (require __DIR__ . '/../config.php')['db'];

        $dsn = sprintf(
            'sqlsrv:Server=%s;Database=%s;Encrypt=%d;TrustServerCertificate=%d',
            $config['host'],
            $config['database'],
            $config['encrypt'] ? 1 : 0,
            $config['trust_server_certificate'] ? 1 : 0
        );

        try {
            self::$pdo = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\PDOException $e) {
            throw new RuntimeException(
                'Không kết nối được SQL Server (' . $config['host'] . '): ' . $e->getMessage(),
                0,
                $e
            );
        }

        return self::$pdo;
    }
}
