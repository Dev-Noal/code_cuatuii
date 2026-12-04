<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "../sign_in/db.php";

/* ================= LẤY JOB THEO ID ================= */
$job_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

// Nếu không có ID, lấy job_id đầu tiên
if (empty($job_id)) {
    $first_sql = "SELECT job_id FROM Cong_viec LIMIT 1";
    $first_result = $conn->query($first_sql);
    if ($first_result && $first_result->num_rows > 0) {
        $first_row = $first_result->fetch_assoc();
        $job_id = $first_row['job_id'];
    } else {
        echo "❌ Không có công việc nào trong database!";
        echo "<br><a href='../Trang_tim_kiem_viec_lam/index.php'>Quay lại trang tìm kiếm</a>";
        exit();
    }
}

$sql = "SELECT c.*, n.company_name, n.phone, n.company_desscription, n.logo
        FROM Cong_viec c 
        LEFT JOIN Nha_tuyen_dung n ON c.employer_id = n.employer_id 
        WHERE c.job_id = '$job_id'";

$result = $conn->query($sql);

if ($result->num_rows == 0) {
    echo "❌ Không tìm thấy công việc với ID: " . htmlspecialchars($job_id);
    echo "<br><a href='../Trang_tim_kiem_viec_lam/index.php'>Quay lại trang tìm kiếm</a>";
    exit();
}

$row = $result->fetch_assoc();

/* ================= HÀM HỖ TRỢ ================= */
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Biến đoạn văn nhiều dòng thành danh sách gạch đầu dòng cho dễ đọc
function text_to_html($text, $empty = 'Đang cập nhật...') {
    $text = trim((string)$text);
    if ($text === '') return '<p class="jd-muted">' . h($empty) . '</p>';

    $lines = preg_split('/\r\n|\r|\n/', $text);
    $lines = array_values(array_filter(array_map('trim', $lines), function ($l) { return $l !== ''; }));

    if (count($lines) === 1) return '<p>' . h($lines[0]) . '</p>';

    $html = '';
    $in_list = false;
    foreach ($lines as $line) {
        // dòng kết thúc bằng ":" → tiêu đề nhỏ
        if (mb_substr($line, -1, 1, 'UTF-8') === ':') {
            if ($in_list) { $html .= '</ul>'; $in_list = false; }
            $html .= '<p class="jd-sub">' . h($line) . '</p>';
            continue;
        }
        // bỏ ký hiệu đầu dòng (-, •, *, 1.)
        $clean = preg_replace('/^([-•*+·]+\s*|\d+[\.\)]\s+)/u', '', $line);
        if (!$in_list) { $html .= '<ul class="jd-list">'; $in_list = true; }
        $html .= '<li>' . h($clean) . '</li>';
    }
    if ($in_list) $html .= '</ul>';
    return $html;
}

/* ================= DỮ LIỆU HIỂN THỊ ================= */
$title        = h($row['title'] ?? 'Không xác định');
$company      = h($row['company_name'] ?? 'Chưa cập nhật');
$area         = h($row['work_area'] ?? 'Chưa cập nhật');
$salary_txt   = isset($row['salary']) ? number_format($row['salary']) . ' USD' : 'Thỏa thuận';
$working_time = !empty($row['working_time']) ? h($row['working_time']) : 'Đang cập nhật';
$phone        = !empty($row['phone']) ? h($row['phone']) : 'Chưa cập nhật';

$desc_html         = text_to_html($row['description'] ?? '');
$req_html          = text_to_html($row['requirement'] ?? '', 'Đang cập nhật');
$company_desc_html = text_to_html($row['company_desscription'] ?? '', 'Đang cập nhật');

// Hạn nộp + số ngày còn lại
$deadline_txt   = 'Chưa cập nhật';
$deadline_badge = '';
if (!empty($row['deadline']) && $row['deadline'] !== '0000-00-00') {
    $ts = strtotime($row['deadline'] . ' 23:59:59');
    if ($ts) {
        $deadline_txt = date('d/m/Y', $ts);
        $days = (int)ceil(($ts - time()) / 86400);
        if ($days >= 0) {
            $deadline_badge = '<span class="jd-badge ok">Còn ' . $days . ' ngày</span>';
        } else {
            $deadline_badge = '<span class="jd-badge off">Đã hết hạn</span>';
        }
    }
}

// Logo công ty (không có thì hiện chữ cái đầu)
$logo_html = '<span class="jd-logo-letter">' . h(mb_strtoupper(mb_substr($row['company_name'] ?? 'C', 0, 1, 'UTF-8'), 'UTF-8')) . '</span>';
if (!empty($row['logo'])) {
    $logo_html = '<img src="../Trang_chu/images/' . h($row['logo']) . '" alt="Logo ' . $company . '">';
}

// Link xem thêm việc của công ty
$company_search_url = '../Trang_tim_kiem_viec_lam/index.php?keyword=' . urlencode($row['company_name'] ?? '');

// Nút ứng tuyển: phải đăng nhập mới ứng tuyển được
$is_logged = isset($_SESSION['user_id']);
if ($is_logged) {
    $apply_btn = '<button type="button" class="jd-apply-btn" onclick="openApply()">📨 Ứng tuyển ngay</button>';
} else {
    $apply_btn = '<a href="../sign_in/index.php" class="jd-apply-btn">🔐 Đăng nhập để ứng tuyển</a>';
}

