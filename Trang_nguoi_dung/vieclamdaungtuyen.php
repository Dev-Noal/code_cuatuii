<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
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

// 18000000 -> "18 triệu"
function money_vn($v)
{
    $m = (float)$v / 1000000;
    return rtrim(rtrim(number_format($m, 1, ',', '.'), '0'), ',') . ' triệu';
}

function salary_text($min, $max, $cur)
{
    if (($min === null || $min === '') && ($max === null || $max === '')) return 'Thỏa thuận';
    if (strtoupper((string)$cur) !== 'VND' && $cur !== null && $cur !== '') {
        $a = $min !== null ? number_format((float)$min) : '';
        $b = $max !== null ? number_format((float)$max) : '';
        return trim(($a !== '' && $b !== '' ? "$a - $b" : ($a !== '' ? "Từ $a" : "Đến $b")) . ' ' . $cur);
    }
    if ($min !== null && $max !== null) return ((float)$min === (float)$max) ? money_vn($min) : str_replace(' triệu', '', money_vn($min)) . ' - ' . money_vn($max);
    if ($min !== null) return 'Từ ' . money_vn($min);
    return 'Đến ' . money_vn($max);
}

function flash($type, $text)
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    header('Location: vieclamdaungtuyen.php');
    exit();
}

$role_labels = ['candidate' => 'Ứng viên', 'employer' => 'Nhà tuyển dụng', 'admin' => 'Quản trị viên'];

// nhãn + biểu tượng + câu mô tả cho từng trạng thái đơn ứng tuyển
$status_info = [
    'pending'   => ['Chờ xử lý',      '⏳', 'Nhà tuyển dụng chưa xem hồ sơ của bạn.'],
    'viewed'    => ['Đã xem hồ sơ',   '👀', 'Nhà tuyển dụng đã xem hồ sơ của bạn.'],
    'interview' => ['Mời phỏng vấn',  '🎤', 'Chúc mừng! Bạn được mời phỏng vấn.'],
    'accepted'  => ['Được chấp nhận', '🏆', 'Đơn ứng tuyển của bạn đã được chấp nhận.'],
    'rejected'  => ['Bị từ chối',     '❌', 'Rất tiếc, hồ sơ chưa phù hợp lần này.'],
    'withdrawn' => ['Đã rút đơn',     '↩️', 'Bạn đã rút đơn ứng tuyển này.'],
];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* ================= DỮ LIỆU MẶC ĐỊNH ================= */
$fatal   = '';
$u       = null;
$p       = null;
$apps    = [];
$history = [];
$stat    = array_fill_keys(array_keys($status_info), 0);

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
    $candidate_id = $p ? (int)$p['candidate_id'] : 0;

    /* ----- 3. Rút đơn ứng tuyển ----- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'withdraw') {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            flash('err', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
        }
        $app_id = (int)($_POST['application_id'] ?? 0);

        $stmt = $pdo->prepare(
            'SELECT u.application_id, u.application_status
             FROM ung_tuyen u JOIN cv c ON c.cv_id = u.cv_id
             WHERE u.application_id = ? AND c.candidate_id = ?'
        );
        $stmt->execute([$app_id, $candidate_id]);
        $row = $stmt->fetch();

        if (!$row) {
            flash('err', 'Không tìm thấy đơn ứng tuyển.');
        }
        if (!in_array($row['application_status'], ['pending', 'viewed'], true)) {
            flash('err', 'Đơn này đã được xử lý nên không thể rút.');
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE ung_tuyen SET application_status = 'withdrawn' WHERE application_id = ?")->execute([$app_id]);
        $pdo->prepare(
            "INSERT INTO lich_su_trang_thai_ung_tuyen (application_id, old_status, new_status, changed_by_user_id, note)
             VALUES (?, ?, 'withdrawn', ?, 'Ứng viên rút đơn')"
        )->execute([$app_id, $row['application_status'], $uid]);
        $pdo->commit();

        flash('ok', 'Đã rút đơn ứng tuyển.');
    }

    /* ----- 4. Danh sách đơn ứng tuyển ----- */
    if ($candidate_id) {
        $stmt = $pdo->prepare(
            'SELECT u.application_id, u.applied_at, u.application_status, u.employer_note,
                    c.cv_id, c.cv_title, c.file_path,
                    j.job_id, j.title, j.salary_min, j.salary_max, j.salary_currency,
                    j.work_location, j.deadline, j.job_status,
                    n.company_name, n.logo_path,
                    dm.category_name, lh.work_type_name
             FROM ung_tuyen u
             JOIN cv c                  ON c.cv_id = u.cv_id
             JOIN cong_viec j           ON j.job_id = u.job_id
             JOIN nha_tuyen_dung n      ON n.employer_id = j.employer_id
             JOIN danh_muc_nghe dm      ON dm.category_id = j.category_id
             JOIN loai_hinh_lam_viec lh ON lh.work_type_id = j.work_type_id
             WHERE c.candidate_id = ?
             ORDER BY u.applied_at DESC, u.application_id DESC'
        );
        $stmt->execute([$candidate_id]);
        $apps = $stmt->fetchAll();

        foreach ($apps as $a) {
            if (isset($stat[$a['application_status']])) {
                $stat[$a['application_status']]++;
            }
        }

        // Lịch sử đổi trạng thái của các đơn trên
        if ($apps) {
            $stmt = $pdo->prepare(
                'SELECT h.application_id, h.old_status, h.new_status, h.changed_at, h.note
                 FROM lich_su_trang_thai_ung_tuyen h
                 JOIN ung_tuyen u ON u.application_id = h.application_id
                 JOIN cv c ON c.cv_id = u.cv_id
                 WHERE c.candidate_id = ?
                 ORDER BY h.changed_at ASC, h.history_id ASC'
            );
            $stmt->execute([$candidate_id]);
            foreach ($stmt->fetchAll() as $r) {
                $history[(int)$r['application_id']][] = $r;
            }
        }
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO) {
        try { if ($pdo->inTransaction()) $pdo->rollBack(); } catch (Throwable $e2) {}
    }
    if ($fatal === '') {
        $fatal = DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Không tải được danh sách ứng tuyển, vui lòng thử lại sau.';
    }
}

