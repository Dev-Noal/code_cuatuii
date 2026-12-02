<?php
include 'connect.php';
$id = $_GET['id'] ?? '';

// Lấy dữ liệu cũ
$stmt = $conn->prepare("SELECT * FROM Nguoi_dung WHERE user_id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) { echo "<h3>Không tìm thấy người dùng này!</h3>"; exit; }

// Xử lý khi Cập nhật
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ten = $_POST['name'];
    $email = $_POST['email'];
    $matkhau = $_POST['password'];
    $loai_tk = $_POST['user_type'];

    $sql_up = "UPDATE Nguoi_dung SET name=?, email=?, password=?, user_type=? WHERE user_id=?";
    $stmt_up = $conn->prepare($sql_up);
    $stmt_up->execute([$ten, $email, $matkhau, $loai_tk, $id]);

    echo "<script>alert('Cập nhật người dùng thành công!'); window.location.href='?page=nguoi-dung';</script>";
}
?>

<div class="header-action">
    <h2><i class="fa-solid fa-user-pen"></i> Chỉnh Sửa Thông Tin</h2>
    <a href="?page=nguoi-dung" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<div style="background: #fff; padding: 30px; border-radius: 10px; max-width: 600px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
    <form method="POST" action="">
        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">ID Người Dùng (Không sửa)</label>
            <input type="text" value="<?= $user['user_id'] ?>" readonly style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; background: #f1f3f9;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Họ và Tên</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Mật khẩu</label>
            <input type="text" name="password" value="<?= htmlspecialchars($user['password']) ?>" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 30px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Loại tài khoản</label>
            <select name="user_type" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
                <option value="Ung_vien" <?= ($user['user_type'] == 'Ung_vien') ? 'selected' : '' ?>>Ứng viên</option>
                <option value="Nha_tuyen_dung" <?= ($user['user_type'] == 'Nha_tuyen_dung') ? 'selected' : '' ?>>Nhà tuyển dụng</option>
                <option value="Admin" <?= ($user['user_type'] == 'Admin') ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>

        <button type="submit" class="btn btn-warning" style="width: 100%; padding: 12px; font-size: 16px;">Lưu Thay Đổi</button>
    </form>
</div>