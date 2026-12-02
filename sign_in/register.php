<?php
include 'db.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

    if ($password !== $confirm_password) {
        $message = "<div class='alert error'>❌ Mật khẩu xác nhận không trùng khớp!</div>";
    } else {
        // Kiểm tra username và email đã tồn tại
        $check_stmt = $conn->prepare("SELECT user_id FROM nguoi_dung WHERE user_name = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = "<div class='alert error'>❌ Tên đăng nhập hoặc email đã tồn tại!</div>";
        } else {
            // Tạo user_id định dạng Uxxx
            $max_stmt = $conn->query("SELECT MAX(CAST(SUBSTRING(user_id, 2) AS UNSIGNED)) as max_num FROM nguoi_dung WHERE user_id LIKE 'U%'");
            $row = $max_stmt->fetch_assoc();
            $max_num = $row['max_num'] ?? 0;
            $new_num = $max_num + 1;
            $user_id = 'U' . str_pad($new_num, 3, '0', STR_PAD_LEFT);
            
            // Mã hóa mật khẩu
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // SỬA: Dùng đúng biến $username
            $stmt = $conn->prepare("INSERT INTO nguoi_dung (user_id, fullname, email, user_name, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $user_id, $fullname, $email, $username, $hashed_password);
            //                                           SỬA: $username ^^^^^^^^
            
            if ($stmt->execute()) {
                $message = "<div class='alert success'>✔️ Đăng ký thành công! ID của bạn là: <strong>$user_id</strong></div>";
                echo "<script>setTimeout(function(){ window.location.href='index.php'; }, 2000);</script>";
            } else {
                $message = "<div class='alert error'>❌ Có lỗi hệ thống xảy ra! " . $stmt->error . "</div>";
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc Làm Tốt - Đăng ký tài khoản</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
        body { background-color: #f0f2f5; display: flex; flex-direction: column; min-height: 100vh; }
        
        .content-wrapper { flex: 1; display: flex; justify-content: center; align-items: center; padding: 40px 20px; }
        .main-container { display: flex; background-color: #ffffff; border-radius: 24px; width: 100%; max-width: 1100px; box-shadow: 0 4px 25px rgba(0, 0, 0, 0.08); overflow: hidden; }
        
        /* BANNER TRÁI */
        .banner-side { flex: 1.1; background-color: #022347; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .banner-illustration { width: 100%; height: 100%; display: flex; }
        .banner-illustration img { width: 100%; height: 100%; object-fit: cover; display: block; }

        /* FORM PHẢI */
        .form-side { flex: 1; padding: 30px 50px; background-color: #ffffff; display: flex; align-items: center; }
        .form-box { width: 100%; }
        .form-header { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; }
        .header-icon { font-size: 18px; background-color: #e6fdf7; color: #00bfa5; width: 45px; height: 45px; border-radius: 50%; display: flex; justify-content: center; align-items: center; }
        .form-header h2 { font-size: 24px; color: #1e293b; font-weight: bold; }
        .form-header p { font-size: 13px; color: #64748b; margin-top: 3px; }
        .form-header .brand-name { color: #00bfa5; font-weight: bold; }

        .input-group { margin-bottom: 14px; }
        .input-group label { display: block; font-size: 13px; color: #475569; margin-bottom: 5px; font-weight: 500; }
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-icon { position: absolute; left: 15px; color: #94a3b8; font-size: 14px; }
        .input-wrapper input { width: 100%; padding: 12px 45px 12px 42px; border: 1px solid #e2e8f0; background-color: #eff6ff; border-radius: 10px; font-size: 14px; outline: none; color: #333; }
        .input-wrapper input:focus { border-color: #00bfa5; background-color: #ffffff; box-shadow: 0 0 0 3px rgba(0, 191, 165, 0.1); }
        .toggle-password { position: absolute; right: 15px; cursor: pointer; color: #94a3b8; font-size: 14px; z-index: 5; }

        .checkbox-group { display: flex; align-items: flex-start; gap: 8px; margin: 15px 0; }
        .checkbox-group input { margin-top: 3px; width: 15px; height: 15px; cursor: pointer; }
        .checkbox-group label { font-size: 12px; color: #64748b; line-height: 1.4; }
        .checkbox-group a { color: #00bfa5; text-decoration: none; font-weight: 500; }

        .btn-submit { width: 100%; padding: 14px; background-color: #00bfa5; color: #ffffff; border: none; border-radius: 10px; font-size: 15px; font-weight: bold; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; }
        .btn-submit:hover { background-color: #00a68f; }
        
        .form-footer { text-align: center; margin-top: 20px; font-size: 13px; color: #64748b; }
        .form-footer a { color: #00bfa5; text-decoration: none; font-weight: bold; }

        .alert { padding: 12px; border-radius: 8px; font-size: 13px; margin-bottom: 15px; }
        .alert.error { background-color: #fde8e8; color: #e11d48; border: 1px solid #fda4af; }
        .alert.success { background-color: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }

        /* FOOTER MẪU CAO CẤP */
        .custom-footer { background-color: #011a35; color: #ffffff; width: 100%; padding: 30px 20px 20px 20px; }
        .footer-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; padding-bottom: 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .footer-item { display: flex; align-items: flex-start; gap: 12px; }
        .footer-item i { font-size: 20px; color: #00bfa5; background-color: rgba(0, 191, 165, 0.1); padding: 10px; border-radius: 50%; border: 1px solid rgba(0, 191, 165, 0.3); }
        .footer-text h4 { font-size: 14px; font-weight: bold; margin-bottom: 4px; color: #ffffff; }
        .footer-text p { font-size: 12px; color: #94a3b8; line-height: 1.4; }
        .footer-copyright { text-align: center; font-size: 12px; color: #64748b; margin-top: 20px; }
        .footer-copyright a { color: #00bfa5; text-decoration: none; }

        @media (max-width: 950px) { .footer-grid { grid-template-columns: repeat(2, 1fr); gap: 25px; } }
        @media (max-width: 850px) { .main-container { flex-direction: column; } .banner-side { display: none; } }
        @media (max-width: 500px) { .footer-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <div class="content-wrapper">
        <div class="main-container">
            <div class="banner-side">
                <div class="banner-illustration">
                    <img src="banner.png" alt="Việc Làm Tốt Banner">
                </div>
            </div>

            <div class="form-side">
                <div class="form-box">
                    <div class="form-header">
                        <div class="header-icon"><i class="fa-solid fa-user-plus"></i></div>
                        <div>
                            <h2>Đăng ký tài khoản</h2>
                            <p>Tạo tài khoản để trải nghiệm đầy đủ các tính năng của <span class="brand-name">Việc Làm Tốt</span></p>
                        </div>
                    </div>

                    <?php echo $message; ?>

                    <form action="register.php" method="POST">
                        <div class="input-group">
                            <label>Họ và tên</label>
                            <div class="input-wrapper">
                                <span class="input-icon"><i class="fa-regular fa-user"></i></span>
                                <input type="text" name="fullname" placeholder="Nhập họ và tên của bạn" required>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Email</label>
                            <div class="input-wrapper">
                                <span class="input-icon"><i class="fa-regular fa-envelope"></i></span>
                                <input type="email" name="email" placeholder="Nhập địa chỉ email" required>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Tên đăng nhập</label>
                            <div class="input-wrapper">
                                <span class="input-icon"><i class="fa-regular fa-user"></i></span>
                                <input type="text" name="username" placeholder="Nhập tên đăng nhập" required>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Mật khẩu</label>
                            <div class="input-wrapper">
                                <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                                <input type="password" name="password" placeholder="Nhập mật khẩu" required id="password">
                                <span class="toggle-password" onclick="togglePass('password')">
                                    <i class="fa-regular fa-eye-slash" id="eye-password"></i>
                                </span>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Xác nhận mật khẩu</label>
                            <div class="input-wrapper">
                                <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                                <input type="password" name="confirm_password" placeholder="Xác nhận lại mật khẩu" required id="confirm_password">
                                <span class="toggle-password" onclick="togglePass('confirm_password')">
                                    <i class="fa-regular fa-eye-slash" id="eye-confirm_password"></i>
                                </span>
                            </div>
                        </div>

                        <div class="checkbox-group">
                            <input type="checkbox" id="terms" required>
                            <label for="terms">Tôi đồng ý với <a href="#">Điều khoản sử dụng</a> và <a href="#">Chính sách bảo mật</a></label>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fa-solid fa-user-plus"></i> ĐĂNG KÝ NGAY
                        </button>
                    </form>

                    <div class="form-footer">
                        Đã có tài khoản? <a href="index.php">Đăng nhập ngay</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="custom-footer">
        <div class="footer-grid">
            <div class="footer-item">
                <i class="fa-solid fa-shield-halved"></i>
                <div class="footer-text">
                    <h4>An toàn & bảo mật</h4>
                    <p>Thông tin của bạn được bảo mật tuyệt đối</p>
                </div>
            </div>
            <div class="footer-item">
                <i class="fa-solid fa-user-check"></i>
                <div class="footer-text">
                    <h4>Kết nối hiệu quả</h4>
                    <p>Kết nối hàng ngàn nhà tuyển dụng uy tín</p>
                </div>
            </div>
            <div class="footer-item">
                <i class="fa-regular fa-file-lines"></i>
                <div class="footer-text">
                    <h4>Tạo CV chuyên nghiệp</h4>
                    <p>Tạo CV ấn tượng, tăng cơ hội phỏng vấn</p>
                </div>
            </div>
            <div class="footer-item">
                <i class="fa-solid fa-headset"></i>
                <div class="footer-text">
                    <h4>Hỗ trợ tận tâm</h4>
                    <p>Đội ngũ hỗ trợ luôn sẵn sàng giúp bạn</p>
                </div>
            </div>
        </div>
        <div class="footer-copyright">
            &copy; 2026 <a href="#">ViecLamTot.vn</a> - Nền tảng kết nối việc làm hàng đầu Việt Nam
        </div>
    </footer>

    <script>
    function togglePass(id) {
        var input = document.getElementById(id);
        var icon = document.getElementById('eye-' + id);
        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        } else {
            input.type = "password";
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    }
    </script>
</body>
</html>