<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_moi.php';

// true: hiện nội dung lỗi để dễ sửa khi làm bài. Đổi thành false khi nộp.
if (!defined('DEBUG')) {
    define('DEBUG', true);
}

/* ================= HÀM HỖ TRỢ ================= */
function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function fmt_date($d, $fmt = 'd/m/Y')
{
    if (empty($d) || strpos((string)$d, '0000-00-00') === 0) return '';
    $ts = strtotime((string)$d);
    return $ts ? date($fmt, $ts) : '';
}

function existing_file($path)
{
    $rel = ltrim(str_replace('\\', '/', trim((string)$path)), '/');
    if ($rel === '' || strpos($rel, '..') !== false) return '';
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

// Kiểm tra mật khẩu: bcrypt/argon2 dùng password_verify; hash cũ (md5 hoặc văn bản thường) vẫn so sánh được
function check_password($plain, $stored)
{
    $stored = (string)$stored;
    if (preg_match('/^\$(2[aby]|argon2)/', $stored)) {
        return password_verify($plain, $stored);
    }
    return hash_equals($stored, $plain) || hash_equals(strtolower($stored), md5($plain));
}

function flash($type, $text, $anchor = '')
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    header('Location: caidat.php' . ($anchor !== '' ? '#' . $anchor : ''));
    exit();
}

$role_labels = ['candidate' => 'Ứng viên', 'employer' => 'Nhà tuyển dụng', 'admin' => 'Quản trị viên'];

// Các loại thông báo: khóa => [tiêu đề, mô tả, biểu tượng, mặc định]
$noti_defs = [
    'job'       => ['Việc làm mới',       'Gợi ý việc làm phù hợp với hồ sơ của bạn.',         '💼', 1],
    'profile'   => ['Cập nhật hồ sơ',     'Nhắc bạn bổ sung thông tin để hồ sơ nổi bật hơn.',  '🪪', 1],
    'interview' => ['Lịch phỏng vấn',     'Báo khi nhà tuyển dụng mời phỏng vấn hoặc đổi lịch.', '📅', 1],
    'letter'    => ['Thư mời ứng tuyển',  'Nhận thư mời trực tiếp từ nhà tuyển dụng.',         '✉️', 0],
];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* ================= DỮ LIỆU MẶC ĐỊNH ================= */
$fatal  = '';
$errors = [];          // $errors['profile'|'password'|'delete'][field]
$posted = [];
$u      = null;
$p      = null;
$cv_cnt = 0;
$app_cnt = 0;

