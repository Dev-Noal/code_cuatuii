<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_moi.php';

// true: hiện nội dung lỗi để dễ sửa khi làm bài. Đổi thành false khi nộp.
if (!defined('DEBUG')) {
    define('DEBUG', true);
}

const CV_MAX_SIZE = 5 * 1024 * 1024;           // 5MB
const CV_DIR      = 'uploads/cv/';              // tính từ thư mục Trang_nguoi_dung
const CV_ALLOWED  = ['pdf', 'doc', 'docx'];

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

// Đường dẫn tương đối nếu file tồn tại, ngược lại ''
function existing_file($path)
{
    $rel = ltrim(str_replace('\\', '/', trim((string)$path)), '/');
    if ($rel === '' || strpos($rel, '..') !== false) return '';
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

function fmt_size($bytes)
{
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024) . ' KB';
    return $bytes . ' B';
}

function flash($type, $text)
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    header('Location: cv.php');
    exit();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* ================= DỮ LIỆU MẶC ĐỊNH ================= */
$fatal   = '';
$u       = null;
$p       = null;
$cvs     = [];
$recent  = [];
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

    /* ----- 2. Hồ sơ ứng viên ----- */
    $stmt = $pdo->prepare('SELECT * FROM ho_so_ung_vien WHERE user_id = ?');
    $stmt->execute([$uid]);
    $p = $stmt->fetch() ?: null;

    /* ----- 3. Xử lý thao tác (upload / đặt mặc định / xóa) ----- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            flash('err', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
        }

        /* --- Tải CV lên --- */
        if ($action === 'upload') {
            $f = $_FILES['cv_file'] ?? null;

            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                flash('err', 'Bạn chưa chọn file CV.');
            }
            if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > CV_MAX_SIZE) {
                flash('err', 'File quá lớn, tối đa 5MB.');
            }
            if ($f['error'] !== UPLOAD_ERR_OK) {
                flash('err', 'Tải file lên thất bại, vui lòng thử lại.');
            }

            $orig = basename((string)$f['name']);
            $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, CV_ALLOWED, true)) {
                flash('err', 'Định dạng không hợp lệ. Chỉ hỗ trợ PDF, DOC, DOCX.');
            }

            // Chưa có hồ sơ ứng viên thì tự tạo (full_name bắt buộc nên tạm dùng tên đăng nhập)
            if (!$p) {
                $ins = $pdo->prepare('INSERT INTO ho_so_ung_vien (user_id, full_name) VALUES (?, ?)');
                $ins->execute([$uid, $u['username']]);
                $stmt = $pdo->prepare('SELECT * FROM ho_so_ung_vien WHERE user_id = ?');
                $stmt->execute([$uid]);
                $p = $stmt->fetch();
            }
            $candidate_id = (int)$p['candidate_id'];

            $dir = __DIR__ . '/' . CV_DIR;
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $saved = 'cv_' . $candidate_id . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (!@move_uploaded_file($f['tmp_name'], $dir . $saved)) {
                flash('err', 'Không lưu được file (kiểm tra quyền ghi thư mục uploads).');
            }

            // Tiêu đề CV = tên file gốc (bỏ đuôi), tối đa 150 ký tự
            $title = trim(pathinfo($orig, PATHINFO_FILENAME));
            $title = preg_replace('/[\x00-\x1F\x7F]/u', '', $title);
            if ($title === '') $title = 'CV của tôi';
            $title = mb_substr($title, 0, 150, 'UTF-8');

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM cv WHERE candidate_id = ?');
            $stmt->execute([$candidate_id]);
            $is_default = ((int)$stmt->fetchColumn() === 0) ? 1 : 0;   // CV đầu tiên tự làm mặc định

            $ins = $pdo->prepare('INSERT INTO cv (candidate_id, cv_title, file_path, is_default) VALUES (?, ?, ?, ?)');
            $ins->execute([$candidate_id, $title, CV_DIR . $saved, $is_default]);

            flash('ok', 'Tải lên CV thành công!');
        }

        /* --- Đặt / xóa: chỉ thao tác trên CV của chính mình --- */
        $cv_id = (int)($_POST['cv_id'] ?? 0);
        $mine  = null;
        if ($p && $cv_id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM cv WHERE cv_id = ? AND candidate_id = ?');
            $stmt->execute([$cv_id, (int)$p['candidate_id']]);
            $mine = $stmt->fetch() ?: null;
        }
        if (!$mine) {
            flash('err', 'Không tìm thấy CV.');
        }

        if ($action === 'rename') {
            $new = trim((string)($_POST['cv_title'] ?? ''));
            $new = preg_replace('/[\x00-\x1F\x7F]/u', '', $new);
            if ($new === '') {
                flash('err', 'Tên CV không được để trống.');
            }
            if (mb_strlen($new, 'UTF-8') > 150) {
                flash('err', 'Tên CV tối đa 150 ký tự.');
            }
            $pdo->prepare('UPDATE cv SET cv_title = ?, updated_at = NOW() WHERE cv_id = ?')->execute([$new, $cv_id]);
            flash('ok', 'Đã đổi tên CV.');
        }

        if ($action === 'set_default') {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE cv SET is_default = 0 WHERE candidate_id = ?')->execute([(int)$p['candidate_id']]);
            $pdo->prepare('UPDATE cv SET is_default = 1 WHERE cv_id = ?')->execute([$cv_id]);
            $pdo->commit();
            flash('ok', 'Đã đặt làm CV mặc định.');
        }

        if ($action === 'delete') {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM ung_tuyen WHERE cv_id = ?');
            $stmt->execute([$cv_id]);
            if ((int)$stmt->fetchColumn() > 0) {
                flash('err', 'CV này đã được dùng để ứng tuyển nên không thể xóa.');
            }

            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM cv_chi_tiet WHERE cv_id = ?')->execute([$cv_id]);
            $pdo->prepare('DELETE FROM cv WHERE cv_id = ?')->execute([$cv_id]);

            // Xóa CV mặc định thì chuyển mặc định cho CV mới nhất còn lại
            if (!empty($mine['is_default'])) {
                $pdo->prepare(
                    'UPDATE cv SET is_default = 1
                     WHERE candidate_id = ? ORDER BY created_at DESC, cv_id DESC LIMIT 1'
                )->execute([(int)$p['candidate_id']]);
            }
            $pdo->commit();

            $rel = existing_file($mine['file_path'] ?? '');
            if ($rel !== '') {
                @unlink(__DIR__ . '/' . $rel);
            }
            flash('ok', 'Đã xóa CV.');
        }

        flash('err', 'Thao tác không hợp lệ.');
    }

    /* ----- 4. Danh sách CV ----- */
    if ($p) {
        $stmt = $pdo->prepare(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM ung_tuyen u WHERE u.cv_id = c.cv_id) AS used,
                    (SELECT COUNT(*) FROM cv_chi_tiet d WHERE d.cv_id = c.cv_id AND d.item_id IS NOT NULL) AS n_skill,
                    (SELECT COUNT(*) FROM cv_chi_tiet d WHERE d.cv_id = c.cv_id AND d.detail_type = \'experience\') AS n_exp,
                    (SELECT COUNT(*) FROM cv_chi_tiet d WHERE d.cv_id = c.cv_id AND d.detail_type = \'education\') AS n_edu
             FROM cv c
             WHERE c.candidate_id = ?
             ORDER BY c.is_default DESC, c.created_at DESC, c.cv_id DESC'
        );
        $stmt->execute([(int)$p['candidate_id']]);
        $cvs = $stmt->fetchAll();
        foreach ($cvs as $c) {
            $app_cnt += (int)$c['used'];
        }

        // Đơn ứng tuyển gần đây (dùng bất kỳ CV nào của ứng viên)
        $stmt = $pdo->prepare(
            'SELECT u.application_id, u.applied_at, u.application_status,
                    j.job_id, j.title, n.company_name, c.cv_title
             FROM ung_tuyen u
             JOIN cv c ON c.cv_id = u.cv_id
             JOIN cong_viec j ON j.job_id = u.job_id
             JOIN nha_tuyen_dung n ON n.employer_id = j.employer_id
             WHERE c.candidate_id = ?
             ORDER BY u.applied_at DESC
             LIMIT 4'
        );
        $stmt->execute([(int)$p['candidate_id']]);
        $recent = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    if ($pdo ?? null) {
        try { if ($pdo->inTransaction()) $pdo->rollBack(); } catch (Throwable $e2) {}
    }
    if ($fatal === '') {
        $fatal = DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Không tải được trang CV, vui lòng thử lại sau.';
    }
}

/* ================= DỮ LIỆU HIỂN THỊ ================= */
$username     = $u['username'] ?? '';
$display_name = ($p['full_name'] ?? '') !== '' ? $p['full_name'] : ($username !== '' ? $username : 'Người dùng');
$avatar_url   = existing_file($p['avatar_path'] ?? '');

$default_cv = null;
$total_size = 0;
$last_upd   = '';
foreach ($cvs as $c) {
    if (!empty($c['is_default'])) { $default_cv = $c; }
    $r = existing_file($c['file_path'] ?? '');
    if ($r !== '') { $total_size += (int)filesize(__DIR__ . '/' . $r); }
    $t = $c['updated_at'] ?? $c['created_at'] ?? '';
    if ($t > $last_upd) { $last_upd = $t; }
}
$default_rel = $default_cv ? existing_file($default_cv['file_path'] ?? '') : '';
$default_ext = $default_cv ? strtolower(pathinfo((string)$default_cv['file_path'], PATHINFO_EXTENSION)) : '';

$status_labels = [
    'pending' => 'Chờ xử lý', 'viewed' => 'Đã xem hồ sơ', 'interview' => 'Mời phỏng vấn',
    'accepted' => 'Được chấp nhận', 'rejected' => 'Bị từ chối', 'withdrawn' => 'Đã rút đơn',
];

// Mức độ hoàn thiện hồ sơ (giống trang Hồ sơ cá nhân)
$checks = [
    'Họ và tên'     => !empty($p['full_name']),
    'Số điện thoại' => !empty($p['phone']),
    'Giới tính'     => !empty($p['gender']),
    'Ngày sinh'     => !empty($p['birth_date']),
    'Địa chỉ'       => !empty($p['address']),
    'Ảnh đại diện'  => $avatar_url !== '',
    'CV'            => count($cvs) > 0,
];
$percent = (int)round(count(array_filter($checks)) / count($checks) * 100);
$missing = array_keys(array_filter($checks, function ($v) { return !$v; }));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CV của tôi - <?= h($display_name) ?> | Việc Làm Tốt</title>
    <link rel="stylesheet" href="../Trang_chu/Trang_chu.css">
    <link rel="stylesheet" href="hosocanhan.css">
    <link rel="stylesheet" href="cv.css">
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
            <b>CV của tôi</b>
        </div>
    </div>
    <svg class="hs-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,50 C240,100 480,10 720,40 C960,70 1200,100 1440,45 L1440,90 L0,90 Z" fill="#f3f6f8"/></svg>
</section>

<div class="hs-wrap">

<?php if ($fatal !== ''): ?>

    <div class="hs-box hs-error">
        <h2><i>⚠️</i> Không tải được trang CV</h2>
        <p><?= h($fatal) ?></p>
        <a href="../Trang_chu/Trang_chu.php" class="hs-btn hs-btn-line">← Về trang chủ</a>
    </div>

<?php else: ?>

    <?php if ($flash): ?>
        <div class="hs-flash <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>" id="hsFlash">
            <?= $flash['type'] === 'ok' ? '✅' : '⚠️' ?> <?= h($flash['text']) ?>
        </div>
    <?php endif; ?>

    <!-- Thẻ tiêu đề (nơi DUY NHẤT để tải CV lên) -->
    <div class="hs-top cv-top" id="topCard">
        <div class="cv-top-ico">📄</div>
        <div class="hs-id">
            <h1>CV của tôi</h1>
            <div class="hs-sub">Tải lên và quản lý CV để ứng tuyển nhanh chỉ với một cú nhấp. Bạn cũng có thể kéo thả file vào trang này.</div>
            <div class="hs-tags">
                <span class="tag-role">👤 <?= h($display_name) ?></span>
                <span class="tag-ok">● <?= count($cvs) ?> CV đã tải lên</span>
                <span>📎 PDF, DOC, DOCX · tối đa 5MB</span>
            </div>
        </div>
        <div class="hs-actions">
            <form action="cv.php" method="POST" enctype="multipart/form-data" id="uploadForm" style="display:contents">
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="file" name="cv_file" id="cvFile" accept=".pdf,.doc,.docx" hidden>
                <button type="button" class="hs-btn hs-btn-main" id="pickBtn">⬆️ Tải CV lên</button>

                <div class="cv-picked" id="pickedBox" style="display:none">
                    <div class="cv-picked-ico">📎</div>
                    <div class="cv-picked-info">
                        <b id="pickedName"></b>
                        <span id="pickedSize"></span>
                    </div>
                    <button type="button" class="hs-btn hs-btn-line" id="pickedCancel">Bỏ chọn</button>
                    <button type="submit" class="hs-btn hs-btn-main">💾 Xác nhận</button>
                </div>
            </form>
            <a href="hosocanhan.php" class="hs-btn hs-btn-line">← Hồ sơ cá nhân</a>
        </div>
    </div>
    <div class="hs-err cv-err" id="pickedErr" style="display:none"></div>

    <!-- Thống kê nhanh -->
    <div class="hs-stats cv-stats">
        <div class="hs-stat">
            <div class="hs-stat-ico c1">📁</div>
            <div><span>Tổng số CV</span><b><?= count($cvs) ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c4">⭐</div>
            <div><span>CV mặc định</span><b class="cv-stat-text"><?= $default_cv ? h(mb_strimwidth($default_cv['cv_title'], 0, 22, '…', 'UTF-8')) : 'Chưa có' ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c2">📨</div>
            <div><span>Lượt ứng tuyển</span><b><?= $app_cnt ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c3">💾</div>
            <div><span>Dung lượng đã dùng</span><b class="cv-stat-text"><?= $total_size > 0 ? h(fmt_size($total_size)) : '0 KB' ?></b>
                <?php if ($last_upd !== ''): ?><small class="cv-stat-sub">Cập nhật <?= h(fmt_date($last_upd)) ?></small><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="hs-grid">

        <!-- ===== Cột nội dung ===== -->
        <div class="hs-main">

            <!-- CV mặc định + xem trước -->
            <?php if ($default_cv): ?>
            <section class="hs-box cv-featured">
                <h2><i>⭐</i> CV mặc định
                    <span class="hs-more cv-count">Dùng khi ứng tuyển nhanh</span>
                </h2>

                <div class="cv-feat-head">
                    <div class="cv-file <?= $default_ext === 'pdf' ? 'pdf' : 'doc' ?>"><span><?= h(strtoupper($default_ext ?: 'CV')) ?></span></div>
                    <div class="cv-info">
                        <div class="cv-name"><?= h($default_cv['cv_title']) ?></div>
                        <div class="cv-meta">
                            <?php if (fmt_date($default_cv['created_at'] ?? '') !== ''): ?><span>📅 Tải lên <?= h(fmt_date($default_cv['created_at'])) ?></span><?php endif; ?>
                            <?php if ($default_rel !== ''): ?><span>💾 <?= h(fmt_size((int)filesize(__DIR__ . '/' . $default_rel))) ?></span><?php endif; ?>
                            <span>📨 Đã ứng tuyển <?= (int)$default_cv['used'] ?> lần</span>
                        </div>
                    </div>
                    <?php if ($default_rel !== ''): ?>
                    <div class="cv-actions">
                        <a href="<?= h($default_rel) ?>" target="_blank" rel="noopener" class="cv-btn view">👁 Mở toàn màn hình</a>
                        <a href="<?= h($default_rel) ?>" download class="cv-btn dl">⬇ Tải về</a>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($default_rel !== '' && $default_ext === 'pdf'): ?>
                    <div class="cv-preview">
                        <iframe src="<?= h($default_rel) ?>#toolbar=0&navpanes=0" title="Xem trước CV" loading="lazy"></iframe>
                    </div>
                <?php elseif ($default_rel !== ''): ?>
                    <div class="cv-preview cv-preview-none">
                        <div>📝</div>
                        <p>File Word không xem trước được trên trình duyệt.<br>Hãy bấm <b>Tải về</b> để mở bằng Word.</p>
                    </div>
                <?php elseif (trim((string)$default_cv['file_path']) === ''): ?>
                    <div class="cv-preview cv-preview-none">
                        <div>📝</div>
                        <p>Đây là hồ sơ trực tuyến, được tạo từ phần <b>Giới thiệu, Kỹ năng, Kinh nghiệm, Học vấn</b> ở trang Hồ sơ cá nhân.<br>Bạn có thể tải thêm file CV (PDF/Word) bất cứ lúc nào.</p>
                    </div>
                <?php else: ?>
                    <div class="cv-preview cv-preview-none">
                        <div>⚠️</div>
                        <p>Không tìm thấy file CV mặc định trên máy chủ. Hãy tải lên lại.</p>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- Danh sách CV -->
            <section class="hs-box">
                <h2><i>🗂️</i> Tất cả CV
                    <span class="hs-more cv-count" id="cvCount"><?= count($cvs) ?> CV</span>
                </h2>

                <?php if ($cvs): ?>
                    <div class="cv-toolbar">
                        <div class="cv-search">
                            <span>🔍</span>
                            <input type="text" id="cvSearch" placeholder="Tìm theo tên CV...">
                        </div>
                        <div class="cv-filter" id="cvFilter">
                            <button type="button" class="on" data-ext="all">Tất cả</button>
                            <button type="button" data-ext="pdf">PDF</button>
                            <button type="button" data-ext="word">Word</button>
                        </div>
                        <select id="cvSort" aria-label="Sắp xếp">
                            <option value="default">Mặc định trước</option>
                            <option value="new">Mới nhất</option>
                            <option value="old">Cũ nhất</option>
                            <option value="name">Tên A → Z</option>
                            <option value="used">Dùng nhiều nhất</option>
                        </select>
                    </div>

                    <div class="cv-list" id="cvList">
                        <?php foreach ($cvs as $i => $c):
                            $rel   = existing_file($c['file_path'] ?? '');
                            $ext   = strtolower(pathinfo((string)($c['file_path'] ?? ''), PATHINFO_EXTENSION));
                            $isPdf = $ext === 'pdf';
                            $size  = $rel !== '' ? fmt_size((int)filesize(__DIR__ . '/' . $rel)) : '';
                            $used  = (int)$c['used'];
                            $ts    = strtotime((string)($c['created_at'] ?? '')) ?: 0;
                        ?>
                        <div class="cv-item<?= !empty($c['is_default']) ? ' is-default' : '' ?>"
                             data-name="<?= h(mb_strtolower($c['cv_title'], 'UTF-8')) ?>"
                             data-ext="<?= $isPdf ? 'pdf' : 'word' ?>"
                             data-ts="<?= $ts ?>" data-used="<?= $used ?>"
                             data-def="<?= !empty($c['is_default']) ? 1 : 0 ?>" data-idx="<?= $i ?>">
                            <div class="cv-file <?= $isPdf ? 'pdf' : 'doc' ?>">
                                <span><?= $ext !== '' ? h(strtoupper($ext)) : 'CV' ?></span>
                            </div>

                            <div class="cv-info">
                                <div class="cv-name">
                                    <span class="cv-title-text"><?= h($c['cv_title']) ?></span>
                                    <?php if (!empty($c['is_default'])): ?><em class="cv-badge">⭐ Mặc định</em><?php endif; ?>
                                </div>
                                <div class="cv-meta">
                                    <?php if (fmt_date($c['created_at'] ?? '') !== ''): ?>
                                        <span>📅 <?= h(fmt_date($c['created_at'])) ?></span>
                                    <?php endif; ?>
                                    <?php if ($size !== ''): ?><span>💾 <?= h($size) ?></span><?php endif; ?>
                                    <span>📨 Đã ứng tuyển <?= $used ?> lần</span>
                                    <?php if ($rel === '' && trim((string)($c['file_path'] ?? '')) === ''): ?><span class="cv-online">📝 Hồ sơ trực tuyến (không có file)</span>
                                    <?php elseif ($rel === ''): ?><span class="cv-missing">⚠️ Không tìm thấy file</span><?php endif; ?>
                                </div>
                                <?php if ((int)$c['n_skill'] + (int)$c['n_exp'] + (int)$c['n_edu'] > 0): ?>
                                <div class="cv-tags">
                                    <?php if ($c['n_skill']): ?><span>💡 <?= (int)$c['n_skill'] ?> kỹ năng/ngôn ngữ</span><?php endif; ?>
                                    <?php if ($c['n_exp']): ?><span>💼 <?= (int)$c['n_exp'] ?> kinh nghiệm</span><?php endif; ?>
                                    <?php if ($c['n_edu']): ?><span>🎓 <?= (int)$c['n_edu'] ?> học vấn</span><?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($c['summary'])): ?>
                                    <p class="cv-sum"><?= h(mb_strimwidth($c['summary'], 0, 160, '…', 'UTF-8')) ?></p>
                                <?php endif; ?>

                                <form method="POST" action="cv.php" class="cv-rename" hidden>
                                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="action" value="rename">
                                    <input type="hidden" name="cv_id" value="<?= (int)$c['cv_id'] ?>">
                                    <input type="text" name="cv_title" value="<?= h($c['cv_title']) ?>" maxlength="150" required>
                                    <button type="submit" class="cv-btn view">Lưu</button>
                                    <button type="button" class="cv-btn dl cv-rename-cancel">Hủy</button>
                                </form>
                            </div>

                            <div class="cv-actions">
                                <?php if ($rel !== ''): ?>
                                    <a href="<?= h($rel) ?>" target="_blank" rel="noopener" class="cv-btn view">👁 Xem</a>
                                    <a href="<?= h($rel) ?>" download class="cv-btn dl">⬇ Tải</a>
                                <?php endif; ?>
                                <button type="button" class="cv-btn ren">✏️ Đổi tên</button>

                                <?php if (empty($c['is_default'])): ?>
                                    <form method="POST" action="cv.php">
                                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="set_default">
                                        <input type="hidden" name="cv_id" value="<?= (int)$c['cv_id'] ?>">
                                        <button type="submit" class="cv-btn star">⭐ Đặt mặc định</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($used === 0): ?>
                                    <form method="POST" action="cv.php" onsubmit="return confirm('Bạn có chắc chắn muốn xóa CV này không?');">
                                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="cv_id" value="<?= (int)$c['cv_id'] ?>">
                                        <button type="submit" class="cv-btn del">🗑 Xóa</button>
                                    </form>
                                <?php else: ?>
                                    <span class="cv-lock" title="CV đã dùng để ứng tuyển nên không thể xóa">🔒 Đã dùng ứng tuyển</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="hs-empty cv-noresult" id="cvNoResult" style="display:none">Không có CV nào khớp bộ lọc.</p>
                <?php else: ?>
                    <div class="cv-empty">
                        <div class="cv-empty-ico">📭</div>
                        <h3>Chưa có CV nào</h3>
                        <p>Bấm nút <b>Tải CV lên</b> ở đầu trang hoặc kéo thả file vào trang để bắt đầu ứng tuyển.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Ứng tuyển gần đây -->
            <?php if ($cvs): ?>
            <section class="hs-box">
                <h2><i>📋</i> Ứng tuyển gần đây bằng CV
                    <a href="vieclamdaungtuyen.php" class="hs-more">Xem tất cả →</a>
                </h2>
                <?php if ($recent): ?>
                    <div class="hs-apps">
                        <?php foreach ($recent as $a): ?>
                            <a class="hs-app" href="../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=<?= (int)$a['job_id'] ?>">
                                <div class="hs-app-logo"><?= h(mb_strtoupper(mb_substr((string)$a['company_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
                                <div class="hs-app-info">
                                    <b><?= h($a['title']) ?></b>
                                    <span><?= h($a['company_name']) ?> · CV: <?= h($a['cv_title']) ?> · <?= h(fmt_date($a['applied_at'])) ?></span>
                                </div>
                                <span class="hs-st st-<?= h($a['application_status']) ?>"><?= h($status_labels[$a['application_status']] ?? $a['application_status']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="hs-empty">Bạn chưa ứng tuyển bằng CV nào. <a href="../Trang_chu/Trang_chu.php#jobs" class="hs-link">Tìm việc ngay →</a></p>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </div>

        <!-- ===== Cột bên phải ===== -->
        <aside class="hs-side">

            <div class="hs-box hs-complete">
                <h2><i>🎯</i> Hoàn thiện hồ sơ</h2>
                <div class="hs-ring" style="--p: <?= $percent ?>">
                    <span><?= $percent ?>%</span>
                </div>
                <?php if ($missing): ?>
                    <p class="hs-hint">Bổ sung để hồ sơ nổi bật hơn:</p>
                    <div class="hs-chips small">
                        <?php foreach ($missing as $m): ?>
                            <a href="<?= $m === 'CV' ? '#' : 'hosocanhan.php' ?>" class="hs-chip todo" <?= $m === 'CV' ? 'id="todoCv"' : '' ?>>+ <?= h($m) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="hs-hint ok">Tuyệt vời! Hồ sơ của bạn đã hoàn thiện 🎉</p>
                <?php endif; ?>
            </div>

            <div class="hs-box cv-tips">
                <h2><i>💡</i> Mẹo viết CV</h2>
                <ul>
                    <li><span>✓</span> Dùng file PDF để giữ nguyên định dạng.</li>
                    <li><span>✓</span> Đặt tên rõ ràng, ví dụ <em>NguyenVanA_Marketing</em>.</li>
                    <li><span>✓</span> Ghi nổi bật kỹ năng và thành tích có số liệu.</li>
                    <li><span>✓</span> Mỗi vị trí nên có một CV riêng cho phù hợp.</li>
                    <li><span>✓</span> CV mặc định được ưu tiên khi bạn ứng tuyển.</li>
                </ul>
            </div>

            <div class="hs-box cv-rules">
                <h2><i>📌</i> Quy định tải lên</h2>
                <div class="cv-rule"><span>Định dạng</span><b>PDF, DOC, DOCX</b></div>
                <div class="cv-rule"><span>Dung lượng</span><b>Tối đa 5MB</b></div>
                <div class="cv-rule"><span>Xóa CV</span><b>Chỉ khi chưa ứng tuyển</b></div>
            </div>

            <div class="hs-box hs-nav">
                <h2><i>🧭</i> Tài khoản của tôi</h2>
                <a href="hosocanhan.php"><span>👤</span> Hồ sơ cá nhân</a>
                <a href="cv.php" class="active"><span>📄</span> CV của tôi</a>
                <a href="vieclamdaungtuyen.php"><span>📋</span> Việc đã ứng tuyển</a>
                <a href="caidat.php"><span>⚙️</span> Cài đặt</a>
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

<div class="cv-dropveil" id="dropVeil"><div>☁️<b>Thả file CV vào đây để tải lên</b><span>PDF, DOC, DOCX · tối đa 5MB</span></div></div>

<script>
/* ---------- Chọn / kéo thả file CV ---------- */
var MAX_SIZE = 5 * 1024 * 1024;
var allowed  = ["pdf", "doc", "docx"];

var fileInput = document.getElementById("cvFile");
var pickBtn   = document.getElementById("pickBtn");
var pickedBox = document.getElementById("pickedBox");
var pickedErr = document.getElementById("pickedErr");
var veil      = document.getElementById("dropVeil");

function fmtSize(b) {
    return b >= 1048576 ? (b / 1048576).toFixed(1) + " MB" : Math.max(1, Math.round(b / 1024)) + " KB";
}
function showErr(msg) {
    fileInput.value = "";
    pickedBox.style.display = "none";
    pickBtn.style.display = "";
    pickedErr.textContent = "⚠️ " + msg;
    pickedErr.style.display = "block";
}
function showPicked() {
    var f = fileInput.files[0];
    pickedErr.style.display = "none";
    if (!f) { pickedBox.style.display = "none"; pickBtn.style.display = ""; return; }

    var ext = f.name.split(".").pop().toLowerCase();
    if (allowed.indexOf(ext) === -1) return showErr("Định dạng không hợp lệ. Chỉ hỗ trợ PDF, DOC, DOCX.");
    if (f.size > MAX_SIZE)           return showErr("File quá lớn, tối đa 5MB.");

    document.getElementById("pickedName").textContent = f.name;
    document.getElementById("pickedSize").textContent = fmtSize(f.size);
    pickBtn.style.display = "none";
    pickedBox.style.display = "flex";
}

if (fileInput && pickBtn) {
    pickBtn.addEventListener("click", function () { fileInput.click(); });
    var todo = document.getElementById("todoCv");
    if (todo) todo.addEventListener("click", function (e) { e.preventDefault(); fileInput.click(); });
    fileInput.addEventListener("change", showPicked);
    document.getElementById("pickedCancel").addEventListener("click", function () {
        fileInput.value = "";
        showPicked();
    });

    // Kéo thả file vào bất kỳ chỗ nào của trang
    var dragDepth = 0;
    function hasFiles(e) { return e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], "Files") !== -1; }
    window.addEventListener("dragenter", function (e) { if (hasFiles(e)) { dragDepth++; veil.classList.add("show"); } });
    window.addEventListener("dragover",  function (e) { if (hasFiles(e)) e.preventDefault(); });
    window.addEventListener("dragleave", function (e) {
        if (hasFiles(e) && --dragDepth <= 0) { dragDepth = 0; veil.classList.remove("show"); }
    });
    window.addEventListener("drop", function (e) {
        if (!hasFiles(e)) return;
        e.preventDefault();
        dragDepth = 0;
        veil.classList.remove("show");
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            showPicked();
            window.scrollTo({ top: 0, behavior: "smooth" });
        }
    });
}

/* ---------- Tìm kiếm / lọc / sắp xếp danh sách CV ---------- */
var cvList = document.getElementById("cvList");
if (cvList) {
    var items   = Array.prototype.slice.call(cvList.querySelectorAll(".cv-item"));
    var search  = document.getElementById("cvSearch");
    var sortSel = document.getElementById("cvSort");
    var extNow  = "all";

    function applyList() {
        var q = search.value.trim().toLowerCase();
        var shown = 0;

        items.sort(function (a, b) {
            var m = sortSel.value;
            if (m === "new")  return b.dataset.ts - a.dataset.ts;
            if (m === "old")  return a.dataset.ts - b.dataset.ts;
            if (m === "name") return a.dataset.name.localeCompare(b.dataset.name, "vi");
            if (m === "used") return b.dataset.used - a.dataset.used;
            return (b.dataset.def - a.dataset.def) || (a.dataset.idx - b.dataset.idx);
        });

        items.forEach(function (el) {
            cvList.appendChild(el);
            var ok = (extNow === "all" || el.dataset.ext === extNow) && (q === "" || el.dataset.name.indexOf(q) !== -1);
            el.style.display = ok ? "" : "none";
            if (ok) shown++;
        });
        document.getElementById("cvCount").textContent = shown + " CV";
        document.getElementById("cvNoResult").style.display = shown ? "none" : "block";
    }

    search.addEventListener("input", applyList);
    sortSel.addEventListener("change", applyList);
    document.querySelectorAll("#cvFilter button").forEach(function (b) {
        b.addEventListener("click", function () {
            document.querySelectorAll("#cvFilter button").forEach(function (x) { x.classList.remove("on"); });
            this.classList.add("on");
            extNow = this.dataset.ext;
            applyList();
        });
    });

    // Đổi tên ngay tại chỗ
    items.forEach(function (el) {
        var form = el.querySelector(".cv-rename");
        var open = el.querySelector(".ren");
        var title = el.querySelector(".cv-title-text");
        if (!form || !open) return;
        open.addEventListener("click", function () {
            form.hidden = false;
            form.querySelector("input[type=text]").focus();
            form.querySelector("input[type=text]").select();
        });
        form.querySelector(".cv-rename-cancel").addEventListener("click", function () { form.hidden = true; });
    });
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