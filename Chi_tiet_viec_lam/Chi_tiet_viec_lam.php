<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "../sign_in/db.php";

// Lấy ID từ URL
$job_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

// Nếu không có ID, lấy job_id đầu tiên
if (empty($job_id)) {
    $first_sql = "SELECT job_id FROM Cong_viec LIMIT 1";
    $first_result = $conn->query($first_sql);
    if ($first_result && $first_result->num_rows > 0) {
        $first_row = $first_result->fetch_assoc();
        $job_id = $first_row['job_id'];
    } else {
        echo "❌ Không có công việc nào trong database!";
        echo "<br><a href='../Trang_tim_kiem_viec_lam/index.php'>Quay lại trang tìm kiếm</a>";
        exit();
    }
}

// Truy vấn lấy dữ liệu theo job_id
$sql = "SELECT c.*, n.company_name, n.phone, n.company_desscription, n.logo
        FROM Cong_viec c 
        LEFT JOIN Nha_tuyen_dung n ON c.employer_id = n.employer_id 
        WHERE c.job_id = '$job_id'";

$result = $conn->query($sql);

// Kiểm tra nếu không có dữ liệu
if ($result->num_rows == 0) {
    echo "❌ Không tìm thấy công việc với ID: " . $job_id;
    echo "<br><a href='../Trang_tim_kiem_viec_lam/index.php'>Quay lại trang tìm kiếm</a>";
    exit();
}

$row = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết việc làm</title>
    <link rel="stylesheet" href="Chi_tiet_viec_lam.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

    <!-- ===== HEADER GIỐNG TRANG CHỦ ===== -->
<header class="header">
    <div class="left">
        <div class="logo">
            <img src="../Trang_chu/images/logo.png" class="logo" style="height: 123px; width: 184px;">
        </div>

        <div class="navbar">
            <div class="nav-item">
                Công cụ <span>▼</span>
                <div class="dropdown">
                    <div>Viết CV</div>
                    <div>Tính lương</div>
                    <div>So sánh lương</div>
                </div>
            </div>

            <div class="nav-item">
                Việc làm <span>▼</span>
                <div class="dropdown">
                    <div>Việc làm IT</div>
                    <div>Việc làm Marketing</div>
                    <div>Việc làm Part-time</div>
                </div>
            </div>

            <div class="nav-item">
                Cẩm nang nghề nghiệp <span>▼</span>
                <div class="dropdown">
                    <div>Phỏng vấn</div>
                    <div>CV & Portfolio</div>
                    <div>Kỹ năng mềm</div>
                </div>
            </div>
        </div>  
    </div>

    <div class="auth-buttons">
        <?php if(isset($_SESSION['username'])){ ?>
            <!-- Đã đăng nhập -->
            <div class="user-menu">
                <a href="#" class="icon-btn">
                    <img src="../Trang_chu/images/bell.svg">
                </a>
                <a href="#" class="icon-btn">
                    <img src="../Trang_chu/images/message.svg">
                </a>
                <div class="profile-box">
                    <?php if(isset($_SESSION['fullname'])): ?>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <img src="../Trang_chu/images/avartar.png" class="avartar" style="width: 40px; height: 40px; border-radius: 50%;">
                            <span style="color: #1B435B;"><?php echo $_SESSION['fullname']; ?></span>
                        </div>
                    <?php endif; ?>
                    <span class="arrow">▼</span>
                    <div class="dropdown-menu">
                        <a href="../Trang_nguoi_dung/hosocanhan.php">Hồ sơ cá nhân</a>
                        <a href="../Trang_nguoi_dung/cv.php">CV của tôi</a>
                        <a href="../Trang_nguoi_dung/vieclamdaungtuyen.php">Việc đã ứng tuyển</a>
                        <a href="../sign_in/log_out.php" class="logout-btn">Đăng xuất</a>
                    </div>
                </div>
            </div>
        <?php }else{ ?>
            <!-- Chưa đăng nhập -->
            <a href="../sign_in/register.php" class="register-box">Đăng ký</a>
            <a href="../sign_in/index.php" class="login-box">Đăng nhập</a>
        <?php } ?>
        <a href="#" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
    </div>
