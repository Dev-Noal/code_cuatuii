<?php
// true: hiện lỗi chi tiết để dễ sửa (nộp bài thì đổi thành false)
const DEBUG = true;
if (DEBUG) { ini_set('display_errors', 1); error_reporting(E_ALL); }

include 'db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$tinh_list = ['An Giang','Bắc Ninh','Cà Mau','Cao Bằng','Cần Thơ','Đà Nẵng','Đắk Lắk','Điện Biên','Đồng Nai','Đồng Tháp','Gia Lai','Hà Nội','Hà Tĩnh','Hải Phòng','Huế','Hưng Yên','Khánh Hòa','Lai Châu','Lạng Sơn','Lào Cai','Lâm Đồng','Nghệ An','Ninh Bình','Phú Thọ','Quảng Ngãi','Quảng Ninh','Quảng Trị','Sơn La','TP. Hồ Chí Minh','Tây Ninh','Thái Nguyên','Thanh Hóa','Tuyên Quang','Vĩnh Long'];
function in_($k) { return trim((string)($_POST[$k] ?? '')); }
function ev($k) { return htmlspecialchars(in_($k), ENT_QUOTES, 'UTF-8'); }
function err($m) { return "<div class='alert error'>❌ " . $m . "</div>"; }

$message = "";
$role = ($_POST['role'] ?? $_GET['role'] ?? 'candidate') === 'employer' ? 'employer' : 'candidate';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = in_('email');
    $username = in_('username');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $fullname = in_('fullname');                       // ứng viên: họ tên; nhà tuyển dụng: người liên hệ
    $gender   = in_('gender');
    $phone    = preg_replace('/[\s.\-]/', '', in_('phone'));
    $company  = in_('company_name');
    $province = in_('province');
    $ward     = in_('ward');

    if ($fullname === '' || mb_strlen($fullname, 'UTF-8') > 100) {
        $message = err('Vui lòng nhập họ và tên (tối đa 100 ký tự)!');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 100) {
        $message = err('Email không hợp lệ!');
    } elseif (mb_strlen($username, 'UTF-8') < 3 || mb_strlen($username, 'UTF-8') > 50) {
        $message = err('Tên đăng nhập phải từ 3 đến 50 ký tự!');
    } elseif (preg_match('/[<>"\'\\\\\x00-\x1F\s@]/u', $username)) {
        $message = err('Tên đăng nhập không được chứa khoảng trắng, @ hoặc ký tự đặc biệt!');
    } elseif (strlen($password) < 6) {
        $message = err('Mật khẩu phải có ít nhất 6 ký tự!');
    } elseif ($password !== $confirm) {
        $message = err('Mật khẩu xác nhận không trùng khớp!');
    } elseif ($role === 'employer' && !in_array($gender, ['Nam', 'Nữ'], true)) {
        $message = err('Hãy chọn giới tính của người liên hệ.');
    } elseif ($role === 'employer' && !preg_match('/^(0|\+84)\d{9}$/', $phone)) {
        $message = err('Số điện thoại chưa đúng (ví dụ 0905123456).');
    } elseif ($role === 'employer' && ($company === '' || mb_strlen($company, 'UTF-8') > 150)) {
        $message = err('Hãy nhập tên công ty (tối đa 150 ký tự).');
    } elseif ($role === 'employer' && !in_array($province, $tinh_list, true)) {
        $message = err('Hãy chọn tỉnh/thành phố làm việc.');
    } else {
        try {
            $check = $conn->prepare("SELECT user_id FROM tai_khoan WHERE username = ? OR email = ?");
            $check->bind_param("ss", $username, $email);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            $thieu_cot = false;
            if ($role === 'employer') {
                $cols = array_column($conn->query("SHOW COLUMNS FROM nha_tuyen_dung")->fetch_all(MYSQLI_ASSOC), 'Field');
                $thieu_cot = array_diff(['contact_name', 'contact_gender', 'contact_phone'], $cols) !== [];
            }

            if ($exists) {
                $message = err('Tên đăng nhập hoặc email đã tồn tại!');
            } elseif ($thieu_cot) {
                $message = err('Database chưa cập nhật: hãy chạy file cap-nhat-nha-tuyen-dung.sql trong phpMyAdmin rồi đăng ký lại.');
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $conn->begin_transaction();

                $db_role   = $role;
                $db_status = $role === 'employer' ? 'pending' : 'active';   // nhà tuyển dụng phải chờ admin duyệt
                $stmt = $conn->prepare("INSERT INTO tai_khoan (username, email, password_hash, role, account_status) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $username, $email, $hashed, $db_role, $db_status);
                $stmt->execute();
                $user_id = $conn->insert_id;
                $stmt->close();

                if ($role === 'candidate') {
                    $stmt = $conn->prepare("INSERT INTO ho_so_ung_vien (user_id, full_name) VALUES (?, ?)");
                    $stmt->bind_param("is", $user_id, $fullname);
                } else {
                    $address = $ward !== '' ? $ward . ', ' . $province : $province;
                    $stmt = $conn->prepare("INSERT INTO nha_tuyen_dung (user_id, company_name, company_address, company_phone, company_email, contact_name, contact_gender, contact_phone) VALUES (?,?,?,?,?,?,?,?)");
                    $stmt->bind_param("isssssss", $user_id, $company, $address, $phone, $email, $fullname, $gender, $phone);
                }
                $stmt->execute();
                $stmt->close();
                $conn->commit();

                if ($role === 'employer') { header("Location: index.php?dk=1"); exit(); }
                $message = "<div class='alert success'>✔️ Đăng ký tài khoản thành công! Đang chuyển sang trang đăng nhập...</div>";
                header("Refresh: 2; url=index.php");
            }
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $e2) {}
            $message = err('Lỗi: ' . htmlspecialchars(DEBUG ? $e->getMessage() : 'Không đăng ký được, vui lòng thử lại.'));
        }
    }
}
$emp = $role === 'employer';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc Làm Tốt - Đăng ký tài khoản</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body>
    <div class="content-wrapper">
        <div class="main-container">
            <div class="banner-side">
                <img src="banner.png" alt="Việc Làm Tốt - Kết nối ứng viên và nhà tuyển dụng">
            </div>
            <div class="form-side wide">
                <div class="form-box">
                    <div class="form-header">
                        <div class="header-icon"><i class="fa-solid fa-user-plus"></i></div>
                        <div>
                            <h2>Đăng ký tài khoản</h2>
                            <p>Tạo tài khoản để sử dụng <span class="brand-name">Việc Làm Tốt</span></p>
                        </div>
                    </div>
                    <?php echo $message; ?>
                    <form action="register.php" method="POST" id="regform">
                        <div class="role-pick" role="radiogroup" aria-label="Loại tài khoản">
                            <label><input type="radio" name="role" value="candidate" <?= $emp ? '' : 'checked' ?>><span class="rc"><i class="fa-regular fa-user"></i><span><b>Ứng viên</b><small>Tôi đang tìm việc</small></span></span></label>
                            <label><input type="radio" name="role" value="employer" <?= $emp ? 'checked' : '' ?>><span class="rc"><i class="fa-regular fa-building"></i><span><b>Nhà tuyển dụng</b><small>Tôi cần tuyển người</small></span></span></label>
                        </div>

                        <div class="sec-title">Tài khoản</div>
                        <div class="input-group"><label for="email">Email</label><div class="input-wrapper"><span class="input-icon"><i class="fa-regular fa-envelope"></i></span><input type="email" id="email" name="email" placeholder="Nhập địa chỉ email" value="<?= ev('email') ?>" required></div></div>
