<?php
include 'connect.php';
// XỬ LÝ LỆNH XÓA VIỆC LÀM
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_xoa = $_GET['id'];
    $stmt_xoa = $conn->prepare("DELETE FROM Cong_viec WHERE job_id = ?");
    $stmt_xoa->execute([$id_xoa]);
    echo "<script>alert('Đã xóa việc làm thành công!'); window.location.href='?page=viec-lam';</script>";
}
?>

<div class="header-action">
    <h2>Danh sách Việc Làm</h2>
    <!-- Đổi nút thành link sang trang thêm mới -->
    <a href="?page=them-viec-lam" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-plus"></i> Đăng tin mới</a>
</div>

<div class="table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Mã Job</th>
                <th>Tiêu đề công việc</th>
                <th>Mức lương</th>
                <th>Khu vực</th>
                <th>Mã NTD</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql_vieclam = "SELECT job_id, title, salary, work_area, employer_id, status FROM Cong_viec ORDER BY created_at DESC";
            $stmt_vieclam = $conn->query($sql_vieclam);

            while ($row = $stmt_vieclam->fetch(PDO::FETCH_ASSOC)) {
                $id = htmlspecialchars($row['job_id']);
                $badge_color = ($row['status'] == 'Đang tuyển') ? '#1cc88a' : '#e74a3b';

                echo "<tr>";
                echo "<td>" . $id . "</td>";
                echo "<td><strong>" . htmlspecialchars($row['title']) . "</strong></td>";
                echo "<td>" . htmlspecialchars($row['salary']) . "</td>";
                echo "<td>" . htmlspecialchars($row['work_area']) . "</td>";
                echo "<td>" . htmlspecialchars($row['employer_id']) . "</td>";
                echo "<td><span class='badge-status' style='background-color: $badge_color; padding: 4px 10px; border-radius: 15px; color: white; font-size: 12px;'>".htmlspecialchars($row['status'])."</span></td>";
                echo "<td>
                        <!-- Nút Sửa -->
                        <a href='?page=sua-viec-lam&id=$id' class='btn btn-warning' style='text-decoration:none;'><i class='fa-solid fa-pen-to-square'></i></a>
                        <!-- Nút Xóa -->
                        <a href='?page=viec-lam&action=delete&id=$id' onclick=\"return confirm('Bạn có chắc muốn xóa tin tuyển dụng này?');\" class='btn btn-danger' style='text-decoration:none;'><i class='fa-solid fa-trash'></i></a>
                      </td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>