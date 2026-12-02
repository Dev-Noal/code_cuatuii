<?php
include 'connect.php';
// Xử lý khi bấm Lưu
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tieude = $_POST['title'];
    $luong = $_POST['salary'];
    $khuvuc = $_POST['work_area'];
    $mota = $_POST['description'];
    $congty_id = $_POST['employer_id'];
    $trangthai = $_POST['status'];

    $ma_job_moi = "JOB" . rand(1000, 9999); // Tự sinh mã Job

    $sql = "INSERT INTO Cong_viec (job_id, title, salary, work_area, description, employer_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute([$ma_job_moi, $tieude, $luong, $khuvuc, $mota, $congty_id, $trangthai])) {
        echo "<script>alert('Đăng tin việc làm thành công!'); window.location.href='?page=viec-lam';</script>";
    }
}

// Lấy danh sách Công ty để cho vào Dropdown
$ds_congty = $conn->query("SELECT employer_id, company_name FROM Nha_tuyen_dung ORDER BY company_name ASC");
?>

<div class="header-action">
    <h2><i class="fa-solid fa-briefcase"></i> Đăng Việc Làm Mới</h2>
    <a href="?page=viec-lam" class="btn btn-primary" style="text-decoration:none;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<div style="background: #fff; padding: 30px; border-radius: 10px; max-width: 700px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
    <form method="POST" action="">
        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Tiêu đề công việc</label>
            <input type="text" name="title" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
        </div>

        <div style="display: flex; gap: 20px; margin-bottom: 20px;">
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Mức lương</label>
                <input type="text" name="salary" placeholder="VD: 15 - 20 triệu" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
            </div>
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Khu vực</label>
                <input type="text" name="work_area" placeholder="VD: TP.HCM, Hà Nội..." required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
            </div>
        </div>

        <div style="display: flex; gap: 20px; margin-bottom: 20px;">
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Thuộc Công ty</label>
                <select name="employer_id" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <option value="">-- Chọn công ty --</option>
                    <?php while($ct = $ds_congty->fetch(PDO::FETCH_ASSOC)) { ?>
                        <option value="<?= $ct['employer_id'] ?>"><?= $ct['company_name'] ?></option>
                    <?php } ?>
                </select>
            </div>
            <div style="flex: 1;">
                <label style="font-weight: 600; display: block; margin-bottom: 8px;">Trạng thái</label>
                <select name="status" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <option value="Đang tuyển">Đang tuyển</option>
                    <option value="Đã đóng">Đã đóng</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Mô tả công việc</label>
            <textarea name="description" rows="5" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;"></textarea>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 16px;">Đăng Tin</button>
    </form>
</div>