<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'connect.php';   // kết nối PDO + các hàm dùng chung (h, salary_text, text_to_html...)

$job_id     = (int)($_GET['id'] ?? 0);
$job        = null;
$error_msg  = '';
$similar    = [];
$already_applied = false;
$profile    = null;       // hồ sơ ứng viên đang đăng nhập (bảng ho_so_ung_vien)
$user_email = '';
$is_logged  = isset($_SESSION['user_id']);

try {
    $pdo = get_pdo();

    // Không có ID thì lấy tin đang tuyển đầu tiên
    if ($job_id <= 0) {
        $job_id = (int)$pdo->query("SELECT job_id FROM cong_viec WHERE job_status = 'published' ORDER BY job_id LIMIT 1")->fetchColumn();
    }

    /* ================= CHI TIẾT VIỆC LÀM ================= */
    $stmt = $pdo->prepare("
        SELECT j.*, dm.category_name, lh.work_type_name,
               n.company_name, n.company_address, n.company_phone, n.company_email,
               n.company_description, n.logo_path, n.website_url
        FROM cong_viec j
        JOIN nha_tuyen_dung n      ON n.employer_id   = j.employer_id
        JOIN danh_muc_nghe dm      ON dm.category_id  = j.category_id
        JOIN loai_hinh_lam_viec lh ON lh.work_type_id = j.work_type_id
        WHERE j.job_id = :id");
    $stmt->execute([':id' => $job_id]);
    $job = $stmt->fetch();

    // tin nháp / bị ẩn thì coi như không tồn tại
    if ($job && !in_array($job['job_status'], ['published', 'closed', 'expired'], true)) {
        $job = null;
    }

    if ($job) {
        /* ================= ỨNG VIÊN ĐANG ĐĂNG NHẬP ================= */
        if ($is_logged) {
            $uid = (int)$_SESSION['user_id'];

            $s = $pdo->prepare("SELECT email FROM tai_khoan WHERE user_id = :u");
            $s->execute([':u' => $uid]);
            $user_email = (string)$s->fetchColumn();

            $s = $pdo->prepare("SELECT candidate_id, full_name, phone, avatar_path FROM ho_so_ung_vien WHERE user_id = :u");
            $s->execute([':u' => $uid]);
            $profile = $s->fetch() ?: null;

            // đã ứng tuyển tin này chưa?
            if ($profile) {
                $s = $pdo->prepare("SELECT 1 FROM ung_tuyen u JOIN cv ON cv.cv_id = u.cv_id
                                    WHERE u.job_id = :j AND cv.candidate_id = :c LIMIT 1");
                $s->execute([':j' => $job_id, ':c' => $profile['candidate_id']]);
                $already_applied = (bool)$s->fetchColumn();
            }
        }

        /* ================= GHI LƯỢT XEM ================= */
        try {
            $s = $pdo->prepare("INSERT INTO luot_xem_cong_viec (job_id, viewer_user_id) VALUES (:j, :u)");
            $s->execute([':j' => $job_id, ':u' => $is_logged ? (int)$_SESSION['user_id'] : null]);
        } catch (Throwable $e) { /* không quan trọng, bỏ qua */ }

        /* ================= VIỆC LÀM TƯƠNG TỰ =================
           Ưu tiên cùng ngành, rồi cùng địa điểm, rồi mức lương gần nhau */
        $s = $pdo->prepare("
            SELECT j.job_id, j.title, j.salary_min, j.salary_max, j.salary_currency, j.work_location,
                   n.company_name, n.logo_path
            FROM cong_viec j
            JOIN nha_tuyen_dung n ON n.employer_id = j.employer_id
            WHERE j.job_status = 'published'
              AND (j.deadline IS NULL OR j.deadline >= CURDATE())
              AND j.job_id <> :id
            ORDER BY (j.category_id = :cat) DESC,
                     (j.work_location = :loc) DESC,
                     ABS(COALESCE(j.salary_min, 0) - :sal) ASC,
                     j.job_id DESC
            LIMIT 6");
        $s->execute([
            ':id'  => $job_id,
            ':cat' => $job['category_id'],
            ':loc' => (string)$job['work_location'],
            ':sal' => (float)($job['salary_min'] ?? 0),
        ]);
        $similar = $s->fetchAll();
    }
} catch (Throwable $e) {
    $error_msg = DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Không tải được dữ liệu.';
}

/* ================= KHÔNG TÌM THẤY / LỖI ================= */
if (!$job) {
    ?><!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Không tìm thấy việc làm</title>
    <link rel="stylesheet" href="Chi_tiet_viec_lam.css"></head><body>
    <div style="max-width:560px;margin:90px auto;padding:40px;text-align:center;background:#fff;border:1px solid #e2e8f0;border-radius:24px;box-shadow:0 10px 30px rgba(15,47,66,.1);">
        <div style="font-size:54px;">🔍</div>
        <h2 style="color:#1B435B;margin:10px 0;">Không tìm thấy công việc</h2>
        <p style="color:#64748b;margin-bottom:22px;"><?= $error_msg !== '' ? h($error_msg) : 'Tin tuyển dụng này không tồn tại hoặc đã bị gỡ.' ?></p>
        <a href="../Trang_tim_kiem_viec_lam/index.php" class="jd-apply-btn" style="display:inline-block;width:auto;text-decoration:none;">← Quay lại trang tìm kiếm</a>
    </div></body></html><?php
    exit();
}

/* ================= DỮ LIỆU HIỂN THỊ ================= */
$title      = h($job['title']);
$company    = h($job['company_name']);
$area       = h($job['work_location'] ?: 'Chưa cập nhật');
$salary_txt = h(salary_text($job['salary_min'], $job['salary_max'], $job['salary_currency']));
$work_type  = h($job['work_type_name']);
$category   = h($job['category_name']);

$desc_html    = text_to_html($job['description']);
$req_html     = text_to_html($job['requirements']);
$benefit_html = text_to_html($job['benefits']);
$company_desc_html = text_to_html($job['company_description']);

// Hạn nộp + số ngày còn lại
$deadline_txt   = 'Chưa cập nhật';
$deadline_badge = '';
$deadline_over  = false;
if (!empty($job['deadline']) && $job['deadline'] !== '0000-00-00') {
    $ts = strtotime($job['deadline'] . ' 23:59:59');
    if ($ts) {
        $deadline_txt = date('d/m/Y', $ts);
        $days = (int)ceil(($ts - time()) / 86400);
        if ($days >= 0) {
            $deadline_badge = '<span class="jd-badge ok">Còn ' . $days . ' ngày</span>';
        } else {
            $deadline_badge = '<span class="jd-badge off">Đã hết hạn</span>';
            $deadline_over = true;
        }
    }
}

// còn nhận hồ sơ không?
$can_apply = ($job['job_status'] === 'published') && !$deadline_over;

// Logo công ty (không có file thì hiện chữ cái đầu)
$logo_html = company_logo_html($job['logo_path'], $job['company_name']);

// Liên hệ công ty
$contact_chips = '';
if (!empty($job['company_address'])) $contact_chips .= '<span class="jd-chip">📍 ' . h($job['company_address']) . '</span>';
if (!empty($job['company_phone']))   $contact_chips .= '<span class="jd-chip">📞 ' . h($job['company_phone']) . '</span>';
if (!empty($job['company_email']))   $contact_chips .= '<span class="jd-chip">✉️ ' . h($job['company_email']) . '</span>';
if (!empty($job['website_url']) && preg_match('#^https?://#i', $job['website_url'])) {
    $contact_chips .= '<a class="jd-chip" href="' . h($job['website_url']) . '" target="_blank" rel="noopener">🌐 Website</a>';
}
if ($contact_chips === '') $contact_chips = '<span class="jd-chip">Chưa có thông tin liên hệ</span>';

$company_search_url = '../Trang_tim_kiem_viec_lam/index.php?keyword=' . urlencode($job['company_name']);

// Nút ứng tuyển
if (!$can_apply) {
    $apply_btn = '<button type="button" class="jd-apply-btn disabled" disabled>⏰ Đã hết hạn nhận hồ sơ</button>';
} elseif (!$is_logged) {
    $apply_btn = '<a href="../sign_in/index.php" class="jd-apply-btn">🔐 Đăng nhập để ứng tuyển</a>';
} elseif ($already_applied) {
    $apply_btn = '<button type="button" class="jd-apply-btn done" disabled>✓ Bạn đã ứng tuyển vị trí này</button>';
} else {
    $apply_btn = '<button type="button" class="jd-apply-btn" onclick="openApply()">📨 Ứng tuyển ngay</button>';
}

// Việc làm tương tự (HTML)
$similar_html = '';
foreach ($similar as $s) {
    $similar_html .= '
        <a class="jd-sim" href="Chi_tiet_viec_lam.php?id=' . (int)$s['job_id'] . '">
            <div class="jd-sim-logo">' . company_logo_html($s['logo_path'], $s['company_name']) . '</div>
            <div class="jd-sim-info">
                <b>' . h($s['title']) . '</b>
                <span class="jd-sim-company">' . h($s['company_name']) . '</span>
                <span class="jd-sim-meta">💰 ' . h(salary_text($s['salary_min'], $s['salary_max'], $s['salary_currency'])) . ' · 📍 ' . h($s['work_location']) . '</span>
            </div>
        </a>';
}
if ($similar_html === '') {
    $similar_html = '<p class="jd-muted" style="text-align:center;padding:16px 0;">Chưa có việc làm tương tự</p>';
}

// Tên + ảnh đại diện trên thanh header (lấy từ hồ sơ, giống các trang khác)
$hdr_name   = (string)($profile['full_name'] ?? ($_SESSION['fullname'] ?? ($_SESSION['username'] ?? '')));
$hdr_avatar = '../Trang_chu/images/avartar.png';
if (!empty($profile['avatar_path'])) {
    $rel = ltrim(str_replace('\\', '/', trim((string)$profile['avatar_path'])), '/');
    if ($rel !== '' && strpos($rel, '..') === false && is_file(__DIR__ . '/../Trang_nguoi_dung/' . $rel)) {
        $hdr_avatar = '../Trang_nguoi_dung/' . $rel;
    }
}

// Điền sẵn form ứng tuyển
$prefill_name  = h($profile['full_name'] ?? ($_SESSION['fullname'] ?? ''));
$prefill_phone = h($profile['phone'] ?? '');
$prefill_email = h($user_email);

// Thông báo sau khi ứng tuyển (do Ung_tuyen.php gửi về)
$flash_html = '';
if (!empty($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $ok = ($f['type'] ?? '') === 'ok';
    $flash_html = '<div class="jd-flash ' . ($ok ? 'ok' : 'err') . '">' . ($ok ? '✅ ' : '⚠️ ') . h($f['msg'] ?? '')
                . ($ok ? ' <a href="../Trang_nguoi_dung/vieclamdaungtuyen.php">Xem việc đã ứng tuyển →</a>' : '') . '</div>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - <?= $company ?> | Việc Làm Tốt</title>
    <link rel="stylesheet" href="Chi_tiet_viec_lam.css">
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

<!-- ===== HEADER ===== -->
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
        <?php if(isset($_SESSION['username'])){ ?>
            <div class="user-menu">
                <a href="#" class="icon-btn" title="Thông báo" aria-label="Thông báo"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></a>
                <a href="#" class="icon-btn" title="Tin nhắn" aria-label="Tin nhắn"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.7-.8L3 21l1.9-5.1A8.4 8.4 0 1 1 21 11.5z"/></svg></a>
                <div class="profile-box">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="<?= h($hdr_avatar) ?>" class="avatar" alt="" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                        <span style="color: #1B435B; font-weight: 600; font-size: 14px;"><?= h($hdr_name) ?></span>
                    </div>
                    <span class="arrow">▼</span>
                    <div class="dropdown-menu">
                        <a href="../Trang_nguoi_dung/hosocanhan.php">Hồ sơ cá nhân</a>
                        <a href="../Trang_nguoi_dung/cv.php">CV của tôi</a>
                        <a href="../Trang_nguoi_dung/vieclamdaungtuyen.php">Việc đã ứng tuyển</a>
                        <a href="../sign_in/log_out.php" class="logout-btn">Đăng xuất</a>
                    </div>
                </div>
            </div>
        <?php }else{ ?>
            <a href="../sign_in/register.php" class="register-box">Đăng ký</a>
            <a href="../sign_in/index.php" class="login-box">Đăng nhập</a>
        <?php } ?>
        <a href="../Trang_nha_tuyen_dung/index.php" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
    </div>
</header>

<!-- ===== DẢI ĐẦU TRANG ===== -->
<section class="jd-hero">
    <div class="jd-hero-inner">
        <div class="jd-crumb">
            <a href="../Trang_chu/Trang_chu.php">Trang chủ</a> <span>›</span>
            <a href="../Trang_tim_kiem_viec_lam/index.php">Việc làm</a> <span>›</span>
            <b><?= $title ?></b>
        </div>
    </div>
    <svg class="jd-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,50 C240,100 480,10 720,40 C960,70 1200,100 1440,45 L1440,90 L0,90 Z" fill="#f3f6f8"/></svg>
</section>

<div class="jd-wrap">

    <?= $flash_html ?>

    <!-- Thẻ tiêu đề việc làm -->
    <div class="jd-top">
        <div class="jd-logo"><?= $logo_html ?></div>

        <div class="jd-title-block">
            <h1><?= $title ?></h1>
            <div class="jd-company">🏢 <?= $company ?></div>
            <div class="jd-tags">
                <span class="tag-money">💰 <?= $salary_txt ?></span>
                <span>📍 <?= $area ?></span>
                <span>🕒 <?= $work_type ?></span>
                <span>📂 <?= $category ?></span>
            </div>
        </div>

        <div class="jd-actions">
            <?= $apply_btn ?>
            <button type="button" class="jd-share-btn" onclick="copyLink(this)">🔗 Sao chép liên kết</button>
        </div>
    </div>

    <!-- 4 thông tin nhanh -->
    <div class="jd-facts">
        <div class="jd-fact">
            <div class="jd-fact-ico c1">💰</div>
            <div><span>Mức lương</span><b><?= $salary_txt ?></b></div>
        </div>
        <div class="jd-fact">
            <div class="jd-fact-ico c2">📍</div>
            <div><span>Địa điểm</span><b><?= $area ?></b></div>
        </div>
        <div class="jd-fact">
            <div class="jd-fact-ico c3">⏰</div>
            <div><span>Hạn nộp hồ sơ</span><b><?= $deadline_txt ?> <?= $deadline_badge ?></b></div>
        </div>
        <div class="jd-fact">
            <div class="jd-fact-ico c4">🕒</div>
            <div><span>Loại hình</span><b><?= $work_type ?></b></div>
        </div>
    </div>

    <div class="jd-grid">

        <!-- Cột nội dung -->
        <div class="jd-main">
            <section class="jd-box">
                <h2><i>📋</i> Mô tả công việc</h2>
                <?= $desc_html ?>
            </section>

            <section class="jd-box">
                <h2><i>🎯</i> Yêu cầu ứng viên</h2>
                <?= $req_html ?>
            </section>

            <section class="jd-box">
                <h2><i>🎁</i> Quyền lợi được hưởng</h2>
                <?= $benefit_html ?>
            </section>

            <section class="jd-box">
                <h2><i>🏢</i> Thông tin công ty</h2>
                <div class="jd-company-card">
                    <div class="jd-company-logo"><?= $logo_html ?></div>
                    <div class="jd-company-info">
                        <h3><?= $company ?></h3>
                        <?= $company_desc_html ?>
                        <div class="jd-chips"><?= $contact_chips ?></div>
                        <div class="jd-company-actions">
                            <a href="<?= h($company_search_url) ?>" class="jd-link">Xem việc làm khác của công ty →</a>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Cột bên phải: chỉ còn việc làm tương tự (đã bỏ thẻ "Ứng tuyển vị trí này") -->
        <aside class="jd-side">
            <div class="jd-box jd-sim-box">
                <h2><i>✨</i> Việc làm tương tự</h2>
                <?= $similar_html ?>
            </div>
        </aside>
    </div>
</div>

<!-- Thanh ứng tuyển cố định trên điện thoại -->
<div class="jd-mobile-bar">
    <div>
        <b><?= $salary_txt ?></b>
        <span><?= $company ?></span>
    </div>
    <?= $apply_btn ?>
</div>

<!-- ===== FOOTER ===== -->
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
    <div class="copyright">© 2026 ViecLamTot. Build your career with us 🚀</div>
</footer>

<!-- ===== FORM ỨNG TUYỂN (cửa sổ nổi) ===== -->
<div class="modal" id="applyModal">
    <div class="modal-content">
        <button type="button" class="close-modal" onclick="closeApply()" aria-label="Đóng">&times;</button>

        <div class="modal-header">
            <div class="modal-ico">📨</div>
            <div>
                <h2>Ứng tuyển</h2>
                <div class="job-title"><?= $title ?> · <?= $company ?></div>
            </div>
        </div>

        <form id="applyForm" action="Ung_tuyen.php" method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
            <input type="hidden" name="job_id" value="<?= (int)$job['job_id'] ?>">

            <div class="form-group">
                <label>Họ và tên <span class="required">*</span></label>
                <input type="text" id="hoten" name="hoten" value="<?= $prefill_name ?>" placeholder="Nhập họ và tên">
                <div class="error-message" id="hoten-error">Vui lòng nhập họ và tên</div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Số điện thoại <span class="required">*</span></label>
                    <input type="text" id="phone" name="phone" value="<?= $prefill_phone ?>" placeholder="0901234567">
                    <div class="error-message" id="phone-error">Vui lòng nhập số điện thoại (10 số)</div>
                </div>
                <div class="form-group">
                    <label>Email (từ tài khoản)</label>
                    <input type="email" id="email" value="<?= $prefill_email ?>" readonly>
                </div>
            </div>

            <div class="form-group">
                <label>CV <span class="required">*</span></label>
                <label for="cv" class="file-drop" id="fileDrop">
                    <span class="file-ico">📎</span>
                    <span class="file-text" id="fileText">Bấm để chọn file CV từ máy của bạn</span>
                </label>
                <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx">
                <div class="help-text">Hỗ trợ .pdf, .doc, .docx, dung lượng dưới 5MB</div>
                <div class="error-message" id="cv-error">Vui lòng chọn file CV (PDF, DOC, DOCX)</div>
            </div>

            <div class="form-group">
                <label>Thư giới thiệu</label>
                <textarea name="thu" placeholder="Viết vài dòng giới thiệu về bản thân (điểm mạnh, điểm yếu)..."></textarea>
            </div>

            <div class="checkbox-group" id="agreeGroup">
                <input type="checkbox" id="agree">
                <label for="agree">Tôi đã đọc và đồng ý với <a href="#">"Thoả thuận sử dụng dữ liệu cá nhân"</a> của Nhà tuyển dụng</label>
            </div>
            <div class="error-message" id="agree-error">Vui lòng đồng ý với điều khoản để tiếp tục</div>

            <button type="submit" class="btn-submit" id="submitBtn">📨 Gửi ứng tuyển</button>
        </form>
    </div>
</div>

<script>
/* ---------- Mở / đóng form ứng tuyển ---------- */
function openApply() {
    document.getElementById("applyModal").classList.add("open");
    document.body.classList.add("no-scroll");
}
function closeApply() {
    document.getElementById("applyModal").classList.remove("open");
    document.body.classList.remove("no-scroll");
}
document.getElementById("applyModal").addEventListener("click", function (e) {
    if (e.target === this) closeApply();          // bấm ra ngoài để đóng
});
document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeApply();          // nhấn Esc để đóng
});

/* ---------- Kiểm tra dữ liệu ---------- */
function setError(id, show) {
    var group = document.getElementById(id).closest('.form-group');
    var msg = document.getElementById(id + '-error');
    if (show) { group.classList.add('error'); group.classList.remove('success'); msg.classList.add('show'); }
    else      { group.classList.remove('error'); group.classList.add('success'); msg.classList.remove('show'); }
    return !show;
}

function validateForm() {
    var ok = true;

    ok = setError('hoten', document.getElementById('hoten').value.trim() === '') && ok;

    var phone = document.getElementById('phone').value.trim();
    ok = setError('phone', !/^[0-9]{10}$/.test(phone)) && ok;

    // File CV
    var cv = document.getElementById('cv').files[0];
    var cvError = document.getElementById('cv-error');
    if (!cv) {
        cvError.textContent = 'Vui lòng chọn file CV (PDF, DOC, DOCX)';
        ok = setError('cv', true) && ok;
    } else if (!/\.(pdf|doc|docx)$/i.test(cv.name)) {
        cvError.textContent = 'Chỉ hỗ trợ file PDF, DOC, DOCX!';
        ok = setError('cv', true) && ok;
    } else if (cv.size > 5 * 1024 * 1024) {
        cvError.textContent = 'File quá lớn! Tối đa 5MB.';
        ok = setError('cv', true) && ok;
    } else {
        ok = setError('cv', false) && ok;
    }

    // Đồng ý điều khoản
    var agreeMsg = document.getElementById('agree-error');
    if (!document.getElementById('agree').checked) {
        agreeMsg.classList.add('show');
        ok = false;
    } else {
        agreeMsg.classList.remove('show');
    }

    if (!ok) {
        var firstErr = document.querySelector('#applyForm .error, #applyForm #agree-error.show');
        if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }

    // chống bấm gửi nhiều lần
    var btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.textContent = 'Đang gửi...';
    return true;
}

// Xóa báo lỗi khi người dùng nhập lại
document.querySelectorAll('#applyForm input, #applyForm select').forEach(function (el) {
    el.addEventListener('input', function () {
        var group = this.closest('.form-group');
        if (group) {
            group.classList.remove('error');
            var msg = group.querySelector('.error-message');
            if (msg) msg.classList.remove('show');
        }
    });
});
document.getElementById('agree').addEventListener('change', function () {
    document.getElementById('agree-error').classList.remove('show');
});

// Hiện tên file CV vừa chọn
document.getElementById('cv').addEventListener('change', function () {
    var drop = document.getElementById('fileDrop');
    var text = document.getElementById('fileText');
    if (this.files[0]) {
        text.textContent = this.files[0].name;
        drop.classList.add('has-file');
    } else {
        text.textContent = 'Bấm để chọn file CV từ máy của bạn';
        drop.classList.remove('has-file');
    }
});

/* ---------- Sao chép liên kết ---------- */
function copyLink(btn) {
    var url = window.location.href;
    var done = function () {
        var old = btn.textContent;
        btn.textContent = '✓ Đã sao chép';
        setTimeout(function () { btn.textContent = old; }, 1800);
    };
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(done);
    } else {
        var t = document.createElement('textarea');
        t.value = url; document.body.appendChild(t); t.select();
        document.execCommand('copy'); document.body.removeChild(t); done();
    }
}

/* ---------- Menu ---------- */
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

var profileBox = document.querySelector('.profile-box');
if (profileBox) {
    profileBox.addEventListener('click', function (e) {
        e.stopPropagation();
        this.querySelector('.dropdown-menu').classList.toggle('show');
    });
    document.addEventListener('click', function () {
        profileBox.querySelector('.dropdown-menu').classList.remove('show');
    });
}
</script>

</body>
</html>