<?php
session_start();
$conn = new mysqli("localhost", "root", "", "ViecLamTot");
$conn->set_charset("utf8mb4");

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function chay($sql, $kieu = '', ...$ts) {
    global $conn;
    $st = $conn->prepare($sql);
    if ($kieu !== '') $st->bind_param($kieu, ...$ts);
    $st->execute();
    return $st;
}
function lay($sql, $kieu = '', ...$ts) { return chay($sql, $kieu, ...$ts)->get_result()->fetch_all(MYSQLI_ASSOC); }

/* ---------- Chỉ nhà tuyển dụng đã được duyệt mới được vào ---------- */
if (empty($_SESSION['user_id'])) { header("Location: dang_nhap.php"); exit; }
if (($_SESSION['user_type'] ?? '') !== 'employer') { header("Location: dang_nhap.php?loi=quyen"); exit; }
$tk = lay("SELECT account_status FROM tai_khoan WHERE user_id = ? AND role = 'employer'", 'i', $_SESSION['user_id'])[0] ?? null;
if (!$tk || $tk['account_status'] !== 'active') { header("Location: logout.php"); exit; }
$cty = lay("SELECT * FROM nha_tuyen_dung WHERE user_id = ?", 'i', $_SESSION['user_id'])[0] ?? null;
if (!$cty) { header("Location: dang_nhap.php?loi=quyen"); exit; }
$eid = (int)$cty['employer_id'];
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
// để thanh header của các trang khác biết đây là tài khoản đã đăng nhập
$_SESSION['username'] = $_SESSION['username'] ?? ('ntd_' . $_SESSION['user_id']);
$_SESSION['fullname'] = $cty['company_name'];

$tab = $_GET['tab'] ?? 'tong-quan';
if (!in_array($tab, ['tong-quan', 'dang-tin', 'tin', 'ung-vien', 'cong-ty'], true)) $tab = 'tong-quan';

$tt = ['pending' => 'Chờ xử lý', 'viewed' => 'Đã xem', 'interview' => 'Phỏng vấn', 'accepted' => 'Đã nhận', 'rejected' => 'Từ chối', 'withdrawn' => 'Đã rút'];
$mau = ['pending'=>'amber','viewed'=>'blue','interview'=>'violet','accepted'=>'green','rejected'=>'red','withdrawn'=>'gray'];
$tt_tin = ['pending' => ['Chờ duyệt', 'amber'], 'published' => ['Đang hiển thị', 'green'], 'rejected' => ['Bị từ chối', 'red'], 'draft' => ['Nháp', 'gray'], 'hidden' => ['Đã ẩn', 'gray'], 'closed' => ['Đã đóng', 'gray'], 'expired' => ['Hết hạn', 'gray']];

$loi = ''; $sua = null;
function chuyen($tab, $extra = '') { header("Location: index.php?tab=" . $tab . $extra); exit; }

