<?php
include 'connect.php';
// 1. XỬ LÝ LỆNH XÓA (Sử dụng đúng cột apply_id)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_xoa = $_GET['id'];
    try {
        $stmt_xoa = $conn->prepare("DELETE FROM ung_tuyen WHERE apply_id = ?");
        $stmt_xoa->execute([$id_xoa]);
        echo "<script>alert('Đã xóa hồ sơ thành công!'); window.location.href='?page=ung-tuyen';</script>";
    } catch (PDOException $e) {
        echo "<div style='color:red; padding:10px;'>Lỗi xóa: " . $e->getMessage() . "</div>";
    }
}

// 2. LẤY TỔNG SỐ LƯỢNG
$tong_hoso = $conn->query("SELECT COUNT(*) FROM ung_tuyen")->fetchColumn();
?>

<div class="header-action">
    <h2><i class="fa-solid fa-file-signature" style="color: #4e73df;"></i> Quản lý Ứng tuyển</h2>
    <div style="background: #4e73df; color: white; padding: 6px 18px; border-radius: 20px; font-size: 14px; font-weight: bold;">
        Hiện có: <?= $tong_hoso ?> hồ sơ
    </div>
</div>

<div class="table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Mã Đơn</th>
                <th>Ứng viên</th>
                <th>Công việc</th>
                <th>Ngày nộp</th>
                <th>Trạng thái</th>
                <th style="text-align: center;">Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // TRUY VẤN CHÍNH: Sử dụng apply_id và apply_date theo đúng ảnh phpMyAdmin
            $sql_ut = "SELECT 
                ut.apply_id, 
                nd.fullname AS ten_nguoi_dung, 
                cv.title AS ten_cong_viec, 
                ut.apply_date, 
                ut.status 
           FROM ung_tuyen ut
           JOIN nguoi_dung nd ON ut.user_id = nd.user_id
           JOIN cong_viec cv ON ut.job_id = cv.job_id
           ORDER BY ut.apply_date DESC";

            try {
                $stmt_ut = $conn->query($sql_ut);

                if ($stmt_ut->rowCount() > 0) {
                    while ($row = $stmt_ut->fetch(PDO::FETCH_ASSOC)) {
                        $id_don = htmlspecialchars($row['apply_id']);
                        ?>
                        <tr>
                            <td><strong>#<?= $id_don ?></strong></td>
                            <td><?= htmlspecialchars($row['ten_nguoi_dung']) ?></td>
                            <td><span style="color: #2e59d9; font-weight: 500;"><?= htmlspecialchars($row['ten_cong_viec']) ?></span></td>
                            <td><?= date("d/m/Y H:i", strtotime($row['apply_date'])) ?></td>
                            <td>
                                <span style="padding: 4px 10px; border-radius: 12px; font-size: 12px; background: #f1f3f9; color: #666; border: 1px solid #ddd;">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <a href="?page=ung-tuyen&action=delete&id=<?= $id_don ?>" 
                                   onclick="return confirm('Bạn có chắc chắn muốn xóa hồ sơ <?= $id_don ?>?');" 
                                   class="btn btn-danger" style="padding: 5px 10px;">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </td>
                        </tr>
                        <?php
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align:center; padding:40px; color:#999;'>Danh sách ứng tuyển đang trống.</td></tr>";
                }
            } catch (PDOException $e) {
                echo "<tr><td colspan='6' style='color:red; padding:20px; background:#fff1f0;'>
                        <strong>Lỗi SQL:</strong> " . $e->getMessage() . "
                      </td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>