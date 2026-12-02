<?php
include 'connect.php';
// 1. Lấy ID công ty từ URL
$id = $_GET['id'] ?? '';

// 2. Lấy dữ liệu cũ từ Database để điền sẵn vào form
$stmt = $conn->prepare("SELECT * FROM Nha_tuyen_dung WHERE employer_id = ?");
$stmt->execute([$id]);
$congty = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$congty) {
    echo "<h3>Không tìm thấy công ty này!</h3>";
    exit;
}

// 3. Xử lý khi người dùng bấm nút "Cập nhật"
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ten = $_POST['company_name'];
    $sdt = $_POST['phone'];
    $dc = $_POST['address'];

    // Lệnh UPDATE dữ liệu
    $sql_update = "UPDATE Nha_tuyen_dung SET company_name = ?, phone = ?, address = ? WHERE employer_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->execute([$ten, $sdt, $dc, $id]);

    // Hiện thông báo và quay về trang danh sách
    echo "<script>alert('Cập nhật thông tin công ty thành công!'); window.location.href='?page=cong-ty';</script>";
}
?>

<!-- Giao diện Form Sửa (Tái sử dụng CSS của trang Cài đặt cho đẹp) -->
<div class="header-action">
    <h2><i class="fa-solid fa-pen-to-square"></i> Cập nhật thông tin Công ty</h2>
    <a href="?page=cong-ty" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<div style="background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 600px;">
    <form method="POST" action="">
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Mã Nhà Tuyển Dụng (Không thể sửa)</label>
            <input type="text" value="<?= $congty['employer_id'] ?>" style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; background-color: #f1f3f9;" readonly>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Tên Công ty</label>
            <input type="text" name="company_name" value="<?= htmlspecialchars($congty['company_name']) ?>" style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;" required>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Số điện thoại</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($congty['phone']) ?>" style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;" required>
        </div>

        <div style="margin-bottom: 30px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Địa chỉ</label>
            <input type="text" name="address" value="<?= htmlspecialchars($congty['address']) ?>" style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;" required>
        </div>

        <button type="submit" class="btn btn-warning" style="padding: 12px 30px; font-size: 15px; font-weight: bold; width: 100%;">
            Lưu Cập Nhật
        </button>
    </form>
</div>