<?php
if (session_status() === PHP_SESSION_NONE) session_start();
// ---- Cấu hình: dùng chung database với website (ViecLamTot) ----
const DB_HOST = 'localhost', DB_NAME = 'ViecLamTot', DB_USER = 'root', DB_PASS = '';
const PER_PAGE = 15;
// Giá trị trạng thái trong database. Nếu dữ liệu thật dùng chữ khác, chỉ cần sửa ở đây.
const JOB_STATUS     = ['pending' => 'Chờ duyệt', 'published' => 'Đang tuyển', 'rejected' => 'Bị từ chối', 'draft' => 'Nháp', 'hidden' => 'Đã ẩn', 'closed' => 'Đã đóng', 'expired' => 'Hết hạn'];
const APP_STATUS     = ['pending' => 'Chờ xử lý', 'viewed' => 'Đã xem hồ sơ', 'interview' => 'Mời phỏng vấn', 'accepted' => 'Đã nhận', 'rejected' => 'Từ chối', 'withdrawn' => 'Đã rút'];
const ACCOUNT_STATUS = ['active' => 'Hoạt động', 'pending' => 'Chờ duyệt', 'locked' => 'Đã khóa'];
const ROLES          = ['candidate' => 'Ứng viên', 'employer' => 'Nhà tuyển dụng', 'admin' => 'Quản trị viên'];

function db() {
    static $p;
    if (!$p) $p = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    return $p;
}
function rows($sql, $a = []) { $s = db()->prepare($sql); $s->execute($a); return $s->fetchAll(); }
function one($sql, $a = [])  { $s = db()->prepare($sql); $s->execute($a); return $s->fetchColumn(); }
// Cột có tồn tại trong bảng không (để trang vẫn chạy khi chưa chạy file .sql cập nhật).
function has_col($table, $col) {
    static $c = [];
    $k = $table . '.' . $col;
    if (!isset($c[$k])) $c[$k] = (int)one('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $col]) > 0;
    return $c[$k];
}
function h($s)   { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function dt($s, $f = 'd/m/Y') { return $s ? date($f, strtotime($s)) : '—'; }
function redirect($u) { header('Location: ' . $u); exit; }
function flash($m, $t = 'ok') { $_SESSION['flash'] = [$m, $t]; }

// Kiểm tra quyền admin trực tiếp trong database (bảng tai_khoan, cột role) nên không phụ thuộc
// việc trang đăng nhập có lưu $_SESSION['user_type'] hay không.
function require_admin() {
    $uid = $_SESSION['user_id'] ?? null;
    if (($uid === null || !ctype_digit((string)$uid)) && !empty($_SESSION['username'])) {
        $uid = one('SELECT user_id FROM tai_khoan WHERE username=?', [$_SESSION['username']]) ?: null;
    }
    $u = $uid ? (rows('SELECT user_id, username, role, account_status FROM tai_khoan WHERE user_id=?', [(int)$uid])[0] ?? null) : null;
    if (!$u || $u['role'] !== 'admin' || $u['account_status'] === 'locked') redirect('../sign_in/index.php');
    $_SESSION['user_id'] = (int)$u['user_id'];
    $_SESSION['username'] = $u['username'];
    $_SESSION['user_type'] = 'admin';
}
function csrf() { return $_SESSION['csrf'] ?? ($_SESSION['csrf'] = bin2hex(random_bytes(16))); }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf() {
    if (!hash_equals(csrf(), $_POST['csrf'] ?? '')) { http_response_code(400); exit('Phiên làm việc không hợp lệ. Hãy tải lại trang.'); }
}

function tone($k) {
    return ['published' => 'ok', 'active' => 'ok', 'accepted' => 'ok', 'pending' => 'warn', 'viewed' => 'info', 'interview' => 'info',
            'rejected' => 'bad', 'locked' => 'bad', 'expired' => 'bad'][$k] ?? 'mute';
}
function badge($key, $map) { return '<span class="badge ' . tone($key) . '">' . h($map[$key] ?? $key) . '</span>'; }
function options($map, $sel) {
    $o = '';
    foreach ($map as $k => $v) $o .= '<option value="' . h($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . h($v) . '</option>';
    return $o;
}
function salary($min, $max, $cur) {
    if (!$min && !$max) return 'Thỏa thuận';
    if (($cur ?: 'VND') !== 'VND') return trim(number_format((float)$min) . ' – ' . number_format((float)$max) . ' ' . $cur);
    $f = fn($n) => rtrim(rtrim(number_format($n / 1e6, 1, ',', '.'), '0'), ',');
    if ($min && $max) return $f($min) . ' – ' . $f($max) . ' triệu';
    return ($min ? 'Từ ' . $f($min) : 'Đến ' . $f($max)) . ' triệu';
}
function qs($o = []) { return '?' . http_build_query(array_merge($_GET, $o)); }
function offset($p) { return ($p - 1) * PER_PAGE; }
function pager($total, $p) {
    $n = (int)ceil($total / PER_PAGE);
    if ($n < 2) return '';
    return '<nav class="pager">' . ($p > 1 ? '<a href="' . h(qs(['p' => $p - 1])) . '">Trước</a>' : '')
        . '<span>Trang ' . $p . ' / ' . $n . '</span>' . ($p < $n ? '<a href="' . h(qs(['p' => $p + 1])) . '">Sau</a>' : '') . '</nav>';
}