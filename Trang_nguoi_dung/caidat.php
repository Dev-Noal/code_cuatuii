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
$message = "";

// Lấy thông tin user
$sql = "SELECT * FROM nguoi_dung WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Xử lý cập nhật thông tin
if (isset($_POST['btn_update_profile'])) {
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $birthdate = isset($_POST['birthdate']) ? trim($_POST['birthdate']) : '';
    $new_password = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
    
    if (empty($fullname) || empty($email)) {
        $message = "<div class='alert error'>❌ Họ tên và email không được để trống!</div>";
    } else {
        $update_sql = "UPDATE nguoi_dung SET fullname = ?, email = ?, phone = ?, gender = ?, birthdate = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssssss", $fullname, $email, $phone, $gender, $birthdate, $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['fullname'] = $fullname;
            
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $pass_sql = "UPDATE nguoi_dung SET password = ? WHERE user_id = ?";
                $pass_stmt = $conn->prepare($pass_sql);
                $pass_stmt->bind_param("ss", $hashed_password, $user_id);
                $pass_stmt->execute();
                $pass_stmt->close();
                $message = "<div class='alert success'>✅ Cập nhật thông tin và đổi mật khẩu thành công!</div>";
            } else {
                $message = "<div class='alert success'>✅ Cập nhật thông tin thành công!</div>";
            }
            
            $user['fullname'] = $fullname;
            $user['email'] = $email;
            $user['phone'] = $phone;
            $user['gender'] = $gender;
            $user['birthdate'] = $birthdate;
        } else {
            $message = "<div class='alert error'>❌ Lỗi: " . $update_stmt->error . "</div>";
        }
        $update_stmt->close();
    }
}

// Xử lý lưu cài đặt thông báo
if (isset($_POST['btn_save_notifications'])) {
    $noti_job = isset($_POST['noti_job']) ? 1 : 0;
    $noti_profile = isset($_POST['noti_profile']) ? 1 : 0;
    $noti_interview = isset($_POST['noti_interview']) ? 1 : 0;
    $noti_letter = isset($_POST['noti_letter']) ? 1 : 0;
    
    $_SESSION['noti_job'] = $noti_job;
    $_SESSION['noti_profile'] = $noti_profile;
    $_SESSION['noti_interview'] = $noti_interview;
    $_SESSION['noti_letter'] = $noti_letter;
    
    $message = "<div class='alert success'>✅ Đã lưu cài đặt thông báo!</div>";
}

