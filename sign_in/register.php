
<?php
include 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm_password) {
        $message = "<div class='alert error'>❌ Mật khẩu xác nhận không trùng khớp!</div>";
    } else {

        // Kiểm tra tài khoản đã tồn tại
        $check_stmt = $conn->prepare(
            "SELECT user_id FROM tai_khoan WHERE username = ? OR email = ?"
        );

        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();

        $result = $check_stmt->get_result();

        if ($result->num_rows > 0) {

            $message = "<div class='alert error'>❌ Tên đăng nhập hoặc email đã tồn tại!</div>";

        } else {

            // Mã hóa mật khẩu
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Tạo tài khoản ứng viên
            $stmt = $conn->prepare(
                "INSERT INTO tai_khoan
                (username, email, password_hash, role, account_status)
                VALUES (?, ?, ?, 'candidate', 'active')"
            );

            $stmt->bind_param(
                "sss",
                $username,
                $email,
                $hashed_password
            );

            if ($stmt->execute()) {

                $message = "<div class='alert success'>✔️ Đăng ký tài khoản thành công!</div>";

                echo "<script>
                    setTimeout(function(){
                        window.location.href='index.php';
                    }, 2000);
                </script>";

            } else {

                $message = "<div class='alert error'>❌ Lỗi: "
                    . htmlspecialchars($stmt->error) . "</div>";
            }

            $stmt->close();
        }

        $check_stmt->close();
    }
}
?>
