<?php
/**
 * Kết nối database MỚI (ViecLamTot, MySQL/XAMPP) bằng PDO.
 * Cùng cấu hình với Trang_chu/load_jobs.php. Đổi DB_NAME cho đúng tên database đã import vào phpMyAdmin.
 */
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'ViecLamTot');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

if (!function_exists('get_pdo')) {
    function get_pdo()
    {
        static $pdo = null;
        if ($pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return $pdo;
    }
}