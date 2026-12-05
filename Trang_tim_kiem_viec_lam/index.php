<?php 
session_start();
include 'connect.php';   // kết nối PDO + các hàm dùng chung (h, salary_text, ...)

/* ================= NHẬN DỮ LIỆU TỪ URL ================= */
$keyword  = trim($_GET['keyword']  ?? '');
$location = trim($_GET['location'] ?? '');
$category = trim($_GET['category'] ?? '');     // tên danh mục nghề (bảng danh_muc_nghe)
$jobtype  = trim($_GET['jobtype']  ?? '');     // tên loại hình (bảng loai_hinh_lam_viec)
$salary   = trim($_GET['salary']   ?? '');     // dạng "min-max" (VND/tháng)
$sort     = trim($_GET['sort']     ?? 'suggest');
$page     = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;

// Các mức lương để lọc (VND/tháng)
$salary_options = [
    '0-10000000'            => 'Dưới 10 triệu',
    '10000000-20000000'     => '10 - 20 triệu',
    '20000000-30000000'     => '20 - 30 triệu',
    '30000000-999999999999' => 'Trên 30 triệu',
];

// Cách sắp xếp
$sort_map = [
    'suggest'     => 'j.job_id DESC',   // đề xuất: xếp xen kẽ giữa các công ty (xem bên dưới)
    'newest'      => 'j.job_id DESC',
    'salary_desc' => 'COALESCE(j.salary_max, j.salary_min) DESC, j.job_id DESC',
    'salary_asc'  => 'COALESCE(j.salary_min, j.salary_max) ASC, j.job_id DESC',
];
if (!isset($sort_map[$sort])) $sort = 'suggest';

// work_location là chữ nhập tay (VD: "TP. Hồ Chí Minh", "Quy Nhơn, Bình Định")
// nên một thành phố được tìm theo nhiều cách viết.
$location_groups = [
    ['Hà Nội', 'Ha Noi', 'Hanoi'],
    ['Hồ Chí Minh', 'Ho Chi Minh', 'HCM', 'Sài Gòn', 'Sai Gon'],
    ['Đà Nẵng', 'Da Nang', 'Danang'],
    ['Quy Nhơn', 'Quy Nhon'],
];

$categories   = [];
$worktypes    = [];
$rows         = [];
$total_rows   = 0;
$total_pages  = 1;
$error_msg    = '';

