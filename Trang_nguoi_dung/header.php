<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'ViecLamTot' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* ================= RESET ================= */
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
        }
        body { 
            background: #F3F6F8; 
        }

        /* ========== HEADER SỬA LẠI GIỐNG TRANG CHỦ ========== */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            height: 80px;
            padding: 0 50px;
            background-color: white;
            border-bottom: 1px solid #e5e5e5;
            box-sizing: border-box;
        }

        .left {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .logo img {
            height: 100px !important;
            width: auto !important;
            display: block !important;
        }
        .navbar {
            display: flex;
            gap: 35px;
            align-items: center;
            background: transparent;
            padding: 0;
        }

        .nav-item {
            position: relative;
            cursor: pointer;
            color: #1B435B;
            font-weight: 600;
            font-size: 16px;
            padding: 8px 0;
        }

        .nav-item:hover {
            color: #00b14f;
        }

        .nav-item span {
            font-size: 12px;
            margin-left: 5px;
        }

        .dropdown {
            position: absolute;
            top: 120%;
            left: 0;
            background: white;
            border-radius: 10px;
            min-width: 180px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            display: none;
            z-index: 9999;
            padding: 8px 0;
        }

        .nav-item:hover .dropdown {
            display: block;
        }

        .dropdown div {
            padding: 10px 20px;
            cursor: pointer;
            color: #333;
            font-weight: 500;
        }

        .dropdown div:hover {
            background: #f5f5f5;
            color: #00b14f;
        }

        /* ===== AUTH BUTTONS ===== */
        .auth-buttons {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .auth-buttons a {
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        /* Nút Post Job */
        .post-job {
            padding: 8px 18px;
            border-radius: 40px;
            border: 1px solid #1B435B;
            background-color: rgba(217, 217, 217, 0.3);
            color: #1B435B;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .post-job:hover {
            background-color: #1B435B;
            color: white;
        }

        /* Nút Đăng ký */
        .register-box {
            padding: 8px 20px;
            border-radius: 40px;
            border: 1px solid #1B435B;
            background-color: white;
            color: #1B435B;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .register-box:hover {
            background-color: #1B435B;
            color: white;
        }

        /* Nút Đăng nhập */
        .login-box {
            padding: 8px 20px;
            border-radius: 40px;
            border: 1px solid #1B435B;
            background-color: #1B435B;
            color: white;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .login-box:hover {
            background-color: #0f2f42;
            border-color: #0f2f42;
        }

        /* ===== USER MENU ===== */
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-left: 30px;
        }

        .icon-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #F5F5F5;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s;
        }

        .icon-btn:hover {
            background: #e5e5e5;
        }

        .icon-btn img {
            width: 20px;
            height: 20px;
        }

        .profile-box {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px 5px 5px;
            border-radius: 30px;
            background: #F5F5F5;
            cursor: pointer;
            position: relative;
            transition: background 0.3s;
        }

        .profile-box:hover {
            background: #e5e5e5;
        }

        .profile-box .avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
        }

        .profile-box .user-name {
            font-size: 14px;
            font-weight: 600;
            color: #FFD700;
        }

        .profile-box .arrow {
            font-size: 10px;
            color: #666;
            margin-right: 0;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 110%;
            right: 0;
            background: white;
            border-radius: 12px;
            min-width: 200px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
            z-index: 9999;
            padding: 8px 0;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-menu a {
            display: block;
            padding: 10px 20px;
            color: #333;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .dropdown-menu a:hover {
            background: #f5f9ff;
            color: #00b14f;
        }

        .dropdown-menu .logout-btn {
            color: #e74c3c;
            border-top: 1px solid #eee;
        }

        .dropdown-menu .logout-btn:hover {
            background: #fef2f2;
            color: #e74c3c;
        }

        /* ================= BUTTON CHUNG ================= */
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
        }
        .btn-green { background: #00b14f; color: white; }

        /* ================= CARD CHUNG ================= */
        .card {
            background: white;
            margin: 30px;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card-title { font-size: 22px; font-weight: bold; margin-bottom: 20px; }

        /* ================= BADGE CHUNG ================= */
        .badge {
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: bold;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-danger  { background: #fee2e2; color: #b91c1c; }

        /* ================= PAGE HEADER CHUNG ================= */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px;
        }
        .page-title { color: #1B435B; margin: 0; }

        /* ================= RESPONSIVE ================= */
        @media (max-width: 1024px) {
            .header {
                padding: 0 20px;
            }
            .navbar {
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                height: auto;
                padding: 15px 20px;
                gap: 15px;
            }
            .left {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }
            .navbar {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
                padding: 0;
            }
            .auth-buttons {
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
            }
            .user-menu {
                margin-left: 0;
            }
            .logo img {
                margin-left: 0;
                height: 40px;
            }
        }
    </style>
 
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>
 
<header class="header">
    <div class="left">
        <div class="logo">
            <a href="../Trang_chu/Trang_chu.php">
                <img src="images/logo.png" style="height: 50px; width: auto;" alt="Logo">
            </a>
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
        <?php if(isset($_SESSION['username'])){ ?>
            <!-- Đã đăng nhập -->
            <div class="user-menu">
                <a href="#" class="icon-btn">
                    <img src="images/bell.svg" alt="Thông báo">
                </a>
                <a href="#" class="icon-btn">
                    <img src="images/message.svg" alt="Tin nhắn">
                </a>
                <div class="profile-box" onclick="toggleDropdown()">
                    <img src="images/avatar.png" class="avatar" alt="avartar">
                    <span class="user-name"><?php echo $_SESSION['fullname'] ?? 'User'; ?></span>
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
            <!-- Chưa đăng nhập -->
            <a href="../sign_in/register.php" class="register-box">Đăng ký</a>
            <a href="../sign_in/index.php" class="login-box">Đăng nhập</a>
        <?php } ?>
        <a href="#" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
    </div>
</header>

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

    // Dropdown navbar - sử dụng hover thay vì click
    document.querySelectorAll(".nav-item").forEach(item => {
        item.addEventListener("mouseenter", function(e) {
            document.querySelectorAll(".nav-item").forEach(i => i.classList.remove("active"));
            this.classList.add("active");
        });
    });

    document.querySelectorAll(".nav-item").forEach(item => {
        item.addEventListener("mouseleave", function(e) {
            this.classList.remove("active");
        });
    });
</script>

<!-- NỘI DUNG TRANG -->