try {
    $pdo = get_pdo();

    /* ----- 1. Người đang đăng nhập ----- */
    $stmt = null;
    if (isset($_SESSION['user_id']) && ctype_digit((string)$_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT * FROM tai_khoan WHERE user_id = ?');
        $stmt->execute([(int)$_SESSION['user_id']]);
    } elseif (!empty($_SESSION['username'])) {
        $stmt = $pdo->prepare('SELECT * FROM tai_khoan WHERE username = ?');
        $stmt->execute([$_SESSION['username']]);
    }
    $u = $stmt ? $stmt->fetch() : false;

    if (!$u) {
        header('Location: ../sign_in/index.php');
        exit();
    }
    if ($u['role'] === 'employer') {
        header('Location: ../Trang_nha_tuyen_dung/index.php');
        exit();
    }
    if ($u['account_status'] === 'locked') {
        http_response_code(403);
        $fatal = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
        throw new RuntimeException($fatal);
    }
    $uid = (int)$u['user_id'];

    $stmt = $pdo->prepare('SELECT * FROM ho_so_ung_vien WHERE user_id = ?');
    $stmt->execute([$uid]);
    $p = $stmt->fetch() ?: null;
    $candidate_id = $p ? (int)$p['candidate_id'] : 0;

    /* ----- 2. Thông báo đã lưu (cookie theo từng tài khoản) ----- */
    $noti = [];
    $saved = (string)($_COOKIE['vlt_noti_' . $uid] ?? '');
    $i = 0;
    foreach ($noti_defs as $k => $d) {
        $noti[$k] = (strlen($saved) === count($noti_defs)) ? ($saved[$i] === '1') : (bool)$d[3];
        $i++;
    }

    /* ----- 3. Xử lý các form ----- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $csrf_ok = hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));

        /* --- 3a. Cập nhật thông tin cá nhân + email --- */
        if ($action === 'profile') {
            $posted['profile'] = [
                'full_name'  => trim($_POST['full_name'] ?? ''),
                'email'      => trim($_POST['email'] ?? ''),
                'phone'      => trim($_POST['phone'] ?? ''),
                'gender'     => trim($_POST['gender'] ?? ''),
                'birth_date' => trim($_POST['birth_date'] ?? ''),
                'address'    => trim($_POST['address'] ?? ''),
            ];
            $f = $posted['profile'];
            $e = [];

            if (!$csrf_ok) $e['form'] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';

            if ($f['full_name'] === '') {
                $e['full_name'] = 'Vui lòng nhập họ và tên.';
            } elseif (mb_strlen($f['full_name'], 'UTF-8') > 100) {
                $e['full_name'] = 'Họ và tên tối đa 100 ký tự.';
            }

            if ($f['email'] === '') {
                $e['email'] = 'Vui lòng nhập email.';
            } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($f['email'], 'UTF-8') > 100) {
                $e['email'] = 'Email không hợp lệ.';
            } else {
                $chk = $pdo->prepare('SELECT COUNT(*) FROM tai_khoan WHERE email = ? AND user_id <> ?');
                $chk->execute([$f['email'], $uid]);
                if ((int)$chk->fetchColumn() > 0) $e['email'] = 'Email này đã được tài khoản khác sử dụng.';
            }

            if ($f['phone'] !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $f['phone'])) {
                $e['phone'] = 'Số điện thoại không hợp lệ (8-20 ký tự số).';
            }
            if (!in_array($f['gender'], ['', 'Nam', 'Nữ', 'Khác'], true)) {
                $e['gender'] = 'Giới tính không hợp lệ.';
            }
            if ($f['birth_date'] !== '') {
                $d = DateTime::createFromFormat('Y-m-d', $f['birth_date']);
                if (!$d || $d->format('Y-m-d') !== $f['birth_date']) {
                    $e['birth_date'] = 'Ngày sinh không hợp lệ.';
                } elseif ($d > new DateTime('today')) {
                    $e['birth_date'] = 'Ngày sinh không thể ở tương lai.';
                }
            }
            if (mb_strlen($f['address'], 'UTF-8') > 255) {
                $e['address'] = 'Địa chỉ tối đa 255 ký tự.';
            }

            if (!$e) {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE tai_khoan SET email = ?, updated_at = NOW() WHERE user_id = ?')->execute([$f['email'], $uid]);
                $pdo->prepare(
                    'INSERT INTO ho_so_ung_vien (user_id, full_name, phone, gender, birth_date, address)
                     VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        full_name  = VALUES(full_name),
                        phone      = VALUES(phone),
                        gender     = VALUES(gender),
                        birth_date = VALUES(birth_date),
                        address    = VALUES(address)'
                )->execute([
                    $uid,
                    $f['full_name'],
                    $f['phone'] !== '' ? $f['phone'] : null,
                    $f['gender'] !== '' ? $f['gender'] : null,
                    $f['birth_date'] !== '' ? $f['birth_date'] : null,
                    $f['address'] !== '' ? $f['address'] : null,
                ]);
                $pdo->commit();

                $_SESSION['fullname'] = $f['full_name'];
                flash('ok', 'Đã cập nhật thông tin tài khoản.', 'thong-tin');
            }
            $errors['profile'] = $e;
        }

        /* --- 3b. Đổi mật khẩu --- */
        if ($action === 'password') {
            $cur = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $cf  = (string)($_POST['confirm_password'] ?? '');
            $e = [];

            if (!$csrf_ok) $e['form'] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';

            if ($cur === '') {
                $e['current_password'] = 'Vui lòng nhập mật khẩu hiện tại.';
            } elseif (!check_password($cur, $u['password_hash'])) {
                $e['current_password'] = 'Mật khẩu hiện tại không đúng.';
            }

            if (strlen($new) < 8) {
                $e['new_password'] = 'Mật khẩu mới tối thiểu 8 ký tự.';
            } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
                $e['new_password'] = 'Mật khẩu mới cần có cả chữ và số.';
            } elseif ($new === $cur) {
                $e['new_password'] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
            }

            if ($cf !== $new) {
                $e['confirm_password'] = 'Xác nhận mật khẩu không khớp.';
            }

            if (!$e) {
                $pdo->prepare('UPDATE tai_khoan SET password_hash = ?, updated_at = NOW() WHERE user_id = ?')
                    ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
                flash('ok', 'Đổi mật khẩu thành công.', 'bao-mat');
            }
            $errors['password'] = $e;
        }

        /* --- 3c. Lưu cài đặt thông báo --- */
        if ($action === 'notify') {
            if (!$csrf_ok) {
                flash('err', 'Phiên làm việc đã hết hạn, vui lòng thử lại.', 'thong-bao');
            }
            $bits = '';
            foreach ($noti_defs as $k => $d) {
                $bits .= isset($_POST['noti_' . $k]) ? '1' : '0';
            }
            setcookie('vlt_noti_' . $uid, $bits, [
                'expires'  => time() + 365 * 86400,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            flash('ok', 'Đã lưu cài đặt thông báo.', 'thong-bao');
        }

        /* --- 3d. Xóa tài khoản vĩnh viễn --- */
        if ($action === 'delete') {
            $pw   = (string)($_POST['delete_password'] ?? '');
            $word = trim((string)($_POST['delete_word'] ?? ''));
            $e = [];

            if (!$csrf_ok) $e['form'] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
            if ($u['role'] === 'admin') $e['form'] = 'Tài khoản quản trị không thể tự xóa tại đây.';
            if (!check_password($pw, $u['password_hash'])) $e['delete_password'] = 'Mật khẩu không đúng.';
            if (mb_strtoupper($word, 'UTF-8') !== 'XOA') $e['delete_word'] = 'Hãy gõ chính xác chữ XOA để xác nhận.';

            if (!$e) {
                // gom file cần xóa trước khi xóa dòng dữ liệu
                $files = [];
                if ($p && !empty($p['avatar_path'])) $files[] = $p['avatar_path'];
                if ($candidate_id) {
                    $s = $pdo->prepare('SELECT file_path FROM cv WHERE candidate_id = ?');
                    $s->execute([$candidate_id]);
                    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $fp) {
                        if ($fp) $files[] = $fp;
                    }
                }

                $pdo->beginTransaction();
                if ($candidate_id) {
                    $sub = 'SELECT c.cv_id FROM cv c WHERE c.candidate_id = ?';
                    $pdo->prepare(
                        "DELETE h FROM lich_su_trang_thai_ung_tuyen h
                         WHERE h.changed_by_user_id = ?
                            OR h.application_id IN (SELECT u2.application_id FROM ung_tuyen u2 WHERE u2.cv_id IN ($sub))"
                    )->execute([$uid, $candidate_id]);
                    $pdo->prepare("DELETE FROM ung_tuyen WHERE cv_id IN ($sub)")->execute([$candidate_id]);
                    $pdo->prepare("DELETE FROM cv_chi_tiet WHERE cv_id IN ($sub)")->execute([$candidate_id]);
                    $pdo->prepare('DELETE FROM cv WHERE candidate_id = ?')->execute([$candidate_id]);
                } else {
                    $pdo->prepare('DELETE FROM lich_su_trang_thai_ung_tuyen WHERE changed_by_user_id = ?')->execute([$uid]);
                }
                $pdo->prepare('DELETE FROM luot_xem_cong_viec WHERE viewer_user_id = ?')->execute([$uid]);
                $pdo->prepare('DELETE FROM ho_so_ung_vien WHERE user_id = ?')->execute([$uid]);
                $pdo->prepare('DELETE FROM tai_khoan WHERE user_id = ?')->execute([$uid]);
                $pdo->commit();

                foreach ($files as $fp) {
                    $rel = existing_file($fp);
                    if ($rel !== '') @unlink(__DIR__ . '/' . $rel);
                }

                setcookie('vlt_noti_' . $uid, '', time() - 3600, '/');
                $_SESSION = [];
                session_destroy();
                header('Location: ../Trang_chu/Trang_chu.php');
                exit();
            }
            $errors['delete'] = $e;
        }
    }

    /* ----- 4. Số liệu tóm tắt tài khoản ----- */
    if ($candidate_id) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM cv WHERE candidate_id = ?');
        $s->execute([$candidate_id]);
        $cv_cnt = (int)$s->fetchColumn();

        $s = $pdo->prepare('SELECT COUNT(*) FROM ung_tuyen u JOIN cv c ON c.cv_id = u.cv_id WHERE c.candidate_id = ?');
        $s->execute([$candidate_id]);
        $app_cnt = (int)$s->fetchColumn();
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO) {
        try { if ($pdo->inTransaction()) $pdo->rollBack(); } catch (Throwable $e2) {}
    }
    if ($fatal === '') {
        $fatal = DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Không tải được trang cài đặt, vui lòng thử lại sau.';
    }
}

