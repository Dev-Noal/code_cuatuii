<<?php
session_start(); // Bắt buộc phải có để hệ thống nhớ người dùng

$host = "localhost";
$user = "root";
$pass = "";
$db   = "job_search";
 
try {
    $conn = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Lỗi kết nối: " . $e->getMessage());
}
?>