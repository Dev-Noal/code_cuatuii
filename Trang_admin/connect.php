<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "job_search"; // Theo hình phpMyAdmin của bạn tên DB là job_search

try {
    // Kết nối bằng PDO
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Cấu hình báo lỗi
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch (PDOException $e) {
    die("Kết nối database thất bại: " . $e->getMessage());
}
?>