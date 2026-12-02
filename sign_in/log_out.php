<?php
session_start();
session_destroy();

// Chuyển về trang chủ
header("Location: /Nhom_5_CNTT47E/Trang_chu/Trang_chu.php");
exit();
?>