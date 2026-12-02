<?php
include 'connect.php';
$thong_bao = "";

// XỬ LÝ LƯU DỮ LIỆU
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $site_name_moi = $_POST['site_name'];
    $admin_email_moi = $_POST['admin_email'];

    $conn->prepare("UPDATE Cai_dat SET setting_value = ? WHERE setting_key = 'site_name'")->execute([$site_name_moi]);
    $conn->prepare("UPDATE Cai_dat SET setting_value = ? WHERE setting_key = 'admin_email'")->execute([$admin_email_moi]);

    $thong_bao = "<div class='alert alert-success'><i class='fa-solid fa-circle-check'></i> Cập nhật cài đặt hệ thống thành công! Hệ thống sẽ tự động cập nhật hiển thị.</div>";
}

// LẤY DỮ LIỆU ĐỂ HIỂN THỊ LÊN FORM
$stmt_cai_dat = $conn->query("SELECT setting_key, setting_value FROM Cai_dat");
$cai_dat = [];
while ($row = $stmt_cai_dat->fetch(PDO::FETCH_ASSOC)) {
    $cai_dat[$row['setting_key']] = $row['setting_value'];
}
?>

<!-- CSS SIÊU ĐẸP CHO TRANG CÀI ĐẶT -->
<style>
    .settings-wrapper { display: flex; gap: 30px; align-items: flex-start; }
    .settings-card { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); flex: 1; max-width: 700px; }
    .settings-info { width: 300px; background: #f8f9fe; padding: 25px; border-radius: 10px; border: 1px solid #eaeaea; }
    
    .section-title { font-size: 16px; color: #4e73df; border-bottom: 2px solid #eaecf4; padding-bottom: 10px; margin-bottom: 25px; margin-top: 30px; font-weight: bold; }
    .section-title:first-child { margin-top: 0; }
    
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; font-weight: 600; color: #3a3b45; margin-bottom: 8px; font-size: 14px; }
    .form-control { width: 100%; padding: 12px 15px; border: 1px solid #d1d3e2; border-radius: 6px; font-size: 14px; color: #6e707e; transition: all 0.3s; }
    .form-control:focus { outline: none; border-color: #4e73df; box-shadow: 0 0 0 3px rgba(78,115,223,0.1); }
    
    .alert-success { background-color: #1cc88a; color: white; padding: 15px 20px; border-radius: 6px; margin-bottom: 20px; font-weight: 500; display: flex; gap: 10px; align-items: center; }
</style>

<div class="header-action">
    <h2><i class="fa-solid fa-gears" style="color: #4e73df; margin-right: 10px;"></i> Cấu hình Hệ thống</h2>
</div>

<?= $thong_bao ?>

<div class="settings-wrapper">
    <!-- Bảng Form Cài đặt (Bên trái) -->
    <div class="settings-card">
        <form method="POST" action="">
            
            <h3 class="section-title"><i class="fa-solid fa-globe"></i> Thông tin chung</h3>
            
            <div class="form-group">
                <label class="form-label">Tên Website / Thương hiệu</label>
                <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($cai_dat['site_name'] ?? '') ?>" placeholder="Nhập tên website..." required>
                <small style="color: #858796; margin-top: 5px; display: block;">Tên này sẽ hiển thị ở thanh Menu bên trái và thanh tiêu đề trình duyệt.</small>
            </div>

            <div class="form-group">
                <label class="form-label">Email Liên hệ (Quản trị viên)</label>
                <input type="email" name="admin_email" class="form-control" value="<?= htmlspecialchars($cai_dat['admin_email'] ?? '') ?>" placeholder="admin@domain.com" required>
            </div>

            <h3 class="section-title"><i class="fa-solid fa-shield-halved"></i> Trạng thái hoạt động</h3>
            
            <div class="form-group">
                <label class="form-label">Chế độ Website</label>
                <select name="status" class="form-control">
                    <option value="hoatdong">🟢 Đang hoạt động bình thường</option>
                    <option value="baotri">🔴 Chế độ bảo trì (Tạm đóng)</option>
                </select>
            </div>

            <hr style="border: 0; border-top: 1px solid #eaecf4; margin: 30px 0 20px 0;">

            <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 15px; font-weight: bold;">
                <i class="fa-solid fa-cloud-arrow-up"></i> Lưu Thay Đổi
            </button>
        </form>
    </div>

    <!-- Hướng dẫn / Thông tin thêm (Bên phải) -->
    <div class="settings-info">
        <h4 style="color: #3a3b45; font-size: 15px; margin-bottom: 15px;"><i class="fa-solid fa-circle-info text-primary"></i> Hướng dẫn</h4>
        <p style="font-size: 13px; color: #666; line-height: 1.6; margin-bottom: 15px;">
            Mọi thay đổi trong phần <strong>Cấu hình Hệ thống</strong> sẽ ảnh hưởng trực tiếp đến toàn bộ website của bạn.
        </p>
        <ul style="font-size: 13px; color: #666; padding-left: 15px; line-height: 1.8;">
            <li>Chế độ bảo trì sẽ chặn người dùng truy cập.</li>
            <li>Email quản trị dùng để nhận thông báo có người đăng ký mới.</li>
        </ul>
    </div>
</div>