/* ================= DỮ LIỆU HIỂN THỊ ================= */
$username     = $u['username'] ?? '';
$display_name = ($p['full_name'] ?? '') !== '' ? $p['full_name'] : ($username !== '' ? $username : 'Người dùng');
$initial      = mb_strtoupper(mb_substr($display_name, 0, 1, 'UTF-8'), 'UTF-8');
$avatar_url   = existing_file($p['avatar_path'] ?? '');
$role_text    = $role_labels[$u['role'] ?? 'candidate'] ?? 'Ứng viên';
$joined       = fmt_date($u['created_at'] ?? '');

$form = $posted['profile'] ?? [
    'full_name'  => $p['full_name'] ?? '',
    'email'      => $u['email'] ?? '',
    'phone'      => $p['phone'] ?? '',
    'gender'     => $p['gender'] ?? '',
    'birth_date' => $p['birth_date'] ?? '',
    'address'    => $p['address'] ?? '',
];
$ep = $errors['profile']  ?? [];
$ew = $errors['password'] ?? [];
$ed = $errors['delete']   ?? [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cài đặt tài khoản - <?= h($display_name) ?> | Việc Làm Tốt</title>
    <link rel="stylesheet" href="../Trang_chu/Trang_chu.css">
    <link rel="stylesheet" href="hosocanhan.css">
    <link rel="stylesheet" href="caidat.css">
    <style>
        /* Nút thông báo + tin nhắn trên thanh header */
        .user-menu .icon-btn {
            display: inline-flex !important; align-items: center; justify-content: center;
            width: 44px !important; height: 44px !important; padding: 0 !important;
            border-radius: 50% !important; background: #f1f5f9 !important; color: #1B435B !important;
            border: 1px solid #e2e8f0 !important; box-shadow: none !important;
            text-decoration: none; transition: .25s;
        }
        .user-menu .icon-btn:hover {
            background: #1B435B !important; color: #fff !important; border-color: #1B435B !important;
            transform: translateY(-2px); box-shadow: 0 8px 18px rgba(27, 67, 91, .28) !important;
        }
        .user-menu .icon-btn svg { display: block; }
    </style>
</head>
<body>

<!-- ================= HEADER ================= -->
<header class="header">
    <div class="left">
        <a href="../Trang_chu/Trang_chu.php" class="brand">
            <img src="../Trang_chu/images/logo.png" alt="Việc Làm Tốt">
        </a>

        <div class="navbar">
            <div class="nav-item">
                Công cụ <span>▼</span>
                <div class="dropdown">
                    <div>Viết CV</div>
                    <div>Tính lương</div>
                    <div>So sánh lương</div>
                </div>
            </div>
            <div class="nav-item">
                Việc làm <span>▼</span>
                <div class="dropdown">
                    <div>Việc làm IT</div>
                    <div>Việc làm Marketing</div>
                    <div>Việc làm Part-time</div>
                </div>
            </div>
            <div class="nav-item">
                Cẩm nang nghề nghiệp <span>▼</span>
                <div class="dropdown">
                    <div>Phỏng vấn</div>
                    <div>CV & Portfolio</div>
                    <div>Kỹ năng mềm</div>
                </div>
            </div>
        </div>
    </div>

    <div class="auth-buttons">
        <div class="user-menu">
            <a href="#" class="icon-btn" title="Thông báo" aria-label="Thông báo"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></a>
            <a href="#" class="icon-btn" title="Tin nhắn" aria-label="Tin nhắn"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.7-.8L3 21l1.9-5.1A8.4 8.4 0 1 1 21 11.5z"/></svg></a>

            <div class="profile-box">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <?php if ($avatar_url !== ''): ?>
                        <img src="<?= h($avatar_url) ?>" class="avatar" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;" alt="">
                    <?php else: ?>
                        <img src="../Trang_chu/images/avartar.png" class="avatar" style="width: 36px; height: 36px; border-radius: 50%;" alt="">
                    <?php endif; ?>
                    <span style="color: #1B435B; font-weight: 600; font-size: 14px;"><?= h($display_name) ?></span>
                </div>
                <span class="arrow">▼</span>
                <div class="dropdown-menu">
                    <a href="hosocanhan.php">Hồ sơ cá nhân</a>
                    <a href="cv.php">CV của tôi</a>
                    <a href="vieclamdaungtuyen.php">Việc đã ứng tuyển</a>
                    <a href="../sign_in/log_out.php" class="logout-btn">Đăng xuất</a>
                </div>
            </div>
        </div>
        <a href="../Trang_nha_tuyen_dung/index.php" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
    </div>
</header>

<!-- ================= DẢI ĐẦU TRANG ================= -->
<section class="hs-hero">
    <div class="hs-hero-inner">
        <div class="hs-crumb">
            <a href="../Trang_chu/Trang_chu.php">Trang chủ</a> <span>›</span>
            <a href="hosocanhan.php">Hồ sơ cá nhân</a> <span>›</span>
            <b>Cài đặt</b>
        </div>
    </div>
    <svg class="hs-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,50 C240,100 480,10 720,40 C960,70 1200,100 1440,45 L1440,90 L0,90 Z" fill="#f3f6f8"/></svg>
</section>

<div class="hs-wrap">

<?php if ($fatal !== ''): ?>

    <div class="hs-box hs-error">
        <h2><i>⚠️</i> Không tải được trang cài đặt</h2>
        <p><?= h($fatal) ?></p>
        <a href="../Trang_chu/Trang_chu.php" class="hs-btn hs-btn-line">← Về trang chủ</a>
    </div>

<?php else: ?>

    <?php if ($flash): ?>
        <div class="hs-flash <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>" id="hsFlash">
            <?= $flash['type'] === 'ok' ? '✅' : '⚠️' ?> <?= h($flash['text']) ?>
        </div>
    <?php endif; ?>

    <!-- Thẻ tiêu đề -->
    <div class="hs-top cd-top">
        <div class="hs-avatar">
            <div class="hs-avatar-in">
                <?php if ($avatar_url !== ''): ?>
                    <img src="<?= h($avatar_url) ?>" alt="Ảnh đại diện">
                <?php else: ?>
                    <span><?= h($initial) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="hs-id">
            <h1>Cài đặt tài khoản</h1>
            <div class="hs-sub">@<?= h($username) ?> · <?= h($u['email'] ?? '') ?></div>
            <div class="hs-tags">
                <span class="tag-role">👤 <?= h($role_text) ?></span>
                <span class="tag-ok">● Tài khoản <?= ($u['account_status'] ?? '') === 'pending' ? 'chờ duyệt' : 'hoạt động' ?></span>
                <?php if ($joined !== ''): ?><span>📅 Tham gia <?= h($joined) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="hs-actions">
            <a href="hosocanhan.php" class="hs-btn hs-btn-main">📷 Đổi ảnh đại diện</a>
            <a href="hosocanhan.php" class="hs-btn hs-btn-line">← Hồ sơ cá nhân</a>
        </div>
    </div>

    <div class="hs-grid cd-grid">

        <!-- ===== Cột nội dung ===== -->
        <div class="hs-main">

            <!-- Thông tin tài khoản -->
            <section class="hs-box" id="thong-tin">
                <h2><i>🪪</i> Thông tin tài khoản</h2>

                <?php if (!empty($ep['form'])): ?><div class="hs-flash err"><?= h($ep['form']) ?></div><?php endif; ?>

                <form method="POST" action="caidat.php#thong-tin" novalidate>
                    <input type="hidden" name="action" value="profile">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

                    <div class="cd-row">
                        <div class="cd-field <?= isset($ep['full_name']) ? 'bad' : '' ?>">
                            <label for="f_name">Họ và tên <span class="req">*</span></label>
                            <input type="text" id="f_name" name="full_name" value="<?= h($form['full_name']) ?>" maxlength="100" placeholder="Nhập họ và tên">
                            <?php if (isset($ep['full_name'])): ?><div class="hs-err"><?= h($ep['full_name']) ?></div><?php endif; ?>
                        </div>
                        <div class="cd-field <?= isset($ep['email']) ? 'bad' : '' ?>">
                            <label for="f_email">Email <span class="req">*</span></label>
                            <input type="email" id="f_email" name="email" value="<?= h($form['email']) ?>" maxlength="100" placeholder="ten@email.com">
                            <?php if (isset($ep['email'])): ?><div class="hs-err"><?= h($ep['email']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="cd-row">
                        <div class="cd-field <?= isset($ep['phone']) ? 'bad' : '' ?>">
                            <label for="f_phone">Số điện thoại</label>
                            <input type="text" id="f_phone" name="phone" value="<?= h($form['phone']) ?>" maxlength="20" placeholder="0901234567">
                            <?php if (isset($ep['phone'])): ?><div class="hs-err"><?= h($ep['phone']) ?></div><?php endif; ?>
                        </div>
                        <div class="cd-field <?= isset($ep['gender']) ? 'bad' : '' ?>">
                            <label for="f_gender">Giới tính</label>
                            <select id="f_gender" name="gender">
                                <option value="">-- Chọn --</option>
                                <?php foreach (['Nam', 'Nữ', 'Khác'] as $g): ?>
                                    <option value="<?= h($g) ?>" <?= $form['gender'] === $g ? 'selected' : '' ?>><?= h($g) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($ep['gender'])): ?><div class="hs-err"><?= h($ep['gender']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="cd-row">
                        <div class="cd-field <?= isset($ep['birth_date']) ? 'bad' : '' ?>">
                            <label for="f_birth">Ngày sinh</label>
                            <input type="date" id="f_birth" name="birth_date" value="<?= h($form['birth_date']) ?>" max="<?= date('Y-m-d') ?>">
                            <?php if (isset($ep['birth_date'])): ?><div class="hs-err"><?= h($ep['birth_date']) ?></div><?php endif; ?>
                        </div>
                        <div class="cd-field">
                            <label>Tên đăng nhập</label>
                            <input type="text" value="<?= h($username) ?>" disabled>
                            <small>Tên đăng nhập không thể thay đổi.</small>
                        </div>
                    </div>

                    <div class="cd-field <?= isset($ep['address']) ? 'bad' : '' ?>">
                        <label for="f_addr">Địa chỉ</label>
                        <input type="text" id="f_addr" name="address" value="<?= h($form['address']) ?>" maxlength="255" placeholder="Số nhà, đường, phường/xã, tỉnh/thành">
                        <?php if (isset($ep['address'])): ?><div class="hs-err"><?= h($ep['address']) ?></div><?php endif; ?>
                    </div>

                    <div class="cd-foot">
                        <button type="submit" class="hs-btn hs-btn-main">💾 Lưu thay đổi</button>
                    </div>
                </form>
            </section>

            <!-- Bảo mật / đổi mật khẩu -->
            <section class="hs-box" id="bao-mat">
                <h2><i>🔒</i> Bảo mật &amp; mật khẩu</h2>

                <?php if (!empty($ew['form'])): ?><div class="hs-flash err"><?= h($ew['form']) ?></div><?php endif; ?>

                <form method="POST" action="caidat.php#bao-mat" novalidate autocomplete="off">
                    <input type="hidden" name="action" value="password">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

                    <div class="cd-field <?= isset($ew['current_password']) ? 'bad' : '' ?>">
                        <label for="p_cur">Mật khẩu hiện tại</label>
                        <div class="cd-pw">
                            <input type="password" id="p_cur" name="current_password" placeholder="Nhập mật khẩu hiện tại" autocomplete="current-password">
                            <button type="button" class="cd-eye" data-for="p_cur" aria-label="Hiện / ẩn mật khẩu">👁</button>
                        </div>
                        <?php if (isset($ew['current_password'])): ?><div class="hs-err"><?= h($ew['current_password']) ?></div><?php endif; ?>
                    </div>

                    <div class="cd-row">
                        <div class="cd-field <?= isset($ew['new_password']) ? 'bad' : '' ?>">
                            <label for="p_new">Mật khẩu mới</label>
                            <div class="cd-pw">
                                <input type="password" id="p_new" name="new_password" placeholder="Tối thiểu 8 ký tự, có chữ và số" autocomplete="new-password">
                                <button type="button" class="cd-eye" data-for="p_new" aria-label="Hiện / ẩn mật khẩu">👁</button>
                            </div>
                            <div class="cd-meter" id="pwMeter"><i></i></div>
                            <small id="pwHint">Dùng mật khẩu dài, khó đoán.</small>
                            <?php if (isset($ew['new_password'])): ?><div class="hs-err"><?= h($ew['new_password']) ?></div><?php endif; ?>
                        </div>
                        <div class="cd-field <?= isset($ew['confirm_password']) ? 'bad' : '' ?>">
                            <label for="p_cf">Nhập lại mật khẩu mới</label>
                            <div class="cd-pw">
                                <input type="password" id="p_cf" name="confirm_password" placeholder="Nhập lại mật khẩu mới" autocomplete="new-password">
                                <button type="button" class="cd-eye" data-for="p_cf" aria-label="Hiện / ẩn mật khẩu">👁</button>
                            </div>
                            <?php if (isset($ew['confirm_password'])): ?><div class="hs-err"><?= h($ew['confirm_password']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="cd-foot">
                        <button type="submit" class="hs-btn hs-btn-main">🔑 Đổi mật khẩu</button>
                    </div>
                </form>
            </section>

            <!-- Thông báo -->
            <section class="hs-box" id="thong-bao">
                <h2><i>🔔</i> Cài đặt thông báo</h2>

                <form method="POST" action="caidat.php#thong-bao">
                    <input type="hidden" name="action" value="notify">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

                    <div class="cd-noti">
                        <?php foreach ($noti_defs as $k => $d): ?>
                            <label class="cd-noti-item">
                                <span class="cd-noti-ico"><?= $d[2] ?></span>
                                <span class="cd-noti-txt">
                                    <b><?= h($d[0]) ?></b>
                                    <small><?= h($d[1]) ?></small>
                                </span>
                                <span class="cd-switch">
                                    <input type="checkbox" name="noti_<?= h($k) ?>" <?= $noti[$k] ? 'checked' : '' ?>>
                                    <span class="cd-slider"></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="cd-foot">
                        <button type="submit" class="hs-btn hs-btn-main">💾 Lưu cài đặt thông báo</button>
                    </div>
                </form>
            </section>

            <!-- Xóa tài khoản -->
            <section class="hs-box cd-danger" id="xoa-tai-khoan">
                <h2><i>⚠️</i> Xóa tài khoản</h2>

                <div class="cd-warn">
                    <b>Hành động này không thể hoàn tác.</b>
                    Toàn bộ hồ sơ, <?= (int)$cv_cnt ?> CV, <?= (int)$app_cnt ?> đơn ứng tuyển và ảnh đại diện của bạn sẽ bị xóa vĩnh viễn.
                </div>

                <?php if (($u['role'] ?? '') === 'admin'): ?>
                    <p class="hs-empty">Tài khoản quản trị không thể tự xóa tại đây.</p>
                <?php else: ?>
                    <button type="button" class="hs-btn cd-btn-danger" id="openDelete">🗑 Tôi muốn xóa tài khoản</button>

                    <form method="POST" action="caidat.php#xoa-tai-khoan" id="deleteForm" class="cd-delete-form" <?= $ed ? '' : 'hidden' ?> novalidate autocomplete="off"
                          onsubmit="return confirm('Xóa vĩnh viễn tài khoản? Bạn không thể khôi phục lại.');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

                        <?php if (!empty($ed['form'])): ?><div class="hs-flash err"><?= h($ed['form']) ?></div><?php endif; ?>

                        <div class="cd-row">
                            <div class="cd-field <?= isset($ed['delete_password']) ? 'bad' : '' ?>">
                                <label for="d_pw">Nhập mật khẩu để xác nhận</label>
                                <div class="cd-pw">
                                    <input type="password" id="d_pw" name="delete_password" placeholder="Mật khẩu của bạn" autocomplete="current-password">
                                    <button type="button" class="cd-eye" data-for="d_pw" aria-label="Hiện / ẩn mật khẩu">👁</button>
                                </div>
                                <?php if (isset($ed['delete_password'])): ?><div class="hs-err"><?= h($ed['delete_password']) ?></div><?php endif; ?>
                            </div>
                            <div class="cd-field <?= isset($ed['delete_word']) ? 'bad' : '' ?>">
                                <label for="d_word">Gõ chữ <b>XOA</b> để xác nhận</label>
                                <input type="text" id="d_word" name="delete_word" placeholder="XOA" autocomplete="off">
                                <?php if (isset($ed['delete_word'])): ?><div class="hs-err"><?= h($ed['delete_word']) ?></div><?php endif; ?>
                            </div>
                        </div>

                        <div class="cd-foot">
                            <button type="button" class="hs-btn hs-btn-line" id="cancelDelete">Hủy</button>
                            <button type="submit" class="hs-btn cd-btn-danger solid">🗑 Xóa vĩnh viễn</button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        </div>

        <!-- ===== Cột bên phải ===== -->
        <aside class="hs-side">

            <div class="hs-box cd-summary">
                <h2><i>📊</i> Tóm tắt tài khoản</h2>
                <div class="cd-sum-row"><span>Vai trò</span><b><?= h($role_text) ?></b></div>
                <div class="cd-sum-row"><span>Tham gia</span><b><?= $joined !== '' ? h($joined) : '—' ?></b></div>
                <div class="cd-sum-row"><span>Số CV</span><b><?= (int)$cv_cnt ?></b></div>
                <div class="cd-sum-row"><span>Đơn ứng tuyển</span><b><?= (int)$app_cnt ?></b></div>
            </div>

            <div class="hs-box cd-jump">
                <h2><i>🧭</i> Đi nhanh tới</h2>
                <a href="#thong-tin"><span>🪪</span> Thông tin tài khoản</a>
                <a href="#bao-mat"><span>🔒</span> Bảo mật &amp; mật khẩu</a>
                <a href="#thong-bao"><span>🔔</span> Thông báo</a>
                <a href="#xoa-tai-khoan" class="warn"><span>⚠️</span> Xóa tài khoản</a>
            </div>

            <div class="hs-box cv-tips">
                <h2><i>🛡️</i> Mẹo bảo mật</h2>
                <ul>
                    <li><span>✓</span> Dùng mật khẩu riêng, không trùng với tài khoản khác.</li>
                    <li><span>✓</span> Kết hợp chữ hoa, chữ thường, số và ký hiệu.</li>
                    <li><span>✓</span> Không chia sẻ mật khẩu cho bất kỳ ai.</li>
                    <li><span>✓</span> Đăng xuất khi dùng máy tính dùng chung.</li>
                </ul>
            </div>

            <div class="hs-box hs-nav">
                <h2><i>🧭</i> Tài khoản của tôi</h2>
                <a href="hosocanhan.php"><span>👤</span> Hồ sơ cá nhân</a>
                <a href="cv.php"><span>📄</span> CV của tôi</a>
                <a href="vieclamdaungtuyen.php"><span>📋</span> Việc đã ứng tuyển</a>
                <a href="caidat.php" class="active"><span>⚙️</span> Cài đặt</a>
                <a href="../sign_in/log_out.php" class="out"><span>🚪</span> Đăng xuất</a>
            </div>
        </aside>
    </div>

<?php endif; ?>

</div>

<!-- ================= FOOTER ================= -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-about">
            <img src="../Trang_chu/images/logo.png" alt="Việc Làm Tốt">
            <p>Nền tảng tìm kiếm việc làm hàng đầu</p>
        </div>

        <div class="footer-links">
            <h4>Về chúng tôi</h4>
            <ul>
                <li><a href="#">Giới thiệu</a></li>
                <li><a href="#">Điều khoản</a></li>
                <li><a href="#">Bảo mật</a></li>
            </ul>
        </div>

        <div class="footer-links">
            <h4>Liên hệ</h4>
            <ul>
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/phone.png" alt=""></span> 0353550454</li>
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/mail.png" alt=""></span> muongnguyen56@gmail.com</li>
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/map.png" alt=""></span> 170 An Dương Vương, TP. Quy Nhơn, Bình Định</li>
            </ul>
        </div>

        <div class="footer-media">
            <img src="../Trang_chu/images/mxh.png" alt="Mạng xã hội">
        </div>
    </div>

    <div class="copyright">
        © 2026 ViecLamTot. Build your career with us 🚀
    </div>
</footer>

<script>
/* ---------- Hiện / ẩn mật khẩu ---------- */
document.querySelectorAll(".cd-eye").forEach(function (b) {
    b.addEventListener("click", function () {
        var inp = document.getElementById(this.dataset.for);
        if (!inp) return;
        var show = inp.type === "password";
        inp.type = show ? "text" : "password";
        this.classList.toggle("on", show);
    });
});

/* ---------- Đo độ mạnh mật khẩu mới ---------- */
var pwNew = document.getElementById("p_new");
if (pwNew) {
    var meter = document.getElementById("pwMeter");
    var hint  = document.getElementById("pwHint");
    var labels = ["Dùng mật khẩu dài, khó đoán.", "Yếu", "Trung bình", "Khá", "Mạnh"];
    pwNew.addEventListener("input", function () {
        var v = this.value, score = 0;
        if (v.length >= 8) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
        if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
        if (v === "") score = 0;
        meter.dataset.s = score;
        hint.textContent = v === "" ? labels[0] : "Độ mạnh: " + labels[score || 1];
    });
}

/* ---------- Mở / đóng form xóa tài khoản ---------- */
var openDel = document.getElementById("openDelete");
var delForm = document.getElementById("deleteForm");
if (openDel && delForm) {
    openDel.addEventListener("click", function () {
        delForm.hidden = false;
        openDel.style.display = "none";
        document.getElementById("d_pw").focus();
    });
    document.getElementById("cancelDelete").addEventListener("click", function () {
        delForm.hidden = true;
        openDel.style.display = "";
    });
    if (!delForm.hidden) openDel.style.display = "none";
}

// Tự ẩn thông báo
var flash = document.getElementById("hsFlash");
if (flash) setTimeout(function () { flash.classList.add("hide"); }, 4000);

/* ---------- Menu đầu trang ---------- */
document.querySelectorAll(".nav-item").forEach(function (item) {
    item.addEventListener("click", function (e) {
        document.querySelectorAll(".nav-item").forEach(function (i) { i.classList.remove("active"); });
        this.classList.toggle("active");
        e.stopPropagation();
    });
});
document.addEventListener("click", function () {
    document.querySelectorAll(".nav-item").forEach(function (i) { i.classList.remove("active"); });
});

var profileBox = document.querySelector(".profile-box");
if (profileBox) {
    profileBox.addEventListener("click", function (e) {
        e.stopPropagation();
        this.querySelector(".dropdown-menu").classList.toggle("show");
    });
    document.addEventListener("click", function () {
        profileBox.querySelector(".dropdown-menu").classList.remove("show");
    });
}
</script>

</body>
</html>