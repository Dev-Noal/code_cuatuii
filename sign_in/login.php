<?php
session_start();
include "db.php";

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Tìm tài khoản trong bảng tai_khoan
    $sql = "SELECT * FROM tai_khoan WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password_hash'])) {

        if ($user['account_status'] == 'active') {

            // Lưu thông tin đăng nhập
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = $user['role'];

            echo "<script>
                alert('Đăng nhập thành công');
                window.location.href = '../Trang_chu/Trang_chu.php';
            </script>";

        } else {
            echo "<script>alert('Tài khoản không hoạt động');</script>";
        }

    } else {
        echo "<script>alert('Sai tài khoản hoặc mật khẩu');</script>";
    }

    $stmt->close();
}
?>