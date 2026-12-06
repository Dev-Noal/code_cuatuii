<?php
session_start();
session_destroy();

// Chuyển về trang chủ
header("Location: ../Trang_chu/Trang_chu.php");
exit();
?>
