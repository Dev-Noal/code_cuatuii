<?php
session_start();

// Xóa tất cả session
session_unset();
session_destroy();

// Chuyển hướng về file log_out.php trong sign_in
header("Location: ../sign_in/log_out.php");
exit();
?>