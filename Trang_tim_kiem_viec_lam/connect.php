<?php
$host = "localhost";    
$user = "root";         
$pass = "";             
$db   = "job_search"; 

// Thực hiện kết nối
$conn = mysqli_connect($host, $user, $pass, $db);

// Kiểm tra kết nối
if (!$conn) {
    die("Kết nối database thất bại: " . mysqli_connect_error());
}

// Cấu hình tiếng Việt có dấu
mysqli_set_charset($conn, "utf8");
?>