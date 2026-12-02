<?php
include 'connect.php';
// Xử lý khi bấm "Tạo Tài Khoản"
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ten = $_POST['name'];
    $email = $_POST['email'];
    $matkhau = $_POST['password']; // Thực tế sẽ cần dùng password_hash() để bảo mật, nhưng ở đây mình để nguyên bản cho dễ hiểu
    $loai_tk = $_POST['user_type'];

    $ma_user_moi = "U" . rand(1000, 9999); // Sinh ID: U8572

    $sql = "INSERT INTO Nguoi_dung (user_id, name, email, password, user_type) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute([$ma_user_moi, $ten, $email, $matkhau, $loai_tk])) {
        echo "<script>alert('Đã thêm người dùng mới thành công!'); window.location.href='?page=nguoi-dung';</script>";
    }
}
?>

<div class="header-action">
    <h2><i class="fa-solid fa-user-plus"></i> Thêm Người Dùng Mới</h2>
    <a href="?page=nguoi-dung" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<div style="background: #fff; padding: 30px; border-radius: 10px; max-width: 600px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
    <form method="POST" action="">
        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Họ và Tên</label>
            <input type="text" name="name" placeholder="Nguyễn Văn A" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Email (Tên đăng nhập)</label>
            <input type="email" name="email" placeholder="email@gmail.com" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Mật khẩu</label>
            <input type="text" name="password" placeholder="Nhập mật khẩu..." required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 30px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Quyền hạn / Loại tài khoản</label>
            <select name="user_type" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;">
                <option value="Ung_vien">Ứng viên (Người tìm việc)</option>
                <option value="Admin">Quản trị viên (Admin)</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 16px;">Tạo Tài Khoản</button>
    </form>
</div>