<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli("localhost", "root", "", "ViecLamTot");
$conn->set_charset("utf8mb4");

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function lay($sql, $kieu = '', ...$ts) {
    global $conn;
    $st = $conn->prepare($sql);
    if ($kieu !== '') $st->bind_param($kieu, ...$ts);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}
function vao_trang($uid) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$uid;
    $_SESSION['user_type'] = 'employer';
    header("Location: index.php"); exit;
}

if (($_SESSION['user_type'] ?? '') === 'employer' && !empty($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

$tinh_list = ['An Giang','Bắc Ninh','Cà Mau','Cao Bằng','Cần Thơ','Đà Nẵng','Đắk Lắk','Điện Biên','Đồng Nai','Đồng Tháp','Gia Lai','Hà Nội','Hà Tĩnh','Hải Phòng','Huế','Hưng Yên','Khánh Hòa','Lai Châu','Lạng Sơn','Lào Cai','Lâm Đồng','Nghệ An','Ninh Bình','Phú Thọ','Quảng Ngãi','Quảng Ninh','Quảng Trị','Sơn La','TP. Hồ Chí Minh','Tây Ninh','Thái Nguyên','Thanh Hóa','Tuyên Quang','Vĩnh Long'];
$p = fn($k) => trim((string)($_POST[$k] ?? ''));

$loi = ''; $thongbao = '';
$tab = ($_GET['tab'] ?? '') === 'dang-ky' ? 'dang-ky' : 'dang-nhap';
if (($_GET['loi'] ?? '') === 'quyen') $loi = "Trang này chỉ dành cho nhà tuyển dụng. Hãy đăng nhập bằng tài khoản nhà tuyển dụng.";
if (isset($_GET['dx'])) $thongbao = "Bạn đã đăng xuất.";
if (isset($_GET['dk'])) $thongbao = "Đăng ký thành công. Tài khoản đang chờ quản trị viên duyệt, sau khi được duyệt bạn đăng nhập bằng email và mật khẩu vừa tạo.";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { $loi = "Phiên đã hết hạn, hãy tải lại trang."; }

    /* ---------- ĐĂNG NHẬP ---------- */
    elseif (isset($_POST['dang_nhap'])) {
        $tab = 'dang-nhap';
        $tk = $p('email'); $mk = (string)($_POST['password'] ?? '');
        // cột reject_reason chỉ có sau khi chạy cap-nhat-duyet-ntd.sql; chưa có thì bỏ qua để trang không lỗi
        $co_ly_do = (bool)lay("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tai_khoan' AND COLUMN_NAME = 'reject_reason'");
        $u = lay("SELECT user_id AS id, password_hash AS mk, role AS loai, account_status AS tt, " . ($co_ly_do ? 'reject_reason' : 'NULL') . " AS ly_do FROM tai_khoan WHERE email = ? OR username = ? LIMIT 1", 'ss', $tk, $tk)[0] ?? null;
        $dung = $u && password_verify($mk, $u['mk']);
        if (!$u || !$dung) $loi = "Email hoặc mật khẩu không đúng.";
        elseif ($u['loai'] !== 'employer') $loi = "Đây không phải tài khoản nhà tuyển dụng. Ứng viên vui lòng đăng nhập ở trang đăng nhập dành cho ứng viên.";
        elseif ($u['tt'] === 'pending') $loi = "Tài khoản đang chờ quản trị viên duyệt. Vui lòng quay lại sau.";
        elseif ($u['tt'] !== 'active') $loi = !empty($u['ly_do'])
            ? "Yêu cầu đăng ký của bạn chưa được chấp nhận. Lý do: " . rtrim($u['ly_do'], '. ') . ". Nếu cần hỗ trợ, vui lòng liên hệ quản trị viên."
            : "Tài khoản đang bị khóa hoặc chưa được kích hoạt.";
        elseif (!lay("SELECT employer_id FROM nha_tuyen_dung WHERE user_id = ?", 'i', $u['id'])) $loi = "Tài khoản chưa có hồ sơ công ty. Hãy liên hệ quản trị viên.";
        else vao_trang($u['id']);

    /* ---------- ĐĂNG KÝ NHÀ TUYỂN DỤNG (chờ admin duyệt) ---------- */
    } elseif (isset($_POST['dang_ky'])) {
        $tab = 'dang-ky';
        $mail = $p('email'); $mk = (string)($_POST['password'] ?? ''); $mk2 = (string)($_POST['password2'] ?? '');
        $hoten = $p('full_name'); $gioitinh = $p('gender');
        $sdt = preg_replace('/[\s.\-]/', '', $p('phone'));
        $cty = $p('company_name'); $tinh = $p('province'); $px = $p('ward');

        if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) $loi = "Email chưa đúng định dạng.";
        elseif (strlen($mail) > 50) $loi = "Email tối đa 50 ký tự (email cũng là tên đăng nhập).";
        elseif (strlen($mk) < 8) $loi = "Mật khẩu cần ít nhất 8 ký tự.";
        elseif ($mk !== $mk2) $loi = "Hai mật khẩu chưa khớp.";
        elseif ($hoten === '' || mb_strlen($hoten) > 100) $loi = "Hãy nhập họ và tên (tối đa 100 ký tự).";
        elseif (!in_array($gioitinh, ['Nam', 'Nữ'], true)) $loi = "Hãy chọn giới tính.";
        elseif (!preg_match('/^(0|\+84)\d{9}$/', $sdt)) $loi = "Số điện thoại chưa đúng (ví dụ 0905123456).";
        elseif ($cty === '' || mb_strlen($cty) > 150) $loi = "Hãy nhập tên công ty (tối đa 150 ký tự).";
        elseif (!in_array($tinh, $tinh_list, true)) $loi = "Hãy chọn tỉnh/thành phố làm việc.";
        elseif (empty($_POST['dong_y'])) $loi = "Bạn cần đồng ý với Điều khoản dịch vụ và Chính sách quyền riêng tư.";
        elseif (lay("SELECT user_id FROM tai_khoan WHERE email = ? OR username = ? LIMIT 1", 'ss', $mail, $mail)) $loi = "Email này đã có tài khoản. Hãy đăng nhập hoặc dùng email khác.";
        elseif (array_diff(['contact_name', 'contact_gender', 'contact_phone'], array_column(lay("SHOW COLUMNS FROM nha_tuyen_dung"), 'Field'))) $loi = "Database chưa cập nhật: cần thêm cột contact_name, contact_gender, contact_phone cho bảng nha_tuyen_dung (xem file SQL).";
        else {
            try {
                $conn->begin_transaction();
                $hash = password_hash($mk, PASSWORD_DEFAULT); $role = 'employer'; $status = 'pending';
                $st = $conn->prepare("INSERT INTO tai_khoan (username, email, password_hash, role, account_status) VALUES (?,?,?,?,?)");
                $st->bind_param('sssss', $mail, $mail, $hash, $role, $status); $st->execute();
                $uid = $conn->insert_id;
                $dia_chi = $px !== '' ? $px . ', ' . $tinh : $tinh;
                $st = $conn->prepare("INSERT INTO nha_tuyen_dung (user_id, company_name, company_address, company_phone, company_email, contact_name, contact_gender, contact_phone) VALUES (?,?,?,?,?,?,?,?)");
                $st->bind_param('isssssss', $uid, $cty, $dia_chi, $sdt, $mail, $hoten, $gioitinh, $sdt); $st->execute();
                $conn->commit();
                header("Location: dang_nhap.php?dk=1"); exit;
            } catch (Throwable $ex) {
                $conn->rollback();
                $loi = "Không tạo được tài khoản." . (in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true) ? " (" . $ex->getMessage() . ")" : "");
            }
        }
    }
}
$v = fn($k) => $tab === 'dang-ky' ? e($_POST[$k] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nhà tuyển dụng - Việc Làm Tốt</title>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{--navy:#1B435B;--navy-800:#0f2f42;--navy-900:#0a2233;--teal:#14b8a6;--orange:#f7931e;--text:#1e293b;--muted:#64748b;--border:#e2e8f0}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Be Vietnam Pro',Arial,Helvetica,sans-serif}
body{background:#f1f5f9;display:flex;flex-direction:column;min-height:100vh;color:var(--text)}
.wrap{flex:1;display:flex;justify-content:center;align-items:center;padding:40px 20px}
.card{display:flex;width:100%;max-width:1100px;min-height:700px;background:#fff;border-radius:28px;overflow:hidden;box-shadow:0 18px 40px rgba(15,47,66,.16)}

/* ----- Cột trái ----- */
.hero{flex:1;position:relative;overflow:hidden;color:#fff;padding:44px 44px 40px;display:flex;flex-direction:column;justify-content:space-between;gap:30px;
 background:url(images/bg_ntd.svg) center/cover no-repeat,#0b5f5a}
.hero::before,.hero::after{content:"";position:absolute;border-radius:50%;pointer-events:none}
.hero::before{width:340px;height:340px;right:-120px;top:-100px;background:radial-gradient(circle,rgba(94,234,212,.22),transparent 70%)}
.hero::after{width:300px;height:300px;left:-110px;bottom:-110px;background:radial-gradient(circle,rgba(247,147,30,.22),transparent 70%)}
.hero>*{position:relative;z-index:1}
.logo{display:flex;align-items:center;gap:12px;font-weight:800;font-size:20px;color:#fff;text-decoration:none}
.logo i{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;font-size:20px;background:linear-gradient(135deg,var(--teal),#5eead4);box-shadow:0 8px 18px rgba(20,184,166,.35)}
.logo small{display:block;font-size:12px;font-weight:500;color:#8fb0c4}
.badge{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);font-size:12px;font-weight:700;color:#99f6e4;margin-bottom:16px}
.hero h1{font-size:34px;line-height:1.25;font-weight:800;margin-bottom:12px}
.hero h1 span{color:#5eead4}
.hero p{color:#cbd5e1;max-width:400px;line-height:1.7}
.perks{list-style:none;display:grid;gap:14px}
.perks li{display:flex;align-items:center;gap:14px;padding:14px 16px;border-radius:18px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:14px;font-weight:600}
.perks li i{flex:none;width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:rgba(20,184,166,.2);color:#5eead4;font-size:16px}
.perks small{display:block;font-weight:400;color:#a9c3d2;font-size:12px}

/* ----- Cột phải ----- */
.side{flex:1.1;padding:40px 48px;display:flex;align-items:center;overflow-y:auto}
.box{width:100%}
.tabs{display:grid;grid-template-columns:1fr 1fr;padding:5px;border-radius:999px;background:#f1f5f9;margin-bottom:24px}
.tabs button{border:0;background:transparent;padding:11px;border-radius:999px;font:inherit;font-weight:700;color:var(--muted);cursor:pointer;transition:.2s}
.tabs button[aria-selected=true]{background:#fff;color:var(--navy);box-shadow:0 4px 12px rgba(15,47,66,.12)}
.box h2{font-size:26px;font-weight:800;color:var(--navy);line-height:1.2}
.box .sub{color:var(--muted);font-size:13px;margin:4px 0 22px}
.msg{padding:12px 16px;border-radius:14px;margin-bottom:18px;font-size:13px;font-weight:600}
.err{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.ok{background:#ecfdf5;color:#059669;border:1px solid #a7f3d0}
form{display:block}
form[hidden]{display:none}
.g{margin-bottom:16px}
.g label{display:block;font-size:13px;font-weight:700;color:var(--navy);margin-bottom:6px}
.req{color:#ef4444}
.in{position:relative;display:flex;align-items:center}
.in>i{position:absolute;left:16px;color:#94a3b8;font-size:14px}
.in input,.in select{width:100%;padding:13px 16px 13px 44px;border:1.5px solid var(--border);background:#f8fafc;border-radius:14px;font:inherit;font-size:14px;color:var(--text);outline:none;transition:.2s}
.in select{appearance:none;cursor:pointer;padding-right:40px;
 background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='7' fill='none' stroke='%2394a3b8' stroke-width='1.8'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 16px center}
.in input:focus,.in select:focus{border-color:var(--teal);background-color:#fff;box-shadow:0 0 0 4px rgba(20,184,166,.15)}
.in .eye{position:absolute;right:8px;border:0;background:none;color:#94a3b8;cursor:pointer;padding:8px;font-size:14px}
.in.pw input{padding-right:48px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}
.sec{display:flex;align-items:center;gap:10px;margin:20px 0 14px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--navy)}
.sec::after{content:"";flex:1;height:1px;background:var(--border)}
.seg{display:flex;gap:10px}
.seg label{flex:1;cursor:pointer;position:relative;margin:0}
.seg input{position:absolute;opacity:0;pointer-events:none}
.seg span{display:block;text-align:center;padding:12px;border:1.5px solid var(--border);border-radius:14px;background:#f8fafc;font-size:14px;font-weight:600;color:var(--muted);transition:.2s}
.seg input:checked+span{border-color:var(--teal);background:#f0fdfa;color:#0f766e}
.seg input:focus-visible+span{outline:3px solid rgba(20,184,166,.5)}
.agree{display:flex;gap:8px;align-items:flex-start;margin:6px 0 18px;font-size:12.5px;color:var(--muted);line-height:1.5}
.agree input{margin-top:3px;width:15px;height:15px;accent-color:var(--teal);cursor:pointer}
.agree a{color:#0f766e;font-weight:700;text-decoration:none}
.hint{font-size:12px;color:var(--muted);margin:-4px 0 14px}
.btn{width:100%;padding:14px;border:0;border-radius:999px;font:inherit;font-size:15px;font-weight:800;color:#fff;cursor:pointer;display:flex;justify-content:center;align-items:center;gap:8px;background:linear-gradient(135deg,var(--navy),var(--navy-800));transition:.2s}
.btn:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(15,47,66,.3)}
.back{text-align:center;margin-top:22px;font-size:13px;color:var(--muted)}
.back a{color:#0f766e;font-weight:700;text-decoration:none}
.back a:hover{text-decoration:underline}
.art{flex:1;min-height:200px;display:flex;align-items:center;justify-content:center;overflow:hidden}
.art img{width:100%;max-width:520px;height:auto;display:block}
.art img[hidden]{display:none}
#art-dk{max-width:440px}
.custom-footer{background:var(--navy-900);color:#fff;width:100%;padding:30px 20px 20px}
.footer-grid{max-width:1200px;margin:0 auto;display:grid;grid-template-columns:repeat(4,1fr);gap:20px;padding-bottom:25px;border-bottom:1px solid rgba(255,255,255,.1)}
.footer-item{display:flex;align-items:flex-start;gap:12px}
.footer-item i{flex:none;width:44px;height:44px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#5eead4;background:rgba(20,184,166,.12);border-radius:50%;border:1px solid rgba(20,184,166,.35)}
.footer-text h4{font-size:14px;font-weight:700;margin-bottom:3px}
.footer-text p{font-size:12px;color:#94a3b8;line-height:1.5}
.footer-copyright{text-align:center;font-size:12px;color:#64748b;margin-top:20px}
.footer-copyright a{color:#5eead4;text-decoration:none}
@media(max-width:950px){.footer-grid{grid-template-columns:repeat(2,1fr);gap:25px}}
@media(max-width:500px){.footer-grid{grid-template-columns:1fr}}
@media(max-width:850px){.card{flex-direction:column;min-height:0}.hero{padding:30px 24px}.art img{max-width:340px}#art-dk{max-width:340px}.side{padding:28px 22px}}
@media(max-width:560px){.row2{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="wrap">
 <div class="card">

  <section class="hero">
   <a class="logo" href="../Trang_chu/Trang_chu.php"><i class="fa-solid fa-briefcase"></i><span>Việc Làm Tốt<small>Dành cho nhà tuyển dụng</small></span></a>
   <div>
    <span class="badge"><i class="fa-solid fa-bolt"></i> Tuyển dụng nhanh chóng</span>
    <h1>Tìm đúng người,<br><span>nhanh hơn mỗi ngày</span></h1>
    <p>Đăng tin tuyển dụng, theo dõi hồ sơ và liên hệ ứng viên phù hợp ngay trên một trang quản lý.</p>
   </div>
   <div class="art">
    <img id="art-dn" src="images/banner_ntd.svg" alt="Quản lý hồ sơ ứng viên" <?= $tab === 'dang-nhap' ? '' : 'hidden' ?>>
    <img id="art-dk" src="images/banner_dk.svg" alt="Các bước đăng ký nhà tuyển dụng" <?= $tab === 'dang-ky' ? '' : 'hidden' ?>>
   </div>
  </section>

  <section class="side">
   <div class="box">
    <div class="tabs" role="tablist">
     <button type="button" role="tab" data-t="dang-nhap" aria-selected="<?= $tab === 'dang-nhap' ? 'true' : 'false' ?>">Đăng nhập</button>
     <button type="button" role="tab" data-t="dang-ky" aria-selected="<?= $tab === 'dang-ky' ? 'true' : 'false' ?>">Đăng ký</button>
    </div>

    <h2 id="tt"></h2>
    <p class="sub" id="ph"></p>

    <?php if ($loi): ?><div class="msg err" role="alert"><?= e($loi) ?></div><?php endif ?>
    <?php if ($thongbao): ?><div class="msg ok" role="status"><?= e($thongbao) ?></div><?php endif ?>

    <!-- ===== ĐĂNG NHẬP ===== -->
    <form method="post" id="f-dang-nhap" <?= $tab === 'dang-nhap' ? '' : 'hidden' ?>>
     <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
     <div class="g"><label for="dn-email">Email hoặc tên đăng nhập</label>
      <div class="in"><i class="fa-regular fa-envelope"></i><input id="dn-email" name="email" autocomplete="username" required placeholder="Nhập email của bạn" value="<?= $tab === 'dang-nhap' ? e($_POST['email'] ?? '') : '' ?>"></div></div>
     <div class="g"><label for="dn-pw">Mật khẩu</label>
      <div class="in pw"><i class="fa-solid fa-lock"></i><input id="dn-pw" type="password" name="password" autocomplete="current-password" required placeholder="Nhập mật khẩu"><button type="button" class="eye" data-eye="dn-pw" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye-slash"></i></button></div></div>
     <button class="btn" name="dang_nhap" value="1"><i class="fa-solid fa-right-to-bracket"></i> ĐĂNG NHẬP</button>
    </form>

    <!-- ===== ĐĂNG KÝ ===== -->
    <form method="post" id="f-dang-ky" <?= $tab === 'dang-ky' ? '' : 'hidden' ?>>
     <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
     <div class="sec">Tài khoản</div>
     <div class="g"><label for="dk-email">Email <span class="req">*</span></label>
      <div class="in"><i class="fa-regular fa-envelope"></i><input id="dk-email" type="email" name="email" maxlength="50" required placeholder="Email cũng là tên đăng nhập" value="<?= $v('email') ?>"></div></div>
     <div class="row2">
      <div class="g"><label for="dk-pw">Mật khẩu <span class="req">*</span></label>
       <div class="in pw"><i class="fa-solid fa-lock"></i><input id="dk-pw" type="password" name="password" autocomplete="new-password" required placeholder="Tối thiểu 8 ký tự"><button type="button" class="eye" data-eye="dk-pw" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye-slash"></i></button></div></div>
      <div class="g"><label for="dk-pw2">Nhập lại mật khẩu <span class="req">*</span></label>
       <div class="in pw"><i class="fa-solid fa-lock"></i><input id="dk-pw2" type="password" name="password2" autocomplete="new-password" required placeholder="Nhập lại mật khẩu"><button type="button" class="eye" data-eye="dk-pw2" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye-slash"></i></button></div></div>
     </div>

     <div class="sec">Người liên hệ</div>
     <div class="g"><label for="dk-ten">Họ và tên <span class="req">*</span></label>
      <div class="in"><i class="fa-regular fa-user"></i><input id="dk-ten" name="full_name" maxlength="100" required placeholder="Nhập họ và tên" value="<?= $v('full_name') ?>"></div></div>
     <div class="row2">
      <div class="g"><label>Giới tính <span class="req">*</span></label>
       <div class="seg">
        <label><input type="radio" name="gender" value="Nam" required <?= $tab === 'dang-ky' && $p('gender') === 'Nam' ? 'checked' : '' ?>><span>Nam</span></label>
        <label><input type="radio" name="gender" value="Nữ" <?= $tab === 'dang-ky' && $p('gender') === 'Nữ' ? 'checked' : '' ?>><span>Nữ</span></label>
       </div></div>
      <div class="g"><label for="dk-sdt">Số điện thoại <span class="req">*</span></label>
       <div class="in"><i class="fa-solid fa-phone"></i><input id="dk-sdt" type="tel" name="phone" required placeholder="0905123456" value="<?= $v('phone') ?>"></div></div>
     </div>

     <div class="sec">Thông tin công ty</div>
     <div class="g"><label for="dk-cty">Tên công ty <span class="req">*</span></label>
      <div class="in"><i class="fa-regular fa-building"></i><input id="dk-cty" name="company_name" maxlength="150" required placeholder="Nhập tên công ty" value="<?= $v('company_name') ?>"></div></div>
     <div class="row2">
      <div class="g"><label for="dk-tinh">Tỉnh / thành phố <span class="req">*</span></label>
       <div class="in"><i class="fa-solid fa-location-dot"></i>
        <select id="dk-tinh" name="province" required><option value="">Chọn tỉnh/thành phố</option>
         <?php foreach ($tinh_list as $t): ?><option value="<?= e($t) ?>" <?= $tab === 'dang-ky' && $p('province') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach ?>
        </select></div></div>
      <div class="g"><label for="dk-px">Phường / xã</label>
       <div class="in"><i class="fa-solid fa-map-pin"></i><input id="dk-px" name="ward" placeholder="Không bắt buộc" value="<?= $v('ward') ?>"></div></div>
     </div>
     <p class="hint">Tài khoản nhà tuyển dụng sẽ được quản trị viên duyệt trước khi sử dụng.</p>

     <label class="agree"><input type="checkbox" name="dong_y" value="1" required <?= $tab === 'dang-ky' && !empty($_POST['dong_y']) ? 'checked' : '' ?>><span>Tôi đồng ý với <a href="#">Điều khoản dịch vụ</a> và <a href="#">Chính sách quyền riêng tư</a></span></label>
     <button class="btn" name="dang_ky" value="1"><i class="fa-solid fa-user-plus"></i> ĐĂNG KÝ NHÀ TUYỂN DỤNG</button>
    </form>

    <p class="back">Bạn là ứng viên? <a href="../Trang_chu/Trang_chu.php">Về trang chủ</a></p>
   </div>
  </section>

 </div>
</div>

<footer class="custom-footer">
 <div class="footer-grid">
  <div class="footer-item"><i class="fa-solid fa-shield-halved"></i><div class="footer-text"><h4>An toàn &amp; bảo mật</h4><p>Thông tin của bạn được bảo mật tuyệt đối</p></div></div>
  <div class="footer-item"><i class="fa-solid fa-user-check"></i><div class="footer-text"><h4>Ứng viên chất lượng</h4><p>Tiếp cận hàng ngàn hồ sơ ứng viên phù hợp</p></div></div>
  <div class="footer-item"><i class="fa-solid fa-bullhorn"></i><div class="footer-text"><h4>Đăng tin nhanh chóng</h4><p>Tin tuyển dụng được duyệt và hiển thị sớm</p></div></div>
  <div class="footer-item"><i class="fa-solid fa-headset"></i><div class="footer-text"><h4>Hỗ trợ tận tâm</h4><p>Đội ngũ hỗ trợ luôn sẵn sàng giúp bạn</p></div></div>
 </div>
 <div class="footer-copyright">&copy; 2026 <a href="../Trang_chu/Trang_chu.php">ViecLamTot.vn</a> - Nền tảng kết nối việc làm hàng đầu Việt Nam</div>
</footer>

<script>
var TXT = {
  'dang-nhap': ['Đăng nhập nhà tuyển dụng', 'Quản lý tin tuyển dụng và hồ sơ ứng viên'],
  'dang-ky':   ['Tạo tài khoản nhà tuyển dụng', 'Đăng ký chỉ mất một phút, quản trị viên sẽ duyệt tài khoản']
};
var tabs = document.querySelectorAll('.tabs button');
function show(t) {
  tabs.forEach(function (b) { b.setAttribute('aria-selected', b.dataset.t === t ? 'true' : 'false'); });
  document.getElementById('f-dang-nhap').hidden = t !== 'dang-nhap';
  document.getElementById('f-dang-ky').hidden = t !== 'dang-ky';
  document.getElementById('art-dn').hidden = t !== 'dang-nhap';
  document.getElementById('art-dk').hidden = t !== 'dang-ky';
  document.getElementById('tt').textContent = TXT[t][0];
  document.getElementById('ph').textContent = TXT[t][1];
}
tabs.forEach(function (b) {
  b.addEventListener('click', function () {
    document.querySelectorAll('.msg').forEach(function (m) { m.hidden = true; });
    show(b.dataset.t);
  });
});
document.querySelectorAll('[data-eye]').forEach(function (b) {
  b.addEventListener('click', function () {
    var inp = document.getElementById(b.dataset.eye), an = inp.type === 'password';
    inp.type = an ? 'text' : 'password';
    var ic = b.querySelector('i');
    ic.classList.toggle('fa-eye', an);
    ic.classList.toggle('fa-eye-slash', !an);
  });
});
show('<?= $tab ?>');
</script>
</body>
</html>