</header>

    <div class="container">
        <div class="breadcrumb"><i class="fa-solid fa-house"></i> <a href="../Trang_chu/Trang_chu.php">Trang chủ</a> > <a href="../Trang_tim_kiem_viec_lam/index.php">Việc làm</a> > <b><?php echo htmlspecialchars($row['title'] ?? 'Chi tiết'); ?></b></div>

        <div class="job-header">
            <div>
                <h2><?php echo htmlspecialchars($row['title'] ?? 'Không xác định'); ?></h2>
                <p class="company"><i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($row['company_name'] ?? 'Chưa cập nhật'); ?></p>
                <hr>
                <p class="job-detail">
                    <i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($row['work_area'] ?? 'Chưa cập nhật'); ?> | 
                    <i class="fa-solid fa-sack-dollar"></i> <?php echo isset($row['salary']) ? number_format($row['salary']) : '0'; ?>  |
                   <i class="fa-regular fa-clock"></i> Hạn nộp hồ sơ: <?php echo isset($row['deadline']) ? date('d/m/Y', strtotime($row['deadline'])) : 'Chưa cập nhật'; ?>
                </p>
            </div>
            <button class="apply-btn" onclick="document.getElementById('applyModal').style.display='block'">Ứng tuyển ngay</button>
        </div>

        <div class="main">
            <div class="left">
                <div class="box">
                    <h3>MÔ TẢ CÔNG VIỆC</h3><hr>
                    <p><?php echo isset($row['description']) ? nl2br(htmlspecialchars($row['description'])) : 'Đang cập nhật...'; ?></p>
                </div>
                <div class="box">
                    <h3>YÊU CẦU ỨNG VIÊN</h3><hr>
                    <p><?php echo isset($row['requirement']) ? nl2br(htmlspecialchars($row['requirement'])) : 'Đang cập nhật'; ?></p>
                </div>
                <div class="box">
                    <h3>THỜI GIAN & ĐỊA ĐIỂM</h3><hr>
                    <p>Thời gian: <?php echo isset($row['working_time']) ? htmlspecialchars($row['working_time']) : 'Đang cập nhật'; ?></p>
                    <p>Địa điểm: <?php echo isset($row['work_area']) ? htmlspecialchars($row['work_area']) : 'Đang cập nhật'; ?></p>
                </div>
                <div class="box">
                    <h3>THÔNG TIN CÔNG TY</h3><hr>
                    <div class="company">
                        <?php if (!empty($row['logo'])): ?>
                            <img src="../Trang_chu/images/<?php echo htmlspecialchars($row['logo']); ?>" alt="Logo <?php echo htmlspecialchars($row['company_name'] ?? ''); ?>">
                        <?php else: ?>
                            <img src="../Trang_chu/images/abc.png" alt="Logo mặc định">
                        <?php endif; ?>
                        <div>
                            <h3><?php echo htmlspecialchars($row['company_name'] ?? 'Đang cập nhật'); ?></h3>
                            <hr>
                            <p><?php echo isset($row['company_desscription']) ? nl2br(htmlspecialchars($row['company_desscription'])) : 'Đang cập nhật'; ?></p>
                            <button class="website-btn">Thông tin liên hệ: <?php echo $row['phone'] ?? 'Chưa cập nhật'; ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right">
                <div class="box">
                    <h3>VIỆC LÀM TƯƠNG TỰ</h3>
                    <?php
                    $sql_sim = "SELECT job_id, title, work_area, salary FROM Cong_viec WHERE job_id != '$job_id' LIMIT 9";
                    $res_sim = $conn->query($sql_sim);
                    if ($res_sim->num_rows > 0) {
                        while($sim_row = $res_sim->fetch_assoc()) {
                            echo '<div class="job-item">
                                    <b>'.htmlspecialchars($sim_row['title']).'</b>
                                    <p>'.htmlspecialchars($sim_row['work_area']).' | '.number_format($sim_row['salary']).'</p>
                                    <a href="Chi_tiet_viec_lam.php?id='.urlencode($sim_row['job_id']).'"><button>Xem ngay</button></a>
                                  </div><hr>';
                        }
                    } else {
                        echo '<p style="color:#666; text-align:center; padding:20px;">Chưa có việc làm tương tự</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== FOOTER GIỐNG TRANG CHỦ ===== -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-about">
            <img src="../Trang_chu/images/logo.png" style="height: 123px; width: 184px;" alt="Logo">
            <p>Nền tảng tìm kiếm việc làm hàng đầu</p>
        </div>
        <div class="footer-links">
            <h4>Về chúng tôi</h4>
            <ul>
                <li><a href="#">Giới thiệu</a></li>
                <li><a href="#">Điều khoản</a></li>
                <li><a href="#">Bảo mật</a></li>
            </ul>
        </div>
        <div class="footer-links">
            <h4>Liên hệ</h4>
            <ul>
                <li>
                    <span class="icon-placeholder-small">
                        <img src="../Trang_chu/images/phone.png" alt="Phone">
                    </span> 0353550454
                </li>
                <li>
                    <span class="icon-placeholder-small">
                        <img src="../Trang_chu/images/mail.png" alt="Email">
                    </span> muongnguyen56@gmail.com
                </li>
                <li>
                    <span class="icon-placeholder-small">
                        <img src="../Trang_chu/images/map.png" alt="Map">
                    </span> 170 An Dương Vương, TP. Quy Nhơn, Bình Định
                </li>
            </ul>
        </div>
        <div class="footer-media">
            <img src="../Trang_chu/images/mxh.png" style="height: 135px; width: 203px;" alt="Mạng xã hội">
        </div>
    </div>
    <div class="copyright">
        © 2026 ViecLamTot. Build your career with us 🚀
    </div>
</footer>

<!-- ===== MODAL ỨNG TUYỂN ===== -->
<div class="modal" id="applyModal">
    <div class="modal-content">
        <button class="close-modal" onclick="closeApply()">&times;</button>

        <div class="modal-header">
            <h2>📝 Ứng tuyển</h2>
            <div class="job-title"><?php echo htmlspecialchars($row['title'] ?? ''); ?></div>
        </div>

        <form id="applyForm" action="Ung_tuyen.php" method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
            <input type="hidden" name="job_id" value="<?php echo htmlspecialchars($row['job_id'] ?? ''); ?>">

            <!-- Họ tên -->
            <div class="form-group">
                <label>Họ và tên <span class="required">*</span></label>
                <input type="text" id="hoten" name="hoten" value="<?php echo isset($_SESSION['fullname']) ? htmlspecialchars($_SESSION['fullname']) : ''; ?>" placeholder="Nhập họ và tên">
                <div class="error-message" id="hoten-error">Vui lòng nhập họ và tên</div>
            </div>

            <!-- Email + SĐT -->
            <div class="form-row">
                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" placeholder="email@example.com">
                    <div class="error-message" id="email-error">Vui lòng nhập email hợp lệ</div>
                </div>
                <div class="form-group">
                    <label>Số điện thoại <span class="required">*</span></label>
                    <input type="text" id="phone" name="phone" placeholder="0901234567">
                    <div class="error-message" id="phone-error">Vui lòng nhập số điện thoại (10 số)</div>
                </div>
            </div>

            <!-- Địa điểm -->
            <div class="form-group">
                <label>Địa điểm làm việc mong muốn <span class="required">*</span></label>
                <select id="diadiem" name="diadiem">
                    <option value="">-- Chọn địa điểm --</option>
                    <option value="Hồ Chí Minh">Hồ Chí Minh</option>
                    <option value="Hà Nội">Hà Nội</option>
                    <option value="Đà Nẵng">Đà Nẵng</option>
                    <option value="Bình Định">Bình Định</option>
                </select>
                <div class="error-message" id="diadiem-error">Vui lòng chọn địa điểm làm việc</div>
            </div>

            <!-- Upload CV -->
            <div class="form-group">
                <label>CV <span class="required">*</span></label>
                <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx">
                <div class="help-text">Hỗ trợ định dạng .doc, .docx, pdf có kích thước dưới 5MB</div>
                <div class="error-message" id="cv-error">Vui lòng chọn file CV (PDF, DOC, DOCX)</div>
            </div>

            <!-- Thư giới thiệu -->
            <div class="form-group">
                <label>Thư giới thiệu</label>
                <textarea name="thu" placeholder="Viết vài dòng giới thiệu về bản thân (điểm mạnh, điểm yếu)..."></textarea>
            </div>

            <!-- Checkbox -->
            <div class="checkbox-group">
                <input type="checkbox" id="agree" required>
                <label for="agree">Tôi đã đọc và đồng ý với <a href="#">"Thoả thuận sử dụng dữ liệu cá nhân"</a> của Nhà tuyển dụng</label>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-paper-plane"></i> Gửi ứng tuyển
            </button>
        </form>
    </div>
</div>

<script>
function validateForm() {
    // Reset tất cả lỗi
    document.querySelectorAll('.error-message').forEach(el => el.classList.remove('show'));
    document.querySelectorAll('.form-group').forEach(el => el.classList.remove('error', 'success'));
    
    let isValid = true;
    
    // 1. Kiểm tra họ tên
    var hoten = document.getElementById('hoten').value.trim();
    if (hoten === '') {
        document.getElementById('hoten-error').classList.add('show');
        document.getElementById('hoten').closest('.form-group').classList.add('error');
        isValid = false;
    } else {
        document.getElementById('hoten').closest('.form-group').classList.add('success');
    }
    
    // 2. Kiểm tra email
    var email = document.getElementById('email').value.trim();
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (email === '' || !emailRegex.test(email)) {
        document.getElementById('email-error').classList.add('show');
        document.getElementById('email').closest('.form-group').classList.add('error');
        isValid = false;
    } else {
        document.getElementById('email').closest('.form-group').classList.add('success');
    }
    
    // 3. Kiểm tra số điện thoại (10 số)
    var phone = document.getElementById('phone').value.trim();
    var phoneRegex = /^[0-9]{10}$/;
    if (phone === '' || !phoneRegex.test(phone)) {
        document.getElementById('phone-error').classList.add('show');
        document.getElementById('phone').closest('.form-group').classList.add('error');
        isValid = false;
    } else {
        document.getElementById('phone').closest('.form-group').classList.add('success');
    }
    
    // 4. Kiểm tra địa điểm
    var diadiem = document.getElementById('diadiem').value;
    if (diadiem === '') {
        document.getElementById('diadiem-error').classList.add('show');
        document.getElementById('diadiem').closest('.form-group').classList.add('error');
        isValid = false;
    } else {
        document.getElementById('diadiem').closest('.form-group').classList.add('success');
    }
    
    // 5. Kiểm tra file CV
    var cv = document.getElementById('cv').files[0];
    if (!cv) {
        document.getElementById('cv-error').classList.add('show');
        document.getElementById('cv').closest('.form-group').classList.add('error');
        isValid = false;
    } else {
        // Kiểm tra định dạng file
        var allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!allowedTypes.includes(cv.type)) {
            document.getElementById('cv-error').textContent = 'Chỉ hỗ trợ file PDF, DOC, DOCX!';
            document.getElementById('cv-error').classList.add('show');
            document.getElementById('cv').closest('.form-group').classList.add('error');
            isValid = false;
        } else if (cv.size > 5 * 1024 * 1024) {
            document.getElementById('cv-error').textContent = 'File quá lớn! Tối đa 5MB.';
            document.getElementById('cv-error').classList.add('show');
            document.getElementById('cv').closest('.form-group').classList.add('error');
            isValid = false;
        } else {
            document.getElementById('cv').closest('.form-group').classList.add('success');
        }
    }
    
    // 6. Kiểm tra checkbox đồng ý
    var agree = document.getElementById('agree');
    if (!agree.checked) {
        alert('Vui lòng đồng ý với điều khoản sử dụng dữ liệu cá nhân!');
        isValid = false;
    }
    
    // Nếu có lỗi, scroll lên đầu form
    if (!isValid) {
        document.getElementById('applyForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
        return false;
    }
    
    return true;
}

// Xóa lỗi khi người dùng nhập vào
document.querySelectorAll('#applyForm input, #applyForm select').forEach(function(input) {
    input.addEventListener('input', function() {
        var group = this.closest('.form-group');
        if (group) {
            group.classList.remove('error');
            var errorMsg = group.querySelector('.error-message');
            if (errorMsg) {
                errorMsg.classList.remove('show');
            }
        }
    });
});

// Xóa lỗi file khi chọn file
document.getElementById('cv').addEventListener('change', function() {
    var group = this.closest('.form-group');
    if (group) {
        group.classList.remove('error');
        var errorMsg = group.querySelector('.error-message');
        if (errorMsg) {
            errorMsg.classList.remove('show');
        }
    }
});

function openApply() {
    document.getElementById("applyModal").style.display = "flex";
    // Reset form khi mở lại
    document.querySelectorAll('.error-message').forEach(el => el.classList.remove('show'));
    document.querySelectorAll('.form-group').forEach(el => el.classList.remove('error', 'success'));
}

function closeApply() {
    document.getElementById("applyModal").style.display = "none";
}

window.onclick = function(e) {
    let modal = document.getElementById("applyModal");
    if (e.target == modal) {
        modal.style.display = "none";
    }
}


function openApply(){
    document.getElementById("applyModal").style.display="block";
}

function closeApply(){
    document.getElementById("applyModal").style.display="none";
}

window.onclick = function(e){
    let modal = document.getElementById("applyModal");

    if(e.target == modal){
        modal.style.display = "none";
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const profileBox = document.querySelector('.profile-box');
    const dropdownMenu = document.querySelector('.dropdown-menu');
    
    if (profileBox && dropdownMenu) {
        // Click vào profile-box để toggle menu
        profileBox.addEventListener('click', function(e) {
            e.stopPropagation(); // Ngăn sự kiện lan ra ngoài
            this.classList.toggle('active');
        });
        
        // Click ra ngoài để đóng menu
        document.addEventListener('click', function(e) {
            if (!profileBox.contains(e.target)) {
                profileBox.classList.remove('active');
            }
        });
        
        // Click vào item trong menu thì đóng menu
        dropdownMenu.querySelectorAll('a').forEach(function(item) {
            item.addEventListener('click', function() {
                profileBox.classList.remove('active');
            });
        });
    }
});

</script>

</body>
</html>