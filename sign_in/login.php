<?php
include "db.php";

if(isset($_POST['login'])){

    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM nguoi_dung
            WHERE user_name ='$user_name'
            AND password='$password'";

    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0){

        echo "<script>
                alert('Đăng nhập thành công');
              </script>";

    } else {

        echo "<script>
                alert('Sai tài khoản hoặc mật khẩu');
              </script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Đăng nhập</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="box">
    <h2>Đăng Nhập</h2>

    <form method="POST">

        <input type="text"
        name="username"
        placeholder="Tên đăng nhập"
        required>

        <input type="password"
        name="password"
        placeholder="Mật khẩu"
        required>

        <button type="submit"
        name="login">
            Đăng Nhập
        </button>

    </form>
</div>

</body>
</html>