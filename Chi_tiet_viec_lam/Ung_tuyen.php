<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "../sign_in/db.php";

// Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header("Location: ../sign_in/index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$job_id = isset($_POST['job_id']) ? mysqli_real_escape_string($conn, $_POST['job_id']) : '';
$hoten = isset($_POST['hoten']) ? mysqli_real_escape_string($conn, $_POST['hoten']) : '';
$email = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';
$phone = isset($_POST['phone']) ? mysqli_real_escape_string($conn, $_POST['phone']) : '';
$diadiem = isset($_POST['diadiem']) ? mysqli_real_escape_string($conn, $_POST['diadiem']) : '';
$thu = isset($_POST['thu']) ? mysqli_real_escape_string($conn, $_POST['thu']) : '';

// Xử lý upload CV
$cv_path = '';
if (isset($_FILES['cv']) && $_FILES['cv']['error'] == 0) {
    $target_dir = "../cv/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $cv_name = time() . '_' . basename($_FILES['cv']['name']);
    $target_file = $target_dir . $cv_name;
    if (move_uploaded_file($_FILES['cv']['tmp_name'], $target_file)) {
        $cv_path = $cv_name;
    }
}

// Kiểm tra dữ liệu
if (empty($job_id) || empty($hoten) || empty($email)) {
    echo "Vui lòng điền đầy đủ thông tin!";
    echo "<br><a href='Chi_tiet_viec_lam.php?id=" . $job_id . "'>Quay lại</a>";
    exit();
}

// 1. Cập nhật thông tin người dùng
$update_user = "UPDATE nguoi_dung SET fullname = '$hoten', email = '$email', phone = '$phone' WHERE user_id = '$user_id'";
mysqli_query($conn, $update_user);

// 2. Lấy cv_id của user (nếu có)
$cv_sql = "SELECT cv_id FROM cv WHERE user_id = '$user_id' LIMIT 1";
$cv_result = mysqli_query($conn, $cv_sql);

if ($cv_result && mysqli_num_rows($cv_result) > 0) {
    $cv_data = mysqli_fetch_assoc($cv_result);
    $cv_id = $cv_data['cv_id'];
} else {
    // Tạo CV mới nếu chưa có
    $res = mysqli_query($conn, "SELECT MAX(CAST(SUBSTR(cv_id,3) AS UNSIGNED)) AS max_num FROM cv WHERE cv_id LIKE 'CV%'");
    $row = mysqli_fetch_assoc($res);
    $new_cv_id = 'CV' . str_pad(($row['max_num'] ?? 0) + 1, 3, '0', STR_PAD_LEFT);
    
    $insert_cv = "INSERT INTO cv (cv_id, user_id, contact) VALUES ('$new_cv_id', '$user_id', '$phone')";
    mysqli_query($conn, $insert_cv);
    $cv_id = $new_cv_id;
}

// 3. Tạo apply_id mới
$res = mysqli_query($conn, "SELECT MAX(CAST(apply_id AS UNSIGNED)) AS max_id FROM ung_tuyen");
$row = mysqli_fetch_assoc($res);
$new_apply_id = ($row['max_id'] ?? 0) + 1;

// 4. Lưu vào bảng ung_tuyen
$apply_date = date('Y-m-d H:i:s');
$sql = "INSERT INTO ung_tuyen (apply_id, user_id, job_id, cv_id, apply_date, status) 
        VALUES ('$new_apply_id', '$user_id', '$job_id', '$cv_id', '$apply_date', 'pending')";

if (mysqli_query($conn, $sql)) {
    // Chuyển hướng về trang việc đã ứng tuyển
    header("Location: ../Trang_nguoi_dung/vieclamdaungtuyen.php");
    exit();
} else {
    echo "❌ Lỗi: " . mysqli_error($conn);
    echo "<br><a href='Chi_tiet_viec_lam.php?id=" . $job_id . "'>Quay lại</a>";
}

mysqli_close($conn);
?>