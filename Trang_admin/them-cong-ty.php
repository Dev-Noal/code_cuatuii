<?php
include 'connect.php';
// Xử lý khi người dùng điền form và bấm nút "Thêm mới"
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ten = $_POST['company_name'];
    $sdt = $_POST['phone'];
    $dc = $_POST['address'];

    // Tự động tạo mã NTD ngẫu nhiên (Ví dụ: NTD + 4 số ngẫu nhiên)
    $ma_ntd_moi = "NTD" . rand(1000, 9999);

    // Lệnh INSERT để thêm dữ liệu vào Database
    $sql_insert = "INSERT INTO Nha_tuyen_dung (employer_id, company_name, phone, address) VALUES (?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    
    // Thực thi lệnh
    if ($stmt_insert->execute([$ma_ntd_moi, $ten, $sdt, $dc])) {
        // Hiện thông báo và quay về trang danh sách
        echo "<script>alert('Thêm công ty mới thành công!'); window.location.href='?page=cong-ty';</script>";
    } else {
        echo "<script>alert('Có lỗi xảy ra, vui lòng thử lại!');</script>";
    }
}
?>

<!-- Giao diện Form Thêm Mới -->
<div class="header-action">
    <h2><i class="fa-solid fa-square-plus"></i> Thêm Công ty mới</h2>
    <a href="?page=cong-ty" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<div style="background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 600px;">
    <form method="POST" action="">
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Tên Công ty</label>
            <input type="text" name="company_name" placeholder="Nhập tên công ty..." style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;" required>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Số điện thoại liên hệ</label>
            <input type="text" name="phone" placeholder="Nhập số điện thoại..." style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;" required>
        </div>

        <div style="margin-bottom: 30px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Địa chỉ</label>
            <input type="text" name="address" placeholder="Nhập địa chỉ trụ sở..." style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px;" required>
        </div>

        <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 15px; font-weight: bold; width: 100%;">
            <i class="fa-solid fa-check"></i> Lưu Công ty
        </button>
    </form>
</div>