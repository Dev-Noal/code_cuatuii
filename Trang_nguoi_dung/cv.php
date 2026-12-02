<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header("Location: ../sign_in/index.php");
    exit();
}

include '../sign_in/db.php';

$current_user_id = $_SESSION['user_id'];
$message = "";

// Xử lý upload CV
if (isset($_POST['btn_upload']) && isset($_FILES['cv_file'])) {
    $target_dir = "uploads/";
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $original_name = basename($_FILES["cv_file"]["name"]);
    $file_type = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $new_file_name = $current_user_id . "_" . time() . "_" . $original_name;
    $target_file = $target_dir . $new_file_name;

    $allowed_types = array('pdf', 'doc', 'docx');
    if (in_array($file_type, $allowed_types)) {
        if (move_uploaded_file($_FILES["cv_file"]["tmp_name"], $target_file)) {
            $cv_id = "CV" . rand(10000, 99999);
            
            $sql_insert = "INSERT INTO cv (cv_id, user_id, skill) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql_insert);
            $stmt->bind_param("sss", $cv_id, $current_user_id, $new_file_name);
            
            if ($stmt->execute()) {
                $message = "<div class='alert success'>✅ Tải lên CV thành công!</div>";
            } else {
                $message = "<div class='alert error'>❌ Lỗi lưu database: " . $conn->error . "</div>";
            }
            $stmt->close();
        } else {
            $message = "<div class='alert error'>❌ Có lỗi xảy ra khi di chuyển tệp tin.</div>";
        }
    } else {
        $message = "<div class='alert error'>❌ Định dạng file không hợp lệ! Chỉ hỗ trợ PDF, DOC, DOCX.</div>";
    }
}

// Xử lý xóa CV
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $cv_id_delete = $_GET['id'];
    $file_name_delete = $_GET['file'];
    $file_path = "uploads/" . $file_name_delete;

    if (file_exists($file_path)) {
        unlink($file_path);
    }

    $sql_delete = "DELETE FROM cv WHERE cv_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql_delete);
    $stmt->bind_param("ss", $cv_id_delete, $current_user_id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert success'>✅ Xóa CV thành công!</div>";
    } else {
        $message = "<div class='alert error'>❌ Lỗi khi xóa: " . $conn->error . "</div>";
    }
    $stmt->close();
}

