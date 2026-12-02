<?php
include 'connect.php';
$id = $_GET['id'] ?? '';

// Lấy dữ liệu công việc hiện tại
$stmt = $conn->prepare("SELECT * FROM Cong_viec WHERE job_id = ?");
$stmt->execute([$id]);
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) { echo "<h3>Không tìm thấy việc làm này!</h3>"; exit; }

// Xử lý khi bấm nút Cập nhật
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tieude = $_POST['title'];
    $luong = $_POST['salary'];
    $khuvuc = $_POST['work_area'];
    $mota = $_POST['description'];
    $congty_id = $_POST['employer_id'];
    $trangthai = $_POST['status'];

    $sql_update = "UPDATE Cong_viec SET title=?, salary=?, work_area=?, description=?, employer_id=?, status=? WHERE job_id=?";
    $stmt_up = $conn->prepare($sql_update);
    $stmt_up->execute([$tieude, $luong, $khuvuc, $mota, $congty_id, $trangthai, $id]);

    echo "<script>alert('Cập nhật việc làm thành công!'); window.location.href='?page=viec-lam';</script>";
}

// Lấy danh sách Công ty cho Dropdown
$ds_congty = $conn->query("SELECT employer_id, company_name FROM Nha_tuyen_dung ORDER BY company_name ASC");
?>

<div class="header-action">
    <h2><i class="fa-solid fa-pen-to-square"></i> Cập Nhật Việc Làm</h2>
    <a href="?page=viec-lam" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<div style="background: #fff; padding: 30px; border-radius: 10px; max-width: 700px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
    <form method="POST" action="">
        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Mã Việc Làm (Không sửa)</label>
            <input type="text" value="<?= $job['job_id'] ?>" readonly style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; background: #f1f3f9;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Tiêu đề công việc</label>
            <input type="text" name="title" value="<?= htmlspecialchars($job['title']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="display: flex; gap: 20px; margin-bottom: 20px;">
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Mức lương</label>
                <input type="text" name="salary" value="<?= htmlspecialchars($job['salary']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
            </div>
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Khu vực</label>
                <input type="text" name="work_area" value="<?= htmlspecialchars($job['work_area']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
            </div>
        </div>

        <div style="display: flex; gap: 20px; margin-bottom: 20px;">
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Thuộc Công ty</label>
                <select name="employer_id" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <?php while($ct = $ds_congty->fetch(PDO::FETCH_ASSOC)) { 
                        // Kiểm tra xem công ty nào đang được chọn
                        $selected = ($ct['employer_id'] == $job['employer_id']) ? 'selected' : '';
                    ?>
                        <option value="<?= $ct['employer_id'] ?>" <?= $selected ?>><?= $ct['company_name'] ?></option>
                    <?php } ?>
                </select>
            </div>
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Trạng thái</label>
                <select name="status" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <option value="Đang tuyển" <?= ($job['status'] == 'Đang tuyển') ? 'selected' : '' ?>>Đang tuyển</option>
                    <option value="Đã đóng" <?= ($job['status'] == 'Đã đóng') ? 'selected' : '' ?>>Đã đóng</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Mô tả công việc</label>
            <textarea name="description" rows="5" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;"><?= htmlspecialchars($job['description']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-warning" style="width: 100%; padding: 12px; font-size: 16px;">Lưu Cập Nhật</button>
    </form>
</div>