<?php
include 'connect.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(isset($cauhinh['site_name']) ? $cauhinh['site_name'] : 'Hệ Thống Quản Trị') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">    
    <style>
        /* ================= CSS ADMIN HIỆN TẠI ================= */
        .table-container { width: 100%; overflow-x: auto; margin-top: 20px; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th, .admin-table td { padding: 15px; text-align: left; border-bottom: 1px solid #eaeaea; }
        .admin-table th { background-color: #f8f9fe; color: #666; font-weight: 600; font-size: 14px; }
        .admin-table td { font-size: 14px; color: #333; }
        .admin-table tr:hover { background-color: #f1f3f9; }

        .btn { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; font-size: 13px; color: white; transition: 0.3s; }
        .btn-primary { background-color: #4e73df; }
        .btn-primary:hover { background-color: #2e59d9; }
        .btn-danger { background-color: #e74a3b; }
        .btn-danger:hover { background-color: #be2617; }
        .btn-warning { background-color: #f6c23e; color: #fff; }
        .btn-warning:hover { background-color: #dfa821; }
        .header-action { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Roboto', Arial, sans-serif; }
        body { background-color: #f8f9fe; color: #333; }
        .dashboard-container { display: flex; height: 100vh; overflow: hidden; }

        /* Sidebar */
        .sidebar { width: 260px; background-color: #171d2b; color: #a0a5b1; display: flex; flex-direction: column; flex-shrink: 0; }
        .sidebar-header { padding: 20px; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); margin-bottom: 20px; }
        .sidebar-header .logo { width: 40px; height: 40px; background-color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #171d2b; font-size: 20px; }
        .sidebar-header .info h2 { color: #ffffff; font-size: 15px; font-weight: 500; margin-bottom: 4px; line-height: 1.3; }
        .sidebar-header .info p { font-size: 11px; color: #8b92a5; word-break: break-all; }
        .sidebar-menu { list-style: none; padding: 0 15px; }
        .sidebar-menu li { margin-bottom: 5px; }
        .sidebar-menu a { display: flex; align-items: center; text-decoration: none; color: #a0a5b1; padding: 12px 15px; border-radius: 8px; font-size: 14px; transition: all 0.3s ease; }
        .sidebar-menu a i { margin-right: 15px; font-size: 18px; width: 20px; text-align: center; }
        .sidebar-menu a:hover, .sidebar-menu li.active a { background-color: #262e45; color: #ffffff; }

        .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow-y: auto;}
        .content-area { padding: 30px; flex: 1; background-color: #ffffff; border-radius: 10px; margin: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }

        /* ================= CSS HEADER VÀ FOOTER MỚI ================= */
        .header { display:flex; justify-content:space-between; align-items:center; padding:15px 30px; background:white; border-bottom:1px solid #ddd; }
        .left { display:flex; align-items:center; gap:40px; }
        .navbar { display:flex; gap:30px; }
        .nav-item { position:relative; cursor:pointer; color:#1B435B; font-weight:600; font-size: 14px; }
        .dropdown { position:absolute; top:30px; left:0; width:180px; background:white; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.1); display:none; z-index: 1000; }
        .dropdown div { padding:12px; }
        .dropdown div:hover { background:#f5f5f5; color:green; }
        .nav-item:hover .dropdown { display:block; }
        
        .auth-buttons { display:flex; gap:15px; }
        .auth-buttons a { text-decoration:none; padding:10px 20px; border-radius:999px; font-weight:600; font-size: 13px;}
        .register-box { border:1px solid black; color:black; }
        .login-box { background:#1B435B; color:white; }
        .post-job { background:#00b14f; color:white; }

        .footer { width:100%; background:#1B435B; color:white; margin-top: auto; }
        .footer-content { display:grid; grid-template-columns:2fr 1fr 1fr; gap:40px; padding:50px 50px; background-image:url("images/banner.png"); background-size:cover; background-position:center; }
        .footer-about p { font-size:15px; line-height:1.6; color:#f5f5f5; }
        .footer-links h4 { margin-bottom:18px; font-size:18px; font-weight:700; color:white; }
        .footer-links ul { list-style:none; padding:0; }
        .footer-links li { margin-bottom:12px; display:flex; align-items:center; gap:10px; font-size:15px; }
        .footer-links a { text-decoration:none; color:white; transition:0.3s; }
        .footer-links a:hover { color:#00b14f; }
        .icon-placeholder-small { width:18px; height:18px; display:flex; align-items:center; justify-content:center; }
        .icon-placeholder-small img { width:100%; height:100%; object-fit:contain; }
        .copyright { text-align:center; padding:20px; background:#163547; border-top:1px solid rgba(255,255,255,0.1); font-size:14px; color:#ddd; }
    </style>
</head>
<body>

    <?php 
    $page = isset($_GET['page']) ? $_GET['page'] : 'tong-quan'; 
    ?>

    <div class="dashboard-container">
        
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo"><i class="fa-solid fa-layer-group"></i></div>
                <div class="info">
                    <h2><?= htmlspecialchars($cauhinh['site_name'] ?? 'HỆ THỐNG QUẢN TRỊ') ?></h2>
                    <p><?= htmlspecialchars($cauhinh['admin_email'] ?? 'Admin') ?></p>
                </div>
            </div>

            <ul class="sidebar-menu">
                <li class="<?= ($page == 'tong-quan') ? 'active' : '' ?>">
                    <a href="?page=tong-quan"><i class="fa-solid fa-border-all"></i> Tổng quan</a>
                </li>
                <li class="<?= ($page == 'nguoi-dung') ? 'active' : '' ?>">
                    <a href="?page=nguoi-dung"><i class="fa-regular fa-user"></i> Người dùng</a>
                </li>
                <li class="<?= ($page == 'viec-lam') ? 'active' : '' ?>">
                    <a href="?page=viec-lam"><i class="fa-solid fa-briefcase"></i> Việc làm</a>
                </li>
                <li class="<?= ($page == 'cong-ty') ? 'active' : '' ?>">
                    <a href="?page=cong-ty"><i class="fa-regular fa-building"></i> Công ty</a>
                </li>
                <li class="<?= ($page == 'ung-tuyen') ? 'active' : '' ?>">
                    <a href="?page=ung-tuyen"><i class="fa-solid fa-file-invoice"></i> Ứng tuyển</a>
                </li>
                <li class="<?= ($page == 'bao-cao') ? 'active' : '' ?>">
                    <a href="?page=bao-cao"><i class="fa-solid fa-chart-column"></i> Báo cáo</a>
                </li>
                <li class="<?= ($page == 'cai-dat') ? 'active' : '' ?>">
                    <a href="?page=cai-dat"><i class="fa-solid fa-gear"></i> Cài đặt hệ thống</a>
                </li>
            </ul>
        </aside>

        <div class="main-wrapper">
            
            <header class="header">
                <div class="left">
                    <div class="logo">
                        <img src="images/logo.png" style="height: 50px; width: auto;" alt="Logo" onerror="this.style.display='none'">
                        <i class="fa-solid fa-briefcase" style="font-size: 30px; color: #1B435B;"></i>
                    </div> 
                </div>
<div class="auth-buttons" style="align-items: center;">
    <div style="display: flex; align-items: center; gap: 10px; margin-right: 15px;">
        <img src="https://ui-avatars.com/api/?name=Admin&background=1B435B&color=fff" style="width: 35px; height: 35px; border-radius: 50%;" alt="Avatar">
        <span style="font-weight: bold; color: #1B435B; font-size: 14px;">Admin</span>
    </div>
    
    <a href="../sign_in/index.php" class="logout-box" style="text-decoration: none; color: #1B435B;">
        <i class="fa-solid fa-arrow-rotate-left"></i> Đăng xuất
    </a>
   
</div>
            </header>

            <main class="content-area">
                <?php
                switch ($page) {
                    case 'tong-quan':
                        if(file_exists('tong-quan.php')) { include 'tong-quan.php'; } 
                        else { echo "Chưa tạo file tong-quan.php"; }
                        break;
                    case 'nguoi-dung':
                        if(file_exists('quan_ly_nguoi_dung.php')) { include 'quan_ly_nguoi_dung.php'; }
                        else { echo "Chưa tạo file quan-ly-nguoi-dung.php"; }
                        break;
                    case 'them-nguoi-dung':
                        if(file_exists('them-nguoi-dung.php')) { include 'them-nguoi-dung.php'; }
                        else { echo "Lỗi: Không tìm thấy file them-nguoi-dung.php"; }
                        break;
                    case 'sua-nguoi-dung':
                        if(file_exists('sua-nguoi-dung.php')) { include 'sua-nguoi-dung.php'; }
                        else { echo "Lỗi: Không tìm thấy file sua-nguoi-dung.php"; }
                        break;
                    case 'viec-lam':
                        if(file_exists('quan-ly-viec-lam.php')) { include 'quan-ly-viec-lam.php'; }
                        else { echo "Chưa tạo file quan-ly-viec-lam.php"; }
                        break;
                    case 'them-viec-lam':
                        if(file_exists('them-viec-lam.php')) { include 'them-viec-lam.php'; }
                        else { echo "Lỗi: Không tìm thấy file them-viec-lam.php"; }
                        break;
                    case 'sua-viec-lam':
                        if(file_exists('sua-viec-lam.php')) { include 'sua-viec-lam.php'; }
                        else { echo "Lỗi: Không tìm thấy file sua-viec-lam.php"; }
                        break;
                    case 'cong-ty':
                        if(file_exists('quan-ly-cong-ty.php')) { include 'quan-ly-cong-ty.php'; }
                        else { echo "Chưa tạo file quan-ly-cong-ty.php"; }
                        break;
                    case 'sua-cong-ty':
                        if(file_exists('sua-cong-ty.php')) { include 'sua-cong-ty.php'; }
                        else { echo "Lỗi: Không tìm thấy file sua-cong-ty.php"; }
                        break;
                    case 'them-cong-ty':
                        if(file_exists('them-cong-ty.php')) { include 'them-cong-ty.php'; }
                        else { echo "Lỗi: Không tìm thấy file them-cong-ty.php"; }
                        break;
                    case 'ung-tuyen':
                        if(file_exists('quan-ly-ung-tuyen.php')) { include 'quan-ly-ung-tuyen.php'; }
                        else { echo "Chưa tạo file quan-ly-ung-tuyen.php"; }
                        break;
                    case 'bao-cao':
                        if(file_exists('bao-cao.php')) { include 'bao-cao.php'; }
                        else { echo "Chưa tạo file bao-cao.php"; }
                        break;
                    case 'cai-dat':
                        if(file_exists('cai-dat.php')) { include 'cai-dat.php'; }
                        else { echo "Chưa tạo file cai-dat.php"; }
                        break;
                    default:
                        echo "<h2>404 - Không tìm thấy trang</h2>";
                        break;
                }
                ?>
            </main>

            <footer class="footer">
                <div class="footer-content">
                    <div class="footer-about">
                        <p style="margin-top: 10px;">Nền tảng tìm kiếm việc làm hàng đầu</p>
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
                            <li><span class="icon-placeholder-small"><i class="fa-solid fa-phone"></i></span> 0353550454</li>
                            <li><span class="icon-placeholder-small"><i class="fa-solid fa-envelope"></i></span> muongnguyen56@gmail.com</li>
                            <li><span class="icon-placeholder-small"><i class="fa-solid fa-map-location-dot"></i></span> TP. Quy Nhơn, Bình Định</li>
                        </ul>
                    </div>
               </div>
                <div class="copyright">
                    © 2026 ViecLamTot. Build your career with us
                </div>
            </footer>

        </div>
    </div>

</body>
</html>