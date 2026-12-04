<?php 
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'connect.php'; 

/* ================= NHẬN DỮ LIỆU TỪ URL ================= */
$keyword_raw      = isset($_GET['keyword'])      ? trim($_GET['keyword'])      : '';
$location_raw     = isset($_GET['location'])     ? trim($_GET['location'])     : '';
$profession_raw   = isset($_GET['profession'])   ? trim($_GET['profession'])   : '';
$salary_range     = isset($_GET['salary_range']) ? trim($_GET['salary_range']) : '';
$sort             = isset($_GET['sort'])         ? trim($_GET['sort'])         : 'suggest';

$keyword    = mysqli_real_escape_string($conn, $keyword_raw);
$location   = mysqli_real_escape_string($conn, $location_raw);
$profession = mysqli_real_escape_string($conn, $profession_raw);

/* ================= SẮP XẾP ================= */
$sort_map = [
    'suggest'     => 'c.job_id DESC',   // đề xuất: xếp xen kẽ giữa các công ty (xem bên dưới)
    'newest'      => 'c.job_id DESC',
    'salary_desc' => 'c.salary DESC, c.job_id DESC',
    'salary_asc'  => 'c.salary ASC, c.job_id DESC'
];
if (!isset($sort_map[$sort])) $sort = 'suggest';

/* ================= PHÂN TRANG ================= */
$limit = 10; 
$page  = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

/* ================= ĐỊA ĐIỂM: một thành phố có nhiều cách viết ================= */
$location_groups = [
    ['Hà Nội', 'Ha Noi', 'Hanoi'],
    ['Hồ Chí Minh', 'Ho Chi Minh', 'HCM', 'Sài Gòn', 'Sai Gon'],
    ['Đà Nẵng', 'Da Nang', 'Danang'],
    ['Quy Nhơn', 'Quy Nhon'],
];
$loc_terms = [$location_raw];
$loc_key = mb_strtolower($location_raw, 'UTF-8');
foreach ($location_groups as $group) {
    foreach ($group as $name) {
        if (mb_strtolower($name, 'UTF-8') === $loc_key) { $loc_terms = $group; break 2; }
    }
}

/* ================= ĐIỀU KIỆN LỌC ================= */
$where_clause = " WHERE 1=1"; 

if ($keyword != '') {
    $where_clause .= " AND (c.title LIKE '%$keyword%' OR IFNULL(n.company_name, '') LIKE '%$keyword%')";
}
if ($location_raw != '') {
    $conds = [];
    foreach ($loc_terms as $t) {
        $conds[] = "c.work_area LIKE '%" . mysqli_real_escape_string($conn, $t) . "%'";
    }
    $where_clause .= " AND (" . implode(' OR ', $conds) . ")";
}
if ($profession != '') {
    $where_clause .= " AND c.title LIKE '%$profession%'";
}
if ($salary_range != '') {
    if ($salary_range == 'under_1000') {
        $where_clause .= " AND c.salary < 1000";
    } elseif ($salary_range == '1000_2000') {
        $where_clause .= " AND c.salary BETWEEN 1000 AND 2000";
    } elseif ($salary_range == '2000_3000') {
        $where_clause .= " AND c.salary BETWEEN 2000 AND 3000";
    } elseif ($salary_range == 'over_3000') {
        $where_clause .= " AND c.salary > 3000";
    }
}

/* ================= ĐẾM TỔNG ================= */
$total_sql = "SELECT COUNT(c.job_id) as total FROM Cong_viec c LEFT JOIN Nha_tuyen_dung n ON c.employer_id = n.employer_id" . $where_clause;
$total_result = mysqli_query($conn, $total_sql);
$total_rows = 0;

if ($total_result) {
    $row_count = mysqli_fetch_assoc($total_result);
    $total_rows = $row_count['total'];
}

$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) $total_pages = 1;

if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

/* ================= LẤY DANH SÁCH ================= */
$sql_plain = "SELECT c.job_id, c.title, c.salary, c.work_area, n.company_name, n.logo 
        FROM Cong_viec c 
        LEFT JOIN Nha_tuyen_dung n ON c.employer_id = n.employer_id" 
        . $where_clause . 
        " ORDER BY " . $sort_map[$sort] . " 
        LIMIT $limit OFFSET $offset";

$result = false;

// "Đề xuất": mỗi công ty hiện 1 việc trước rồi mới tới việc thứ 2... (không dồn một công ty thành cả hàng)
if ($sort === 'suggest') {
    $sql_mix = "SELECT t.* FROM (
                    SELECT c.job_id, c.title, c.salary, c.work_area, n.company_name, n.logo,
                           ROW_NUMBER() OVER (PARTITION BY c.employer_id ORDER BY c.job_id DESC) AS rn
                    FROM Cong_viec c 
                    LEFT JOIN Nha_tuyen_dung n ON c.employer_id = n.employer_id" 
                    . $where_clause . "
                ) t 
                ORDER BY t.rn ASC, t.job_id DESC 
                LIMIT $limit OFFSET $offset";
    try {
        $result = mysqli_query($conn, $sql_mix);
    } catch (Throwable $e) {
        $result = false;   // MySQL/MariaDB cũ không có ROW_NUMBER → dùng truy vấn thường
    }
}