$page_title = 'Quản lý CV';
include 'header.php';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý CV</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1B435B;
            --primary-dark: #0f2f42;
            --bg: #f0f2f5;
            --white: #ffffff;
            --text: #1e293b;
            --text-muted: #64748b;
            --border: #e5e7eb;
            --shadow: 0 2px 12px rgba(0,0,0,0.06);
            --radius: 12px;
            --success: #00b14f;
            --danger: #e11d48;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .page-wrapper {
            display: flex;
            gap: 30px;
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
            align-items: flex-start;
        }

        .main-content {
            flex: 1;
            min-width: 0;
        }

        .page-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i {
            color: var(--primary);
        }

        /* ===== CARD ===== */
        .card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 24px 28px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }

        .card h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f2f5;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h2 i {
            color: var(--primary);
        }

        /* ===== UPLOAD BOX ===== */
        .upload-box {
            border: 2px dashed var(--border);
            background: #fafbfc;
            padding: 50px 30px;
            text-align: center;
            border-radius: var(--radius);
            cursor: pointer;
            transition: all 0.3s;
        }

        .upload-box:hover {
            border-color: var(--primary);
            background: #f5f8fa;
        }

        .upload-box .icon {
            font-size: 48px;
            color: var(--primary);
            display: block;
            margin-bottom: 12px;
        }

        .upload-box p {
            color: var(--text-muted);
            font-size: 15px;
        }

        .upload-box .btn-upload {
            display: inline-block;
            margin-top: 16px;
            padding: 10px 28px;
            background: var(--primary);
            color: var(--white);
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
        }

        .upload-box .btn-upload:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .file-info {
            margin-top: 10px;
            color: var(--text-muted);
            font-size: 13px;
        }

        /* ===== CV LIST ===== */
        .cv-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 0;
            border-bottom: 1px solid #f1f3f5;
        }

        .cv-item:last-child {
            border-bottom: none;
        }

        .cv-item .cv-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .cv-item .cv-info .file-icon {
            font-size: 28px;
            color: var(--danger);
        }

        .cv-item .cv-info .file-icon.pdf {
            color: #e11d48;
        }

        .cv-item .cv-info .file-icon.doc {
            color: #2563eb;
        }

        .cv-item .cv-info h4 {
            font-size: 15px;
            font-weight: 600;
            color: var(--text);
        }

        .cv-item .cv-info p {
            font-size: 13px;
            color: var(--text-muted);
        }

        .cv-item .cv-actions {
            display: flex;
            gap: 8px;
        }

        .cv-item .cv-actions a {
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
        }

        .cv-item .cv-actions .view-btn {
            background: var(--primary);
            color: var(--white);
        }

        .cv-item .cv-actions .view-btn:hover {
            background: var(--primary-dark);
        }

        .cv-item .cv-actions .delete-btn {
            background: #fee2e2;
            color: var(--danger);
        }

        .cv-item .cv-actions .delete-btn:hover {
            background: #fecaca;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }

        .empty-state .icon {
            font-size: 56px;
            color: #d1d5db;
            display: block;
            margin-bottom: 12px;
        }

        .empty-state h3 {
            font-size: 18px;
            color: var(--text);
            margin-bottom: 4px;
        }

        .empty-state p {
            color: var(--text-muted);
            font-size: 14px;
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .alert.success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .alert.error {
            background: #fde8e8;
            color: var(--danger);
            border: 1px solid #fda4af;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .page-wrapper {
                flex-direction: column;
                gap: 20px;
            }
            .cv-item {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }
            .cv-item .cv-actions {
                width: 100%;
            }
            .cv-item .cv-actions a {
                flex: 1;
                text-align: center;
            }
            .card {
                padding: 18px 16px;
            }
            .upload-box {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>

<div class="page-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-title">
            <i class="fas fa-file-pdf"></i> Quản lý CV
        </div>

        <?php echo $message; ?>

        <!-- Upload CV -->
        <div class="card">
            <h2><i class="fas fa-upload"></i> Tải lên CV mới</h2>
            
            <form action="cv.php" method="POST" enctype="multipart/form-data">
                <div class="upload-box" onclick="document.getElementById('cv_file').click();">
                    <span class="icon"><i class="fas fa-cloud-upload-alt"></i></span>
                    <p><strong>Nhấp để chọn file</strong> hoặc kéo thả vào đây</p>
                    <p style="font-size: 13px; margin-top: 4px;">Hỗ trợ: PDF, DOC, DOCX (tối đa 5MB)</p>
                    <span class="btn-upload"><i class="fas fa-folder-open"></i> Chọn tệp</span>
                    <input type="file" name="cv_file" id="cv_file" style="display:none;" onchange="this.form.submit();">
                    <input type="hidden" name="btn_upload" value="1">
                </div>
                <div class="file-info" id="fileInfo"></div>
            </form>
        </div>

        <!-- Danh sách CV -->
        <div class="card">
            <h2><i class="fas fa-list"></i> CV đã tải lên</h2>

            <?php
            $sql_select = "SELECT cv_id, skill FROM cv WHERE user_id = ?";
            $stmt = $conn->prepare($sql_select);
            $stmt->bind_param("s", $current_user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $db_file_name = $row['skill']; 
                    $cv_id = $row['cv_id'];
                    
                    $parts = explode('_', $db_file_name);
                    $clean_name = count($parts) > 2 ? $parts[2] : $db_file_name;
                    
                    $file_ext = strtolower(pathinfo($clean_name, PATHINFO_EXTENSION));
                    $file_icon = ($file_ext == 'pdf') ? 'fa-file-pdf pdf' : 'fa-file-word doc';
                    ?>
                    <div class="cv-item">
                        <div class="cv-info">
                            <span class="file-icon <?php echo $file_icon; ?>"><i class="fas <?php echo $file_icon; ?>"></i></span>
                            <div>
                                <h4><?php echo htmlspecialchars($clean_name); ?></h4>
                                <p>🆔 <?php echo htmlspecialchars($cv_id); ?></p>
                            </div>
                        </div>
                        <div class="cv-actions">
                            <a href="uploads/<?php echo $db_file_name; ?>" target="_blank" class="view-btn"><i class="fas fa-eye"></i> Xem</a>
                            <a href="cv.php?action=delete&id=<?php echo $cv_id; ?>&file=<?php echo $db_file_name; ?>" 
                               onclick="return confirm('Bạn có chắc chắn muốn xóa CV này không?')" 
                               class="delete-btn"><i class="fas fa-trash"></i> Xóa</a>
                        </div>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="empty-state">
                    <span class="icon"><i class="fas fa-file-pdf"></i></span>
                    <h3>Chưa có CV nào</h3>
                    <p>Hãy tải lên CV đầu tiên của bạn</p>
                </div>
                <?php
            }
            $stmt->close();
            ?>
        </div>
    </div>
</div>

<script>
    document.getElementById('cv_file').addEventListener('change', function(e) {
        var fileName = e.target.files[0]?.name || 'Chưa chọn file';
        document.getElementById('fileInfo').innerHTML = '📎 Đã chọn: <strong>' + fileName + '</strong>';
    });
</script>

</body>
</html>

<?php 
$conn->close();
include 'footer.php'; 
?>