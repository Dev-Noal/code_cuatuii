<?php
// 1. Khởi động hệ thống phiên làm việc (Session)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists("db.php")) {
    include_once "db.php";
} else {
    die("❌ Lỗi hệ thống: Không tìm thấy file db.php trong thư mục Trang_nha_tuyen_dung!");
}

mysqli_set_charset($conn, "utf8mb4");

$error = "";
if (isset($_POST['login'])) {
    $username = isset($_POST['username']) ? mysqli_real_escape_string($conn, trim($_POST['username'])) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (!empty($username) && !empty($password)) {
        $sql_login = "SELECT * FROM nha_tuyen_dung WHERE username = ?";
        $stmt_login = $conn->prepare($sql_login);
        $stmt_login->bind_param("s", $username);
        $stmt_login->execute();
        $result_login = $stmt_login->get_result();

        if ($result_login && $result_login->num_rows > 0) {
            $user = $result_login->fetch_assoc();
            if (password_verify($password, $user['password']) || $password === $user['password']) {
                $_SESSION['employer_id'] = $user['employer_id'];
                $_SESSION['company_name'] = $user['company_name'];
                header("Location: index.php");
                exit();
            } else {
                $error = "Mật khẩu đăng nhập không chính xác!";
            }
        } else {
            $sql_user = "SELECT * FROM nguoi_dung WHERE user_name = ?";
            $stmt_user = $conn->prepare($sql_user);
            $stmt_user->bind_param("s", $username);
            $stmt_user->execute();
            $result_user = $stmt_user->get_result();

            if ($result_user && $result_user->num_rows > 0) {
                $candidate = $result_user->fetch_assoc();
                if (password_verify($password, $candidate['password']) || $password === $candidate['password']) {
                    $_SESSION['user_id'] = $candidate['user_id'];
                    $_SESSION['username'] = $candidate['user_name'];
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Mật khẩu ứng viên không chính xác!";
                }
            } else {
                $error = "Tài khoản đăng nhập không tồn tại!";
            }
        }
    } else {
        $error = "Vui lòng nhập đầy đủ thông tin!";
    }
}

// 4. KIỂM TRA ĐĂNG NHẬP VÀ LẤY THÔNG TIN NHÀ TUYỂN DỤNG
if (isset($_SESSION['employer_id'])) {
    $employer_id = $_SESSION['employer_id'];

    $sql_employer = "SELECT company_name, logo FROM nha_tuyen_dung WHERE employer_id = '$employer_id'";
    $res_employer = mysqli_query($conn, $sql_employer);

    if ($res_employer && mysqli_num_rows($res_employer) > 0) {
        $row_emp = mysqli_fetch_assoc($res_employer);
        $ten_hien_thi = $row_emp['company_name'];
        // Lấy logo từ database, nếu không có thì dùng ảnh mặc định
        if (!empty($row_emp['logo']) && file_exists("images/" . $row_emp['logo'])) {
            $logo_hien_thi = "images/" . $row_emp['logo'];
        } else {
            $logo_hien_thi = "images/default-avatar.png";
        }
    } else {
        $ten_hien_thi = "Nhà tuyển dụng";
        $logo_hien_thi = "images/default-avatar.png";
    }
} else {
    header("Location: /Nhom_5_CNTT47E/sign_in/index.php");
    exit();
}

// 5. ĐẾM THÔNG BÁO
$sql_noti = "SELECT COUNT(*) as total FROM ung_tuyen 
             JOIN cong_viec ON ung_tuyen.job_id = cong_viec.job_id 
             WHERE cong_viec.employer_id = '$employer_id' AND ung_tuyen.status = 'Đang chờ'";
$res_noti = mysqli_query($conn, $sql_noti);
$so_thong_bao = 0;
if ($res_noti) {
    $row_noti = mysqli_fetch_assoc($res_noti);
    $so_thong_bao = $row_noti['total'];
}

