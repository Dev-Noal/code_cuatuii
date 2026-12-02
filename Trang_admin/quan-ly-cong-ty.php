<?php
include 'connect.php';
// XỬ LÝ LỆNH XÓA CÔNG TY
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_xoa = $_GET['id'];
    
    // Xóa trong Database (Nhờ ON DELETE CASCADE, các việc làm của công ty này cũng sẽ tự động bay màu!)
    $stmt_xoa = $conn->prepare("DELETE FROM Nha_tuyen_dung WHERE employer_id = ?");
    $stmt_xoa->execute([$id_xoa]);
    
    // Báo thành công và tải lại trang
    echo "<script>alert('Đã xóa công ty thành công!'); window.location.href='?page=cong-ty';</script>";
}
?>

<div class="header-action">
    <h2>Quản lý Nhà Tuyển Dụng (Công ty)</h2>
    <a href="?page=them-cong-ty" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-plus"></i> Thêm công ty</a>
</div>

<div class="table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Mã NTD</th>
                <th>Tên Công ty</th>
                <th>Số điện thoại</th>
                <th>Địa chỉ</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql_congty = "SELECT employer_id, company_name, phone, address FROM Nha_tuyen_dung ORDER BY employer_id ASC";
            $stmt_congty = $conn->query($sql_congty);

            while ($row = $stmt_congty->fetch(PDO::FETCH_ASSOC)) {
                $id = htmlspecialchars($row['employer_id']); // Lấy ID để gắn vào nút bấm
                
                echo "<tr>";
                echo "<td>" . $id . "</td>";
                echo "<td><strong>" . htmlspecialchars($row['company_name']) . "</strong></td>";
                echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
                echo "<td>" . htmlspecialchars($row['address']) . "</td>";
                echo "<td>
                        <!-- Đổi button thành thẻ <a> để chuyển trang, mang theo ID -->
                        <a href='?page=sua-cong-ty&id=$id' class='btn btn-warning' style='text-decoration:none;'><i class='fa-solid fa-pen-to-square'></i> Sửa</a>
                        
                        <!-- Gắn link xóa và hộp thoại xác nhận (confirm) -->
                        <a href='?page=cong-ty&action=delete&id=$id' onclick=\"return confirm('Bạn có chắc muốn xóa công ty này? Toàn bộ việc làm của họ cũng sẽ bị xóa!');\" class='btn btn-danger' style='text-decoration:none;'><i class='fa-solid fa-trash'></i> Xóa</a>
                      </td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>