<div class="input-group"><label for="username">Tên đăng nhập</label><div class="input-wrapper"><span class="input-icon"><i class="fa-regular fa-id-badge"></i></span><input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" value="<?= ev('username') ?>" required></div></div>
                        <div class="grid-2">
                        <div class="input-group"><label for="password">Mật khẩu</label><div class="input-wrapper"><span class="input-icon"><i class="fa-solid fa-lock"></i></span><input type="password" id="password" name="password" placeholder="Tối thiểu 6 ký tự" required><span class="toggle-password" onclick="togglePass('password')"><i class="fa-regular fa-eye-slash" id="eye-password"></i></span></div></div>
<div class="input-group"><label for="confirm_password">Xác nhận mật khẩu</label><div class="input-wrapper"><span class="input-icon"><i class="fa-solid fa-lock"></i></span><input type="password" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu" required><span class="toggle-password" onclick="togglePass('confirm_password')"><i class="fa-regular fa-eye-slash" id="eye-confirm_password"></i></span></div></div>
                        </div>

                        <div class="sec-title" id="t-info"><?= $emp ? 'Thông tin người liên hệ' : 'Thông tin cá nhân' ?></div>
                        <div class="input-group"><label for="fullname">Họ và tên</label><div class="input-wrapper"><span class="input-icon"><i class="fa-regular fa-user"></i></span><input type="text" id="fullname" name="fullname" placeholder="Nhập họ và tên" value="<?= ev('fullname') ?>" required></div></div>
                        <div class="emp-only" <?= $emp ? '' : 'hidden' ?>>
                            <div class="grid-2">
                                <div class="input-group"><label>Giới tính</label>
                                    <div class="seg">
                                        <label><input type="radio" name="gender" value="Nam" <?= in_('gender') === 'Nam' ? 'checked' : '' ?>><span>Nam</span></label>
                                        <label><input type="radio" name="gender" value="Nữ" <?= in_('gender') === 'Nữ' ? 'checked' : '' ?>><span>Nữ</span></label>
                                    </div></div>
                                <div class="input-group"><label for="phone">Số điện thoại</label><div class="input-wrapper"><span class="input-icon"><i class="fa-solid fa-phone"></i></span><input type="tel" id="phone" name="phone" placeholder="0905123456" value="<?= ev('phone') ?>"></div></div>
                            </div>

                            <div class="sec-title">Thông tin công ty</div>
                            <div class="input-group"><label for="company_name">Tên công ty</label><div class="input-wrapper"><span class="input-icon"><i class="fa-regular fa-building"></i></span><input type="text" id="company_name" name="company_name" placeholder="Nhập tên công ty" value="<?= ev('company_name') ?>"></div></div>
                            <div class="grid-2">
                                <div class="input-group"><label for="province">Tỉnh / thành phố</label><div class="input-wrapper"><span class="input-icon"><i class="fa-solid fa-location-dot"></i></span>
                                    <select id="province" name="province"><option value="">Chọn tỉnh/thành phố</option>
                                    <?php foreach ($tinh_list as $t): ?><option value="<?= htmlspecialchars($t) ?>" <?= in_('province') === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option><?php endforeach; ?></select></div></div>
                                <div class="input-group"><label for="ward">Phường / xã</label><div class="input-wrapper"><span class="input-icon"><i class="fa-solid fa-map-pin"></i></span><input type="text" id="ward" name="ward" placeholder="Không bắt buộc" value="<?= ev('ward') ?>"></div></div>
                            </div>
                            <p class="hint">Tài khoản nhà tuyển dụng sẽ được quản trị viên duyệt trước khi sử dụng.</p>
                        </div>

                        <div class="checkbox-group">
                            <input type="checkbox" id="terms" required>
                            <label for="terms">Tôi đồng ý với <a href="#">Điều khoản sử dụng</a> và <a href="#">Chính sách bảo mật</a></label>
                        </div>
                        <button type="submit" class="btn-submit"><i class="fa-solid fa-user-plus"></i> ĐĂNG KÝ NGAY</button>
                    </form>
                    <div class="form-footer">Đã có tài khoản? <a href="index.php">Đăng nhập ngay</a></div>
                </div>
            </div>
        </div>
    </div>
    <footer class="custom-footer">
        <div class="footer-grid">
            <div class="footer-item"><i class="fa-solid fa-shield-halved"></i><div class="footer-text"><h4>An toàn &amp; bảo mật</h4><p>Thông tin của bạn được bảo mật tuyệt đối</p></div></div>
            <div class="footer-item"><i class="fa-solid fa-user-check"></i><div class="footer-text"><h4>Kết nối hiệu quả</h4><p>Kết nối hàng ngàn nhà tuyển dụng uy tín</p></div></div>
            <div class="footer-item"><i class="fa-regular fa-file-lines"></i><div class="footer-text"><h4>Tạo CV chuyên nghiệp</h4><p>Tạo CV ấn tượng, tăng cơ hội phỏng vấn</p></div></div>
            <div class="footer-item"><i class="fa-solid fa-headset"></i><div class="footer-text"><h4>Hỗ trợ tận tâm</h4><p>Đội ngũ hỗ trợ luôn sẵn sàng giúp bạn</p></div></div>
        </div>
        <div class="footer-copyright">&copy; 2026 <a href="#">ViecLamTot.vn</a> - Nền tảng kết nối việc làm hàng đầu Việt Nam</div>
    </footer>
    <script>
    function togglePass(id) {
        var input = document.getElementById(id), icon = document.getElementById('eye-' + id);
        var show = input.type === "password";
        input.type = show ? "text" : "password";
        icon.classList.toggle('fa-eye', show);
        icon.classList.toggle('fa-eye-slash', !show);
    }
    // Chuyển giữa ứng viên / nhà tuyển dụng: hiện hoặc ẩn các ô của công ty
    var empFields = ['phone', 'company_name', 'province'];
    function applyRole() {
        var emp = document.querySelector('input[name=role]:checked').value === 'employer';
        document.querySelector('.emp-only').hidden = !emp;
        document.getElementById('t-info').textContent = emp ? 'Thông tin người liên hệ' : 'Thông tin cá nhân';
        empFields.forEach(function (id) { document.getElementById(id).required = emp; });
        document.querySelectorAll('input[name=gender]').forEach(function (g) { g.required = emp; });
    }
    document.querySelectorAll('input[name=role]').forEach(function (r) { r.addEventListener('change', applyRole); });
    applyRole();
    </script>
</body>
</html>