/* ================= DỮ LIỆU HIỂN THỊ ================= */
$username     = $u['username'] ?? '';
$display_name = ($p['full_name'] ?? '') !== '' ? $p['full_name'] : ($username !== '' ? $username : 'Người dùng');
$avatar_url   = existing_file($p['avatar_path'] ?? '');

$total_apps   = count($apps);
$active_apps  = $stat['pending'] + $stat['viewed'] + $stat['interview'];
$done_rate    = $total_apps > 0 ? (int)round(($stat['interview'] + $stat['accepted']) / $total_apps * 100) : 0;
$today        = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc làm đã ứng tuyển - <?= h($display_name) ?> | Việc Làm Tốt</title>
    <link rel="stylesheet" href="../Trang_chu/Trang_chu.css">
    <link rel="stylesheet" href="hosocanhan.css">
    <link rel="stylesheet" href="vieclamdaungtuyen.css">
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
            <b>Việc đã ứng tuyển</b>
        </div>
    </div>
    <svg class="hs-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,50 C240,100 480,10 720,40 C960,70 1200,100 1440,45 L1440,90 L0,90 Z" fill="#f3f6f8"/></svg>
</section>

<div class="hs-wrap">

<?php if ($fatal !== ''): ?>

    <div class="hs-box hs-error">
        <h2><i>⚠️</i> Không tải được danh sách ứng tuyển</h2>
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
    <div class="hs-top ut-top">
        <div class="ut-top-ico">📋</div>
        <div class="hs-id">
            <h1>Việc làm đã ứng tuyển</h1>
            <div class="hs-sub">Theo dõi tiến trình và kết quả của tất cả đơn ứng tuyển của bạn.</div>
            <div class="hs-tags">
                <span class="tag-role">👤 <?= h($display_name) ?></span>
                <span class="tag-ok">● <?= $total_apps ?> đơn ứng tuyển</span>
                <?php if ($active_apps > 0): ?><span>⏳ <?= $active_apps ?> đơn đang xử lý</span><?php endif; ?>
            </div>
        </div>
        <div class="hs-actions">
            <a href="../Trang_chu/Trang_chu.php#jobs" class="hs-btn hs-btn-main">🔍 Tìm việc mới</a>
            <a href="cv.php" class="hs-btn hs-btn-line">📄 CV của tôi</a>
        </div>
    </div>

    <!-- Thống kê nhanh -->
    <div class="hs-stats">
        <div class="hs-stat">
            <div class="hs-stat-ico c1">📨</div>
            <div><span>Tổng ứng tuyển</span><b><?= $total_apps ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c2">⏳</div>
            <div><span>Đang chờ phản hồi</span><b><?= $stat['pending'] + $stat['viewed'] ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c3">🎤</div>
            <div><span>Mời phỏng vấn</span><b><?= $stat['interview'] ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c4">🏆</div>
            <div><span>Được chấp nhận</span><b><?= $stat['accepted'] ?></b></div>
        </div>
    </div>

    <div class="hs-grid">

        <!-- ===== Cột nội dung ===== -->
        <div class="hs-main">
            <section class="hs-box">
                <h2><i>🗂️</i> Danh sách ứng tuyển
                    <span class="hs-more ut-count" id="utCount"><?= $total_apps ?> đơn</span>
                </h2>

                <?php if ($apps): ?>
                    <!-- Lọc theo trạng thái -->
                    <div class="ut-tabs" id="utTabs">
                        <button type="button" class="on" data-st="all">Tất cả <b><?= $total_apps ?></b></button>
                        <?php foreach ($status_info as $key => $inf): if ($stat[$key] === 0) continue; ?>
                            <button type="button" data-st="<?= h($key) ?>"><?= $inf[1] ?> <?= h($inf[0]) ?> <b><?= $stat[$key] ?></b></button>
                        <?php endforeach; ?>
                    </div>

                    <div class="ut-toolbar">
                        <div class="ut-search">
                            <span>🔍</span>
                            <input type="text" id="utSearch" placeholder="Tìm theo vị trí hoặc tên công ty...">
                        </div>
                        <select id="utSort" aria-label="Sắp xếp">
                            <option value="new">Mới nhất</option>
                            <option value="old">Cũ nhất</option>
                            <option value="name">Vị trí A → Z</option>
                        </select>
                    </div>

                    <div class="ut-list" id="utList">
                        <?php foreach ($apps as $i => $a):
                            $st      = $a['application_status'];
                            $inf     = $status_info[$st] ?? [$st, '•', ''];
                            $lname   = basename(str_replace('\\', '/', (string)$a['logo_path']));
                            $logo_ok = ($lname !== '' && is_file(__DIR__ . '/../Trang_chu/images/' . $lname)) ? '../Trang_chu/images/' . $lname : '';
                            $initial = mb_strtoupper(mb_substr((string)$a['company_name'], 0, 1, 'UTF-8'), 'UTF-8');
                            $expired = $a['job_status'] !== 'published'
                                    || (!empty($a['deadline']) && $a['deadline'] < $today);
                            $cv_rel  = existing_file($a['file_path'] ?? '');
                            $hist    = $history[(int)$a['application_id']] ?? [];
                            $ts      = strtotime((string)$a['applied_at']) ?: 0;
                        ?>
                        <article class="ut-card st-<?= h($st) ?>"
                                 data-st="<?= h($st) ?>" data-ts="<?= $ts ?>"
                                 data-name="<?= h(mb_strtolower($a['title'] . ' ' . $a['company_name'], 'UTF-8')) ?>"
                                 data-title="<?= h(mb_strtolower($a['title'], 'UTF-8')) ?>">

                            <div class="ut-main">
                                <div class="ut-logo">
                                    <?php if ($logo_ok !== ''): ?>
                                        <img src="<?= h($logo_ok) ?>" alt="">
                                    <?php else: ?>
                                        <span><?= h($initial) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="ut-info">
                                    <a class="ut-title" href="../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=<?= (int)$a['job_id'] ?>"><?= h($a['title']) ?></a>
                                    <div class="ut-company"><?= h($a['company_name']) ?></div>
                                    <div class="ut-meta">
                                        <span class="money">💰 <?= h(salary_text($a['salary_min'], $a['salary_max'], $a['salary_currency'])) ?></span>
                                        <?php if (!empty($a['work_location'])): ?><span>📍 <?= h($a['work_location']) ?></span><?php endif; ?>
                                        <span>🕒 <?= h($a['work_type_name']) ?></span>
                                        <span>🏷 <?= h($a['category_name']) ?></span>
                                    </div>
                                </div>

                                <div class="ut-side">
                                    <span class="hs-st st-<?= h($st) ?>"><?= $inf[1] ?> <?= h($inf[0]) ?></span>
                                    <span class="ut-date">Ứng tuyển <?= h(fmt_date($a['applied_at'], 'd/m/Y H:i')) ?></span>
                                </div>
                            </div>

                            <div class="ut-note st-<?= h($st) ?>">
                                <b><?= $inf[1] ?></b> <?= h($inf[2]) ?>
                                <?php if (!empty($a['employer_note'])): ?>
                                    <div class="ut-employer">💬 Nhà tuyển dụng nhắn: “<?= h($a['employer_note']) ?>”</div>
                                <?php endif; ?>
                            </div>

                            <div class="ut-foot">
                                <div class="ut-foot-info">
                                    <span>📄 CV: <b><?= h($a['cv_title']) ?></b></span>
                                    <?php if ($expired): ?><span class="ut-closed">🚫 Tin tuyển dụng đã đóng / hết hạn</span>
                                    <?php elseif (!empty($a['deadline'])): ?><span>⏰ Hạn nộp <?= h(fmt_date($a['deadline'])) ?></span><?php endif; ?>
                                </div>
                                <div class="ut-btns">
                                    <?php if ($hist): ?>
                                        <button type="button" class="ut-btn hist">🕑 Lịch sử</button>
                                    <?php endif; ?>
                                    <?php if ($cv_rel !== ''): ?>
                                        <a href="<?= h($cv_rel) ?>" target="_blank" rel="noopener" class="ut-btn cv">📄 Xem CV đã nộp</a>
                                    <?php endif; ?>
                                    <a href="../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=<?= (int)$a['job_id'] ?>" class="ut-btn view">Xem tin →</a>
                                    <?php if (in_array($st, ['pending', 'viewed'], true)): ?>
                                        <form method="POST" action="vieclamdaungtuyen.php" onsubmit="return confirm('Bạn có chắc muốn rút đơn ứng tuyển này không?');">
                                            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                            <input type="hidden" name="action" value="withdraw">
                                            <input type="hidden" name="application_id" value="<?= (int)$a['application_id'] ?>">
                                            <button type="submit" class="ut-btn del">↩ Rút đơn</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($hist): ?>
                            <div class="ut-hist" hidden>
                                <div class="ut-hist-t">Lịch sử trạng thái</div>
                                <div class="hs-tl">
                                    <?php foreach (array_reverse($hist) as $r):
                                        $ni = $status_info[$r['new_status']] ?? [$r['new_status'], '•', '']; ?>
                                        <div class="hs-tl-item">
                                            <div class="hs-tl-time"><?= h(fmt_date($r['changed_at'], 'd/m/Y H:i')) ?></div>
                                            <h3><?= $ni[1] ?> <?= h($ni[0]) ?></h3>
                                            <?php if (!empty($r['note'])): ?><p><?= h($r['note']) ?></p><?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="hs-empty ut-noresult" id="utNoResult" style="display:none">Không có đơn ứng tuyển nào khớp bộ lọc.</p>

                <?php else: ?>
                    <div class="ut-empty">
                        <div class="ut-empty-ico">📭</div>
                        <h3>Chưa ứng tuyển công việc nào</h3>
                        <p>Hãy bấm nút <b>Tìm việc mới</b> ở đầu trang để bắt đầu ứng tuyển ngay hôm nay!</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- ===== Cột bên phải ===== -->
        <aside class="hs-side">

            <div class="hs-box hs-complete">
                <h2><i>📈</i> Tỷ lệ phản hồi tốt</h2>
                <div class="hs-ring" style="--p: <?= $done_rate ?>">
                    <span><?= $done_rate ?>%</span>
                </div>
                <p class="hs-hint">Đơn được mời phỏng vấn hoặc chấp nhận trên tổng số đơn đã gửi.</p>
            </div>

            <div class="hs-box ut-breakdown">
                <h2><i>📊</i> Theo trạng thái</h2>
                <?php foreach ($status_info as $key => $inf):
                    $pct = $total_apps > 0 ? round($stat[$key] / $total_apps * 100) : 0; ?>
                    <div class="ut-bar st-<?= h($key) ?>">
                        <div class="ut-bar-top"><span><?= $inf[1] ?> <?= h($inf[0]) ?></span><b><?= $stat[$key] ?></b></div>
                        <div class="ut-bar-track"><i style="width: <?= $pct ?>%"></i></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="hs-box cv-tips">
                <h2><i>💡</i> Mẹo ứng tuyển</h2>
                <ul>
                    <li><span>✓</span> Ứng tuyển sớm khi tin vừa đăng để được xem trước.</li>
                    <li><span>✓</span> Dùng CV riêng cho từng nhóm vị trí.</li>
                    <li><span>✓</span> Đơn đã được xem hoặc xử lý sẽ không thể rút.</li>
                    <li><span>✓</span> Kiểm tra tin nhắn từ nhà tuyển dụng thường xuyên.</li>
                </ul>
            </div>

            <div class="hs-box hs-nav">
                <h2><i>🧭</i> Tài khoản của tôi</h2>
                <a href="hosocanhan.php"><span>👤</span> Hồ sơ cá nhân</a>
                <a href="cv.php"><span>📄</span> CV của tôi</a>
                <a href="vieclamdaungtuyen.php" class="active"><span>📋</span> Việc đã ứng tuyển</a>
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

