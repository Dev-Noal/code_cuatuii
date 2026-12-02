<?php
include 'connect.php';
// XỬ LÝ LỆNH XÓA NGƯỜI DÙNG
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_xoa = $_GET['id'];
    
    // Xóa trong Database (Nếu họ là Ứng viên, CV của họ cũng sẽ tự động bị xóa nếu bạn đã cài khóa ngoại)
    $stmt_xoa = $conn->prepare("DELETE FROM Nguoi_dung WHERE user_id = ?");
    $stmt_xoa->execute([$id_xoa]);
    
    echo "<script>alert('Đã xóa người dùng thành công!'); window.location.href='?page=nguoi-dung';</script>";
}
?>

<div class="header-action">
    <h2>Quản lý Người Dùng</h2>
    <!-- Chuyển nút Thêm thành Link -->
    <a href="?page=them-nguoi-dung" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-plus"></i> Thêm người dùng</a>
</div>

<div class="table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Họ và Tên</th>
                <th>Email</th>
                <th>Loại tài khoản</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql_nguoidung = "SELECT user_id, user_name, email, user_type FROM Nguoi_dung ORDER BY user_id DESC";
            $stmt_nguoidung = $conn->query($sql_nguoidung);

            while ($row = $stmt_nguoidung->fetch(PDO::FETCH_ASSOC)) {
                $id = htmlspecialchars($row['user_id']);
                
                // Xử lý màu sắc cho Loại tài khoản
                $loai_tk = ''; $mau_chu = '';
                // Xử lý màu sắc cho Loại tài khoản
$loai_tk = ''; $mau_chu = '';
$type = strtolower(trim($row['user_type'])); // Chuyển về chữ thường để dễ so sánh

if ($type == 'candidate' || $type == 'ung_vien') {
    $loai_tk = 'Ứng viên'; $mau_chu = 'blue';
} elseif ($type == 'nha_tuyen_dung' || $type == 'employer') {
    $loai_tk = 'Nhà tuyển dụng'; $mau_chu = 'green';
} else {
    $loai_tk = 'Trống'; $mau_chu = 'red';
}

                echo "<tr>";
                echo "<td>" . $id . "</td>";
                echo "<td><strong>" . htmlspecialchars($row['user_name']) . "</strong></td>";
                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                echo "<td><span style='color: $mau_chu; font-weight: 500; background: #f8f9fe; padding: 5px 10px; border-radius: 5px; border: 1px solid #eaeaea;'>" . $loai_tk . "</span></td>";
                echo "<td>
                        <!-- Nút Sửa -->
                        <a href='?page=sua-nguoi-dung&id=$id' class='btn btn-warning' style='text-decoration:none;'><i class='fa-solid fa-pen-to-square'></i></a>
                        <!-- Nút Xóa -->
                        <a href='?page=nguoi-dung&action=delete&id=$id' onclick=\"return confirm('Bạn có chắc muốn xóa tài khoản này?');\" class='btn btn-danger' style='text-decoration:none;'><i class='fa-solid fa-trash'></i></a>
                      </td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>