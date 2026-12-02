<?php
// --- 1. KẾT NỐI DATABASE ---
$host = "localhost";
$user = "root";
$pass = "";
$db   = "job_search";

try {
    $conn = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Lỗi kết nối: " . $e->getMessage());
}

// --- 2. XỬ LÝ HIGHLIGHT MENU ---
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống Quản lý</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #22c55e;
            --primary-hover: #16a34a;
            --bg: #f8fafc;
            --sidebar-bg: #ffffff;
            --text-main: #1e293b;
            --text-sub: #64748b;
            --white: #ffffff;
            --border: #e2e8f0;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg); color: var(--text-main); display: flex; min-height: 100vh; }

        /* --- SIDEBAR --- */
        .sidebar { width: 280px; background: var(--sidebar-bg); border-right: 1px solid var(--border); position: sticky; top: 0; height: 100vh; padding: 30px 20px; }
        .sidebar-logo { font-size: 22px; font-weight: 700; color: var(--primary); margin-bottom: 40px; padding-left: 15px; display: block; text-decoration: none; }
        .menu-item { display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; text-decoration: none; color: var(--text-sub); border-radius: 10px; transition: 0.3s; font-weight: 500; }
        .menu-item:hover { background: #f1f5f9; color: var(--primary); }
        .menu-item.active { background: #dcfce7; color: #166534; font-weight: 600; }
        .menu-item i { margin-right: 12px; font-style: normal; font-size: 18px; }

        /* --- NỘI DUNG CHÍNH --- */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { font-size: 24px; font-weight: 700; color: #0f172a; }

        /* --- CARD & FORM --- */
        .card { background: var(--white); border-radius: 16px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid var(--border); margin-bottom: 25px; }
        .card-title { font-size: 18px; font-weight: 600; margin-bottom: 20px; color: #334155; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; margin-bottom: 15px; }
        label { font-size: 14px; font-weight: 600; color: #475569; }
        input, select, textarea { padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: #fcfcfc; outline: none; font-size: 14px; transition: 0.2s; }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1); }

        /* --- BẢNG (Dùng cho Việc làm đã ứng tuyển) --- */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 15px; background: #f8fafc; color: var(--text-sub); font-weight: 600; font-size: 13px; text-transform: uppercase; border-bottom: 1px solid var(--border); }
        td { padding: 15px; border-bottom: 1px solid var(--border); font-size: 14px; }
        tr:hover { background: #fbfcfd; }

        /* --- TRẠNG THÁI (Badges) --- */
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef9c3; color: #854d0e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }

        /* --- NÚT BẤM --- */
        .btn { padding: 11px 22px; border-radius: 10px; border: none; font-weight: 600; cursor: pointer; transition: 0.2s; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-green { background: var(--primary); color: white; }
        .btn-green:hover { background: var(--primary-hover); }

        /* --- PROFILE CÁ NHÂN --- */
        .profile-banner { height: 150px; background: linear-gradient(135deg, #22c55e, #10b981); border-radius: 12px; position: relative; margin-bottom: 70px; }
        .profile-avatar { width: 120px; height: 120px; border-radius: 50%; border: 5px solid white; position: absolute; bottom: -60px; left: 30px; background: #eee; overflow: hidden; }
        .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
    </style>
</head>
<body>

<div class="sidebar">
    <a href="#" class="sidebar-logo">Tìm Việc</a>
    <a href="hosocanhan.php" class="menu-item <?= ($current_page == 'hosocanhan.php') ? 'active' : '' ?>"><i>👤</i> Hồ sơ</a>
    <a href="cv.php" class="menu-item <?= ($current_page == 'cv.php') ? 'active' : '' ?>"><i>📄</i> CV</a>
    <a href="vlamdaungtuyen.php" class="menu-item <?= ($current_page == 'vlamdaungtuyen.php') ? 'active' : '' ?>"><i>📋</i> Việc đã ứng tuyển</a>
    <a href="caidat.php" class="menu-item <?= ($current_page == 'caidat.php') ? 'active' : '' ?>"><i>⚙️</i> Cài đặt</a>
</div>

<div class="main-content">