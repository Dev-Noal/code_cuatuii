<?php
// Tệp kết nối dùng chung. Cấu hình database nằm trong bootstrap.php (DB_NAME = ViecLamTot).
require_once __DIR__ . '/bootstrap.php';
$conn = db(); // đối tượng PDO, dùng nếu có tệp nào cần $conn