<script>
/* ---------- Lọc theo trạng thái / tìm kiếm / sắp xếp ---------- */
var utList = document.getElementById("utList");
if (utList) {
    var cards   = Array.prototype.slice.call(utList.querySelectorAll(".ut-card"));
    var search  = document.getElementById("utSearch");
    var sortSel = document.getElementById("utSort");
    var stNow   = "all";

    function applyList() {
        var q = search.value.trim().toLowerCase();
        var shown = 0;

        cards.sort(function (a, b) {
            if (sortSel.value === "old")  return a.dataset.ts - b.dataset.ts;
            if (sortSel.value === "name") return a.dataset.title.localeCompare(b.dataset.title, "vi");
            return b.dataset.ts - a.dataset.ts;
        });

        cards.forEach(function (el) {
            utList.appendChild(el);
            var ok = (stNow === "all" || el.dataset.st === stNow) && (q === "" || el.dataset.name.indexOf(q) !== -1);
            el.style.display = ok ? "" : "none";
            if (ok) shown++;
        });
        document.getElementById("utCount").textContent = shown + " đơn";
        document.getElementById("utNoResult").style.display = shown ? "none" : "block";
    }

    search.addEventListener("input", applyList);
    sortSel.addEventListener("change", applyList);
    document.querySelectorAll("#utTabs button").forEach(function (b) {
        b.addEventListener("click", function () {
            document.querySelectorAll("#utTabs button").forEach(function (x) { x.classList.remove("on"); });
            this.classList.add("on");
            stNow = this.dataset.st;
            applyList();
        });
    });

    // Mở / đóng lịch sử trạng thái
    cards.forEach(function (el) {
        var btn  = el.querySelector(".ut-btn.hist");
        var hist = el.querySelector(".ut-hist");
        if (btn && hist) {
            btn.addEventListener("click", function () {
                hist.hidden = !hist.hidden;
                btn.classList.toggle("open", !hist.hidden);
            });
        }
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