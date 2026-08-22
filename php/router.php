<?php
// Router cho PHP built-in server: php -S localhost:8000 -t . router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false; // để built-in server phục vụ file tĩnh
}

require __DIR__ . '/index.php';
