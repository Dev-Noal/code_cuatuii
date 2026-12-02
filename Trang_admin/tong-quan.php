<?php
include 'connect.php';

// BƯỚC 1: DÙNG BIẾN $conn ĐỂ ĐẾM SỐ LƯỢNG THỰC TẾ
$tong_uv = $conn->query("SELECT COUNT(*) FROM Nguoi_dung WHERE user_type = 'Ung_vien'")->fetchColumn();
$tong_ntd = $conn->query("SELECT COUNT(*) FROM Nha_tuyen_dung")->fetchColumn();

// SỬA: Đếm việc làm đang mở từ bảng Cong_viec (thay vì Ung_tuyen)
$tong_vl = $conn->query("SELECT COUNT(*) FROM Ung_tuyen WHERE status = 'Đang tuyển'")->fetchColumn();
$tong_ut = $conn->query("SELECT COUNT(*) FROM Ung_tuyen")->fetchColumn();
?>

<style>
    /* CSS dành riêng cho 4 thẻ thống kê */
    .dashboard-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .card-widget { background: #fff; padding: 25px 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; align-items: center; justify-content: space-between; border-left: 5px solid #4e73df; }
    .card-widget.green { border-left-color: #1cc88a; }
    .card-widget.orange { border-left-color: #f6c23e; }
    .card-widget.red { border-left-color: #e74a3b; }
    .card-info h4 { font-size: 13px; text-transform: uppercase; color: #858796; margin-bottom: 5px; font-weight: bold; }
    .card-info h2 { font-size: 26px; color: #3a3b45; font-weight: bold; }
    .card-icon { font-size: 35px; color: #dddfeb; }
    
    /* CSS cho khu vực bảng mới nhất */
    .recent-section { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .recent-section h3 { font-size: 16px; color: #4e73df; margin-bottom: 15px; border-bottom: 1px solid #eaeaea; padding-bottom: 10px; }
    .badge-status { padding: 4px 10px; border-radius: 15px; font-size: 12px; color: white; font-weight: bold; }
</style>

<div class="header-action">
    <h2>Tổng Quan Hệ Thống</h2>
    <button class="btn btn-primary"><i class="fa-solid fa-download"></i> Xuất báo cáo</button>
</div>

<div class="dashboard-cards">
    <div class="card-widget">
        <div class="card-info"><h4>Tổng Ứng Viên</h4><h2><?= $tong_uv ?></h2></div>
        <div class="card-icon"><i class="fa-solid fa-users"></i></div>
    </div>
    
    <div class="card-widget green">
        <div class="card-info"><h4>Nhà Tuyển Dụng</h4><h2><?= $tong_ntd ?></h2></div>
        <div class="card-icon"><i class="fa-solid fa-building"></i></div>
    </div>

    <div class="card-widget orange">
        <div class="card-info"><h4>Việc Làm Đang Mở</h4><h2><?= $tong_vl ?></h2></div>
        <div class="card-icon"><i class="fa-solid fa-briefcase"></i></div>
    </div>

    <div class="card-widget red">
        <div class="card-info"><h4>Lượt Ứng Tuyển (CV)</h4><h2><?= $tong_ut ?></h2></div>
        <div class="card-icon"><i class="fa-solid fa-file-lines"></i></div>
    </div>
</div>

<div class="recent-section">
    <h3><i class="fa-solid fa-clock-rotate-left"></i> Việc làm đăng gần đây nhất</h3>
    <div class="table-container" style="margin-top: 0;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã Job</th>
                    <th>Tiêu đề công việc</th>
                    <th>Tên Công ty</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // SỬA: Lấy cv.status từ bảng Cong_viec thay vì gọi từ bảng ut không tồn tại trong câu lệnh
                $sql_jobs = "SELECT cv.job_id, cv.title, ntd.company_name, cv.status
                             FROM Cong_viec cv
                             JOIN Nha_tuyen_dung ntd ON cv.employer_id = ntd.employer_id
                             ORDER BY cv.job_id DESC 
                             LIMIT 5";
                
                $stmt_jobs = $conn->query($sql_jobs);

                // Dùng vòng lặp while để in từng dòng ra thẻ <tr>
                while ($row = $stmt_jobs->fetch(PDO::FETCH_ASSOC)) {
                    // Đổi màu badge dựa vào trạng thái
                    $badge_color = ($row['status'] == 'Đang tuyển') ? '#1cc88a' : '#e74a3b';
                    
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['job_id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['company_name']) . "</td>";
                    // SỬA: Thêm cột hiển thị Trạng thái kèm badge màu sắc tương ứng
                    echo "<td><span class='badge-status' style='background-color: " . $badge_color . ";'>" . htmlspecialchars($row['status']) . "</span></td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>