/* ================= VIỆC LÀM TƯƠNG TỰ ================= */
$area_esc = mysqli_real_escape_string($conn, $row['work_area'] ?? '');
$sal      = (float)($row['salary'] ?? 0);
$sql_sim  = "SELECT c.job_id, c.title, c.work_area, c.salary, n.company_name, n.logo
             FROM Cong_viec c
             LEFT JOIN Nha_tuyen_dung n ON c.employer_id = n.employer_id
             WHERE c.job_id != '$job_id'
             ORDER BY (c.work_area = '$area_esc') DESC, ABS(c.salary - $sal) ASC, c.job_id DESC
             LIMIT 6";
$res_sim = $conn->query($sql_sim);

$similar_html = '';
if ($res_sim && $res_sim->num_rows > 0) {
    while ($s = $res_sim->fetch_assoc()) {
        $s_company = $s['company_name'] ?? 'Chưa cập nhật';
        $s_logo = !empty($s['logo'])
            ? '<img src="../Trang_chu/images/' . h($s['logo']) . '" alt="">'
            : '<span>' . h(mb_strtoupper(mb_substr($s_company, 0, 1, 'UTF-8'), 'UTF-8')) . '</span>';
        $similar_html .= '
        <a class="jd-sim" href="Chi_tiet_viec_lam.php?id=' . urlencode($s['job_id']) . '">
            <div class="jd-sim-logo">' . $s_logo . '</div>
            <div class="jd-sim-info">
                <b>' . h($s['title']) . '</b>
                <span class="jd-sim-company">' . h($s_company) . '</span>
                <span class="jd-sim-meta">💰 ' . number_format($s['salary']) . ' USD · 📍 ' . h($s['work_area']) . '</span>
            </div>
        </a>';
    }
} else {
    $similar_html = '<p class="jd-muted" style="text-align:center;padding:16px 0;">Chưa có việc làm tương tự</p>';
}

$prefill_name  = isset($_SESSION['fullname']) ? h($_SESSION['fullname']) : '';
$prefill_email = isset($_SESSION['email']) ? h($_SESSION['email']) : '';
$prefill_phone = isset($_SESSION['phone']) ? h($_SESSION['phone']) : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - <?= $company ?> | Việc Làm Tốt</title>
    <link rel="stylesheet" href="Chi_tiet_viec_lam.css">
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
                <a href="#" class="icon-btn"><img src="../Trang_chu/images/bell.png" alt="Thông báo"></a>
                <a href="#" class="icon-btn"><img src="../Trang_chu/images/messenger.png" alt="Tin nhắn"></a>
                <div class="profile-box">
                    <?php if(isset($_SESSION['fullname'])): ?>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <img src="../Trang_chu/images/avartar.png" class="avatar" style="width: 36px; height: 36px; border-radius: 50%;">
                            <span style="color: #1B435B; font-weight: 600; font-size: 14px;"><?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                        </div>
                    <?php endif; ?>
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

    <!-- Thẻ tiêu đề việc làm -->
    <div class="jd-top">
        <div class="jd-logo"><?= $logo_html ?></div>

        <div class="jd-title-block">
            <h1><?= $title ?></h1>
            <div class="jd-company">🏢 <?= $company ?></div>
            <div class="jd-tags">
                <span class="tag-money">💰 <?= $salary_txt ?></span>
                <span>📍 <?= $area ?></span>
                <span>🕒 <?= $working_time ?></span>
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
            <div><span>Thời gian làm việc</span><b><?= $working_time ?></b></div>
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
                <h2><i>🏢</i> Thông tin công ty</h2>
                <div class="jd-company-card">
                    <div class="jd-company-logo"><?= $logo_html ?></div>
                    <div class="jd-company-info">
                        <h3><?= $company ?></h3>
                        <?= $company_desc_html ?>
                        <div class="jd-company-actions">
                            <span class="jd-phone">📞 Liên hệ: <?= $phone ?></span>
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
            <input type="hidden" name="job_id" value="<?= h($row['job_id'] ?? '') ?>">

            <div class="form-group">
                <label>Họ và tên <span class="required">*</span></label>
                <input type="text" id="hoten" name="hoten" value="<?= $prefill_name ?>" placeholder="Nhập họ và tên">
                <div class="error-message" id="hoten-error">Vui lòng nhập họ và tên</div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" value="<?= $prefill_email ?>" placeholder="email@example.com">
                    <div class="error-message" id="email-error">Vui lòng nhập email hợp lệ</div>
                </div>
                <div class="form-group">
                    <label>Số điện thoại <span class="required">*</span></label>
                    <input type="text" id="phone" name="phone" value="<?= $prefill_phone ?>" placeholder="0901234567">
                    <div class="error-message" id="phone-error">Vui lòng nhập số điện thoại (10 số)</div>
                </div>
            </div>

            <div class="form-group">
                <label>Địa điểm làm việc mong muốn <span class="required">*</span></label>
                <select id="diadiem" name="diadiem">
                    <option value="">-- Chọn địa điểm --</option>
                    <option value="Hồ Chí Minh">Hồ Chí Minh</option>
                    <option value="Hà Nội">Hà Nội</option>
                    <option value="Đà Nẵng">Đà Nẵng</option>
                    <option value="Bình Định">Bình Định</option>
                </select>
                <div class="error-message" id="diadiem-error">Vui lòng chọn địa điểm làm việc</div>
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

    var email = document.getElementById('email').value.trim();
    ok = setError('email', !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) && ok;

    var phone = document.getElementById('phone').value.trim();
    ok = setError('phone', !/^[0-9]{10}$/.test(phone)) && ok;

    ok = setError('diadiem', document.getElementById('diadiem').value === '') && ok;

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