/* =================== XỬ LÝ FORM =================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die("Phiên đã hết hạn, hãy tải lại trang.");
    $do = $_POST['do'] ?? '';

    /* --- Đăng tin mới / sửa tin --- */
    if ($do === 'luu_tin') {
        $jid  = (int)($_POST['job_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $noi   = trim($_POST['work_location'] ?? '');
        $dm = (int)($_POST['category_id'] ?? 0);
        $lh = (int)($_POST['work_type_id'] ?? 0);
        $lmin = max(0, (int)($_POST['salary_min'] ?? 0));
        $lmax = max(0, (int)($_POST['salary_max'] ?? 0));
        if ($lmax && $lmax < $lmin) { [$lmin, $lmax] = [$lmax, $lmin]; }
        $han   = ($_POST['deadline'] ?? '') ?: null;
        $mota  = trim($_POST['description'] ?? '');
        $yc    = trim($_POST['requirements'] ?? '');
        $qloi  = trim($_POST['benefits'] ?? '');
        if ($title === '' || $noi === '' || !$dm || !$lh) {
            $loi = "Hãy nhập đủ các ô có dấu *.";
            $tab = 'dang-tin';
            $sua = $jid ? ['job_id' => $jid] : null;
        } elseif ($han && strtotime($han) < strtotime('today')) {
            $loi = "Hạn nộp hồ sơ phải từ hôm nay trở đi.";
            $tab = 'dang-tin';
            $sua = $jid ? ['job_id' => $jid] : null;
        } else {
            if ($jid) {
                $ok = lay("SELECT job_id FROM cong_viec WHERE job_id = ? AND employer_id = ?", 'ii', $jid, $eid);
                if ($ok) {
                    // sửa xong tin phải được duyệt lại
                    chay("UPDATE cong_viec SET category_id=?, work_type_id=?, title=?, salary_min=?, salary_max=?, work_location=?, description=?, requirements=?, benefits=?, deadline=?, job_status='pending', reject_reason=NULL WHERE job_id=? AND employer_id=?",
                        'iisiisssssii', $dm, $lh, $title, $lmin, $lmax, $noi, $mota, $yc, $qloi, $han, $jid, $eid);
                    $_SESSION['msg'] = "Đã lưu thay đổi. Tin sẽ hiển thị lại sau khi quản trị viên duyệt.";
                }
            } else {
                chay("INSERT INTO cong_viec (employer_id, category_id, work_type_id, title, salary_min, salary_max, work_location, description, requirements, benefits, deadline, job_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,'pending')",
                    'iiisiisssss', $eid, $dm, $lh, $title, $lmin, $lmax, $noi, $mota, $yc, $qloi, $han);
                $_SESSION['msg'] = "Đã gửi tin. Tin sẽ hiển thị trên website sau khi quản trị viên duyệt.";
            }
            chuyen('tin');
        }
    }

    /* --- Đóng / mở lại / xóa tin --- */
    if ($do === 'doi_tin') {
        $jid = (int)($_POST['job_id'] ?? 0);
        $hd  = $_POST['hd'] ?? '';
        $row = lay("SELECT job_status FROM cong_viec WHERE job_id = ? AND employer_id = ?", 'ii', $jid, $eid)[0] ?? null;
        if ($row) {
            if ($hd === 'dong' && $row['job_status'] === 'published') {
                chay("UPDATE cong_viec SET job_status='closed' WHERE job_id=?", 'i', $jid);
                $_SESSION['msg'] = "Đã đóng tin, tin không còn hiển thị trên website.";
            } elseif ($hd === 'mo' && $row['job_status'] === 'closed') {
                chay("UPDATE cong_viec SET job_status='published' WHERE job_id=?", 'i', $jid);
                $_SESSION['msg'] = "Đã mở lại tin.";
            } elseif ($hd === 'xoa') {
                $so = (int)lay("SELECT COUNT(*) n FROM ung_tuyen WHERE job_id = ?", 'i', $jid)[0]['n'];
                if ($so > 0) $_SESSION['msg'] = "Tin đã có hồ sơ ứng tuyển nên không thể xóa, bạn hãy chọn Đóng tin.";
                else { chay("DELETE FROM cong_viec WHERE job_id=? AND employer_id=?", 'ii', $jid, $eid); $_SESSION['msg'] = "Đã xóa tin."; }
            }
        }
        chuyen('tin');
    }

    /* --- Đổi trạng thái hồ sơ ứng viên (kèm lời nhắn) --- */
    if ($do === 'doi_tt') {
        $id = (int)($_POST['id'] ?? 0);
        $moi = $_POST['status'] ?? '';
        $cu = lay("SELECT u.application_status FROM ung_tuyen u JOIN cong_viec c ON c.job_id = u.job_id WHERE u.application_id = ? AND c.employer_id = ?", 'ii', $id, $eid)[0]['application_status'] ?? null;
        if ($cu !== null && $cu !== 'withdrawn' && isset($tt[$moi]) && $moi !== 'withdrawn' && $moi !== $cu) {
            $hen = trim($_POST['hen'] ?? ''); $dd = trim($_POST['diadiem'] ?? ''); $ln = trim($_POST['loinhan'] ?? '');
            $phan = [];
            if ($moi === 'interview') {
                $t = $hen !== '' ? strtotime($hen) : false;
                if ($t) $phan[] = 'Thời gian: ' . date('H:i d/m/Y', $t);
                if ($dd !== '') $phan[] = 'Địa điểm: ' . $dd;
            }
            if ($ln !== '') $phan[] = $ln;
            $ghichu = mb_substr(implode(' | ', $phan), 0, 500);
            $conn->begin_transaction();
            chay("UPDATE ung_tuyen SET application_status = ?, employer_note = COALESCE(NULLIF(?, ''), employer_note) WHERE application_id = ?", 'ssi', $moi, $ghichu, $id);
            chay("INSERT INTO lich_su_trang_thai_ung_tuyen (application_id, old_status, new_status, changed_by_user_id, note) VALUES (?,?,?,?,?)",
                 'issis', $id, $cu, $moi, $_SESSION['user_id'], $ghichu !== '' ? $ghichu : 'Nhà tuyển dụng cập nhật');
            $conn->commit();
            $_SESSION['msg'] = "Đã cập nhật trạng thái và thông báo cho ứng viên.";
        }
        $back = $_POST['back'] ?? '';
        header("Location: index.php?tab=ung-vien" . ($back ? '&' . preg_replace('/[^a-z0-9_=&-]/i', '', $back) : '')); exit;
    }

    /* --- Cập nhật hồ sơ công ty --- */
    if ($do === 'luu_cty') {
        $ten = trim($_POST['company_name'] ?? '');
        if ($ten === '') { $loi = "Tên công ty không được để trống."; $tab = 'cong-ty'; }
        else {
            $logo = $cty['logo_path'];
            if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
                    $ten_file = 'logo_ntd_' . $eid . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . '/../Trang_chu/images/' . $ten_file)) $logo = $ten_file;
                } else { $loi = "Logo chỉ nhận PNG, JPG, WEBP và tối đa 2MB."; $tab = 'cong-ty'; }
            }
            if ($loi === '') {
                chay("UPDATE nha_tuyen_dung SET company_name=?, company_address=?, company_phone=?, company_email=?, website_url=?, company_description=?, logo_path=? WHERE employer_id=?",
                    'sssssssi', $ten, trim($_POST['company_address'] ?? ''), trim($_POST['company_phone'] ?? ''), trim($_POST['company_email'] ?? ''),
                    trim($_POST['website_url'] ?? ''), trim($_POST['company_description'] ?? ''), $logo, $eid);
                $_SESSION['msg'] = "Đã lưu thông tin công ty.";
                chuyen('cong-ty');
            }
        }
    }
}

