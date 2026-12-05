<?php
// Lấy tên trang hiện tại để highlight menu active (nếu cần sau này)
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'ViecLamTot' ?></title>
 
    <style>
 
        /* ================= RESET ================= */
 
        * {
            box-sizing: border-box;
        }
 
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
 
        :root {
            --primary: #1B435B;
            --green: #00b14f;
            --border: #ddd;
            --text-sub: #64748b;
        }
 
        /* ================= HEADER ================= */
 
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 50px;
            background: white;
            border-bottom: 1px solid #ddd;
        }
 
        .left {
            display: flex;
            align-items: center;
            gap: 40px;
        }
 
        .logo-img {
            height: 80px;
        }
 
        .navbar {
            display: flex;
            gap: 30px;
        }
 
        .nav-item {
            position: relative;
            cursor: pointer;
            color: #1B435B;
            font-weight: 600;
        }
 
        .dropdown {
            position: absolute;
            top: 30px;
            left: 0;
            width: 180px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: none;
            z-index: 100;
        }
 
        .dropdown div {
            padding: 12px;
        }
 
        .dropdown div:hover {
            background: #f5f5f5;
            color: green;
        }
 
        .nav-item:hover .dropdown {
            display: block;
        }
 
        /* ================= AUTH BUTTONS ================= */
 
        .auth-buttons {
            display: flex;
            gap: 15px;
        }
 
        .auth-buttons a {
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 999px;
            font-weight: 600;
        }
 
        .register-box {
            border: 1px solid black;
            color: black;
        }
 
        .login-box {
            background: #1B435B;
            color: white;
        }
 
        .post-job {
            background: #00b14f;
            color: white;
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
 
        .btn-green {
            background: #00b14f;
            color: white;
        }
 
        /* ================= CARD CHUNG ================= */
 
        .card {
            background: white;
            margin: 30px;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
 
        .card-title {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 20px;
        }
 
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
 
        .page-title {
            color: #1B435B;
            margin: 0;
        }
 
        /* ================= RESPONSIVE ================= */
 
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
            }
            .left {
                flex-direction: column;
            }
            .navbar {
                flex-direction: column;
                align-items: center;
            }
        }
 
    </style>
 
    <?php
    // Cho phép từng trang thêm CSS riêng vào <head>
    if (isset($extra_css)) echo $extra_css;
    ?>
</head>
<body>
 
<header class="header">
 
    <div class="left">
 
        <div class="logo">
            <img src="images/logo.png" class="logo-img" alt="Logo">
        </div>
 
        <div class="navbar">
 
            <div class="nav-item">
                Công cụ ▼
                <div class="dropdown">
                    <div>Viết CV</div>
                    <div>Tính lương</div>
                    <div>So sánh lương</div>
                </div>
            </div>
 
            <div class="nav-item">
                Việc làm ▼
                <div class="dropdown">
                    <div>Việc làm IT</div>
                    <div>Việc làm Marketing</div>
                    <div>Việc làm Part-time</div>
                </div>
            </div>
 
            <div class="nav-item">
                Cẩm nang nghề nghiệp ▼
                <div class="dropdown">
                    <div>Phỏng vấn</div>
                    <div>CV & Portfolio</div>
                    <div>Kỹ năng mềm</div>
                </div>
            </div>
 
        </div>
 
    </div>
 
    <div class="auth-buttons">
        <a href="#" class="register-box">Đăng ký</a>
        <a href="#" class="login-box">Đăng nhập</a>
        <a href="#" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
    </div>
 
</header>