try {
    $pdo = get_pdo();

    // Danh sách cho ô lọc bên trái
    $categories = $pdo->query("SELECT category_name FROM danh_muc_nghe ORDER BY category_name")->fetchAll(PDO::FETCH_COLUMN);
    $worktypes  = $pdo->query("SELECT work_type_name FROM loai_hinh_lam_viec ORDER BY work_type_id")->fetchAll(PDO::FETCH_COLUMN);

    /* ================= ĐIỀU KIỆN LỌC ================= */
    // Chỉ hiện tin đang tuyển (published) và chưa quá hạn nộp.
    $where  = ["j.job_status = 'published'", "(j.deadline IS NULL OR j.deadline >= CURDATE())"];
    $params = [];

    // Từ khóa: tìm theo tên vị trí hoặc tên công ty
    if ($keyword !== '') {
        $where[] = "(j.title LIKE :kw1 OR n.company_name LIKE :kw2)";
        $params[':kw1'] = '%' . like_escape($keyword) . '%';
        $params[':kw2'] = '%' . like_escape($keyword) . '%';
    }

    // Địa điểm
    if ($location !== '') {
        $loc_terms = [$location];
        $loc_key = mb_strtolower($location, 'UTF-8');
        foreach ($location_groups as $group) {
            foreach ($group as $name) {
                if (mb_strtolower($name, 'UTF-8') === $loc_key) { $loc_terms = $group; break 2; }
            }
        }
        $loc_conds = [];
        foreach ($loc_terms as $i => $term) {
            $loc_conds[] = "j.work_location LIKE :loc{$i}";
            $params[":loc{$i}"] = '%' . like_escape($term) . '%';
        }
        $where[] = '(' . implode(' OR ', $loc_conds) . ')';
    }

    // Danh mục nghề
    if ($category !== '') {
        $where[] = 'dm.category_name = :cat';
        $params[':cat'] = $category;
    }

    // Loại công việc: Toàn thời gian, Bán thời gian, Thực tập, Hợp đồng
    if ($jobtype !== '') {
        $where[] = 'lh.work_type_name = :wt';
        $params[':wt'] = $jobtype;
    }

    // Mức lương: tin được tính nếu khoảng lương của tin giao với khoảng chọn
    if ($salary !== '' && strpos($salary, '-') !== false) {
        list($smin, $smax) = array_map('floatval', explode('-', $salary, 2));
        $where[] = '(j.salary_max IS NULL OR j.salary_max >= :smin) AND (j.salary_min IS NULL OR j.salary_min <= :smax)';
        $params[':smin'] = $smin;
        $params[':smax'] = $smax;
    }

    $from = "FROM cong_viec j
             JOIN nha_tuyen_dung n      ON n.employer_id  = j.employer_id
             JOIN danh_muc_nghe dm      ON dm.category_id = j.category_id
             JOIN loai_hinh_lam_viec lh ON lh.work_type_id = j.work_type_id
             WHERE " . implode(' AND ', $where);

    /* ================= ĐẾM TỔNG ================= */
    $count_stmt = $pdo->prepare("SELECT COUNT(*) AS total $from");
    $count_stmt->execute($params);
    $total_rows  = (int)$count_stmt->fetch()['total'];
    $total_pages = max(1, (int)ceil($total_rows / $limit));

    if ($page > $total_pages) $page = $total_pages;
    $offset = ($page - 1) * $limit;

    /* ================= LẤY DANH SÁCH ================= */
    $cols = "j.job_id, j.title, j.salary_min, j.salary_max, j.salary_currency, j.work_location,
             n.company_name, n.logo_path, dm.category_name, lh.work_type_name";

    $sql_plain = "SELECT $cols $from ORDER BY " . $sort_map[$sort]
               . " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

    $done = false;

    // "Đề xuất": mỗi công ty hiện 1 việc trước rồi mới tới việc thứ 2... (không dồn một công ty thành cả hàng)
    // ROW_NUMBER cần MySQL 8+ hoặc MariaDB 10.2+ (XAMPP bản mới đều có)
    if ($sort === 'suggest') {
        try {
            $sql_mix = "SELECT t.* FROM (
                            SELECT $cols,
                                   ROW_NUMBER() OVER (PARTITION BY j.employer_id ORDER BY j.job_id DESC) AS rn
                            $from
                        ) t
                        ORDER BY t.rn ASC, t.job_id DESC
                        LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            $stmt = $pdo->prepare($sql_mix);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            $done = true;
        } catch (Throwable $e) {
            $done = false;   // MySQL/MariaDB cũ → dùng truy vấn thường
        }
    }

    if (!$done) {
        $stmt = $pdo->prepare($sql_plain);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    }

} catch (Throwable $e) {
    $error_msg = DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Không tải được danh sách việc làm.';
}