if (!$result) {
    $result = mysqli_query($conn, $sql_plain);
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
function selected($a, $b) { return $a === $b ? 'selected' : ''; }
function checked($a, $b)  { return $a === $b ? 'checked' : ''; }

$salary_labels = [
    'under_1000' => 'Dưới 1000 USD',
    '1000_2000'  => '1000 - 2000 USD',
    '2000_3000'  => '2000 - 3000 USD',
    'over_3000'  => 'Trên 3000 USD'
];

// Các bộ lọc đang bật (để hiện thành thẻ nhỏ, bấm × là bỏ)
$active_filters = [];
if ($keyword_raw != '')    $active_filters[] = ['Từ khóa: ' . $keyword_raw, buildUrl(['page' => 1], ['keyword'])];
if ($location_raw != '')   $active_filters[] = ['Địa điểm: ' . $location_raw, buildUrl(['page' => 1], ['location'])];
if ($profession_raw != '') $active_filters[] = ['Ngành: ' . $profession_raw, buildUrl(['page' => 1], ['profession'])];
if (isset($salary_labels[$salary_range])) $active_filters[] = ['Lương: ' . $salary_labels[$salary_range], buildUrl(['page' => 1], ['salary_range'])];

$professions = ['Developer', 'Tester', 'Data', 'DevOps', 'Business Analyst', 'Designer', 'Marketing', 'Kế toán', 'Kinh doanh', 'Nhân sự'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tìm kiếm việc làm - Việc Làm Tốt</title>
    <link rel="stylesheet" href="style.css">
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

<form action="index.php" method="GET">
    <input type="hidden" name="page" value="1">

    <!-- ===== KHU TÌM KIẾM ===== -->
    <section class="sr-hero">
        <div class="sr-hero-inner">
            <div class="sr-crumb"><a href="../Trang_chu/Trang_chu.php">Trang chủ</a> <span>›</span> Tìm kiếm việc làm</div>
            <h1>Tìm kiếm <em>việc làm</em> phù hợp với bạn</h1>
            <p class="sr-hero-sub">Hàng nghìn cơ hội từ các nhà tuyển dụng uy tín đang chờ bạn khám phá.</p>

            <div class="search-box">
                <input type="text" name="keyword" value="<?php echo htmlspecialchars($keyword_raw); ?>" placeholder="Vị trí tuyển dụng, Tên công ty">
                <div class="divider"></div>
                <input type="text" name="location" value="<?php echo htmlspecialchars($location_raw); ?>" placeholder="Địa điểm"> 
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
                <select name="profession" class="sr-select">
                    <option value="">Tất cả ngành nghề</option>
                    <?php foreach ($professions as $p) { ?>
                        <option value="<?php echo htmlspecialchars($p); ?>" <?php echo selected($profession_raw, $p); ?>><?php echo htmlspecialchars($p); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="sr-group">
                <label class="sr-label">Mức lương</label>
                <div class="sr-radios">
                    <label class="sr-radio"><input type="radio" name="salary_range" value="" <?php echo checked($salary_range, ''); ?>><span>Tất cả mức lương</span></label>
                    <label class="sr-radio"><input type="radio" name="salary_range" value="under_1000" <?php echo checked($salary_range, 'under_1000'); ?>><span>Dưới 1000 USD</span></label>
                    <label class="sr-radio"><input type="radio" name="salary_range" value="1000_2000" <?php echo checked($salary_range, '1000_2000'); ?>><span>1000 - 2000 USD</span></label>
                    <label class="sr-radio"><input type="radio" name="salary_range" value="2000_3000" <?php echo checked($salary_range, '2000_3000'); ?>><span>2000 - 3000 USD</span></label>
                    <label class="sr-radio"><input type="radio" name="salary_range" value="over_3000" <?php echo checked($salary_range, 'over_3000'); ?>><span>Trên 3000 USD</span></label>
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
                <?php if ($result && mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) { 
                        $company = !empty($row['company_name']) ? $row['company_name'] : 'Chưa cập nhật';
                        $detail  = "../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=" . urlencode($row['job_id']);
                ?>
                    <article class="sr-card">
                        <div class="sr-logo">
                            <?php if (!empty($row['logo'])) { ?>
                                <img src="../Trang_chu/images/<?php echo htmlspecialchars($row['logo']); ?>" alt="">
                            <?php } else { ?>
                                <span><?php echo htmlspecialchars(mb_strtoupper(mb_substr($company, 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
                            <?php } ?>
                        </div>

                        <div class="sr-info">
                            <h3><a href="<?php echo $detail; ?>"><?php echo htmlspecialchars($row['title']); ?></a></h3>
                            <div class="sr-company"><?php echo htmlspecialchars($company); ?></div>
                            <div class="sr-pills">
                                <span class="pill-money">💰 <?php echo number_format($row['salary']); ?> USD</span>
                                <span class="pill-place">📍 <?php echo htmlspecialchars($row['work_area']); ?></span>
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