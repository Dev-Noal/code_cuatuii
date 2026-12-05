<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_moi.php';

// true: hiện nội dung lỗi để dễ sửa khi làm bài. Đổi thành false khi nộp.
const DEBUG = true;

/* ================= HÀM HỖ TRỢ ================= */
function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// "2025-03-15" -> "15/03/2025" (rỗng nếu không có ngày)
function fmt_date($d, $fmt = 'd/m/Y')
{
    if (empty($d) || strpos((string)$d, '0000-00-00') === 0) return '';
    $ts = strtotime((string)$d);
    return $ts ? date($fmt, $ts) : '';
}

// Trả về đường dẫn tương đối (từ thư mục Trang_nguoi_dung) nếu file tồn tại, ngược lại trả về ''
function existing_file($path)
{
    $rel = ltrim(str_replace('\\', '/', trim((string)$path)), '/');
    if ($rel === '' || strpos($rel, '..') !== false) return '';
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

$role_labels = [
    'candidate' => 'Ứng viên',
    'employer'  => 'Nhà tuyển dụng',
    'admin'     => 'Quản trị viên',
];

$status_labels = [
    'pending'   => 'Chờ xử lý',
    'viewed'    => 'Đã xem hồ sơ',
    'interview' => 'Mời phỏng vấn',
    'accepted'  => 'Được chấp nhận',
    'rejected'  => 'Bị từ chối',
    'withdrawn' => 'Đã rút đơn',
];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* ================= DỮ LIỆU MẶC ĐỊNH ================= */
$fatal      = '';
$errors     = [];
$open_modal = false;
$posted     = [];

$u          = null;     // bảng tai_khoan
$p          = null;     // bảng ho_so_ung_vien
$cv         = null;     // CV chính (bảng cv)
$cv_count   = 0;
$skills     = [];       // cv_chi_tiet + danh_muc_cv (item_type = skill)
$languages  = [];       // cv_chi_tiet + danh_muc_cv (item_type = language)
$experience = [];       // cv_chi_tiet (detail_type = experience)
$education  = [];       // cv_chi_tiet (detail_type = education)
$stat       = ['pending' => 0, 'viewed' => 0, 'interview' => 0, 'accepted' => 0, 'rejected' => 0, 'withdrawn' => 0];
$recent     = [];       // đơn ứng tuyển gần đây
$catalog    = ['skill' => [], 'language' => []];   // gợi ý tên kỹ năng / ngôn ngữ (danh_muc_cv)

try {
    $pdo = get_pdo();

    /* ----- 1. Xác định người đang đăng nhập (bảng tai_khoan) ----- */
    $stmt = null;
    if (isset($_SESSION['user_id']) && ctype_digit((string)$_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT * FROM tai_khoan WHERE user_id = ?');
        $stmt->execute([(int)$_SESSION['user_id']]);
    } elseif (!empty($_SESSION['username'])) {
        $stmt = $pdo->prepare('SELECT * FROM tai_khoan WHERE username = ?');
        $stmt->execute([$_SESSION['username']]);
    }
    $u = $stmt ? $stmt->fetch() : false;

    if (!$u) {
        header('Location: ../sign_in/index.php');
        exit();
    }
    if ($u['role'] === 'employer') {
        header('Location: ../Trang_nha_tuyen_dung/index.php');
        exit();
    }
    if ($u['account_status'] === 'locked') {
        http_response_code(403);
        $fatal = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
        throw new RuntimeException($fatal);
    }
    $uid = (int)$u['user_id'];

    /* ----- 2. Xử lý form "Chỉnh sửa hồ sơ" ----- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
        $open_modal = true;

        $posted = [
            'full_name'  => trim($_POST['full_name'] ?? ''),
            'phone'      => trim($_POST['phone'] ?? ''),
            'gender'     => trim($_POST['gender'] ?? ''),
            'birth_date' => trim($_POST['birth_date'] ?? ''),
            'address'    => trim($_POST['address'] ?? ''),
        ];

        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            $errors['form'] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
        }

        if ($posted['full_name'] === '') {
            $errors['full_name'] = 'Vui lòng nhập họ và tên.';
        } elseif (mb_strlen($posted['full_name'], 'UTF-8') > 100) {
            $errors['full_name'] = 'Họ và tên tối đa 100 ký tự.';
        }

        if ($posted['phone'] !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $posted['phone'])) {
            $errors['phone'] = 'Số điện thoại không hợp lệ (8-20 ký tự số).';
        }

        if (!in_array($posted['gender'], ['', 'Nam', 'Nữ', 'Khác'], true)) {
            $errors['gender'] = 'Giới tính không hợp lệ.';
        }

        if ($posted['birth_date'] !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $posted['birth_date']);
            if (!$d || $d->format('Y-m-d') !== $posted['birth_date']) {
                $errors['birth_date'] = 'Ngày sinh không hợp lệ.';
            } elseif ($d > new DateTime('today')) {
                $errors['birth_date'] = 'Ngày sinh không thể ở tương lai.';
            }
        }

        if (mb_strlen($posted['address'], 'UTF-8') > 255) {
            $errors['address'] = 'Địa chỉ tối đa 255 ký tự.';
        }

        // Ảnh đại diện (tùy chọn): jpg / png / webp, tối đa 2MB
        $new_avatar = null;
        if (!empty($_FILES['avatar']['name']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                $errors['avatar'] = 'Tải ảnh lên thất bại, vui lòng thử lại.';
            } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                $errors['avatar'] = 'Ảnh quá lớn, tối đa 2MB.';
            } else {
                $info    = @getimagesize($_FILES['avatar']['tmp_name']);
                $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
                if (!$info || !isset($allowed[$info[2]])) {
                    $errors['avatar'] = 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WEBP.';
                } elseif (!$errors) {
                    $dir = __DIR__ . '/uploads/avatars/';
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    $name = 'avatar_' . $uid . '_' . time() . '.' . $allowed[$info[2]];
                    if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $dir . $name)) {
                        $new_avatar = 'uploads/avatars/' . $name;
                    } else {
                        $errors['avatar'] = 'Không lưu được ảnh (kiểm tra quyền ghi thư mục uploads).';
                    }
                }
            }
        }

        if (!$errors) {
            // user_id là UNIQUE trong ho_so_ung_vien nên chưa có hồ sơ thì tự tạo, có rồi thì cập nhật
            $save = $pdo->prepare(
                'INSERT INTO ho_so_ung_vien (user_id, full_name, phone, gender, birth_date, address, avatar_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    full_name   = VALUES(full_name),
                    phone       = VALUES(phone),
                    gender      = VALUES(gender),
                    birth_date  = VALUES(birth_date),
                    address     = VALUES(address),
                    avatar_path = COALESCE(VALUES(avatar_path), avatar_path)'
            );
            $save->execute([
                $uid,
                $posted['full_name'],
                $posted['phone'] !== '' ? $posted['phone'] : null,
                $posted['gender'] !== '' ? $posted['gender'] : null,
                $posted['birth_date'] !== '' ? $posted['birth_date'] : null,
                $posted['address'] !== '' ? $posted['address'] : null,
                $new_avatar,
            ]);

            $_SESSION['fullname'] = $posted['full_name'];
            $_SESSION['flash'] = ['type' => 'ok', 'text' => 'Đã cập nhật hồ sơ cá nhân.'];
            header('Location: hosocanhan.php');
            exit();
        }
    }

    /* ----- 3. Hồ sơ ứng viên (bảng ho_so_ung_vien) ----- */
    $stmt = $pdo->prepare('SELECT * FROM ho_so_ung_vien WHERE user_id = ?');
    $stmt->execute([$uid]);
    $p = $stmt->fetch() ?: null;
    $candidate_id = $p ? (int)$p['candidate_id'] : 0;

    /* ----- 3b. Giới thiệu, kỹ năng, ngôn ngữ, kinh nghiệm, học vấn (lưu vào CV chính) ----- */
    $cv_actions = ['save_summary', 'add_item', 'save_detail', 'del_detail'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', $cv_actions, true)) {
        $act    = $_POST['action'];
        $anchor = ['save_summary' => 'gioi-thieu', 'add_item' => 'ky-nang'][$act] ?? (($_POST['detail_type'] ?? '') === 'education' ? 'hoc-van' : 'kinh-nghiem');

        $back = function ($type, $text, $anc) {
            $_SESSION['flash'] = ['type' => $type, 'text' => $text];
            header('Location: hosocanhan.php#' . $anc);
            exit();
        };

        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            $back('err', 'Phiên làm việc đã hết hạn, vui lòng thử lại.', $anchor);
        }

        // cần có hồ sơ ứng viên (full_name bắt buộc nên tạm dùng tên đăng nhập)
        if (!$p) {
            $pdo->prepare('INSERT INTO ho_so_ung_vien (user_id, full_name) VALUES (?, ?)')->execute([$uid, $u['username']]);
            $stmt = $pdo->prepare('SELECT * FROM ho_so_ung_vien WHERE user_id = ?');
            $stmt->execute([$uid]);
            $p = $stmt->fetch();
            $candidate_id = (int)$p['candidate_id'];
        }

        // CV chính (mặc định); chưa có CV nào thì tạo "CV trực tuyến" không kèm file
        $stmt = $pdo->prepare('SELECT * FROM cv WHERE candidate_id = ? ORDER BY is_default DESC, updated_at DESC, cv_id DESC LIMIT 1');
        $stmt->execute([$candidate_id]);
        $main = $stmt->fetch();
        if (!$main) {
            $pdo->prepare("INSERT INTO cv (candidate_id, cv_title, is_default) VALUES (?, 'CV trực tuyến', 1)")->execute([$candidate_id]);
            $stmt->execute([$candidate_id]);
            $main = $stmt->fetch();
        }
        $main_id = (int)$main['cv_id'];
        $touch = function () use ($pdo, $main_id) {
            $pdo->prepare('UPDATE cv SET updated_at = NOW() WHERE cv_id = ?')->execute([$main_id]);
        };

        /* --- Giới thiệu bản thân --- */
        if ($act === 'save_summary') {
            $sum = trim((string)($_POST['summary'] ?? ''));
            if (mb_strlen($sum, 'UTF-8') > 2000) {
                $back('err', 'Phần giới thiệu tối đa 2000 ký tự.', $anchor);
            }
            $pdo->prepare('UPDATE cv SET summary = ?, updated_at = NOW() WHERE cv_id = ?')
                ->execute([$sum !== '' ? $sum : null, $main_id]);
            $back('ok', 'Đã cập nhật phần giới thiệu bản thân.', $anchor);
        }

        /* --- Thêm kỹ năng / ngôn ngữ --- */
        if ($act === 'add_item') {
            $type = (string)($_POST['item_type'] ?? '');
            $name = trim(preg_replace('/\s+/u', ' ', (string)($_POST['item_name'] ?? '')));
            $prof = trim((string)($_POST['proficiency'] ?? ''));
            $label = $type === 'language' ? 'ngôn ngữ' : 'kỹ năng';

            if (!in_array($type, ['skill', 'language'], true)) {
                $back('err', 'Loại không hợp lệ.', $anchor);
            }
            if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
                $back('err', 'Tên ' . $label . ' không được trống và tối đa 100 ký tự.', $anchor);
            }
            if (mb_strlen($prof, 'UTF-8') > 50) {
                $prof = mb_substr($prof, 0, 50, 'UTF-8');
            }

            $stmt = $pdo->prepare('SELECT item_id FROM danh_muc_cv WHERE item_type = ? AND item_name = ?');
            $stmt->execute([$type, $name]);
            $item_id = $stmt->fetchColumn();
            if (!$item_id) {
                $pdo->prepare('INSERT INTO danh_muc_cv (item_type, item_name) VALUES (?, ?)')->execute([$type, $name]);
                $item_id = (int)$pdo->lastInsertId();
            }

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM cv_chi_tiet WHERE cv_id = ? AND item_id = ?');
            $stmt->execute([$main_id, $item_id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $back('err', 'Bạn đã thêm ' . $label . ' "' . $name . '" rồi.', $anchor);
            }

            $pdo->prepare('INSERT INTO cv_chi_tiet (cv_id, item_id, proficiency) VALUES (?, ?, ?)')
                ->execute([$main_id, (int)$item_id, $prof !== '' ? $prof : null]);
            $touch();
            $back('ok', 'Đã thêm ' . $label . ' "' . $name . '".', $anchor);
        }

        /* --- Thêm / sửa kinh nghiệm, học vấn --- */
        if ($act === 'save_detail') {
            $type = (string)($_POST['detail_type'] ?? '');
            $did  = (int)($_POST['detail_id'] ?? 0);
            $org  = trim((string)($_POST['organization_name'] ?? ''));
            $pos  = trim((string)($_POST['position_or_major'] ?? ''));
            $deg  = trim((string)($_POST['degree'] ?? ''));
            $sd   = trim((string)($_POST['start_date'] ?? ''));
            $ed   = trim((string)($_POST['end_date'] ?? ''));
            $cur  = !empty($_POST['is_current']) ? 1 : 0;
            $desc = trim((string)($_POST['description'] ?? ''));

            if (!in_array($type, ['experience', 'education'], true)) {
                $back('err', 'Loại thông tin không hợp lệ.', $anchor);
            }
            $isExp = $type === 'experience';

            if ($org === '' || mb_strlen($org, 'UTF-8') > 150) {
                $back('err', ($isExp ? 'Tên công ty' : 'Tên trường / cơ sở đào tạo') . ' không được trống và tối đa 150 ký tự.', $anchor);
            }
            if (mb_strlen($pos, 'UTF-8') > 150 || mb_strlen($deg, 'UTF-8') > 100) {
                $back('err', 'Nội dung nhập quá dài.', $anchor);
            }
            if (mb_strlen($desc, 'UTF-8') > 2000) {
                $back('err', 'Mô tả tối đa 2000 ký tự.', $anchor);
            }
            foreach (['Ngày bắt đầu' => $sd, 'Ngày kết thúc' => $ed] as $lb => $dv) {
                if ($dv !== '') {
                    $dt = DateTime::createFromFormat('Y-m-d', $dv);
                    if (!$dt || $dt->format('Y-m-d') !== $dv) {
                        $back('err', $lb . ' không hợp lệ.', $anchor);
                    }
                }
            }
            if ($cur) $ed = '';
            if ($sd !== '' && $ed !== '' && $sd > $ed) {
                $back('err', 'Ngày bắt đầu phải trước ngày kết thúc.', $anchor);
            }

            $vals = [
                $org,
                $pos !== '' ? $pos : null,
                (!$isExp && $deg !== '') ? $deg : null,
                $sd !== '' ? $sd : null,
                $ed !== '' ? $ed : null,
                $cur,
                $desc !== '' ? $desc : null,
            ];

            if ($did > 0) {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM cv_chi_tiet WHERE detail_id = ? AND cv_id = ? AND item_id IS NULL AND detail_type = ?');
                $stmt->execute([$did, $main_id, $type]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $back('err', 'Không tìm thấy mục cần sửa.', $anchor);
                }
                $pdo->prepare(
                    'UPDATE cv_chi_tiet SET organization_name = ?, position_or_major = ?, degree = ?,
                            start_date = ?, end_date = ?, is_current = ?, description = ?
                     WHERE detail_id = ?'
                )->execute(array_merge($vals, [$did]));
                $msg = 'Đã cập nhật.';
            } else {
                $pdo->prepare(
                    'INSERT INTO cv_chi_tiet (cv_id, item_id, detail_type, organization_name, position_or_major, degree,
                                              start_date, end_date, is_current, description)
                     VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute(array_merge([$main_id, $type], $vals));
                $msg = $isExp ? 'Đã thêm kinh nghiệm làm việc.' : 'Đã thêm học vấn.';
            }
            $touch();
            $back('ok', $msg, $anchor);
        }

        /* --- Xóa một mục --- */
        if ($act === 'del_detail') {
            $did = (int)($_POST['detail_id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM cv_chi_tiet WHERE detail_id = ? AND cv_id = ?');
            $stmt->execute([$did, $main_id]);
            if ($stmt->rowCount() > 0) {
                $touch();
                $anchor = ($_POST['from'] ?? '') ?: 'ky-nang';
                $back('ok', 'Đã xóa mục.', preg_match('/^[a-z\-]+$/', $anchor) ? $anchor : 'ky-nang');
            }
            $back('err', 'Không tìm thấy mục cần xóa.', 'ky-nang');
        }
    }

    // Gợi ý tên kỹ năng / ngôn ngữ đã có trong hệ thống
    foreach ($pdo->query('SELECT item_type, item_name FROM danh_muc_cv ORDER BY item_name')->fetchAll() as $r) {
        if (isset($catalog[$r['item_type']])) $catalog[$r['item_type']][] = $r['item_name'];
    }

    if ($candidate_id) {
        /* ----- 4. CV chính (ưu tiên CV mặc định, rồi CV mới cập nhật) ----- */
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM cv WHERE candidate_id = ?');
        $stmt->execute([$candidate_id]);
        $cv_count = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT * FROM cv WHERE candidate_id = ? ORDER BY is_default DESC, updated_at DESC, cv_id DESC LIMIT 1');
        $stmt->execute([$candidate_id]);
        $cv = $stmt->fetch() ?: null;

        /* ----- 5. Kỹ năng, ngôn ngữ, kinh nghiệm, học vấn (bảng cv_chi_tiet + danh_muc_cv) ----- */
        if ($cv) {
            $stmt = $pdo->prepare(
                'SELECT d.*, m.item_type, m.item_name
                 FROM cv_chi_tiet d
                 LEFT JOIN danh_muc_cv m ON m.item_id = d.item_id
                 WHERE d.cv_id = ?
                 ORDER BY d.is_current DESC, d.end_date DESC, d.start_date DESC, d.detail_id DESC'
            );
            $stmt->execute([(int)$cv['cv_id']]);
            foreach ($stmt->fetchAll() as $row) {
                if ($row['item_id'] !== null && $row['item_type'] === 'skill') {
                    $skills[] = $row;
                } elseif ($row['item_id'] !== null && $row['item_type'] === 'language') {
                    $languages[] = $row;
                } elseif ($row['detail_type'] === 'experience') {
                    $experience[] = $row;
                } elseif ($row['detail_type'] === 'education') {
                    $education[] = $row;
                }
            }
        }

        /* ----- 6. Thống kê và danh sách đơn ứng tuyển (bảng ung_tuyen) ----- */
        $stmt = $pdo->prepare(
            'SELECT u.application_status AS s, COUNT(*) AS c
             FROM ung_tuyen u
             JOIN cv ON cv.cv_id = u.cv_id
             WHERE cv.candidate_id = ?
             GROUP BY u.application_status'
        );
        $stmt->execute([$candidate_id]);
        foreach ($stmt->fetchAll() as $row) {
            $stat[$row['s']] = (int)$row['c'];
        }

        $stmt = $pdo->prepare(
            'SELECT u.application_id, u.applied_at, u.application_status,
                    j.job_id, j.title, n.company_name
             FROM ung_tuyen u
             JOIN cv ON cv.cv_id = u.cv_id
             JOIN cong_viec j ON j.job_id = u.job_id
             JOIN nha_tuyen_dung n ON n.employer_id = j.employer_id
             WHERE cv.candidate_id = ?
             ORDER BY u.applied_at DESC
             LIMIT 5'
        );
        $stmt->execute([$candidate_id]);
        $recent = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    if ($fatal === '') {
        $fatal = DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Không tải được hồ sơ, vui lòng thử lại sau.';
    }
}

/* ================= DỮ LIỆU HIỂN THỊ ================= */
$username     = $u['username'] ?? '';
$email        = $u['email'] ?? '';
$display_name = ($p['full_name'] ?? '') !== '' ? $p['full_name'] : ($username !== '' ? $username : 'Người dùng');
$initial      = mb_strtoupper(mb_substr($display_name, 0, 1, 'UTF-8'), 'UTF-8');
$role_text    = $role_labels[$u['role'] ?? 'candidate'] ?? 'Ứng viên';
$joined       = fmt_date($u['created_at'] ?? '');

$avatar_url   = existing_file($p['avatar_path'] ?? '');
$cv_file_url  = $cv ? existing_file($cv['file_path'] ?? '') : '';

$total_apps   = array_sum($stat);
$waiting_apps = $stat['pending'] + $stat['viewed'];

// Giá trị hiển thị trong form chỉnh sửa (nếu lưu lỗi thì giữ lại dữ liệu vừa nhập)
$form = $posted ?: [
    'full_name'  => $p['full_name'] ?? '',
    'phone'      => $p['phone'] ?? '',
    'gender'     => $p['gender'] ?? '',
    'birth_date' => $p['birth_date'] ?? '',
    'address'    => $p['address'] ?? '',
];

// Mức độ hoàn thiện hồ sơ
$checks = [
    'Họ và tên'     => !empty($p['full_name']),
    'Số điện thoại' => !empty($p['phone']),
    'Giới tính'     => !empty($p['gender']),
    'Ngày sinh'     => !empty($p['birth_date']),
    'Địa chỉ'       => !empty($p['address']),
    'Ảnh đại diện'  => $avatar_url !== '',
    'CV'            => $cv !== null,
    'Kỹ năng'       => count($skills) > 0,
];
$done_count = count(array_filter($checks));
$percent    = (int)round($done_count / count($checks) * 100);
$missing    = array_keys(array_filter($checks, function ($v) { return !$v; }));

$page_active = 'hosocanhan';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân - <?= h($display_name) ?> | Việc Làm Tốt</title>
    <link rel="stylesheet" href="../Trang_chu/Trang_chu.css">
    <link rel="stylesheet" href="hosocanhan.css">
    <link rel="stylesheet" href="hosocanhan_them.css">
    <style>
        /* Nút thông báo + tin nhắn trên thanh header */
        .user-menu .icon-btn {
            display: inline-flex !important; align-items: center; justify-content: center;
            width: 44px !important; height: 44px !important; padding: 0 !important;
            border-radius: 50% !important; background: #f1f5f9 !important; color: #1B435B !important;
            border: 1px solid #e2e8f0 !important; box-shadow: none !important;
            text-decoration: none; transition: .25s;
        }
        .user-menu .icon-btn:hover {
            background: #1B435B !important; color: #fff !important; border-color: #1B435B !important;
            transform: translateY(-2px); box-shadow: 0 8px 18px rgba(27, 67, 91, .28) !important;
        }
        .user-menu .icon-btn svg { display: block; }
    </style>
</head>
<body>

<!-- ================= HEADER ================= -->
<header class="header">
    <div class="left">
        <a href="../Trang_chu/Trang_chu.php" class="brand">
            <img src="../Trang_chu/images/logo.png" alt="Việc Làm Tốt">
        </a>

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
        <div class="user-menu">
            <a href="#" class="icon-btn" title="Thông báo" aria-label="Thông báo"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></a>
            <a href="#" class="icon-btn" title="Tin nhắn" aria-label="Tin nhắn"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.7-.8L3 21l1.9-5.1A8.4 8.4 0 1 1 21 11.5z"/></svg></a>

            <div class="profile-box">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <?php if ($avatar_url !== ''): ?>
                        <img src="<?= h($avatar_url) ?>" class="avatar" style="width: 36px; height: 36px; border-radius: 50%;" alt="">
                    <?php else: ?>
                        <img src="../Trang_chu/images/avartar.png" class="avatar" style="width: 36px; height: 36px; border-radius: 50%;" alt="">
                    <?php endif; ?>
                    <span style="color: #1B435B; font-weight: 600; font-size: 14px;"><?= h($display_name) ?></span>
                </div>
                <span class="arrow">▼</span>
                <div class="dropdown-menu">
                    <a href="hosocanhan.php">Hồ sơ cá nhân</a>
                    <a href="cv.php">CV của tôi</a>
                    <a href="vieclamdaungtuyen.php">Việc đã ứng tuyển</a>
                    <a href="../sign_in/log_out.php" class="logout-btn">Đăng xuất</a>
                </div>
            </div>
        </div>
        <a href="../Trang_nha_tuyen_dung/index.php" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
    </div>
</header>

<!-- ================= DẢI ĐẦU TRANG ================= -->
<section class="hs-hero">
    <div class="hs-hero-inner">
        <div class="hs-crumb">
            <a href="../Trang_chu/Trang_chu.php">Trang chủ</a> <span>›</span>
            <b>Hồ sơ cá nhân</b>
        </div>
    </div>
    <svg class="hs-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,50 C240,100 480,10 720,40 C960,70 1200,100 1440,45 L1440,90 L0,90 Z" fill="#f3f6f8"/></svg>
</section>

<div class="hs-wrap">

<?php if ($fatal !== ''): ?>

    <div class="hs-box hs-error">
        <h2><i>⚠️</i> Không tải được hồ sơ</h2>
        <p><?= h($fatal) ?></p>
        <a href="../Trang_chu/Trang_chu.php" class="hs-btn hs-btn-line">← Về trang chủ</a>
    </div>

<?php else: ?>

    <?php if ($flash): ?>
        <div class="hs-flash <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>" id="hsFlash">
            <?= $flash['type'] === 'ok' ? '✅' : '⚠️' ?> <?= h($flash['text']) ?>
        </div>
    <?php endif; ?>

    <!-- Thẻ thông tin chính -->
    <div class="hs-top">
        <div class="hs-avatar">
            <div class="hs-avatar-in">
                <?php if ($avatar_url !== ''): ?>
                    <img src="<?= h($avatar_url) ?>" alt="Ảnh đại diện">
                <?php else: ?>
                    <span><?= h($initial) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="hs-id">
            <h1><?= h($display_name) ?></h1>
            <div class="hs-sub">@<?= h($username) ?> · <?= h($email) ?></div>
            <div class="hs-tags">
                <span class="tag-role">👤 <?= h($role_text) ?></span>
                <span class="tag-ok">● Tài khoản <?= ($u['account_status'] ?? '') === 'pending' ? 'chờ duyệt' : 'hoạt động' ?></span>
                <?php if ($joined !== ''): ?><span>📅 Tham gia <?= h($joined) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="hs-actions">
            <button type="button" class="hs-btn hs-btn-main" onclick="openEdit()">✏️ Chỉnh sửa hồ sơ</button>
            <?php if ($cv_file_url !== ''): ?>
                <a href="<?= h($cv_file_url) ?>" class="hs-btn hs-btn-line" target="_blank" rel="noopener">📄 Tải CV</a>
            <?php else: ?>
                <a href="cv.php" class="hs-btn hs-btn-line">📄 Tạo / tải CV</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Thống kê nhanh -->
    <div class="hs-stats">
        <div class="hs-stat">
            <div class="hs-stat-ico c1">📨</div>
            <div><span>Đơn ứng tuyển</span><b><?= $total_apps ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c2">⏳</div>
            <div><span>Chờ phản hồi</span><b><?= $waiting_apps ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c3">🎤</div>
            <div><span>Mời phỏng vấn</span><b><?= $stat['interview'] ?></b></div>
        </div>
        <div class="hs-stat">
            <div class="hs-stat-ico c4">🏆</div>
            <div><span>Được chấp nhận</span><b><?= $stat['accepted'] ?></b></div>
        </div>
    </div>

    <?php if (!$p): ?>
        <div class="hs-notice">
            <b>Bạn chưa có hồ sơ ứng viên.</b> Hãy điền thông tin cá nhân để nhà tuyển dụng hiểu rõ hơn về bạn.
            <button type="button" class="hs-btn hs-btn-main" onclick="openEdit()">Tạo hồ sơ ngay</button>
        </div>
    <?php endif; ?>

    <div class="hs-grid">

        <!-- ===== Cột nội dung ===== -->
        <div class="hs-main">

            <!-- Thông tin cá nhân -->
            <section class="hs-box">
                <h2><i>🪪</i> Thông tin cá nhân</h2>
                <div class="hs-info">
                    <div><span>Họ và tên</span><b><?= h($p['full_name'] ?? '') !== '' ? h($p['full_name']) : '<em>Chưa cập nhật</em>' ?></b></div>
                    <div><span>Tên đăng nhập</span><b><?= h($username) ?></b></div>
                    <div><span>Email</span><b><?= h($email) !== '' ? h($email) : '<em>Chưa cập nhật</em>' ?></b></div>
                    <div><span>Số điện thoại</span><b><?= !empty($p['phone']) ? h($p['phone']) : '<em>Chưa cập nhật</em>' ?></b></div>
                    <div><span>Giới tính</span><b><?= !empty($p['gender']) ? h($p['gender']) : '<em>Chưa cập nhật</em>' ?></b></div>
                    <div><span>Ngày sinh</span><b><?= fmt_date($p['birth_date'] ?? '') !== '' ? h(fmt_date($p['birth_date'])) : '<em>Chưa cập nhật</em>' ?></b></div>
                    <div class="full"><span>Địa chỉ</span><b><?= !empty($p['address']) ? h($p['address']) : '<em>Chưa cập nhật</em>' ?></b></div>
                </div>
            </section>

            <!-- Giới thiệu bản thân -->
            <section class="hs-box" id="gioi-thieu">
                <h2><i>💬</i> Giới thiệu bản thân
                    <button type="button" class="hs-edit" onclick="openSummary()">✏️ <?= ($cv && !empty($cv['summary'])) ? 'Chỉnh sửa' : 'Thêm giới thiệu' ?></button>
                </h2>
                <?php if ($cv && !empty($cv['summary'])): ?>
                    <p class="hs-text"><?= nl2br(h($cv['summary'])) ?></p>
                <?php else: ?>
                    <p class="hs-empty">Chưa có phần giới thiệu. Hãy viết vài dòng về bản thân, mục tiêu nghề nghiệp và điểm mạnh của bạn.</p>
                <?php endif; ?>
            </section>

            <!-- Kỹ năng & Ngôn ngữ -->
            <section class="hs-box" id="ky-nang">
                <h2><i>💡</i> Kỹ năng &amp; Ngôn ngữ</h2>

                <?php foreach ([['skill', 'Kỹ năng', $skills, 'VD: PHP, Excel, Photoshop...', ['Cơ bản', 'Trung bình', 'Khá', 'Tốt', 'Thành thạo']],
                                ['language', 'Ngôn ngữ', $languages, 'VD: Tiếng Anh, Tiếng Nhật...', ['Cơ bản', 'Giao tiếp', 'Thành thạo', 'Bản ngữ']]] as $grp):
                    list($gtype, $glabel, $glist, $gph, $glevels) = $grp; ?>
                    <div class="hs-label"><?= h($glabel) ?></div>
                    <?php if ($glist): ?>
                        <div class="hs-chips">
                            <?php foreach ($glist as $s): ?>
                                <span class="hs-chip<?= $gtype === 'language' ? ' lang' : '' ?>">
                                    <?= h($s['item_name']) ?><?php if (!empty($s['proficiency'])): ?><small><?= h($s['proficiency']) ?></small><?php endif; ?>
                                    <form method="POST" action="hosocanhan.php#ky-nang" class="hs-chip-del" onsubmit="return confirm('Xóa &quot;<?= h($s['item_name']) ?>&quot;?');">
                                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="del_detail">
                                        <input type="hidden" name="from" value="ky-nang">
                                        <input type="hidden" name="detail_id" value="<?= (int)$s['detail_id'] ?>">
                                        <button type="submit" aria-label="Xóa">×</button>
                                    </form>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="hs-empty">Chưa có dữ liệu <?= h(mb_strtolower($glabel, 'UTF-8')) ?>.</p>
                    <?php endif; ?>

                    <form method="POST" action="hosocanhan.php#ky-nang" class="hs-add">
                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="add_item">
                        <input type="hidden" name="item_type" value="<?= h($gtype) ?>">
                        <input type="text" name="item_name" list="dl_<?= h($gtype) ?>" maxlength="100" placeholder="<?= h($gph) ?>" required>
                        <select name="proficiency" aria-label="Mức độ">
                            <option value="">Mức độ</option>
                            <?php foreach ($glevels as $lv): ?><option value="<?= h($lv) ?>"><?= h($lv) ?></option><?php endforeach; ?>
                        </select>
                        <button type="submit" class="hs-btn hs-btn-line">+ Thêm</button>
                    </form>
                    <datalist id="dl_<?= h($gtype) ?>">
                        <?php foreach ($catalog[$gtype] as $nm): ?><option value="<?= h($nm) ?>"><?php endforeach; ?>
                    </datalist>
                <?php endforeach; ?>
            </section>

            <?php foreach ([['experience', 'kinh-nghiem', '💼', 'Kinh nghiệm làm việc', $experience, 'Thêm kinh nghiệm', 'Chưa có dữ liệu kinh nghiệm. Thêm công việc bạn đã làm để nhà tuyển dụng hiểu rõ hơn về bạn.'],
                            ['education', 'hoc-van', '🎓', 'Học vấn', $education, 'Thêm học vấn', 'Chưa có dữ liệu học vấn. Thêm trường lớp, chuyên ngành bạn đã theo học.']] as $blk):
                list($btype, $bid, $bico, $btitle, $blist, $badd, $bempty) = $blk; ?>
            <section class="hs-box" id="<?= h($bid) ?>">
                <h2><i><?= $bico ?></i> <?= h($btitle) ?>
                    <button type="button" class="hs-edit" onclick="openDetail('<?= h($btype) ?>')">+ <?= h($badd) ?></button>
                </h2>
                <?php if ($blist): ?>
                    <div class="hs-tl">
                        <?php foreach ($blist as $x): ?>
                            <div class="hs-tl-item<?= $btype === 'education' ? ' edu' : '' ?>">
                                <div class="hs-tl-time">
                                    <?= h(fmt_date($x['start_date'], 'm/Y')) ?>
                                    – <?= !empty($x['is_current']) ? 'Hiện tại' : h(fmt_date($x['end_date'], 'm/Y')) ?>
                                </div>
                                <?php if ($btype === 'experience'): ?>
                                    <h3><?= h($x['position_or_major'] ?? '') !== '' ? h($x['position_or_major']) : h($x['organization_name'] ?? '') ?></h3>
                                    <div class="hs-tl-org"><?= h($x['position_or_major'] ?? '') !== '' ? h($x['organization_name'] ?? '') : '' ?></div>
                                <?php else: ?>
                                    <h3><?= h($x['organization_name'] ?? '') ?></h3>
                                    <div class="hs-tl-org">
                                        <?= h($x['position_or_major'] ?? '') ?><?= !empty($x['degree']) ? ' · ' . h($x['degree']) : '' ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($x['description'])): ?>
                                    <p><?= nl2br(h($x['description'])) ?></p>
                                <?php endif; ?>

                                <div class="hs-tl-act">
                                    <button type="button" class="hs-mini"
                                        data-json="<?= h(json_encode([
                                            'id'    => (int)$x['detail_id'],
                                            'org'   => (string)($x['organization_name'] ?? ''),
                                            'pos'   => (string)($x['position_or_major'] ?? ''),
                                            'deg'   => (string)($x['degree'] ?? ''),
                                            'start' => (string)($x['start_date'] ?? ''),
                                            'end'   => (string)($x['end_date'] ?? ''),
                                            'cur'   => !empty($x['is_current']) ? 1 : 0,
                                            'desc'  => (string)($x['description'] ?? ''),
                                        ], JSON_UNESCAPED_UNICODE)) ?>"
                                        onclick="openDetail('<?= h($btype) ?>', JSON.parse(this.dataset.json))">✏️ Sửa</button>
                                    <form method="POST" action="hosocanhan.php#<?= h($bid) ?>" onsubmit="return confirm('Xóa mục này?');">
                                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="del_detail">
                                        <input type="hidden" name="from" value="<?= h($bid) ?>">
                                        <input type="hidden" name="detail_id" value="<?= (int)$x['detail_id'] ?>">
                                        <button type="submit" class="hs-mini del">🗑 Xóa</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="hs-empty"><?= h($bempty) ?></p>
                <?php endif; ?>
            </section>
            <?php endforeach; ?>

            <!-- Ứng tuyển gần đây -->
            <section class="hs-box">
                <h2><i>📋</i> Ứng tuyển gần đây
                    <a href="vieclamdaungtuyen.php" class="hs-more">Xem tất cả →</a>
                </h2>
                <?php if ($recent): ?>
                    <div class="hs-apps">
                        <?php foreach ($recent as $a): ?>
                            <a class="hs-app" href="../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=<?= (int)$a['job_id'] ?>">
                                <div class="hs-app-logo"><?= h(mb_strtoupper(mb_substr((string)$a['company_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
                                <div class="hs-app-info">
                                    <b><?= h($a['title']) ?></b>
                                    <span><?= h($a['company_name']) ?> · Ứng tuyển <?= h(fmt_date($a['applied_at'])) ?></span>
                                </div>
                                <span class="hs-st st-<?= h($a['application_status']) ?>"><?= h($status_labels[$a['application_status']] ?? $a['application_status']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="hs-empty">Bạn chưa ứng tuyển vị trí nào. <a href="../Trang_chu/Trang_chu.php#jobs" class="hs-link">Tìm việc ngay →</a></p>
                <?php endif; ?>
            </section>
        </div>

        <!-- ===== Cột bên phải ===== -->
        <aside class="hs-side">

            <!-- Mức độ hoàn thiện -->
            <div class="hs-box hs-complete">
                <h2><i>🎯</i> Hoàn thiện hồ sơ</h2>
                <div class="hs-ring" style="--p: <?= $percent ?>">
                    <span><?= $percent ?>%</span>
                </div>
                <?php if ($missing): ?>
                    <p class="hs-hint">Bổ sung để hồ sơ nổi bật hơn:</p>
                    <div class="hs-chips small">
                        <?php foreach ($missing as $m): ?>
                            <span class="hs-chip todo">+ <?= h($m) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="hs-hint ok">Tuyệt vời! Hồ sơ của bạn đã hoàn thiện 🎉</p>
                <?php endif; ?>
            </div>

            <!-- CV hiện tại -->
            <div class="hs-box hs-cvbox">
                <h2><i>📄</i> CV của bạn</h2>
                <?php if ($cv): ?>
                    <div class="hs-cv-name"><?= h($cv['cv_title']) ?></div>
                    <div class="hs-cv-meta">
                        Cập nhật <?= h(fmt_date($cv['updated_at'] ?? $cv['created_at'] ?? '')) ?>
                        <?php if ($cv_count > 1): ?> · <?= $cv_count ?> CV<?php endif; ?>
                    </div>
                    <div class="hs-cv-btns">
                        <?php if ($cv_file_url !== ''): ?>
                            <a href="<?= h($cv_file_url) ?>" class="hs-btn hs-btn-main" target="_blank" rel="noopener">Xem / tải CV</a>
                        <?php endif; ?>
                        <a href="cv.php" class="hs-btn hs-btn-line">Quản lý CV</a>
                    </div>
                <?php else: ?>
                    <p class="hs-empty">Bạn chưa có CV nào.</p>
                    <a href="cv.php" class="hs-btn hs-btn-main">+ Tạo CV</a>
                <?php endif; ?>
            </div>

            <!-- Điều hướng nhanh -->
            <div class="hs-box hs-nav">
                <h2><i>🧭</i> Tài khoản của tôi</h2>
                <a href="hosocanhan.php" class="active"><span>👤</span> Hồ sơ cá nhân</a>
                <a href="cv.php"><span>📄</span> CV của tôi</a>
                <a href="vieclamdaungtuyen.php"><span>📋</span> Việc đã ứng tuyển</a>
                <a href="caidat.php"><span>⚙️</span> Cài đặt</a>
                <a href="../sign_in/log_out.php" class="out"><span>🚪</span> Đăng xuất</a>
            </div>
        </aside>
    </div>

<?php endif; ?>

</div>

<!-- ================= FORM CHỈNH SỬA HỒ SƠ (cửa sổ nổi) ================= -->
<?php if ($fatal === ''): ?>
<div class="hs-modal<?= $open_modal ? ' open' : '' ?>" id="editModal">
    <div class="hs-modal-box">
        <button type="button" class="hs-close" onclick="closeEdit()" aria-label="Đóng">&times;</button>

        <div class="hs-modal-head">
            <div class="hs-modal-ico">✏️</div>
            <div>
                <h2>Chỉnh sửa hồ sơ</h2>
                <div class="hs-modal-sub">Cập nhật thông tin cá nhân của bạn</div>
            </div>
        </div>

        <?php if (!empty($errors['form'])): ?>
            <div class="hs-flash err"><?= h($errors['form']) ?></div>
        <?php endif; ?>

        <form method="POST" action="hosocanhan.php" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

            <div class="hs-field">
                <label>Ảnh đại diện</label>
                <div class="hs-avatar-pick">
                    <div class="hs-avatar-prev" id="avatarPrev">
                        <?php if ($avatar_url !== ''): ?>
                            <img src="<?= h($avatar_url) ?>" alt="">
                        <?php else: ?>
                            <span><?= h($initial) ?></span>
                        <?php endif; ?>
                    </div>
                    <label for="avatarInput" class="hs-btn hs-btn-line">Chọn ảnh</label>
                    <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp">
                    <small>JPG, PNG, WEBP · tối đa 2MB</small>
                </div>
                <?php if (!empty($errors['avatar'])): ?><div class="hs-err"><?= h($errors['avatar']) ?></div><?php endif; ?>
            </div>

            <div class="hs-field <?= isset($errors['full_name']) ? 'bad' : '' ?>">
                <label for="f_name">Họ và tên <span class="req">*</span></label>
                <input type="text" id="f_name" name="full_name" value="<?= h($form['full_name']) ?>" maxlength="100" placeholder="Nhập họ và tên">
                <?php if (isset($errors['full_name'])): ?><div class="hs-err"><?= h($errors['full_name']) ?></div><?php endif; ?>
            </div>

            <div class="hs-row">
                <div class="hs-field <?= isset($errors['phone']) ? 'bad' : '' ?>">
                    <label for="f_phone">Số điện thoại</label>
                    <input type="text" id="f_phone" name="phone" value="<?= h($form['phone']) ?>" maxlength="20" placeholder="0901234567">
                    <?php if (isset($errors['phone'])): ?><div class="hs-err"><?= h($errors['phone']) ?></div><?php endif; ?>
                </div>
                <div class="hs-field <?= isset($errors['gender']) ? 'bad' : '' ?>">
                    <label for="f_gender">Giới tính</label>
                    <select id="f_gender" name="gender">
                        <option value="">-- Chọn --</option>
                        <?php foreach (['Nam', 'Nữ', 'Khác'] as $g): ?>
                            <option value="<?= h($g) ?>" <?= $form['gender'] === $g ? 'selected' : '' ?>><?= h($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['gender'])): ?><div class="hs-err"><?= h($errors['gender']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="hs-field <?= isset($errors['birth_date']) ? 'bad' : '' ?>">
                <label for="f_birth">Ngày sinh</label>
                <input type="date" id="f_birth" name="birth_date" value="<?= h($form['birth_date']) ?>" max="<?= date('Y-m-d') ?>">
                <?php if (isset($errors['birth_date'])): ?><div class="hs-err"><?= h($errors['birth_date']) ?></div><?php endif; ?>
            </div>

            <div class="hs-field <?= isset($errors['address']) ? 'bad' : '' ?>">
                <label for="f_addr">Địa chỉ</label>
                <input type="text" id="f_addr" name="address" value="<?= h($form['address']) ?>" maxlength="255" placeholder="Số nhà, đường, phường/xã, tỉnh/thành">
                <?php if (isset($errors['address'])): ?><div class="hs-err"><?= h($errors['address']) ?></div><?php endif; ?>
            </div>

            <div class="hs-field">
                <label>Email</label>
                <input type="text" value="<?= h($email) ?>" disabled>
                <small>Email gắn với tài khoản nên không đổi tại đây.</small>
            </div>

            <div class="hs-modal-foot">
                <button type="button" class="hs-btn hs-btn-line" onclick="closeEdit()">Hủy</button>
                <button type="submit" class="hs-btn hs-btn-main">💾 Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ================= FORM GIỚI THIỆU BẢN THÂN ================= -->
<?php if ($fatal === ''): ?>
<div class="hs-modal" id="summaryModal">
    <div class="hs-modal-box">
        <button type="button" class="hs-close" onclick="closeModal('summaryModal')" aria-label="Đóng">&times;</button>
        <div class="hs-modal-head">
            <div class="hs-modal-ico">💬</div>
            <div>
                <h2>Giới thiệu bản thân</h2>
                <div class="hs-modal-sub">Vài dòng về mục tiêu và điểm mạnh của bạn</div>
            </div>
        </div>
        <form method="POST" action="hosocanhan.php#gioi-thieu">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="save_summary">
            <div class="hs-field">
                <textarea name="summary" id="sumText" rows="8" maxlength="2000" placeholder="VD: Sinh viên năm cuối CNTT, có kinh nghiệm làm web PHP/MySQL, mong muốn trở thành lập trình viên backend..."><?= h($cv['summary'] ?? '') ?></textarea>
                <small><span id="sumCount">0</span>/2000 ký tự</small>
            </div>
            <div class="hs-modal-foot">
                <button type="button" class="hs-btn hs-btn-line" onclick="closeModal('summaryModal')">Hủy</button>
                <button type="submit" class="hs-btn hs-btn-main">💾 Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= FORM KINH NGHIỆM / HỌC VẤN ================= -->
<div class="hs-modal" id="detailModal">
    <div class="hs-modal-box">
        <button type="button" class="hs-close" onclick="closeModal('detailModal')" aria-label="Đóng">&times;</button>
        <div class="hs-modal-head">
            <div class="hs-modal-ico" id="dIco">💼</div>
            <div>
                <h2 id="dTitle">Kinh nghiệm làm việc</h2>
                <div class="hs-modal-sub">Điền thông tin rồi bấm Lưu</div>
            </div>
        </div>
        <form method="POST" action="hosocanhan.php#kinh-nghiem" id="detailForm">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="save_detail">
            <input type="hidden" name="detail_type" id="dType" value="experience">
            <input type="hidden" name="detail_id" id="dId" value="0">

            <div class="hs-field">
                <label for="dOrg" id="dOrgL">Công ty <span class="req">*</span></label>
                <input type="text" id="dOrg" name="organization_name" maxlength="150" required>
            </div>
            <div class="hs-row">
                <div class="hs-field">
                    <label for="dPos" id="dPosL">Vị trí</label>
                    <input type="text" id="dPos" name="position_or_major" maxlength="150">
                </div>
                <div class="hs-field" id="dDegWrap">
                    <label for="dDeg">Bằng cấp</label>
                    <input type="text" id="dDeg" name="degree" maxlength="100" placeholder="VD: Cử nhân, Kỹ sư">
                </div>
            </div>
            <div class="hs-row">
                <div class="hs-field">
                    <label for="dStart">Bắt đầu</label>
                    <input type="date" id="dStart" name="start_date" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="hs-field">
                    <label for="dEnd">Kết thúc</label>
                    <input type="date" id="dEnd" name="end_date">
                </div>
            </div>
            <label class="hs-check"><input type="checkbox" name="is_current" id="dCur" value="1"> <span id="dCurL">Tôi đang làm việc tại đây</span></label>
            <div class="hs-field">
                <label for="dDesc">Mô tả</label>
                <textarea name="description" id="dDesc" rows="4" maxlength="2000" placeholder="Công việc chính, thành tích nổi bật..."></textarea>
            </div>
            <div class="hs-modal-foot">
                <button type="button" class="hs-btn hs-btn-line" onclick="closeModal('detailModal')">Hủy</button>
                <button type="submit" class="hs-btn hs-btn-main">💾 Lưu</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ================= FOOTER ================= -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-about">
            <img src="../Trang_chu/images/logo.png" alt="Việc Làm Tốt">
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
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/phone.png" alt=""></span> 0353550454</li>
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/mail.png" alt=""></span> muongnguyen56@gmail.com</li>
                <li><span class="icon-placeholder-small"><img src="../Trang_chu/images/map.png" alt=""></span> 170 An Dương Vương, TP. Quy Nhơn, Bình Định</li>
            </ul>
        </div>

        <div class="footer-media">
            <img src="../Trang_chu/images/mxh.png" alt="Mạng xã hội">
        </div>
    </div>

    <div class="copyright">
        © 2026 ViecLamTot. Build your career with us 🚀
    </div>
</footer>

<script>
/* ---------- Form chỉnh sửa ---------- */
var editModal = document.getElementById("editModal");

function openEdit() {
    if (!editModal) return;
    editModal.classList.add("open");
    document.body.classList.add("no-scroll");
}
function closeEdit() {
    if (!editModal) return;
    editModal.classList.remove("open");
    document.body.classList.remove("no-scroll");
}
if (editModal) {
    if (editModal.classList.contains("open")) document.body.classList.add("no-scroll");
    editModal.addEventListener("click", function (e) { if (e.target === this) closeEdit(); });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") closeEdit(); });
}

/* ---------- Form giới thiệu / kinh nghiệm / học vấn ---------- */
function openModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.add("open");
    document.body.classList.add("no-scroll");
}
function closeModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.remove("open");
    document.body.classList.remove("no-scroll");
}
["summaryModal", "detailModal"].forEach(function (id) {
    var m = document.getElementById(id);
    if (m) m.addEventListener("click", function (e) { if (e.target === this) closeModal(id); });
});
document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") { closeModal("summaryModal"); closeModal("detailModal"); }
});

function openSummary() {
    openModal("summaryModal");
    var t = document.getElementById("sumText");
    t.focus();
    updateCount();
}
function updateCount() {
    var t = document.getElementById("sumText");
    if (t) document.getElementById("sumCount").textContent = t.value.length;
}
var sumText = document.getElementById("sumText");
if (sumText) sumText.addEventListener("input", updateCount);

function syncCurrent() {
    var cur = document.getElementById("dCur").checked;
    var end = document.getElementById("dEnd");
    end.disabled = cur;
    if (cur) end.value = "";
}
var dCur = document.getElementById("dCur");
if (dCur) dCur.addEventListener("change", syncCurrent);

// type: "experience" | "education"; data (tuỳ chọn) = dữ liệu mục cần sửa
function openDetail(type, data) {
    var isExp = type === "experience";
    var edit  = !!data;
    document.getElementById("dType").value = type;
    document.getElementById("dId").value   = edit ? data.id : 0;
    document.getElementById("detailForm").action = "hosocanhan.php#" + (isExp ? "kinh-nghiem" : "hoc-van");

    document.getElementById("dIco").textContent   = isExp ? "💼" : "🎓";
    document.getElementById("dTitle").textContent = (edit ? "Sửa " : "Thêm ") + (isExp ? "kinh nghiệm làm việc" : "học vấn");
    document.getElementById("dOrgL").innerHTML    = (isExp ? "Công ty" : "Trường / cơ sở đào tạo") + ' <span class="req">*</span>';
    document.getElementById("dPosL").textContent  = isExp ? "Vị trí" : "Chuyên ngành";
    document.getElementById("dCurL").textContent  = isExp ? "Tôi đang làm việc tại đây" : "Tôi đang theo học tại đây";
    document.getElementById("dDegWrap").style.display = isExp ? "none" : "";

    document.getElementById("dOrg").value   = edit ? data.org   : "";
    document.getElementById("dPos").value   = edit ? data.pos   : "";
    document.getElementById("dDeg").value   = edit ? data.deg   : "";
    document.getElementById("dStart").value = edit ? data.start : "";
    document.getElementById("dEnd").value   = edit ? data.end   : "";
    document.getElementById("dCur").checked = edit ? !!data.cur : false;
    document.getElementById("dDesc").value  = edit ? data.desc  : "";
    syncCurrent();

    openModal("detailModal");
    document.getElementById("dOrg").focus();
}

// Xem trước ảnh đại diện vừa chọn
var avatarInput = document.getElementById("avatarInput");
if (avatarInput) {
    avatarInput.addEventListener("change", function () {
        var f = this.files[0];
        if (!f) return;
        var url = URL.createObjectURL(f);
        document.getElementById("avatarPrev").innerHTML = '<img src="' + url + '" alt="">';
    });
}

// Tự ẩn thông báo thành công
var flash = document.getElementById("hsFlash");
if (flash) setTimeout(function () { flash.classList.add("hide"); }, 4000);

/* ---------- Menu đầu trang ---------- */
document.querySelectorAll(".nav-item").forEach(function (item) {
    item.addEventListener("click", function (e) {
        document.querySelectorAll(".nav-item").forEach(function (i) { i.classList.remove("active"); });
        this.classList.toggle("active");
        e.stopPropagation();
    });
});
document.addEventListener("click", function () {
    document.querySelectorAll(".nav-item").forEach(function (i) { i.classList.remove("active"); });
});

var profileBox = document.querySelector(".profile-box");
if (profileBox) {
    profileBox.addEventListener("click", function (e) {
        e.stopPropagation();
        this.querySelector(".dropdown-menu").classList.toggle("show");
    });
    document.addEventListener("click", function () {
        profileBox.querySelector(".dropdown-menu").classList.remove("show");
    });
}
</script>

</body>
</html>