$page_title = 'Cài đặt';
include 'header.php';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cài đặt tài khoản</title>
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
            --success: #00b14f;
            --danger: #e11d48;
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

        .page-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i {
            color: var(--primary);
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
            margin-bottom: 20px;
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

        /* ===== FORM ===== */
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
        }

        .form-group {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
        }

        .form-group label .required {
            color: var(--danger);
        }

        .form-group input,
        .form-group select {
            padding: 10px 14px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.2s;
            background: var(--white);
            color: var(--text);
            width: 100%;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(27, 67, 91, 0.1);
        }

        .form-group input::placeholder {
            color: #a0aec0;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 8px;
            flex-wrap: wrap;
        }

        /* ===== BUTTONS ===== */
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
            background: var(--success);
            color: var(--white);
        }

        .btn-success:hover {
            background: #009440;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 177, 79, 0.3);
        }

        .btn-danger {
            background: transparent;
            color: var(--danger);
            border: 1.5px solid var(--danger);
        }

        .btn-danger:hover {
            background: var(--danger);
            color: var(--white);
        }

        .btn-block {
            width: 100%;
            justify-content: center;
        }

        /* ===== SETTING ITEM ===== */
        .setting-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 0;
            border-bottom: 1px solid #f1f3f5;
        }

        .setting-item:last-child {
            border-bottom: none;
        }

        .setting-item .setting-label {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .setting-item .setting-label i {
            font-size: 18px;
            color: var(--primary);
            width: 28px;
            text-align: center;
        }

        .setting-item .setting-label span {
            font-weight: 500;
            color: var(--text);
            font-size: 14px;
        }

        /* ===== TOGGLE SWITCH ===== */
        .switch {
            position: relative;
            display: inline-block;
            width: 46px;
            height: 24px;
            flex-shrink: 0;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #cbd5e1;
            transition: .3s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--primary);
        }

        input:checked + .slider:before {
            transform: translateX(22px);
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .alert.success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .alert.error {
            background: #fde8e8;
            color: var(--danger);
            border: 1px solid #fda4af;
        }

        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-warning i {
            font-size: 18px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .page-wrapper {
                flex-direction: column;
                gap: 20px;
            }
            .form-row {
                flex-direction: column;
                gap: 12px;
            }
            .form-actions {
                flex-direction: column;
            }
            .btn {
                justify-content: center;
            }
            .card {
                padding: 18px 16px;
            }
            .setting-item {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>

<div class="page-wrapper">
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-title">
            <i class="fas fa-cog"></i> Cài đặt tài khoản
        </div>

        <?php echo $message; ?>

        <!-- Thông tin cá nhân -->
        <div class="card">
            <h2><i class="fas fa-user-circle"></i> Thông tin cá nhân</h2>
            
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Họ và tên <span class="required">*</span></label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname'] ?? ''); ?>" placeholder="Nhập họ và tên" required>
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" placeholder="Nhập email" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Nhập số điện thoại">
                    </div>
                    <div class="form-group">
                        <label>Giới tính</label>
                        <select name="gender">
                            <option value="">Chọn giới tính</option>
                            <option value="Nam" <?php echo ($user['gender'] ?? '') == 'Nam' ? 'selected' : ''; ?>>Nam</option>
                            <option value="Nữ" <?php echo ($user['gender'] ?? '') == 'Nữ' ? 'selected' : ''; ?>>Nữ</option>
                            <option value="Khác" <?php echo ($user['gender'] ?? '') == 'Khác' ? 'selected' : ''; ?>>Khác</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Ngày sinh</label>
                        <input type="date" name="birthdate" value="<?php echo htmlspecialchars($user['birthdate'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Đổi mật khẩu</label>
                        <input type="password" name="new_password" placeholder="Nhập mật khẩu mới (để trống nếu không đổi)">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="btn_update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Cập nhật thông tin
                    </button>
                </div>
            </form>
        </div>

        <!-- Cài đặt thông báo -->
        <div class="card">
            <h2><i class="fas fa-bell"></i> Cài đặt thông báo</h2>

            <form method="POST">
                <div class="setting-item">
                    <div class="setting-label">
                        <i class="fas fa-briefcase"></i>
                        <span>Thông báo việc làm mới</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="noti_job" <?php echo (!isset($_SESSION['noti_job']) || $_SESSION['noti_job'] == 1) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-label">
                        <i class="fas fa-user-edit"></i>
                        <span>Cập nhật hồ sơ</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="noti_profile" <?php echo (!isset($_SESSION['noti_profile']) || $_SESSION['noti_profile'] == 1) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-label">
                        <i class="fas fa-calendar-check"></i>
                        <span>Lịch hẹn phỏng vấn</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="noti_interview" <?php echo (!isset($_SESSION['noti_interview']) || $_SESSION['noti_interview'] == 1) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-label">
                        <i class="fas fa-envelope"></i>
                        <span>Thư mời ứng tuyển</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="noti_letter" <?php echo (isset($_SESSION['noti_letter']) && $_SESSION['noti_letter'] == 1) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" name="btn_save_notifications" class="btn btn-success btn-block">
                        <i class="fas fa-save"></i> Lưu cài đặt thông báo
                    </button>
                </div>
            </form>
        </div>

        <!-- Quản lý tài khoản -->
        <div class="card">
            <h2><i class="fas fa-shield-alt"></i> Quản lý tài khoản</h2>
            
            <div class="alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Hành động này sẽ xóa vĩnh viễn tài khoản của bạn và không thể khôi phục!</span>
            </div>
            
            <button class="btn btn-danger" onclick="return confirm('Bạn có chắc chắn muốn hủy tài khoản này không? Hành động không thể hoàn tác!');">
                <i class="fas fa-trash-alt"></i> Hủy tài khoản
            </button>
        </div>
    </div>
</div>

</body>
</html>

<?php 
$conn->close();
include 'footer.php'; 
?>