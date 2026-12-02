<?php
include 'connect.php';

// --- 1. LẤY DỮ LIỆU TỔNG QUÁT ---
$tong_nguoi_dung = $conn->query("SELECT COUNT(*) FROM Nguoi_dung")->fetchColumn();

// Đvector SỬA: Thay cột 'status' thành 'trang_thai' (Nếu database của bạn vẫn lỗi, hãy xóa đoạn: WHERE trang_thai = 'Đang tuyển')
try {
    $viec_lam_dang_tuyen = $conn->query("SELECT COUNT(*) FROM Cong_viec WHERE trang_thai = 'Đang tuyển'")->fetchColumn();
    $so_job_mo = $conn->query("SELECT COUNT(*) FROM Cong_viec WHERE trang_thai = 'Đang tuyển'")->fetchColumn();
    $so_job_dong = $conn->query("SELECT COUNT(*) FROM Cong_viec WHERE trang_thai = 'Đã đóng'")->fetchColumn();
} catch (PDOException $e) {
    // Phương án dự phòng nếu database không có cả cột trang_thai: Lấy tổng số công việc để web không bị sập lỗi đỏ
    $viec_lam_dang_tuyen = $conn->query("SELECT COUNT(*) FROM Cong_viec")->fetchColumn();
    $so_job_mo = $viec_lam_dang_tuyen;
    $so_job_dong = 0;
}

$tong_cv = $conn->query("SELECT COUNT(*) FROM Ung_tuyen")->fetchColumn();

// --- 2. LẤY DỮ LIỆU CHI TIẾT ĐỂ VẼ BIỂU ĐỒ ---
$so_ung_vien = $conn->query("SELECT COUNT(*) FROM Nguoi_dung WHERE user_type = 'Ung_vien'")->fetchColumn();

// Bọc try-catch phòng trường hợp bảng Nhà tuyển dụng đặt tên khác (ví dụ: nha_tuyen_dung viết thường)
try {
    $so_nha_tuyen_dung = $conn->query("SELECT COUNT(*) FROM Nha_tuyen_dung")->fetchColumn();
} catch (PDOException $e) {
    $so_nha_tuyen_dung = 0; 
}

// --- 3. TÍNH TOÁN PHẦN TRĂM (%) ---
$tong_users = ($so_ung_vien + $so_nha_tuyen_dung > 0) ? ($so_ung_vien + $so_nha_tuyen_dung) : 1; 
$pt_ung_vien = round(($so_ung_vien / $tong_users) * 100);
$pt_ntd = round(($so_nha_tuyen_dung / $tong_users) * 100);

$tong_jobs = ($so_job_mo + $so_job_dong > 0) ? ($so_job_mo + $so_job_dong) : 1;
$pt_job_mo = round(($so_job_mo / $tong_jobs) * 100);
$pt_job_dong = round(($so_job_dong / $tong_jobs) * 100);
?>

<h2>Báo cáo & Thống kê</h2>
<p style="color: #666; margin-bottom: 20px;">Cập nhật tình hình hoạt động của hệ thống.</p>

<div style="display: flex; gap: 20px; margin-bottom: 30px;">
    <div style="flex: 1; background: #e3f2fd; padding: 20px; border-radius: 8px; border-left: 5px solid #2196f3;">
        <h4 style="color: #1565c0; font-size: 13px; text-transform: uppercase;">Tổng số Người dùng</h4>
        <h2 style="font-size: 30px; margin-top: 10px;"><?= $tong_nguoi_dung ?></h2>
    </div>
    <div style="flex: 1; background: #e8f5e9; padding: 20px; border-radius: 8px; border-left: 5px solid #4caf50;">
        <h4 style="color: #2e7d32; font-size: 13px; text-transform: uppercase;">Việc làm đang tuyển</h4>
        <h2 style="font-size: 30px; margin-top: 10px;"><?= $viec_lam_dang_tuyen ?></h2>
    </div>
    <div style="flex: 1; background: #fff3e0; padding: 20px; border-radius: 8px; border-left: 5px solid #ff9800;">
        <h4 style="color: #ef6c00; font-size: 13px; text-transform: uppercase;">Hồ sơ ứng tuyển (CV)</h4>
        <h2 style="font-size: 30px; margin-top: 10px;"><?= $tong_cv ?></h2>
    </div>
</div>

<style>
    .chart-box { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); flex: 1; }
    .chart-title { color: #4e73df; font-size: 16px; margin-bottom: 20px; border-bottom: 1px solid #eaeaea; padding-bottom: 10px; }
    .bar-group { margin-bottom: 15px; }
    .bar-label { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 5px; color: #333; font-weight: 500; }
    .bar-bg { width: 100%; background-color: #eaecf4; border-radius: 5px; height: 18px; overflow: hidden; }
    .bar-fill { height: 100%; transition: width 0.5s ease-in-out; }
</style>

<div style="display: flex; gap: 20px;">
    
    <div class="chart-box">
        <h3 class="chart-title">Tỉ lệ Người Dùng</h3>
        
        <div class="bar-group">
            <div class="bar-label"><span>Ứng viên (<?= $so_ung_vien ?>)</span> <span><?= $pt_ung_vien ?>%</span></div>
            <div class="bar-bg">
                <div class="bar-fill" style="width: <?= $pt_ung_vien ?>%; background-color: #4e73df;"></div>
            </div>
        </div>

        <div class="bar-group">
            <div class="bar-label"><span>Nhà tuyển dụng (<?= $so_nha_tuyen_dung ?>)</span> <span><?= $pt_ntd ?>%</span></div>
            <div class="bar-bg">
                <div class="bar-fill" style="width: <?= $pt_ntd ?>%; background-color: #1cc88a;"></div>
            </div>
        </div>
    </div>

    <div class="chart-box">
        <h3 class="chart-title">Tình trạng Việc Làm</h3>
        
        <div class="bar-group">
            <div class="bar-label"><span>Đang tuyển (<?= $so_job_mo ?>)</span> <span><?= $pt_job_mo ?>%</span></div>
            <div class="bar-bg">
                <div class="bar-fill" style="width: <?= $pt_job_mo ?>%; background-color: #1cc88a;"></div>
            </div>
        </div>

        <div class="bar-group">
            <div class="bar-label"><span>Đã đóng (<?= $so_job_dong ?>)</span> <span><?= $pt_job_dong ?>%</span></div>
            <div class="bar-bg">
                <div class="bar-fill" style="width: <?= $pt_job_dong ?>%; background-color: #e74a3b;"></div>
            </div>
        </div>
    </div>

</div>