// 6. THỐNG KÊ 4 Ô CARD
$thong_ke = ['posted' => 0, 'applied' => 0, 'expired' => 0, 'views' => 0];

// Card 1: Việc làm đã đăng
$res_posted = mysqli_query($conn, "SELECT COUNT(*) as total FROM cong_viec");
if ($res_posted) $thong_ke['posted'] = mysqli_fetch_assoc($res_posted)['total'];

// Card 2: Tổng số CV
$res_applied = mysqli_query($conn, "SELECT COUNT(*) as total FROM ung_tuyen");
if ($res_applied) $thong_ke['applied'] = mysqli_fetch_assoc($res_applied)['total'];

// Card 3: Tin hết hạn
$res_expired = mysqli_query($conn, "SELECT COUNT(*) as total FROM cong_viec WHERE employer_id = '$employer_id' AND deadline < CURDATE()");
if ($res_expired) $thong_ke['expired'] = mysqli_fetch_assoc($res_expired)['total'];

// 7. XỬ LÝ ĐĂNG TIN
$alert_msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_submit'])) {
    $title       = mysqli_real_escape_string($conn, $_POST['title']);
    $salary      = intval($_POST['salary']);
    $work_area   = mysqli_real_escape_string($conn, $_POST['work_area']);
    $working_time = mysqli_real_escape_string($conn, $_POST['working_time']);
    $deadline    = mysqli_real_escape_string($conn, $_POST['deadline']);
    $requirement = mysqli_real_escape_string($conn, $_POST['requirement']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    $count_job_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM cong_viec");
    $count_row = mysqli_fetch_assoc($count_job_query);
    $new_job_num = $count_row['total'] + 1;
    $job_id_new = 'JOB' . str_pad($new_job_num, 3, '0', STR_PAD_LEFT);

    if (!empty($title) && !empty($work_area)) {
        $sql_insert = "INSERT INTO cong_viec (job_id, title, salary, work_area, description, employer_id, working_time, requirement, deadline) 
                       VALUES ('$job_id_new', '$title', $salary, '$work_area', '$description', '$employer_id', '$working_time', '$requirement', '$deadline')";

        if (mysqli_query($conn, $sql_insert)) {
            $alert_msg = "<div class='alert-message alert-success'>🎉 Đăng tin tuyển dụng thành công! Mã công việc mới: <strong>$job_id_new</strong></div>";
            $thong_ke['posted'] += 1;
        } else {
            $alert_msg = "<div class='alert-message alert-danger'>❌ Lỗi hệ thống: " . mysqli_error($conn) . "</div>";
        }
    } else {
        $alert_msg = "<div class='alert-message alert-danger'>⚠️ Vui lòng nhập đầy đủ tiêu đề và địa điểm!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng tin tuyển dụng mới - Làm Việc Tốt</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- ===== HEADER GIỐNG TRANG CHỦ ===== -->
<header class="header">
    <div class="left">
        <div class="logo">
            <img src="images/logo.png" style="height: 123px; width: 184px;" alt="Logo">
        </div>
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
        <?php if(isset($_SESSION['employer_id']) || isset($_SESSION['user_id'])){ ?>
            <!-- Đã đăng nhập - Chỉ hiển thị tên và dropdown đăng xuất -->
            <div class="user-menu">
                <div class="profile-box" onclick="toggleDropdown()">
                    <span class="user-name"><?php echo htmlspecialchars($ten_hien_thi); ?></span>
                    <span class="arrow">▼</span>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="logout.php" class="logout-btn">🚪 Đăng xuất</a>
                    </div>
                </div>
            </div>
        <?php }else{ ?>
            <!-- Chưa đăng nhập -->
            <a href="../sign_in/register.php" class="register-box">Đăng ký</a>
            <a href="../sign_in/index.php" class="login-box">Đăng nhập</a>
        <?php } ?>
    </div>
</header>

<script>
function toggleDropdown() {
    const profileBox = document.querySelector('.profile-box');
    const dropdown = document.getElementById('userDropdown');
    profileBox.classList.toggle('active');
    dropdown.classList.toggle('show');
}

// Đóng dropdown khi click ra ngoài
document.addEventListener('click', function(e) {
    const profileBox = document.querySelector('.profile-box');
    const dropdown = document.getElementById('userDropdown');
    if (profileBox && !profileBox.contains(e.target)) {
        profileBox.classList.remove('active');
        dropdown.classList.remove('show');
    }
});

// Dropdown navbar - click để mở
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
</script>

<!-- ===== CONTAINER - SIDEBAR DÍNH CỨNG ===== -->
<div class="container">
    <!-- Sidebar bên trái -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>Làm Việc <span>Tốt.</span></h2>
        </div>
        <ul class="menu">
            <li class="home"><a href="http://localhost/CNTTk47Enhom5/Trang_chu/Trang_chu.php" target="_blank"><span class="icon">🏠</span> Trang chủ</a></li>
            <li class="dangtin active"><a href="index.php"><span class="icon">📝</span> Đăng tin tuyển dụng</a></li>
            <li class="ungvien"><a href="QLungvien.php"><span class="icon">👥</span> Quản lý Ứng viên</a></li>
        </ul>
    </div>

    <!-- Nội dung chính bên phải -->
    <main class="main">
        <div class="page-header">
            <div class="header-info">
                <h5>Nhà tuyển dụng</h5>
                <h1>Đăng tin tuyển dụng mới</h1>
            </div>
        </div>

        <?php echo $alert_msg; ?>
        <?php if (!empty($error)) echo "<div class='alert-message alert-danger'>$error</div>"; ?>

        <section class="Bangtong">
            <div class="card">
                <h4>Việc làm đã đăng</h4>
                <p><?php echo $thong_ke['posted']; ?></p>
            </div>
            <div class="card">
                <h4>Tổng số CV ứng viên</h4>
                <p><?php echo $thong_ke['applied']; ?></p>
            </div>
            <div class="card">
                <h4>Tin hết hạn</h4>
                <p><?php echo $thong_ke['expired']; ?></p>
            </div>
            <div class="card">
                <h4>Lượt xem tin</h4>
                <p><?php echo $thong_ke['views']; ?></p>
            </div>
        </section>

        <form action="" method="POST">
            <div class="form-section">
                <h3>📌 Thông tin chung công việc</h3>

                <div class="form-group">
                    <label for="title">Tiêu đề tuyển dụng <span>*</span></label>
                    <input type="text" id="title" name="title" placeholder="Ví dụ: Lập trình viên PHP Fullstack..." required>
                </div>

                <div class="form-group-row">
                    <div class="form-group">
                        <label for="salary">Mức lương (USD) <span>*</span></label>
                        <input type="number" id="salary" name="salary" placeholder="Ví dụ: 1800" required>
                    </div>
                    <div class="form-group">
                        <label for="work_area">Địa điểm làm việc <span>*</span></label>
                        <input type="text" id="work_area" name="work_area" placeholder="Ví dụ: Ha Noi..." required>
                    </div>
                </div>

                <div class="form-group-row">
                    <div class="form-group">
                        <label for="working_time">Hình thức làm việc</label>
                        <select id="working_time" name="working_time">
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Remote">Remote</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="deadline">Hạn nộp hồ sơ <span>*</span></label>
                        <input type="date" id="deadline" name="deadline" required>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3>📝 Nội dung chi tiết bài tuyển dụng</h3>

                <div class="form-group">
                    <label for="requirement">Yêu cầu ứng viên</label>
                    <textarea id="requirement" name="requirement" placeholder="- Tối thiểu 1 năm kinh nghiệm làm việc..."></textarea>
                </div>

                <div class="form-group">