/* =================== DỮ LIỆU =================== */
$cty = lay("SELECT * FROM nha_tuyen_dung WHERE employer_id = ?", 'i', $eid)[0];
$msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
$ngay = fn($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
$ngaygio = fn($d) => $d ? date('H:i d/m/Y', strtotime($d)) : '—';
$chu = fn($n) => mb_strtoupper(mb_substr(trim(strrchr(' ' . trim((string)$n), ' ')), 0, 1));
$tien = function ($a, $b) {
    $a = (int)$a; $b = (int)$b;
    if (!$a && !$b) return 'Thỏa thuận';
    $f = fn($x) => $x >= 1000000 ? rtrim(rtrim(number_format($x / 1000000, 1, ',', ''), '0'), ',') . ' tr' : number_format($x, 0, ',', '.');
    if ($a && $b && $a !== $b) return $f($a) . ' - ' . $f($b);
    return $f($a ?: $b);
};
$con = function ($d) {
    if (!$d) return ['Không giới hạn', 'gray'];
    $n = (int)floor((strtotime($d) - strtotime('today')) / 86400);
    if ($n < 0) return ['Đã hết hạn', 'red'];
    if ($n === 0) return ['Hết hạn hôm nay', 'amber'];
    return ['Còn ' . $n . ' ngày', $n <= 3 ? 'amber' : 'green'];
};

$tin = lay("SELECT c.job_id, c.title, c.work_location, c.deadline, c.job_status, c.reject_reason, c.salary_min, c.salary_max, c.created_at,
                   dm.category_name, lh.work_type_name,
                   (SELECT COUNT(*) FROM ung_tuyen u WHERE u.job_id = c.job_id) AS so_ho_so,
                   (SELECT COUNT(*) FROM ung_tuyen u WHERE u.job_id = c.job_id AND u.application_status='pending') AS so_cho
            FROM cong_viec c
            LEFT JOIN danh_muc_nghe dm ON dm.category_id = c.category_id
            LEFT JOIN loai_hinh_lam_viec lh ON lh.work_type_id = c.work_type_id
            WHERE c.employer_id = ? ORDER BY c.job_id DESC", 'i', $eid);

$uv_all = lay("SELECT u.application_id, u.job_id, u.applied_at, u.application_status, u.employer_note, c.title,
                      h.full_name, h.phone, t.email, cv.file_path, cv.summary
               FROM ung_tuyen u
               JOIN cong_viec c ON c.job_id = u.job_id
               JOIN cv ON cv.cv_id = u.cv_id
               JOIN ho_so_ung_vien h ON h.candidate_id = cv.candidate_id
               LEFT JOIN tai_khoan t ON t.user_id = h.user_id
               WHERE c.employer_id = ? ORDER BY u.applied_at DESC", 'i', $eid);

$dem = array_fill_keys(array_keys($tt), 0);
foreach ($uv_all as $r) if (isset($dem[$r['application_status']])) $dem[$r['application_status']]++;
$cho = $dem['pending'];
$dem_tin = array_fill_keys(array_keys($tt_tin), 0);
foreach ($tin as $r) if (isset($dem_tin[$r['job_status']])) $dem_tin[$r['job_status']]++;

$danh_muc = lay("SELECT category_id, category_name FROM danh_muc_nghe ORDER BY category_name");
$loai = lay("SELECT work_type_id, work_type_name FROM loai_hinh_lam_viec ORDER BY work_type_id");

/* Tin đang sửa */
$f = [];
if ($tab === 'dang-tin') {
    $sid = (int)($_GET['sua'] ?? ($sua['job_id'] ?? 0));
    if ($sid) {
        $f = lay("SELECT * FROM cong_viec WHERE job_id = ? AND employer_id = ?", 'ii', $sid, $eid)[0] ?? [];
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $loi) $f = array_merge($f, $_POST, ['job_id' => $sid]);
}
$fv = fn($k) => e($f[$k] ?? '');

/* Lọc ứng viên */
$loc_job = (int)($_GET['job'] ?? 0);
$loc_st  = $_GET['st'] ?? '';
$uv = array_values(array_filter($uv_all, fn($r) => (!$loc_job || (int)$r['job_id'] === $loc_job) && ($loc_st === '' || $r['application_status'] === $loc_st)));
$back = http_build_query(array_filter(['job' => $loc_job ?: null, 'st' => $loc_st ?: null]));

$logo_url = '';
if (trim((string)$cty['logo_path']) !== '' && is_file(__DIR__ . '/../Trang_chu/images/' . basename($cty['logo_path']))) {
    $logo_url = '../Trang_chu/images/' . rawurlencode(basename($cty['logo_path']));
}
$ico = [
 'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
 'plus' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
 'list' => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
 'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7"/><path d="M17 4a4 4 0 0 1 0 8M22 21c0-3-2-5-5-6"/>',
 'bld' => '<rect x="4" y="3" width="12" height="18" rx="1"/><path d="M16 9h4v12h-4M8 7h4M8 11h4M8 15h4"/>',
 'out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
 'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
];
$svg = fn($k) => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . $ico[$k] . '</svg>';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nhà tuyển dụng - Việc Làm Tốt</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--navy:#1B435B;--navy-800:#0f2f42;--navy-900:#0a2233;--teal:#14b8a6;--teal-d:#0f766e;--orange:#f7931e;
--bg:#f1f5f9;--ink:#1e293b;--muted:#64748b;--line:#e2e8f0;--soft:#f8fafc;--shadow:0 10px 30px rgba(15,47,66,.08)}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Be Vietnam Pro','Segoe UI',Arial,sans-serif;background:var(--bg);color:var(--ink);font-size:14px;line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
svg.i{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}

/* ===== Header giống trang chủ ===== */
.hd{position:sticky;top:0;z-index:30;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 32px;background:#fff;border-bottom:1px solid var(--line);box-shadow:0 2px 14px rgba(15,47,66,.05)}
.hd .l{display:flex;align-items:center;gap:26px}
.hd .brand img{height:44px;display:block}
.hd .nav{display:flex;gap:22px;font-weight:600;color:var(--navy)}
.hd .nav a:hover{color:var(--teal-d)}
.hd .r{display:flex;align-items:center;gap:12px}
.pill-btn{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:9px 18px;font-weight:700;border:1.5px solid var(--line);color:var(--navy);background:#fff;transition:.2s;cursor:pointer;font-family:inherit;font-size:14px}
.pill-btn:hover{border-color:var(--teal);color:var(--teal-d);background:#f0fdfa}
.pm{position:relative}
.pm>.pbox{display:flex;align-items:center;gap:10px;padding:5px 14px 5px 5px;border-radius:999px;border:1.5px solid var(--line);cursor:pointer;background:#fff}
.pm .ava{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--teal),#5eead4);color:#fff;display:grid;place-items:center;font-weight:800;overflow:hidden}
.pm .ava img{width:100%;height:100%;object-fit:cover}
.pm .nm{font-weight:700;color:var(--navy);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pm .dd{display:none;position:absolute;right:0;top:100%;padding-top:8px;min-width:210px}
.pm:hover .dd,.pm:focus-within .dd{display:block}
.pm .dd div{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);padding:8px}
.pm .dd a{display:block;padding:10px 14px;border-radius:10px;font-weight:600;color:var(--navy)}
.pm .dd a:hover{background:#f0fdfa;color:var(--teal-d)}
.pm .dd a.x{color:#dc2626}

/* ===== Khung ===== */
.wrap{display:grid;grid-template-columns:240px 1fr;gap:26px;max-width:1320px;margin:0 auto;padding:26px 28px 60px;align-items:start}
.side{position:sticky;top:90px;background:#fff;border-radius:22px;padding:14px;box-shadow:var(--shadow);border:1px solid var(--line)}
.side .cc{display:flex;align-items:center;gap:12px;padding:10px 10px 16px;border-bottom:1px solid var(--line);margin-bottom:10px}
.side .cc .lg{width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,var(--navy),var(--navy-800));color:#fff;display:grid;place-items:center;font-weight:800;font-size:19px;overflow:hidden;flex:none}
.side .cc .lg img{width:100%;height:100%;object-fit:cover}
.side .cc b{display:block;color:var(--navy);line-height:1.3;font-size:14px}
.side .cc small{color:var(--teal-d);font-weight:600;font-size:12px}
.side nav a{display:flex;align-items:center;gap:12px;padding:11px 14px;margin-bottom:3px;border-radius:14px;font-weight:600;color:#475569;transition:.2s}
.side nav a:hover{background:#f0fdfa;color:var(--teal-d)}
.side nav a.on{background:linear-gradient(135deg,var(--navy),var(--navy-800));color:#fff;box-shadow:0 8px 18px rgba(15,47,66,.25)}
.side nav .bd{margin-left:auto;min-width:22px;padding:0 7px;border-radius:999px;background:var(--orange);color:#fff;font-size:12px;font-weight:800;text-align:center}
.side .sp{height:1px;background:var(--line);margin:10px 6px}

.hero{border-radius:26px;padding:28px 32px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px;box-shadow:var(--shadow);
 background:radial-gradient(circle at 90% -10%,rgba(45,212,191,.35),transparent 45%),radial-gradient(circle at 0% 120%,rgba(247,147,30,.22),transparent 42%),linear-gradient(135deg,var(--navy-900),var(--navy))}
.hero h1{font-size:25px;font-weight:800;line-height:1.3}
.hero p{color:#cbd5e1;font-size:13.5px;margin-top:2px}
.btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:999px;padding:10px 20px;background:linear-gradient(135deg,var(--navy),var(--navy-800));color:#fff;font:700 14px 'Be Vietnam Pro',sans-serif;cursor:pointer;transition:.2s}
.btn:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(15,47,66,.28)}
.btn.teal{background:linear-gradient(135deg,var(--teal),#2dd4bf);color:var(--navy-900);box-shadow:0 8px 18px rgba(20,184,166,.3)}
.btn.ghost{background:#fff;color:var(--navy);border:1.5px solid var(--line)}
.btn.ghost:hover{border-color:var(--teal);color:var(--teal-d);background:#f0fdfa;box-shadow:none}
.btn.sm{padding:6px 14px;font-size:13px}
.btn.red{background:#fff;color:#dc2626;border:1.5px solid #fecaca}
.btn.red:hover{background:#fef2f2;box-shadow:none}

.alert{padding:13px 18px;border-radius:14px;margin-bottom:18px;font-weight:600}
.alert.ok{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
.alert.err{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}

.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px}
.stat{background:#fff;border-radius:20px;padding:20px;box-shadow:var(--shadow);border:1px solid var(--line);display:flex;gap:14px;align-items:center}
.stat .ic{width:48px;height:48px;border-radius:16px;display:grid;place-items:center;flex:none}
.stat .ic svg{width:24px;height:24px}
.stat b{display:block;font-size:26px;line-height:1.1;color:var(--navy);font-weight:800}
.stat span{color:var(--muted);font-size:13px}
.c-teal{background:#ccfbf1;color:var(--teal-d)}.c-navy{background:#dbeafe;color:#1d4ed8}.c-amber{background:#fef3c7;color:#b45309}.c-vio{background:#ede9fe;color:#6d28d9}

.card{background:#fff;border-radius:22px;padding:24px;box-shadow:var(--shadow);border:1px solid var(--line);margin-bottom:22px}
.card h2{font-size:18px;color:var(--navy);font-weight:800;margin-bottom:4px}
.card .sub{color:var(--muted);font-size:13px;margin-bottom:16px}
.two{display:grid;grid-template-columns:1.1fr 1fr;gap:22px}
.bar{display:grid;grid-template-columns:96px 1fr 34px;align-items:center;gap:12px;margin:11px 0;font-weight:600;font-size:13px}
.bar .tr{height:10px;border-radius:99px;background:#eef2f6;overflow:hidden}
.bar .tr i{display:block;height:100%;border-radius:99px}
.bar em{font-style:normal;text-align:right;color:var(--navy);font-weight:800}
.bg-amber{background:#f59e0b}.bg-blue{background:#3b82f6}.bg-violet{background:#8b5cf6}.bg-green{background:#10b981}.bg-red{background:#ef4444}.bg-gray{background:#94a3b8}

.person{display:flex;align-items:center;gap:12px}
.av{width:38px;height:38px;border-radius:50%;background:#d9f2ee;color:var(--teal-d);display:grid;place-items:center;font-weight:800;flex:none}
.person b{display:block;color:var(--navy);line-height:1.3}
.person small{color:var(--muted)}
.pill{display:inline-block;padding:3px 12px;border-radius:999px;font-size:12px;font-weight:700;white-space:nowrap}
.pill.amber{background:#fef3c7;color:#b45309}.pill.blue{background:#dbeafe;color:#1d4ed8}.pill.violet{background:#ede9fe;color:#6d28d9}
.pill.green{background:#d1fae5;color:#047857}.pill.red{background:#fee2e2;color:#b91c1c}.pill.gray{background:#e2e8f0;color:#475569}

table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);padding:10px 12px;border-bottom:2px solid var(--line)}
td{padding:14px 12px;border-bottom:1px solid var(--line);vertical-align:middle}
tr:hover td{background:#fafcfd}
.muted{color:var(--muted)}
.acts{display:flex;gap:6px;flex-wrap:wrap}
.acts form{display:inline}
.warn{margin-top:4px;font-size:12.5px;color:#b91c1c;background:#fef2f2;border-radius:8px;padding:4px 8px;display:inline-block}
.empty{text-align:center;padding:46px 10px;color:var(--muted)}
.empty b{display:block;color:var(--navy);font-size:16px;margin-bottom:4px}

.chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.chips a{padding:7px 16px;border-radius:999px;border:1.5px solid var(--line);background:#fff;font-weight:600;color:var(--navy);font-size:13px}
.chips a:hover{border-color:var(--teal)}
.chips a.on{background:var(--navy);border-color:var(--navy);color:#fff}
.chips em{font-style:normal;opacity:.7;margin-left:4px}
.bar2{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.bar2 input,.bar2 select,.fm input,.fm select,.fm textarea{width:100%;border:1.5px solid #dbe3ea;border-radius:12px;padding:10px 14px;font:inherit;background:#fff;color:var(--ink)}
.bar2 input{flex:1;min-width:200px;width:auto}.bar2 select{width:auto;min-width:200px}
input:focus,select:focus,textarea:focus{outline:0;border-color:var(--teal);box-shadow:0 0 0 3px rgba(20,184,166,.15)}
.fm{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.fm .full{grid-column:1/-1}
.fm label{display:block;font-weight:700;color:var(--navy);margin-bottom:6px;font-size:13px}
.fm label i{color:#dc2626;font-style:normal}
.fm textarea{resize:vertical;min-height:110px}
.fm .hint{color:var(--muted);font-size:12px;margin-top:4px}
select.st{width:auto;border:0;font-weight:700;font-size:12.5px;padding:6px 10px;border-radius:999px;cursor:pointer}
select.st.amber{background:#fef3c7;color:#b45309}select.st.blue{background:#dbeafe;color:#1d4ed8}select.st.violet{background:#ede9fe;color:#6d28d9}
select.st.green{background:#d1fae5;color:#047857}select.st.red{background:#fee2e2;color:#b91c1c}select.st.gray{background:#e2e8f0;color:#475569}
.note{margin-top:5px;font-size:12.5px;color:#92400e;background:#fffbeb;border-left:3px solid var(--orange);padding:4px 8px;border-radius:6px;max-width:340px}

#hop{position:fixed;inset:0;background:rgba(10,34,51,.55);display:none;align-items:center;justify-content:center;z-index:999;padding:16px}
#hop.on{display:flex}
#hop .bx{background:#fff;border-radius:22px;padding:26px;width:100%;max-width:440px;box-shadow:0 20px 60px rgba(0,0,0,.25)}
#hop h3{margin:0 0 4px;font-size:20px;color:var(--navy)}
#hop p{margin:0 0 6px;color:var(--muted);font-size:14px}
#hop label{display:block;font-weight:700;font-size:13px;margin:12px 0 5px;color:var(--navy)}
#hop input,#hop textarea{width:100%;border:1.5px solid #dbe3ea;border-radius:12px;padding:10px 12px;font:inherit}
#hop .ac{display:flex;gap:10px;justify-content:flex-end;margin-top:18px}

@media(max-width:1000px){.wrap{grid-template-columns:1fr}.side{position:static}.stats{grid-template-columns:1fr 1fr}.two{grid-template-columns:1fr}.hd .nav{display:none}.fm{grid-template-columns:1fr}}
</style>
</head>
<body>

<!-- ================= HEADER ================= -->
<header class="hd">
  <div class="l">
    <a class="brand" href="../Trang_chu/Trang_chu.php"><img src="../Trang_chu/images/logo.png" alt="Việc Làm Tốt"></a>
    <div class="nav">
      <a href="../Trang_chu/Trang_chu.php">Trang chủ</a>
      <a href="../Trang_tim_kiem_viec_lam/index.php">Việc làm</a>
      <a href="index.php?tab=ung-vien">Hồ sơ ứng viên</a>
    </div>
  </div>
  <div class="r">
    <a class="pill-btn" href="index.php?tab=dang-tin"><?= $svg('plus') ?> Đăng tin</a>
    <div class="pm" tabindex="0">
      <div class="pbox">
        <span class="ava"><?php if ($logo_url): ?><img src="<?= e($logo_url) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($cty['company_name'], 0, 1))) ?><?php endif ?></span>
        <span class="nm"><?= e($cty['company_name']) ?></span><span style="font-size:10px;color:var(--muted)">▼</span>
      </div>
      <div class="dd"><div>
        <a href="index.php?tab=cong-ty">Hồ sơ công ty</a>
        <a href="index.php?tab=tin">Tin tuyển dụng</a>
        <a href="../Trang_chu/Trang_chu.php">Về trang chủ</a>
        <a class="x" href="logout.php">Đăng xuất</a>
      </div></div>
    </div>
  </div>
</header>

<div class="wrap">
  <!-- ================= SIDEBAR ================= -->
  <aside class="side">
    <div class="cc">
      <span class="lg"><?php if ($logo_url): ?><img src="<?= e($logo_url) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($cty['company_name'], 0, 1))) ?><?php endif ?></span>
      <div><b><?= e($cty['company_name']) ?></b><small>Nhà tuyển dụng</small></div>
    </div>
    <nav>
      <a href="index.php?tab=tong-quan" class="<?= $tab === 'tong-quan' ? 'on' : '' ?>"><?= $svg('home') ?> Tổng quan</a>
      <a href="index.php?tab=dang-tin" class="<?= $tab === 'dang-tin' ? 'on' : '' ?>"><?= $svg('plus') ?> Đăng tin mới</a>
      <a href="index.php?tab=tin" class="<?= $tab === 'tin' ? 'on' : '' ?>"><?= $svg('list') ?> Tin tuyển dụng <?php if (count($tin)): ?><span class="bd" style="background:#cbd5e1;color:#334155"><?= count($tin) ?></span><?php endif ?></a>
      <a href="index.php?tab=ung-vien" class="<?= $tab === 'ung-vien' ? 'on' : '' ?>"><?= $svg('users') ?> Ứng viên <?php if ($cho): ?><span class="bd"><?= $cho ?></span><?php endif ?></a>
      <a href="index.php?tab=cong-ty" class="<?= $tab === 'cong-ty' ? 'on' : '' ?>"><?= $svg('bld') ?> Hồ sơ công ty</a>
      <div class="sp"></div>
      <a href="../Trang_chu/Trang_chu.php"><?= $svg('eye') ?> Xem trang chủ</a>
      <a href="logout.php" style="color:#dc2626"><?= $svg('out') ?> Đăng xuất</a>
    </nav>
  </aside>

  <main>
  <?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif ?>
  <?php if ($loi): ?><div class="alert err"><?= e($loi) ?></div><?php endif ?>

  <?php /* ============================ TỔNG QUAN ============================ */ if ($tab === 'tong-quan'): ?>
    <div class="hero">
      <div><h1>Xin chào, <?= e($cty['company_name']) ?> 👋</h1>
      <p><?= $cho ? "Bạn có <b>$cho hồ sơ mới</b> đang chờ xử lý." : 'Chưa có hồ sơ nào đang chờ xử lý.' ?></p></div>
      <a class="btn teal" href="index.php?tab=dang-tin"><?= $svg('plus') ?> Đăng tin tuyển dụng</a>
    </div>

    <div class="stats">
      <div class="stat"><span class="ic c-teal"><?= $svg('list') ?></span><div><b><?= $dem_tin['published'] ?></b><span>Tin đang hiển thị</span></div></div>
      <div class="stat"><span class="ic c-amber"><?= $svg('eye') ?></span><div><b><?= $dem_tin['pending'] ?></b><span>Tin chờ duyệt</span></div></div>
      <div class="stat"><span class="ic c-navy"><?= $svg('users') ?></span><div><b><?= count($uv_all) ?></b><span>Tổng hồ sơ nhận được</span></div></div>
      <div class="stat"><span class="ic c-vio"><?= $svg('plus') ?></span><div><b><?= $cho ?></b><span>Hồ sơ chờ xử lý</span></div></div>
    </div>

    <?php foreach ($tin as $t) if ($t['job_status'] === 'rejected'): ?>
      <div class="alert err">Tin “<?= e($t['title']) ?>” bị từ chối<?= $t['reject_reason'] ? ': ' . e($t['reject_reason']) : '' ?>. <a href="index.php?tab=dang-tin&sua=<?= (int)$t['job_id'] ?>" style="text-decoration:underline">Sửa và gửi lại</a></div>
    <?php endif ?>

    <div class="two">
      <div class="card">
        <h2>Tiến trình xử lý hồ sơ</h2><p class="sub">Số hồ sơ theo từng trạng thái</p>
        <?php $tong = max(1, count($uv_all)); foreach ($tt as $k => $lb): ?>
          <div class="bar"><span><?= $lb ?></span><div class="tr"><i class="bg-<?= $mau[$k] ?>" style="width:<?= round($dem[$k] / $tong * 100) ?>%"></i></div><em><?= $dem[$k] ?></em></div>
        <?php endforeach ?>
      </div>
      <div class="card">
        <h2>Hồ sơ mới nhất</h2><p class="sub">5 hồ sơ nộp gần đây</p>
        <?php if (!$uv_all): ?><div class="empty"><b>Chưa có hồ sơ</b>Đăng tin để bắt đầu nhận ứng viên.</div><?php endif ?>
        <?php foreach (array_slice($uv_all, 0, 5) as $r): ?>
          <div class="person" style="padding:9px 0;border-bottom:1px solid var(--line)">
            <span class="av"><?= e($chu($r['full_name'])) ?></span>
            <div style="flex:1"><b><?= e($r['full_name']) ?></b><small><?= e($r['title']) ?> · <?= $ngay($r['applied_at']) ?></small></div>
            <span class="pill <?= $mau[$r['application_status']] ?>"><?= $tt[$r['application_status']] ?></span>
          </div>
        <?php endforeach ?>
        <?php if ($uv_all): ?><p style="margin-top:14px"><a class="btn ghost sm" href="index.php?tab=ung-vien">Xem tất cả ứng viên</a></p><?php endif ?>
      </div>
    </div>

  <?php /* ============================ ĐĂNG / SỬA TIN ============================ */ elseif ($tab === 'dang-tin'): ?>
    <div class="hero"><div><h1><?= !empty($f['job_id']) ? 'Sửa tin tuyển dụng' : 'Đăng tin tuyển dụng' ?></h1><p>Tin sẽ hiển thị sau khi quản trị viên kiểm duyệt.</p></div></div>
    <form class="card fm" method="post">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="do" value="luu_tin"><input type="hidden" name="job_id" value="<?= (int)($f['job_id'] ?? 0) ?>">
      <div class="full"><label>Tiêu đề tin <i>*</i></label><input name="title" maxlength="200" required placeholder="VD: Nhân viên kinh doanh" value="<?= $fv('title') ?>"></div>
      <div><label>Ngành nghề <i>*</i></label><select name="category_id"><?php foreach ($danh_muc as $d): ?><option value="<?= (int)$d['category_id'] ?>"<?= (int)($f['category_id'] ?? 0) === (int)$d['category_id'] ? ' selected' : '' ?>><?= e($d['category_name']) ?></option><?php endforeach ?></select></div>
      <div><label>Hình thức <i>*</i></label><select name="work_type_id"><?php foreach ($loai as $l): ?><option value="<?= (int)$l['work_type_id'] ?>"<?= (int)($f['work_type_id'] ?? 0) === (int)$l['work_type_id'] ? ' selected' : '' ?>><?= e($l['work_type_name']) ?></option><?php endforeach ?></select></div>
      <div><label>Lương tối thiểu (VNĐ)</label><input type="number" min="0" step="100000" name="salary_min" value="<?= (int)($f['salary_min'] ?? 0) ?: '' ?>" placeholder="8000000"></div>
      <div><label>Lương tối đa (VNĐ)</label><input type="number" min="0" step="100000" name="salary_max" value="<?= (int)($f['salary_max'] ?? 0) ?: '' ?>" placeholder="15000000"><div class="hint">Để trống cả hai ô nếu lương thỏa thuận.</div></div>
      <div><label>Địa điểm làm việc <i>*</i></label><input name="work_location" maxlength="255" required placeholder="VD: Quy Nhơn, Bình Định" value="<?= $fv('work_location') ?>"></div>
      <div><label>Hạn nộp hồ sơ</label><input type="date" name="deadline" min="<?= date('Y-m-d') ?>" value="<?= $fv('deadline') ?>"></div>
      <div class="full"><label>Mô tả công việc</label><textarea name="description" placeholder="Công việc cụ thể, quyền lợi nổi bật..."><?= $fv('description') ?></textarea></div>
      <div class="full"><label>Yêu cầu ứng viên</label><textarea name="requirements" placeholder="Kinh nghiệm, kỹ năng, bằng cấp..."><?= $fv('requirements') ?></textarea></div>
      <div class="full"><label>Quyền lợi</label><textarea name="benefits" placeholder="Lương thưởng, bảo hiểm, du lịch..."><?= $fv('benefits') ?></textarea></div>
      <div class="full" style="display:flex;gap:10px"><button class="btn teal"><?= !empty($f['job_id']) ? 'Lưu và gửi duyệt lại' : 'Gửi tin để duyệt' ?></button><a class="btn ghost" href="index.php?tab=tin">Hủy</a></div>
    </form>

  <?php /* ============================ DANH SÁCH TIN ============================ */ elseif ($tab === 'tin'): ?>
    <div class="hero"><div><h1>Tin tuyển dụng</h1><p>Quản lý, chỉnh sửa và đóng tin của bạn.</p></div><a class="btn teal" href="index.php?tab=dang-tin"><?= $svg('plus') ?> Đăng tin mới</a></div>
    <div class="card" style="padding:12px 18px">
    <?php if (!$tin): ?><div class="empty"><b>Bạn chưa đăng tin nào</b>Bấm “Đăng tin mới” để bắt đầu.</div><?php else: ?>
    <div style="overflow-x:auto"><table>
      <thead><tr><th>Vị trí</th><th>Lương</th><th>Hạn nộp</th><th>Hồ sơ</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($tin as $t): [$ctxt, $cc] = $con($t['deadline']); [$stxt, $scc] = $tt_tin[$t['job_status']] ?? [$t['job_status'], 'gray']; ?>
        <tr>
          <td><b style="color:var(--navy)"><?= e($t['title']) ?></b><div class="muted" style="font-size:12.5px"><?= e($t['category_name']) ?> · <?= e($t['work_type_name']) ?> · <?= e($t['work_location']) ?></div>
              <?php if ($t['job_status'] === 'rejected' && $t['reject_reason']): ?><span class="warn">Lý do từ chối: <?= e($t['reject_reason']) ?></span><?php endif ?></td>
          <td><?= e($tien($t['salary_min'], $t['salary_max'])) ?></td>
          <td><?= $ngay($t['deadline']) ?><div><span class="pill <?= $cc ?>"><?= $ctxt ?></span></div></td>
          <td><a href="index.php?tab=ung-vien&job=<?= (int)$t['job_id'] ?>" style="color:var(--teal-d);font-weight:700"><?= (int)$t['so_ho_so'] ?> hồ sơ</a><?= $t['so_cho'] ? '<div class="muted" style="font-size:12px">' . (int)$t['so_cho'] . ' chờ xử lý</div>' : '' ?></td>
          <td><span class="pill <?= $scc ?>"><?= $stxt ?></span></td>
          <td><div class="acts">
            <a class="btn ghost sm" href="index.php?tab=dang-tin&sua=<?= (int)$t['job_id'] ?>">Sửa</a>
            <?php foreach ([['published', 'dong', 'Đóng tin', 'ghost'], ['closed', 'mo', 'Mở lại', 'ghost']] as [$from, $hd, $lb, $cl]): if ($t['job_status'] === $from): ?>
              <form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="do" value="doi_tin"><input type="hidden" name="job_id" value="<?= (int)$t['job_id'] ?>"><input type="hidden" name="hd" value="<?= $hd ?>"><button class="btn <?= $cl ?> sm"><?= $lb ?></button></form>
            <?php endif; endforeach ?>
            <?php if ((int)$t['so_ho_so'] === 0): ?>
              <form method="post" onsubmit="return confirm('Xóa tin này?')"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="do" value="doi_tin"><input type="hidden" name="job_id" value="<?= (int)$t['job_id'] ?>"><input type="hidden" name="hd" value="xoa"><button class="btn red sm">Xóa</button></form>
            <?php endif ?>
          </div></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <?php endif ?>
    </div>

  <?php /* ============================ ỨNG VIÊN ============================ */ elseif ($tab === 'ung-vien'): ?>
    <div class="hero"><div><h1>Hồ sơ ứng viên</h1><p>Xem CV, liên hệ và cập nhật kết quả cho từng ứng viên.</p></div></div>
    <div class="chips">
      <?php $base = $loc_job ? '&job=' . $loc_job : ''; ?>
      <a href="index.php?tab=ung-vien<?= $base ?>" class="<?= $loc_st === '' ? 'on' : '' ?>">Tất cả<em><?= count(array_filter($uv_all, fn($r) => !$loc_job || (int)$r['job_id'] === $loc_job)) ?></em></a>
      <?php foreach ($tt as $k => $lb): ?><a href="index.php?tab=ung-vien<?= $base ?>&st=<?= $k ?>" class="<?= $loc_st === $k ? 'on' : '' ?>"><?= $lb ?><em><?= count(array_filter($uv_all, fn($r) => $r['application_status'] === $k && (!$loc_job || (int)$r['job_id'] === $loc_job))) ?></em></a><?php endforeach ?>
    </div>
    <div class="bar2">
      <input type="search" id="q" placeholder="Tìm theo tên, số điện thoại, email...">
      <select onchange="location='index.php?tab=ung-vien'+(this.value?'&job='+this.value:'')+'<?= $loc_st ? '&st=' . e($loc_st) : '' ?>'">
        <option value="">Tất cả vị trí</option>
        <?php foreach ($tin as $t): ?><option value="<?= (int)$t['job_id'] ?>"<?= $loc_job === (int)$t['job_id'] ? ' selected' : '' ?>><?= e($t['title']) ?></option><?php endforeach ?>
      </select>
    </div>
    <div class="card" style="padding:12px 18px">
    <?php if (!$uv): ?><div class="empty"><b><?= $uv_all ? 'Không có hồ sơ phù hợp' : 'Chưa có ứng viên nộp hồ sơ' ?></b><?= $uv_all ? 'Thử đổi bộ lọc.' : 'Đăng tin tuyển dụng để bắt đầu nhận hồ sơ.' ?></div><?php else: ?>
    <div style="overflow-x:auto"><table>
      <thead><tr><th>Ứng viên</th><th>Liên hệ</th><th>Vị trí</th><th>Ngày nộp</th><th>CV</th><th>Trạng thái</th></tr></thead>
      <tbody id="rows">
      <?php foreach ($uv as $r): ?>
        <tr data-t="<?= e(mb_strtolower($r['full_name'] . ' ' . $r['phone'] . ' ' . $r['email'] . ' ' . $r['title'])) ?>">
          <td><div class="person"><span class="av"><?= e($chu($r['full_name'])) ?></span><div><b><?= e($r['full_name']) ?></b><?php if ($r['summary']): ?><small title="<?= e($r['summary']) ?>">Có thư giới thiệu</small><?php endif ?></div></div></td>
          <td><?= e($r['phone']) ?><div class="muted" style="font-size:12.5px"><?= e($r['email']) ?></div></td>
          <td><?= e($r['title']) ?></td>
          <td class="muted"><?= $ngaygio($r['applied_at']) ?></td>
          <td><?php if ($r['file_path'] && is_file(__DIR__ . '/../cv/cv/' . basename($r['file_path']))): ?><a class="btn ghost sm" target="_blank" href="../cv/cv/<?= rawurlencode(basename($r['file_path'])) ?>">Xem CV</a><?php else: ?><span class="muted">—</span><?php endif ?></td>
          <td>
            <?php if ($r['application_status'] === 'withdrawn'): ?><span class="pill gray">Đã rút</span>
            <?php else: ?>
              <form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="do" value="doi_tt"><input type="hidden" name="id" value="<?= (int)$r['application_id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
              <select name="status" class="st <?= $mau[$r['application_status']] ?>" data-old="<?= e($r['application_status']) ?>" onchange="doiTT(this)">
                <?php foreach ($tt as $k => $lb): if ($k === 'withdrawn') continue; ?><option value="<?= $k ?>" data-c="<?= $mau[$k] ?>"<?= $k === $r['application_status'] ? ' selected' : '' ?>><?= $lb ?></option><?php endforeach ?>
              </select></form>
              <?php if ($r['employer_note']): ?><div class="note">💬 <?= e($r['employer_note']) ?></div><?php endif ?>
            <?php endif ?>
          </td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <?php endif ?>
    </div>

  <?php /* ============================ HỒ SƠ CÔNG TY ============================ */ elseif ($tab === 'cong-ty'): ?>
    <div class="hero"><div><h1>Hồ sơ công ty</h1><p>Thông tin này hiển thị cho ứng viên trên các tin tuyển dụng.</p></div></div>
    <form class="card fm" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="do" value="luu_cty">
      <div class="full" style="display:flex;align-items:center;gap:16px">
        <span class="av" style="width:72px;height:72px;border-radius:20px;font-size:28px;overflow:hidden"><?php if ($logo_url): ?><img src="<?= e($logo_url) ?>" style="width:100%;height:100%;object-fit:cover" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($cty['company_name'], 0, 1))) ?><?php endif ?></span>
        <div style="flex:1"><label>Logo công ty</label><input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp"><div class="hint">PNG, JPG hoặc WEBP, tối đa 2MB.</div></div>
      </div>
      <div class="full"><label>Tên công ty <i>*</i></label><input name="company_name" maxlength="150" required value="<?= e($cty['company_name']) ?>"></div>
      <div><label>Số điện thoại</label><input name="company_phone" maxlength="20" value="<?= e($cty['company_phone']) ?>"></div>
      <div><label>Email liên hệ</label><input type="email" name="company_email" maxlength="100" value="<?= e($cty['company_email']) ?>"></div>
      <div><label>Địa chỉ</label><input name="company_address" maxlength="255" value="<?= e($cty['company_address']) ?>"></div>
      <div><label>Website</label><input name="website_url" maxlength="255" placeholder="https://" value="<?= e($cty['website_url']) ?>"></div>
      <div class="full"><label>Giới thiệu công ty</label><textarea name="company_description" rows="5"><?= e($cty['company_description']) ?></textarea></div>
      <div class="full"><button class="btn teal">Lưu thông tin</button></div>
    </form>
  <?php endif ?>
  </main>
</div>

<!-- ======= Hộp nhập lịch hẹn / lời nhắn khi đổi trạng thái ======= -->
<div id="hop"><div class="bx">
  <h3 id="hop-t"></h3><p id="hop-p"></p>
  <div id="hop-pv">
    <label>Ngày giờ phỏng vấn *</label><input type="datetime-local" id="hop-hen">
    <label>Địa điểm / link họp *</label><input type="text" id="hop-dd" maxlength="150" placeholder="VD: 12 Nguyễn Huệ, Quy Nhơn hoặc link Google Meet">
  </div>
  <label>Lời nhắn cho ứng viên</label><textarea id="hop-ln" rows="3" maxlength="200" placeholder="VD: Bạn mang theo CMND và bản in CV nhé."></textarea>
  <div class="ac"><button type="button" class="btn ghost" id="hop-huy">Hủy</button><button type="button" class="btn teal" id="hop-gui">Xác nhận</button></div>
</div></div>

<script>
(function () {
  var hop = document.getElementById('hop'), cur = null;
  var CF = {interview:['Mời phỏng vấn','Ứng viên sẽ nhận thông báo kèm lịch hẹn.'],accepted:['Chấp nhận hồ sơ','Gửi lời nhắn cho ứng viên (không bắt buộc).'],rejected:['Từ chối hồ sơ','Bạn có thể nhập lý do ngắn gọn (không bắt buộc).']};
  function hid(f, n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; f.appendChild(i); }
  window.doiTT = function (sel) {
    var v = sel.value;
    if (!CF[v]) { sel.form.submit(); return; }
    cur = sel;
    document.getElementById('hop-t').textContent = CF[v][0];
    document.getElementById('hop-p').textContent = CF[v][1];
    document.getElementById('hop-pv').style.display = v === 'interview' ? 'block' : 'none';
    ['hop-hen','hop-dd','hop-ln'].forEach(function (id) { document.getElementById(id).value = ''; });
    hop.classList.add('on');
  };
  document.getElementById('hop-huy').onclick = function () { if (cur) cur.value = cur.dataset.old; hop.classList.remove('on'); cur = null; };
  document.getElementById('hop-gui').onclick = function () {
    if (!cur) return;
    var hen = document.getElementById('hop-hen').value, dd = document.getElementById('hop-dd').value.trim();
    if (cur.value === 'interview' && (!hen || !dd)) { alert('Vui lòng nhập ngày giờ và địa điểm phỏng vấn.'); return; }
    var f = cur.form; hid(f, 'hen', hen); hid(f, 'diadiem', dd); hid(f, 'loinhan', document.getElementById('hop-ln').value.trim()); f.submit();
  };
  var q = document.getElementById('q');
  if (q) q.addEventListener('input', function () {
    var k = q.value.trim().toLowerCase();
    document.querySelectorAll('#rows tr').forEach(function (tr) { tr.style.display = tr.dataset.t.indexOf(k) > -1 ? '' : 'none'; });
  });
})();
</script>
</body>
</html>