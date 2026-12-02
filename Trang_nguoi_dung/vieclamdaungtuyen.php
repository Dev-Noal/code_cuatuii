<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header("Location: ../sign_in/index.php");
    exit();
}

$page_title = "Việc làm đã ứng tuyển";
include 'header.php';
include '../sign_in/db.php';

$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        .container {
            max-width: 1200px;
            margin: 30px auto;
            display: flex;
            gap: 20px;
            padding: 0 20px;
        }
        .content { flex: 1; }
        .card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h2 {
            margin-bottom: 20px;
            color: #1B435B;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f1f3f5;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #1B435B;
            border-bottom: 2px solid #e5e7eb;
        }
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        tr:hover {
            background: #f8fafc;
        }
        .empty {
            text-align: center;
            padding: 50px;
            color: #888;
            font-size: 18px;
        }
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-success {
            background: #dcfce7;
            color: #166534;
        }
        .badge-pending {
            background: #fef9c3;
            color: #854d0e;
        }
        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }
        .btn {
            display: inline-block;
            padding: 6px 15px;
            background: #1B435B;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
            transition: 0.3s;
        }
        .btn:hover {
            background: #0f2f42;
        }
        .job-title {
            font-weight: 600;
            color: #1B435B;
        }
        .company-name {
            color: #64748b;
        }
        .status-filter {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 6px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            background: white;
            cursor: pointer;
            font-size: 13px;
            transition: 0.3s;
        }
        .filter-btn:hover {
            background: #f1f3f5;
        }
        .filter-btn.active {
            background: #1B435B;
            color: white;
            border-color: #1B435B;
        }
        .count-badge {
            background: #e5e7eb;
            color: #1B435B;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 13px;
            margin-left: 10px;
        }
    </style>
</head>
<body>

<div class="container">
    <?php include 'sidebar.php'; ?>
    
    <div class="content">
        <h1 style="color:#1B435B; margin-bottom:20px;">📋 Việc làm đã ứng tuyển</h1>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
                <h2>Danh sách ứng tuyển</h2>
                <span class="count-badge">
                    <?php 
                        $count_sql = "SELECT COUNT(*) as total FROM ung_tuyen WHERE user_id = ?";
                        $count_stmt = $conn->prepare($count_sql);
                        $count_stmt->bind_param("s", $user_id);
                        $count_stmt->execute();
                        $count_result = $count_stmt->get_result();
                        $count_row = $count_result->fetch_assoc();
                        echo $count_row['total'] . ' ứng tuyển';
                        $count_stmt->close();
                    ?>
                </span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Vị trí công việc</th>
                        <th>Công ty</th>
                        <th>Ngày ứng tuyển</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT 
                                ut.apply_id,
                                cviec.title AS job_title,
                                IFNULL(ntd.company_name, 'Chưa cập nhật') AS company_name,
                                ut.apply_date AS apply_date,
                                ut.status AS status
                            FROM ung_tuyen ut
                            LEFT JOIN cong_viec cviec ON ut.job_id = cviec.job_id
                            LEFT JOIN nha_tuyen_dung ntd ON cviec.employer_id = ntd.employer_id
                            WHERE ut.user_id = ?
                            ORDER BY ut.apply_date DESC";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            // Xác định màu badge theo trạng thái
                            $status_text = $row['status'] ?? 'Đang xử lý';
                            $badge_class = 'badge-pending';
                            if ($status_text == 'Đã duyệt' || $status_text == 'Chấp nhận') {
                                $badge_class = 'badge-success';
                            } else if ($status_text == 'Từ chối' || $status_text == 'Không phù hợp') {
                                $badge_class = 'badge-danger';
                            } else if ($status_text == 'Đang xử lý' || $status_text == 'Chờ duyệt') {
                                $badge_class = 'badge-pending';
                            } else {
                                $badge_class = 'badge-warning';
                            }
                            
                            // Định dạng ngày
                            $date = date_create($row['apply_date']);
                            $formatted_date = $date ? date_format($date, "d/m/Y H:i") : '--/--/----';
                            
                            echo "<tr>";
                            echo "<td class='job-title'>" . htmlspecialchars($row['job_title'] ?? 'Không xác định') . "</td>";
                            echo "<td class='company-name'>" . htmlspecialchars($row['company_name']) . "</td>";
                            echo "<td>" . $formatted_date . "</td>";
                            echo "<td><span class='badge " . $badge_class . "'>" . $status_text . "</span></td>";
                            echo "<td>
                                    <a href='../Chi_tiet_viec_lam/index.php?id=" . urlencode($row['apply_id']) . "' class='btn'>Xem chi tiết</a>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo '<tr>
                                <td colspan="5" class="empty">
                                    <div style="text-align:center;">
                                        <div style="font-size: 48px; margin-bottom: 15px;">📭</div>
                                        <p style="font-size: 18px; font-weight: 600; color: #1B435B;">Chưa ứng tuyển công việc nào</p>
                                        <p style="color: #888; margin-top: 5px;">Hãy bắt đầu tìm kiếm và ứng tuyển ngay hôm nay!</p>
                                        <a href="../Trang_tim_kiem_viec_lam/index.php" style="display: inline-block; margin-top: 15px; padding: 10px 25px; background: #00b14f; color: white; text-decoration: none; border-radius: 5px;">🔍 Tìm việc ngay</a>
                                    </div>
                                </td>
                              </tr>';
                    }
                    $stmt->close();
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
<?php 
$conn->close();
include 'footer.php'; 
?>