<?php
/* =====================================================================
   XỬ LÝ NỘP HỒ SƠ ỨNG TUYỂN (database mới)
   Luồng: upload file CV  ->  tạo 1 dòng trong bảng `cv`
          ->  tạo 1 dòng trong `ung_tuyen` (job_id + cv_id)
          ->  ghi lịch sử trạng thái.
   ===================================================================== */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'connect.php';   // kết nối PDO + hàm dùng chung

// Chưa đăng nhập -> về trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: ../sign_in/index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$job_id  = (int)($_POST['job_id'] ?? 0);

// Quay lại trang chi tiết kèm thông báo (hiện 1 lần)
function back_to_job($job_id, $type, $msg)
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    header("Location: Chi_tiet_viec_lam.php?id=" . (int)$job_id);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $job_id <= 0) {
    header("Location: ../Trang_tim_kiem_viec_lam/index.php");
    exit();
}

$hoten = trim($_POST['hoten'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$thu   = trim($_POST['thu'] ?? '');

/* ================= KIỂM TRA DỮ LIỆU ================= */
if ($hoten === '') {
    back_to_job($job_id, 'err', 'Vui lòng nhập họ và tên.');
}
if (!preg_match('/^[0-9]{10}$/', $phone)) {
    back_to_job($job_id, 'err', 'Số điện thoại phải gồm đúng 10 chữ số.');
}

// File CV
if (!isset($_FILES['cv']) || $_FILES['cv']['error'] === UPLOAD_ERR_NO_FILE) {
    back_to_job($job_id, 'err', 'Vui lòng chọn file CV.');
}
if ($_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
    back_to_job($job_id, 'err', 'Tải file CV lên bị lỗi (mã ' . (int)$_FILES['cv']['error'] . '), bạn thử lại nhé.');
}
$orig_name = basename($_FILES['cv']['name']);
$ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
if (!in_array($ext, ['pdf', 'doc', 'docx'], true)) {
    back_to_job($job_id, 'err', 'Chỉ hỗ trợ file CV dạng PDF, DOC, DOCX.');
}
if ($_FILES['cv']['size'] > 5 * 1024 * 1024) {
    back_to_job($job_id, 'err', 'File CV quá lớn (tối đa 5MB).');
}

try {
    $pdo = get_pdo();

    /* ================= TIN TUYỂN DỤNG CÒN NHẬN HỒ SƠ KHÔNG? ================= */
    $s = $pdo->prepare("SELECT job_id FROM cong_viec
                        WHERE job_id = :j AND job_status = 'published'
                          AND (deadline IS NULL OR deadline >= CURDATE())");
    $s->execute([':j' => $job_id]);
    if (!$s->fetchColumn()) {
        back_to_job($job_id, 'err', 'Tin tuyển dụng này đã hết hạn hoặc không còn nhận hồ sơ.');
    }

    $pdo->beginTransaction();

    /* ================= HỒ SƠ ỨNG VIÊN (tạo nếu chưa có) ================= */
    $s = $pdo->prepare("SELECT candidate_id FROM ho_so_ung_vien WHERE user_id = :u");
    $s->execute([':u' => $user_id]);
    $candidate_id = (int)$s->fetchColumn();

    if ($candidate_id === 0) {
        $s = $pdo->prepare("INSERT INTO ho_so_ung_vien (user_id, full_name, phone) VALUES (:u, :n, :p)");
        $s->execute([':u' => $user_id, ':n' => $hoten, ':p' => $phone]);
        $candidate_id = (int)$pdo->lastInsertId();
    } else {
        // cập nhật tên + số điện thoại mới nhất
        $s = $pdo->prepare("UPDATE ho_so_ung_vien SET full_name = :n, phone = :p WHERE candidate_id = :c");
        $s->execute([':n' => $hoten, ':p' => $phone, ':c' => $candidate_id]);
    }

    /* ================= ĐÃ ỨNG TUYỂN TIN NÀY CHƯA? ================= */
    $s = $pdo->prepare("SELECT 1 FROM ung_tuyen u JOIN cv ON cv.cv_id = u.cv_id
                        WHERE u.job_id = :j AND cv.candidate_id = :c LIMIT 1");
    $s->execute([':j' => $job_id, ':c' => $candidate_id]);
    if ($s->fetchColumn()) {
        $pdo->rollBack();
        back_to_job($job_id, 'err', 'Bạn đã ứng tuyển vị trí này rồi.');
    }

    /* ================= LƯU FILE CV ================= */
    $target_dir = __DIR__ . '/../cv/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $saved_name = 'cv_' . $candidate_id . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    if (!move_uploaded_file($_FILES['cv']['tmp_name'], $target_dir . $saved_name)) {
        $pdo->rollBack();
        back_to_job($job_id, 'err', 'Không lưu được file CV lên máy chủ (kiểm tra quyền ghi thư mục cv/).');
    }

    /* ================= TẠO CV + ĐƠN ỨNG TUYỂN ================= */
    $cv_title = mb_substr(pathinfo($orig_name, PATHINFO_FILENAME), 0, 150, 'UTF-8');
    $s = $pdo->prepare("INSERT INTO cv (candidate_id, cv_title, summary, file_path)
                        VALUES (:c, :t, :sum, :f)");
    $s->execute([':c' => $candidate_id, ':t' => $cv_title, ':sum' => ($thu !== '' ? $thu : null), ':f' => $saved_name]);
    $cv_id = (int)$pdo->lastInsertId();

    $s = $pdo->prepare("INSERT INTO ung_tuyen (job_id, cv_id, application_status) VALUES (:j, :cv, 'pending')");
    $s->execute([':j' => $job_id, ':cv' => $cv_id]);
    $application_id = (int)$pdo->lastInsertId();

    // Lịch sử trạng thái
    $s = $pdo->prepare("INSERT INTO lich_su_trang_thai_ung_tuyen (application_id, old_status, new_status, changed_by_user_id, note)
                        VALUES (:a, NULL, 'pending', :u, :n)");
    $s->execute([':a' => $application_id, ':u' => $user_id, ':n' => 'Ứng viên nộp hồ sơ']);

    $pdo->commit();

    back_to_job($job_id, 'ok', 'Ứng tuyển thành công! Nhà tuyển dụng sẽ xem hồ sơ của bạn sớm.');

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    back_to_job($job_id, 'err', DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Có lỗi xảy ra, bạn thử lại nhé.');
}