/* ================= TÊN + ẢNH ĐẠI DIỆN TRÊN HEADER ================= */
$hdr_name   = (string)($_SESSION['fullname'] ?? ($_SESSION['username'] ?? ''));
$hdr_avatar = '../Trang_chu/images/avartar.png';
if (isset($_SESSION['username']) || isset($_SESSION['user_id'])) {
    try {
        $pdo_h = get_pdo();
        if (isset($_SESSION['user_id']) && ctype_digit((string)$_SESSION['user_id'])) {
            $st = $pdo_h->prepare('SELECT full_name, avatar_path FROM ho_so_ung_vien WHERE user_id = ?');
            $st->execute([(int)$_SESSION['user_id']]);
        } else {
            $st = $pdo_h->prepare('SELECT h.full_name, h.avatar_path FROM ho_so_ung_vien h
                                   JOIN tai_khoan t ON t.user_id = h.user_id WHERE t.username = ?');
            $st->execute([$_SESSION['username']]);
        }
        $hrow = $st->fetch();
        if ($hrow) {
            if (!empty($hrow['full_name'])) $hdr_name = $hrow['full_name'];
            $rel = ltrim(str_replace('\\', '/', trim((string)$hrow['avatar_path'])), '/');
            if ($rel !== '' && strpos($rel, '..') === false && is_file(__DIR__ . '/../Trang_nguoi_dung/' . $rel)) {
                $hdr_avatar = '../Trang_nguoi_dung/' . $rel;
            }
        }
    } catch (Throwable $e) { /* lỗi DB thì giữ ảnh mặc định */ }
}

/* ================= HÀM HỖ TRỢ ================= */
// Tạo URL giữ nguyên bộ lọc hiện tại, đổi/bỏ vài tham số
function buildUrl($overrides = [], $remove = []) {
    $params = $_GET;
    foreach ($remove as $k) unset($params[$k]);
    foreach ($overrides as $k => $v) $params[$k] = $v;
    return "index.php" . (empty($params) ? "" : "?" . http_build_query($params));
}
function getPaginationUrl($p) { return buildUrl(['page' => $p]); }
function selected($a, $b) { return (string)$a === (string)$b ? 'selected' : ''; }
function checked($a, $b)  { return (string)$a === (string)$b ? 'checked' : ''; }

// Các bộ lọc đang bật (hiện thành thẻ nhỏ, bấm × là bỏ)
$active_filters = [];
if ($keyword  != '') $active_filters[] = ['Từ khóa: ' . $keyword, buildUrl(['page' => 1], ['keyword'])];
if ($location != '') $active_filters[] = ['Địa điểm: ' . $location, buildUrl(['page' => 1], ['location'])];
if ($category != '') $active_filters[] = ['Ngành: ' . $category, buildUrl(['page' => 1], ['category'])];
if ($jobtype  != '') $active_filters[] = ['Loại hình: ' . $jobtype, buildUrl(['page' => 1], ['jobtype'])];
if (isset($salary_options[$salary])) $active_filters[] = ['Lương: ' . $salary_options[$salary], buildUrl(['page' => 1], ['salary'])];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tìm kiếm việc làm - Việc Làm Tốt</title>
    <link rel="stylesheet" href="style.css">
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
                        <img src="<?php echo h($hdr_avatar); ?>" class="avatar" alt="" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                        <span style="color: #1B435B; font-weight: 600; font-size: 14px;"><?php echo h($hdr_name); ?></span>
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

<form action="index.php" method="GET">
    <input type="hidden" name="page" value="1">

    <!-- ===== KHU TÌM KIẾM ===== -->
    <section class="sr-hero">
        <div class="sr-hero-inner">
            <div class="sr-crumb"><a href="../Trang_chu/Trang_chu.php">Trang chủ</a> <span>›</span> Tìm kiếm việc làm</div>
            <h1>Tìm kiếm <em>việc làm</em> phù hợp với bạn</h1>
            <p class="sr-hero-sub">Hàng nghìn cơ hội từ các nhà tuyển dụng uy tín đang chờ bạn khám phá.</p>

            <div class="search-box">
                <input type="text" name="keyword" value="<?php echo h($keyword); ?>" placeholder="Vị trí tuyển dụng, Tên công ty">
                <div class="divider"></div>
                <input type="text" name="location" value="<?php echo h($location); ?>" placeholder="Địa điểm"> 
                <button type="submit" class="search-btn">
                    <img src="../Trang_chu/images/search_24dp_1F1F1F_FILL0_wght400_GRAD0_opsz24.png" alt="">
                    Tìm Kiếm
                </button>
            </div>

            <div class="hero-tags">
                <span>Gợi ý:</span>
                <a href="index.php?keyword=Developer">Developer</a>
                <a href="index.php?keyword=Marketing">Marketing</a>
                <a href="index.php?keyword=Kế toán">Kế toán</a>
                <a href="index.php?location=Đà Nẵng">Đà Nẵng</a>
                <a href="index.php?location=Hồ Chí Minh">Hồ Chí Minh</a>
            </div>
        </div>
        <svg class="sr-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,50 C240,100 480,10 720,40 C960,70 1200,100 1440,45 L1440,90 L0,90 Z" fill="#f3f6f8"/></svg>
    </section>

    <!-- ===== NỘI DUNG ===== -->
    <div class="sr-layout">

        <button type="button" class="sr-filter-toggle" onclick="document.querySelector('.sr-sidebar').classList.toggle('open')">☰ Bộ lọc</button>

        <!-- Cột lọc -->
        <aside class="sr-sidebar">
            <div class="sr-side-head">
                <h3>Bộ lọc nâng cao</h3>
            </div>

            <div class="sr-group">
                <label class="sr-label">Ngành nghề</label>
                <select name="category" class="sr-select">
                    <option value="">Tất cả ngành nghề</option>
                    <?php foreach ($categories as $c) { ?>
                        <option value="<?php echo h($c); ?>" <?php echo selected($category, $c); ?>><?php echo h($c); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="sr-group">
                <label class="sr-label">Loại hình công việc</label>
                <select name="jobtype" class="sr-select">
                    <option value="">Tất cả loại hình</option>
                    <?php foreach ($worktypes as $w) { ?>
                        <option value="<?php echo h($w); ?>" <?php echo selected($jobtype, $w); ?>><?php echo h($w); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="sr-group">
                <label class="sr-label">Mức lương (VND/tháng)</label>
                <div class="sr-radios">
                    <label class="sr-radio"><input type="radio" name="salary" value="" <?php echo checked($salary, ''); ?>><span>Tất cả mức lương</span></label>
                    <?php foreach ($salary_options as $val => $label) { ?>
                    <label class="sr-radio"><input type="radio" name="salary" value="<?php echo h($val); ?>" <?php echo checked($salary, $val); ?>><span><?php echo h($label); ?></span></label>
                    <?php } ?>
                </div>
            </div>

            
<div class="sr-actions">
                <button type="submit" class="sr-apply">Áp dụng lọc</button>
                <a href="index.php" class="sr-clear">Xóa bộ lọc</a>
            </div>
        </aside>

        <!-- Cột kết quả -->
        <section class="sr-results">

            <div class="sr-results-head">
                <h2>Tìm thấy <b><?php echo (int)$total_rows; ?></b> việc làm</h2>
                <div class="sr-sort">
                    <label for="sort">Sắp xếp:</label>
                    <select name="sort" id="sort" onchange="this.form.submit()">
                        <option value="suggest" <?php echo selected($sort, 'suggest'); ?>>Đề xuất</option>
                        <option value="newest" <?php echo selected($sort, 'newest'); ?>>Mới nhất</option>
                        <option value="salary_desc" <?php echo selected($sort, 'salary_desc'); ?>>Lương cao đến thấp</option>
                        <option value="salary_asc" <?php echo selected($sort, 'salary_asc'); ?>>Lương thấp đến cao</option>
                    </select>
                </div>
            </div>

            <?php if (!empty($active_filters)) { ?>
            <div class="sr-chips">
                <?php foreach ($active_filters as $f) { ?>
                    <a href="<?php echo htmlspecialchars($f[1]); ?>" class="sr-chip"><?php echo htmlspecialchars($f[0]); ?> <b>×</b></a>
                <?php } ?>
                <a href="index.php" class="sr-chip-clear">Xóa tất cả</a>
            </div>
            <?php } ?>

            <main class="sr-list">
                <?php if ($error_msg !== '') { ?>
                    <div class="sr-empty">
                        <div class="sr-empty-ico">⚠️</div>
                        <h3>Không tải được danh sách việc làm</h3>
                        <p><?php echo h($error_msg); ?></p>
                    </div>
                <?php } elseif (!empty($rows)) {
                    foreach ($rows as $row) {
                        $company = !empty($row['company_name']) ? $row['company_name'] : 'Chưa cập nhật';
                        $detail  = "../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=" . (int)$row['job_id'];
                ?>
                    <article class="sr-card">
                        <div class="sr-logo"><?php echo company_logo_html($row['logo_path'], $company); ?></div>

                        <div class="sr-info">
                            <h3><a href="<?php echo $detail; ?>"><?php echo h($row['title']); ?></a></h3>
                            <div class="sr-company"><?php echo h($company); ?> · <?php echo h($row['category_name']); ?></div>
                            <div class="sr-pills">
                                <span class="pill-money">💰 <?php echo h(salary_text($row['salary_min'], $row['salary_max'], $row['salary_currency'])); ?></span>
                                <span class="pill-place">📍 <?php echo h($row['work_location']); ?></span>
                                <span class="pill-type">🕒 <?php echo h($row['work_type_name']); ?></span>
                            </div>
                        </div>

                        <a href="<?php echo $detail; ?>" class="sr-btn">Xem chi tiết →</a>
                    </article>
                <?php }
                } else { ?>
                    <div class="sr-empty">
                        <div class="sr-empty-ico">🔍</div>
                        <h3>Không tìm thấy công việc phù hợp</h3>
                        <p>Hãy thử đổi từ khóa, bỏ bớt bộ lọc hoặc chọn địa điểm khác.</p>
                        <a href="index.php" class="sr-apply">Xem tất cả việc làm</a>
                    </div>
                <?php } ?>
            </main>

            <?php if ($total_pages > 1): ?>
            <nav class="sr-pagination">
                <?php if ($page > 1): ?>
                    <a href="<?php echo getPaginationUrl($page - 1); ?>">← Trước</a>
                <?php else: ?>
                    <span class="disabled">← Trước</span>
                <?php endif; ?>

                <?php
                $shown = [];
                for ($i = 1; $i <= $total_pages; $i++) {
                    if ($i == 1 || $i == $total_pages || abs($i - $page) <= 1) {
                        $shown[] = $i;
                    } elseif (end($shown) !== '...') {
                        $shown[] = '...';
                    }
                }
                foreach ($shown as $i) {
                    if ($i === '...') { echo '<span class="dots">…</span>'; }
                    else { ?>
                        <a href="<?php echo getPaginationUrl($i); ?>" class="<?php echo ($page == $i) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php }
                } ?>

                <?php if ($page < $total_pages): ?>
                    <a href="<?php echo getPaginationUrl($page + 1); ?>">Sau →</a>
                <?php else: ?>
                    <span class="disabled">Sau →</span>
                <?php endif; ?>
            </nav>
            <?php endif; ?>

        </section>
    </div>
</form>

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

<script>
    // menu trên cùng
    document.querySelectorAll(".nav-item").forEach(item => {
        item.addEventListener("click", function(e) {
            document.querySelectorAll(".nav-item").forEach(i => i.classList.remove("active"));
            this.classList.toggle("active");
            e.stopPropagation();
        });
    });
    document.addEventListener("click", function() {
        document.querySelectorAll(".nav-item").forEach(i => i.classList.remove("active"));
    });

    // menu hồ sơ (chỉ có khi đã đăng nhập)
    const profileBox = document.querySelector('.profile-box');
    if (profileBox) {
        profileBox.addEventListener('click', function(e) {
            e.stopPropagation();
            this.querySelector('.dropdown-menu').classList.toggle('show');
        });
        document.addEventListener('click', function() {
            profileBox.querySelector('.dropdown-menu').classList.remove('show');
        });
    }
</script>
</body>
</html>