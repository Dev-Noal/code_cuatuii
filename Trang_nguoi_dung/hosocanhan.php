<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header("Location: ../sign_in/index.php");
    exit();
}

include '../sign_in/db.php';

$user_id = $_SESSION['user_id'];

// Lấy thông tin user từ database
$sql = "SELECT * FROM nguoi_dung WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Lấy thông tin CV từ bảng cv (nếu có)
$cv_sql = "SELECT * FROM cv WHERE user_id = ?";
$cv_stmt = $conn->prepare($cv_sql);
$cv_stmt->bind_param("s", $user_id);
$cv_stmt->execute();
$cv_result = $cv_stmt->get_result();
$cv = $cv_result->fetch_assoc();
$cv_stmt->close();

$page_title = 'Hồ sơ cá nhân';
include 'header.php';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1B435B;
            --primary-light: #2a5a7a;
            --primary-dark: #0f2f42;
            --bg: #f0f2f5;
            --white: #ffffff;
            --text: #1e293b;
            --text-muted: #64748b;
            --border: #e5e7eb;
            --shadow: 0 2px 12px rgba(0,0,0,0.06);
            --radius: 12px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .page-wrapper {
            display: flex;
            gap: 30px;
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
            align-items: flex-start;
        }

        .main-content {
            flex: 1;
            min-width: 0;
        }

        /* ===== CARD ===== */
        .card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 24px 28px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: all 0.2s;
        }

        .card:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .card h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f2f5;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h2 i {
            color: var(--primary);
            font-size: 18px;
        }

        /* ===== PROFILE HEADER ===== */
        .profile-header {
            display: flex;
            align-items: center;
            gap: 28px;
            padding: 8px 0;
        }

        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: var(--primary);
            color: var(--white);
            font-size: 38px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 15px rgba(27, 67, 91, 0.2);
        }

        .profile-info h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }

        .profile-info .user-id {
            color: var(--text-muted);
            font-size: 14px;
        }

        .profile-info .user-type {
            display: inline-block;
            background: #e6f7ec;
            color: #00b14f;
            padding: 2px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-top: 6px;
        }

        /* ===== INFO ROW ===== */
        .info-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #f1f3f5;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 160px;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 14px;
            flex-shrink: 0;
        }

        .info-value {
            color: var(--text);
            font-weight: 500;
            font-size: 14px;
        }

        /* ===== SKILLS ===== */
        .skill-tag {
            display: inline-block;
            background: var(--primary);
            color: var(--white);
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            margin: 3px 4px 3px 0;
        }

        .skill-tag.empty {
            background: #e5e7eb;
            color: var(--text-muted);
        }

        /* ===== BUTTONS ===== */
        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--white);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(27, 67, 91, 0.3);
        }

        .btn-success {
            background: #00b14f;
            color: var(--white);
        }

        .btn-success:hover {
            background: #009440;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 177, 79, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 1.5px solid var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: var(--white);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .page-wrapper {
                flex-direction: column;
                gap: 20px;
            }
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            .info-row {
                flex-direction: column;
                gap: 4px;
                padding: 12px 0;
            }
            .info-label {
                width: 100%;
            }
            .btn-group {
                flex-direction: column;
            }
            .btn {
                justify-content: center;
            }
            .card {
                padding: 18px 16px;
            }
        }
    </style>
</head>
<body>

<div class="page-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <!-- Profile Header -->
        <div class="card">
            <div class="profile-header">
                <div class="avatar">
                    <?php 
                        $fullname = $user['fullname'] ?? $user['user_name'] ?? 'U';
                        echo mb_substr($fullname, 0, 1, 'utf-8'); 
                    ?>
                </div>
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($user['fullname'] ?? $user['user_name']); ?></h1>
                    <div class="user-id">🆔 Mã số: <?php echo htmlspecialchars($user['user_id']); ?></div>
                    <span class="user-type">
                        <?php 
                            $user_type = $user['user_type'] ?? 'candidate';
                            echo $user_type == 'candidate' ? '👤 Ứng viên' : '🏢 Nhà tuyển dụng';
                        ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Thông tin cá nhân -->
        <div class="card">
            <h2><i class="fas fa-user-circle"></i> Thông tin cá nhân</h2>
            <div class="info-row">
                <span class="info-label">Họ và tên</span>
                <span class="info-value"><?php echo htmlspecialchars($user['fullname'] ?? 'Chưa cập nhật'); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Tên đăng nhập</span>
                <span class="info-value"><?php echo htmlspecialchars($user['user_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Email</span>
                <span class="info-value"><?php echo htmlspecialchars($user['email'] ?? 'Chưa cập nhật'); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Số điện thoại</span>
                <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?? 'Chưa cập nhật'); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Giới tính</span>
                <span class="info-value"><?php echo htmlspecialchars($user['gender'] ?? 'Chưa cập nhật'); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Ngày sinh</span>
                <span class="info-value"><?php echo htmlspecialchars($user['birthdate'] ?? 'Chưa cập nhật'); ?></span>
            </div>
        </div>

        <!-- Kỹ năng -->
        <div class="card">
            <h2><i class="fas fa-code"></i> Kỹ năng</h2>
            <div>
                <?php 
                if (!empty($cv['skill'])) {
                    $skills_list = explode(',', $cv['skill']);
                    foreach ($skills_list as $item) {
                        echo '<span class="skill-tag">' . htmlspecialchars(trim($item)) . '</span> ';
                    }
                } else {
                    echo '<span class="skill-tag empty">Chưa có dữ liệu kỹ năng</span>';
                }
                ?>
            </div>
        </div>

        <!-- Kinh nghiệm -->
        <div class="card">
            <h2><i class="fas fa-briefcase"></i> Kinh nghiệm</h2>
            <p style="line-height: 1.6; color: var(--text);">
                <?php 
                if (!empty($cv['experience'])) {
                    echo nl2br(htmlspecialchars($cv['experience']));
                } else {
                    echo '<span style="color: var(--text-muted);">Chưa có dữ liệu kinh nghiệm.</span>';
                }
                ?>
            </p>
        </div>

        <!-- Học vấn -->
        <div class="card">
            <h2><i class="fas fa-graduation-cap"></i> Học vấn</h2>
            <p style="line-height: 1.6; color: var(--text);">
                <?php 
                if (!empty($cv['education'])) {
                    echo nl2br(htmlspecialchars($cv['education']));
                } else {
                    echo '<span style="color: var(--text-muted);">Chưa có dữ liệu học vấn.</span>';
                }
                ?>
            </p>
        </div>

        <!-- Actions -->
        <div class="btn-group">
            <a href="#" class="btn btn-primary"><i class="fas fa-download"></i> Tải CV</a>
            <a href="caidat.php" class="btn btn-success"><i class="fas fa-edit"></i> Chỉnh sửa hồ sơ</a>
        </div>
    </div>
</div>

</body>
</html>

<?php 
$conn->close();
include 'footer.php'; 
?>