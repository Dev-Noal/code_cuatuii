<?php 
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'connect.php'; 

$keyword      = isset($_GET['keyword']) ? mysqli_real_escape_string($conn, trim($_GET['keyword'])) : '';
$location     = isset($_GET['location']) ? mysqli_real_escape_string($conn, trim($_GET['location'])) : '';
$profession   = isset($_GET['profession']) ? mysqli_real_escape_string($conn, $_GET['profession']) : '';
$salary_range = isset($_GET['salary_range']) ? mysqli_real_escape_string($conn, $_GET['salary_range']) : '';

$limit = 10; 
$page  = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$where_clause = " WHERE 1=1"; 

if ($keyword != '') {
    $where_clause .= " AND (c.title LIKE '%$keyword%' OR IFNULL(n.company_name, '') LIKE '%$keyword%')";
}
if ($location != '') {
    $where_clause .= " AND c.work_area LIKE '%$location%'";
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

$sql = "SELECT c.job_id, c.title, c.salary, c.work_area, n.company_name 
        FROM Cong_viec c 
        LEFT JOIN Nha_tuyen_dung n ON c.employer_id = n.employer_id" 
        . $where_clause . 
        " ORDER BY c.job_id DESC 
        LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $sql);

function getPaginationUrl($p) {
    $params = $_GET;
    $params['page'] = $p;
    return "index.php?" . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả tìm kiếm - Việc Làm Tốt</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- ===== HEADER ===== -->
<header class="header">
    <div class="left">
        <div class="logo">
            <a href="../Trang_chu/Trang_chu.php">
                <img src="../Trang_chu/images/logo.png" style="height: 123px; width: 184px;">
            </a>
        </div>

        <ul class="navbar">
            <li class="nav-item">
                Công cụ <span>▼</span>
                <div class="dropdown">
                    <div>Viết CV</div>
                    <div>Tính lương</div>
                    <div>So sánh lương</div>
                </div>
            </li>
            <li class="nav-item">
                Việc làm <span>▼</span>
                <div class="dropdown">
                    <div>Việc làm IT</div>
                    <div>Việc làm Marketing</div>
                    <div>Việc làm Part-time</div>
                </div>
            </li>
            <li class="nav-item">
                Cẩm nang nghề nghiệp <span>▼</span>
                <div class="dropdown">
                    <div>Phỏng vấn</div>
                    <div>CV & Portfolio</div>
                    <div>Kỹ năng mềm</div>
                </div>
            </li>
        </ul>  
    </div>

    <div class="auth-buttons">
        <?php if(isset($_SESSION['username'])){ ?>
            <div class="user-menu">
                <a href="#" class="icon-btn">
                    <img src="../Trang_chu/images/bell.svg" alt="Thông báo">
                </a>
                <a href="#" class="icon-btn">
                    <img src="../Trang_chu/images/message.svg" alt="Tin nhắn">
                </a>
                <div class="profile-box" onclick="toggleDropdown()">
                    <?php if(isset($_SESSION['fullname'])): ?>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <img src="../Trang_chu/images/avartar.png" class="avartar" style="width: 40px; height: 40px; border-radius: 50%;">
                            <span style="color: #1B435B;"><?php echo $_SESSION['fullname']; ?></span>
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
        <a href="#" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
    </div>
</header>

<!-- ===== NỘI DUNG ===== -->
<div class="wrapper">
    <form action="index.php" method="GET">
        <input type="hidden" name="page" value="1">

        <div class="search-box">
            <input type="text" name="keyword" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="Vị trí tuyển dụng, Tên công ty">
            <div class="divider"></div>
            <input type="text" name="location" value="<?php echo htmlspecialchars($location); ?>" placeholder="Địa điểm"> 
            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> Tìm Kiếm
            </button>
        </div>

        <div class="main-layout">
            <aside class="sidebar-filter">
                <h3>Bộ lọc nâng cao</h3>
                
                <div class="filter-group-vertical">
                    <label>Ngành nghề</label>
                    <select name="profession">
                        <option value="">Tất cả ngành nghề</option>
                        <option value="Developer" <?php echo ($profession == 'Developer') ? 'selected' : ''; ?>>Developer</option>
                        <option value="Tester" <?php echo ($profession == 'Tester') ? 'selected' : ''; ?>>Tester</option>
                    </select>
                </div>

                <div class="filter-group-vertical">
                    <label>Mức lương</label>
                    <select name="salary_range">
                        <option value="">Tất cả mức lương</option>
                        <option value="under_1000" <?php echo ($salary_range == 'under_1000') ? 'selected' : ''; ?>>Dưới 1000 usd</option>
                        <option value="1000_2000" <?php echo ($salary_range == '1000_2000') ? 'selected' : ''; ?>>1000 - 2000 usd</option>
                        <option value="2000_3000" <?php echo ($salary_range == '2000_3000') ? 'selected' : ''; ?>>2000 - 3000 usd</option>
                        <option value="over_3000" <?php echo ($salary_range == 'over_3000') ? 'selected' : ''; ?>>Trên 3000 usd</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="apply-filter-btn">Áp dụng lọc</button>
                    <a href="index.php" class="clear-filter-btn">Xóa bộ lọc</a>
                </div>
            </aside>

            <div class="content-area">
                <div class="job-header">
                    <h2>Danh sách việc làm (Tìm thấy: <?php echo $total_rows; ?> kết quả)</h2>
                </div>

                <main class="job-list-vertical">
                    <?php if (mysqli_num_rows($result) > 0) {
                        while($row = mysqli_fetch_assoc($result)) { ?>
                            <div class="job-card">
                                <div class="job-info-left">
                                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                                    <p class="company"><?php echo !empty($row['company_name']) ? htmlspecialchars($row['company_name']) : "Chưa cập nhật"; ?></p>
                                    <div class="meta">
                                        <div>💰 <?php echo number_format($row['salary']); ?> USD</div>
                                        <div>📍 <?php echo htmlspecialchars($row['work_area']); ?></div>
                                    </div>
                                </div>
                                <a href="../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=<?php echo urlencode($row['job_id']); ?>" class="detail-btn">Chi tiết</a>
                            </div>
                        <?php }
                    } else { ?>
                        <div style='text-align:center; padding:50px; background:#fff; border-radius:16px;'>
                            <p>Không tìm thấy công việc nào phù hợp.</p>
                        </div>
                    <?php } ?>
                </main>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination-container">
                        <?php if ($page > 1): ?>
                            <a href="<?php echo getPaginationUrl($page - 1); ?>"><i class="fa-solid fa-angle-left"></i> Trước</a>
                        <?php else: ?>
                            <span class="disabled"><i class="fa-solid fa-angle-left"></i> Trước</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="<?php echo getPaginationUrl($i); ?>" class="<?php echo ($page == $i) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="<?php echo getPaginationUrl($page + 1); ?>">Sau <i class="fa-solid fa-angle-right"></i></a>
                        <?php else: ?>
                            <span class="disabled">Sau <i class="fa-solid fa-angle-right"></i></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-about">
            <img src="../Trang_chu/images/logo.png" style="height: 123px; width: 184px;">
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
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/phone.png"></span> 0353550454</li>
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/mail.png"></span> muongnguyen56@gmail.com</li>
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/map.png"></span> 170 An Dương Vương, TP. Quy Nhơn</li>
            </ul>
        </div>
        <div class="footer-media">
            <img src="../Trang_chu/images/mxh.png" style="height: 135px; width: 203px;">
        </div>
    </div>
    <div class="copyright">© 2026 ViecLamTot. Build your career with us 🚀</div>
</footer>

<!-- ===== JAVASCRIPT ===== -->
<script>
    function toggleDropdown() {
        document.getElementById('userDropdown').classList.toggle('show');
    }

    document.addEventListener('click', function(e) {
        const profileBox = document.querySelector('.profile-box');
        const dropdown = document.getElementById('userDropdown');
        if (profileBox && !profileBox.contains(e.target)) {
            dropdown.classList.remove('show');
        }
    });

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

    document.addEventListener('DOMContentLoaded', function() {
    const profileBox = document.querySelector('.profile-box');
    const dropdownMenu = document.querySelector('.dropdown-menu');
    
    if (profileBox && dropdownMenu) {
        // Click vào profile-box để toggle menu
        profileBox.addEventListener('click', function(e) {
            e.stopPropagation(); // Ngăn sự kiện lan ra ngoài
            this.classList.toggle('active');
        });
        
        // Click ra ngoài để đóng menu
        document.addEventListener('click', function(e) {
            if (!profileBox.contains(e.target)) {
                profileBox.classList.remove('active');
            }
        });
        
        // Click vào item trong menu thì đóng menu
        dropdownMenu.querySelectorAll('a').forEach(function(item) {
            item.addEventListener('click', function() {
                profileBox.classList.remove('active');
            });
        });
    }
});
</script>
</body>
</html>