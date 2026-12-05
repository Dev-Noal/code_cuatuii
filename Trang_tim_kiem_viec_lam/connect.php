<?php
/* =====================================================================
   KẾT NỐI DATABASE (PDO) + HÀM DÙNG CHUNG CHO TRANG TÌM KIẾM
   Giống cấu hình của Trang_chu/load_jobs.php. Đổi DB_NAME cho đúng tên
   database bạn đã import vào phpMyAdmin.
   ===================================================================== */
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'ViecLamTot');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

// true: hiện nội dung lỗi để dễ sửa khi làm bài. Đổi thành false khi nộp.
if (!defined('DEBUG')) define('DEBUG', true);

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

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Thoát ký tự đặc biệt của LIKE trong MySQL (mặc định dùng dấu \ làm ký tự escape)
function like_escape($s)
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

// 6175000 -> "6,2"   |   13000000 -> "13"
function fmt_trieu($n)
{
    $s = number_format(((float)$n) / 1000000, 1, ',', '.');
    $s = rtrim($s, '0');
    return rtrim($s, ',');
}

function salary_text($min, $max, $cur)
{
    $has_min = $min !== null && (float)$min > 0;
    $has_max = $max !== null && (float)$max > 0;
    $cur = strtoupper(trim((string)$cur));

    if (!$has_min && !$has_max) return 'Thỏa thuận';

    if ($cur === 'VND' || $cur === '') {
        if ($has_min && $has_max) return fmt_trieu($min) . ' - ' . fmt_trieu($max) . ' triệu';
        if ($has_min) return 'Từ ' . fmt_trieu($min) . ' triệu';
        return 'Đến ' . fmt_trieu($max) . ' triệu';
    }

    if ($has_min && $has_max) return number_format((float)$min) . ' - ' . number_format((float)$max) . ' ' . $cur;
    if ($has_min) return 'Từ ' . number_format((float)$min) . ' ' . $cur;
    return 'Đến ' . number_format((float)$max) . ' ' . $cur;
}

// Logo công ty: có file trong Trang_chu/images thì dùng, không có thì hiện chữ cái đầu
function company_logo_html($logo_path, $company_name)
{
    $file = trim((string)$logo_path) !== '' ? basename($logo_path) : '';
    if ($file !== '' && is_file(__DIR__ . '/../Trang_chu/images/' . $file)) {
        return '<img src="../Trang_chu/images/' . h(rawurlencode($file)) . '" alt="">';
    }
    $initial = mb_strtoupper(mb_substr(trim((string)$company_name) !== '' ? $company_name : 'C', 0, 1, 'UTF-8'), 'UTF-8');
    return '<span class="logo-letter">' . h($initial) . '</span>';
}