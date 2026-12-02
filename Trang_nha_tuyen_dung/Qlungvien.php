<?php
session_start();

// Lấy tên công ty từ database thay vì username
$ten_hien_thi = $_SESSION['company_name'] ?? $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'Nhà tuyển dụng';

include 'db.php';
$employer_id = $conn->real_escape_string($_SESSION['employer_id'] ?? '');

// Xử lý POST cập nhật trạng thái
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $apply_id   = $conn->real_escape_string(trim($_POST['apply_id']));
    $new_status = $conn->real_escape_string(trim($_POST['new_status']));
    if ($apply_id !== '' && $new_status !== '') {
        $conn->query("UPDATE ung_tuyen SET status = '$new_status' WHERE apply_id = '$apply_id'");
    }
    $qs = http_build_query(array_filter([
        'job_id' => $_GET['job_id'] ?? '',
        'status' => $_GET['status'] ?? '',
        'search' => $_GET['search'] ?? '',
    ]));
    header('Location: QLungvien.php' . ($qs ? '?' . $qs : ''));
    exit;
}

// Thống kê
$thong_ke = ['posted' => 0, 'applied' => 0, 'expired' => 0];

$res = $conn->query("SELECT COUNT(*) AS cnt FROM cong_viec WHERE employer_id = '$employer_id'");
if ($res) $thong_ke['posted'] = $res->fetch_assoc()['cnt'];

$res = $conn->query("SELECT COUNT(*) AS cnt FROM ung_tuyen ut JOIN cong_viec cv ON ut.job_id = cv.job_id WHERE cv.employer_id = '$employer_id'");
if ($res) $thong_ke['applied'] = $res->fetch_assoc()['cnt'];

$res = $conn->query("SELECT COUNT(*) AS cnt FROM cong_viec WHERE employer_id = '$employer_id' AND deadline < CURDATE()");
if ($res) $thong_ke['expired'] = $res->fetch_assoc()['cnt'];

// Bộ lọc
$filter_job    = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$search_name   = isset($_GET['search']) ? trim($_GET['search']) : '';

// Danh sách tin tuyển dụng cho dropdown
$jobs = [];
$res = $conn->query("SELECT job_id, title FROM cong_viec WHERE employer_id = '$employer_id' ORDER BY job_id DESC");
if ($res) while ($row = $res->fetch_assoc()) $jobs[] = $row;

// Query ứng viên
$where_parts = [];

if ($employer_id !== '') {
    $where_parts[] = "cj.employer_id = '$employer_id'";
} else {
    $where_parts[] = "1 = 0";
}

if ($filter_job !== 0 && $filter_job !== '0' && $filter_job !== '') {
    $esc_job = $conn->real_escape_string((string)$filter_job);
    $where_parts[] = "cj.job_id = '$esc_job'";
}

if ($filter_status !== '') {
    $esc_status = $conn->real_escape_string($filter_status);
    $where_parts[] = "ut.status = '$esc_status'";
}

if ($search_name !== '') {
    $esc_search = $conn->real_escape_string($search_name);
    $where_parts[] = "nd.fullname LIKE '%$esc_search%'";
}

$sql = "
    SELECT
        ut.apply_id,
        ut.apply_date,
        ut.status,
        ut.user_id,
        COALESCE(nd.fullname, nd.user_name) AS fullname,
        nd.email,
        nd.phone,
        cv_tbl.cv_id,
        cv_tbl.skill,
        cv_tbl.experience,
        cv_tbl.education,
        cv_tbl.age,
        cv_tbl.sex,
        cj.title  AS job_title,
        cj.job_id
    FROM ung_tuyen ut
    JOIN cong_viec cj   ON ut.job_id  = cj.job_id
    LEFT JOIN nguoi_dung nd     ON ut.user_id = nd.user_id
    LEFT JOIN cv         cv_tbl ON ut.cv_id   = cv_tbl.cv_id
    WHERE " . implode(' AND ', $where_parts) . "
    ORDER BY ut.apply_date DESC
";

$ung_viens = [];
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) $ung_viens[] = $row;
}

// Nhãn trạng thái
$status_labels = [
    'pending'  => ['label' => 'Chờ duyệt',  'class' => 'badge-pending'],
    'reviewed' => ['label' => 'Đã xem xét', 'class' => 'badge-reviewed'],
    'accepted' => ['label' => 'Chấp nhận',  'class' => 'badge-accepted'],
    'rejected' => ['label' => 'Từ chối',    'class' => 'badge-rejected'],
];

function avatarStyle(string $name): array {
    $palettes = [
        ['#dbeafe','#1d4ed8'], ['#dcfce7','#15803d'], ['#fce7f3','#9d174d'],
        ['#fef9c3','#92400e'], ['#ede9fe','#6d28d9'], ['#ffedd5','#9a3412'],
        ['#e0f2fe','#075985'], ['#fef2f2','#991b1b'], ['#f0fdf4','#166534'],
    ];
    $char = mb_strtoupper(mb_substr($name ?: '?', 0, 1, 'UTF-8'), 'UTF-8');
    $idx  = (mb_ord($char, 'UTF-8') ?: 0) % count($palettes);
    return ['bg' => $palettes[$idx][0], 'fg' => $palettes[$idx][1], 'char' => $char];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Ứng viên - Làm Việc Tốt</title>
    <link rel="stylesheet" href="style_qlungvien.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- ===== HEADER GIỐNG TRANG CHỦ ===== -->
<header class="header">
    <div class="left">
        <div class="logo">
            <img src="images/logo.png" style="height: 123px; width: 184px;" alt="Logo">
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

    <!-- CHỈ GIỮ 1 AUTH-BUTTONS DUY NHẤT -->
    <div class="auth-buttons">
        <?php if(isset($_SESSION['employer_id']) || isset($_SESSION['user_id'])){ ?>
            <div class="user-menu">
                <div class="profile-box" onclick="toggleDropdown()">
                    <span class="user-name"><?php echo htmlspecialchars($ten_hien_thi); ?></span>
                    <span class="arrow">▼</span>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="logout.php" class="logout-btn">🚪 Đăng xuất</a>
                    </div>
                </div>
            </div>
        <?php }else{ ?>
            <a href="../sign_in/register.php" class="register-box">Đăng ký</a>
            <a href="../sign_in/index.php" class="login-box">Đăng nhập</a>
        <?php } ?>
    </div>
</header>

<script>
function toggleDropdown() {
    const profileBox = document.querySelector('.profile-box');
    const dropdown = document.getElementById('userDropdown');
    profileBox.classList.toggle('active');
    dropdown.classList.toggle('show');
}

document.addEventListener('click', function(e) {
    const profileBox = document.querySelector('.profile-box');
    const dropdown = document.getElementById('userDropdown');
    if (profileBox && !profileBox.contains(e.target)) {
        profileBox.classList.remove('active');
        dropdown.classList.remove('show');
    }
});

document.querySelectorAll(".nav-item").forEach(item => {
    item.addEventListener("click", function(e) {
        document.querySelectorAll(".nav-item").forEach(i => i.classList.remove("active"));
        this.classList.toggle("active");
        e.stopPropagation();
    });
});

document.addEventListener("click", function() {
    document.querySelectorAll(".nav-item").forEach(i => i.classList.remove("active"));
});
</script>

<!-- ===== CONTAINER - SIDEBAR DÍNH CỨNG ===== -->
<div class="container">
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>Làm Việc <span>Tốt.</span></h2>
        </div>
        <ul class="menu">
            <li class="home"><a href="http://localhost/CNTTk47Enhom5/Trang_chu/Trang_chu.php" target="_blank"><span class="icon">🏠</span> Trang chủ</a></li>
            <li class="dangtin"><a href="index.php"><span class="icon">📝</span> Đăng tin tuyển dụng</a></li>
            <li class="ungvien active"><a href="QLungvien.php"><span class="icon">👥</span> Quản lý Ứng viên</a></li>
        </ul>
    </div>

    <main class="main">
        <!-- NỘI DUNG TRANG QUẢN LÝ ỨNG VIÊN -->
        <div class="page-header">
            <div class="header-info">
                <h5>Nhà tuyển dụng</h5>
                <h1>Quản lý Ứng viên</h1>
            </div>
        </div>

        <!-- Thống kê -->
        <section class="Bangtong">
            <div class="card"><h4>Việc làm đã đăng</h4><p><?php echo $thong_ke['posted']; ?></p></div>
            <div class="card"><h4>Tổng số đơn</h4><p><?php echo $thong_ke['applied']; ?></p></div>
            <div class="card"><h4>Tin hết hạn</h4><p><?php echo $thong_ke['expired']; ?></p></div>
            <div class="card"><h4>Kết quả hiện tại</h4><p><?php echo count($ung_viens); ?></p></div>
        </section>

        <!-- Bộ lọc -->
        <section class="filter-bar">
            <form method="GET" action="QLungvien.php" class="filter-form">
                <div class="filter-group">
                    <label>Tìm theo tên</label>
                    <input type="text" name="search" placeholder="Nhập tên ứng viên..."
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                <div class="filter-group">
                    <label>Tin tuyển dụng</label>
                    <select name="job_id">
                        <option value="0">-- Tất cả tin --</option>
                        <?php foreach ($jobs as $j): ?>
                        <option value="<?php echo $j['job_id']; ?>"
                            <?php if ($filter_job == $j['job_id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($j['title']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Trạng thái</label>
                    <select name="status">
                        <option value="">-- Tất cả --</option>
                        <option value="pending"  <?php if ($filter_status==='pending')  echo 'selected';?>>Chờ duyệt</option>
                        <option value="reviewed" <?php if ($filter_status==='reviewed') echo 'selected';?>>Đã xem xét</option>
                        <option value="accepted" <?php if ($filter_status==='accepted') echo 'selected';?>>Chấp nhận</option>
                        <option value="rejected" <?php if ($filter_status==='rejected') echo 'selected';?>>Từ chối</option>
                    </select>
                </div>
                <div class="filter-group filter-btn-group">
                    <button type="submit" class="btn-filter">🔍 Lọc</button>
                    <a href="QLungvien.php" class="btn-reset">✕ Xóa lọc</a>
                </div>
            </form>
        </section>

        <!-- Bảng -->
        <section class="table-section">
            <?php if (empty($ung_viens)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>Chưa có ứng viên nào</h3>
                <p>Khi ứng viên nộp CV cho tin tuyển dụng của bạn, họ sẽ xuất hiện ở đây.</p>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table class="uv-table">
                    <thead>
                        <tr>
                            <th>Ứng viên</th>
                            <th>Liên hệ</th>
                            <th>Vị trí ứng tuyển</th>
                            <th>Kỹ năng</th>
                            <th>Ngày nộp</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ung_viens as $uv):
                        $sl  = $status_labels[$uv['status']] ?? ['label' => $uv['status'], 'class' => 'badge-pending'];
                        $avt = avatarStyle($uv['fullname'] ?? '');

                        $cv_data = [
                            'fullname'   => $uv['fullname']  ?? '',
                            'email'      => $uv['email']     ?? '',
                            'phone'      => $uv['phone']     ?? '',
                            'age'        => $uv['age']       ?? '',
                            'sex'        => $uv['sex']       ?? '',
                            'skill'      => $uv['skill']     ?? '',
                            'experience' => $uv['experience'] ?? '',
                            'education'  => $uv['education'] ?? '',
                            'job_title'  => $uv['job_title'] ?? '',
                        ];
                        $cv_json = htmlspecialchars(json_encode($cv_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                    ?>
                        <tr>
                            <td>
                                <div class="uv-name-cell">
                                    <div class="uv-avatar"
                                         style="background:<?php echo $avt['bg'];?>;color:<?php echo $avt['fg'];?>;"
                                         title="<?php echo htmlspecialchars($uv['fullname'] ?? ''); ?>">
                                        <?php echo $avt['char']; ?>
                                    </div>
                                    <div>
                                        <span class="uv-name">
                                            <?php echo htmlspecialchars($uv['fullname'] ?: ('UID:' . $uv['user_id'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="uv-contact">
                                    <span>📧 <?php echo htmlspecialchars($uv['email'] ?? '—'); ?></span>
                                    <?php if (!empty($uv['phone'])): ?>
                                    <span>📞 <?php echo htmlspecialchars($uv['phone']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><span class="job-title-badge"><?php echo htmlspecialchars($uv['job_title']); ?></span></td>
                            <td class="skill-cell">
                                <?php
                                $skills = array_filter(array_map('trim', explode(',', $uv['skill'] ?? '')));
                                foreach (array_slice($skills, 0, 3) as $sk)
                                    echo '<span class="skill-tag">'.htmlspecialchars($sk).'</span>';
                                if (count($skills) > 3)
                                    echo '<span class="skill-tag">+' . (count($skills)-3) . '</span>';
                                if (empty($skills))
                                    echo '<span style="color:#94a3b8;font-size:13px">—</span>';
                                ?>
                            </td>
                            <td class="date-cell">
                                <?php echo $uv['apply_date'] ? date('d/m/Y', strtotime($uv['apply_date'])) : '—'; ?>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $sl['class']; ?>"><?php echo $sl['label']; ?></span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <?php if (!empty($uv['cv_id'])): ?>
                                    <button type="button"
                                            class="btn-action btn-view"
                                            onclick="openCV(<?php echo $cv_json; ?>)">
                                        👁 CV
                                    </button>
                                    <?php else: ?>
                                    <span style="font-size:12px;color:#94a3b8;">Chưa có CV</span>
                                    <?php endif; ?>

                                    <form method="POST" action="QLungvien.php?<?php echo http_build_query(array_filter(['job_id'=>$_GET['job_id']??'','status'=>$_GET['status']??'','search'=>$_GET['search']??''])); ?>" class="inline-form">
                                        <input type="hidden" name="apply_id"     value="<?php echo htmlspecialchars($uv['apply_id']); ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <select name="new_status" class="status-select" onchange="this.form.submit()">
                                            <option value="">-- Cập nhật --</option>
                                            <option value="pending"  <?php if($uv['status']==='pending')  echo 'selected';?>>Chờ duyệt</option>
                                            <option value="reviewed" <?php if($uv['status']==='reviewed') echo 'selected';?>>Đã xem xét</option>
                                            <option value="accepted" <?php if($uv['status']==='accepted') echo 'selected';?>>Chấp nhận</option>
                                            <option value="rejected" <?php if($uv['status']==='rejected') echo 'selected';?>>Từ chối</option>
                                        </select>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>

        <footer class="dashboard-footer">
            <p>© 2026 Làm Việc Tốt. Dự án Dashboard quản trị của Nhà Tuyển Dụng.</p>
        </footer>
    </main>
</div>

<!-- ========== FOOTER GIỐNG TRANG CHỦ ========== -->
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

<!-- ========== MODAL XEM CV ========== -->
<div class="cv-modal-overlay" id="cvModal" onclick="closeCV(event)">
    <div class="cv-modal" id="cvModalBox">
        <div class="cv-modal-header">
            <h2 id="cvModalTitle">Chi tiết CV</h2>
            <button class="cv-close-btn" onclick="closeCV(null, true)">✕</button>
        </div>
        <div class="cv-modal-body" id="cvModalBody">
            <!-- Nội dung được render bằng JS -->
        </div>
    </div>
</div>

<script>
function avatarColorFromName(name) {
    const palettes = [
        ['#dbeafe','#1d4ed8'],['#dcfce7','#15803d'],['#fce7f3','#9d174d'],
        ['#fef9c3','#92400e'],['#ede9fe','#6d28d9'],['#ffedd5','#9a3412'],
        ['#e0f2fe','#075985'],['#fef2f2','#991b1b'],['#f0fdf4','#166534'],
    ];
    const ch = (name || '?')[0].toUpperCase();
    const idx = (ch.charCodeAt(0) || 0) % palettes.length;
    return palettes[idx];
}

function openCV(data) {
    const [bg, fg] = avatarColorFromName(data.fullname);
    const initials = (data.fullname || '?')[0].toUpperCase();

    const skills = (data.skill || '').split(',').map(s=>s.trim()).filter(Boolean);
    const skillHtml = skills.length
        ? skills.map(s=>`<span class="cv-chip">${s}</span>`).join('')
        : '<span style="color:#94a3b8">Chưa cập nhật</span>';

    document.getElementById('cvModalTitle').textContent = 'CV — ' + (data.fullname || 'Ứng viên');
    document.getElementById('cvModalBody').innerHTML = `
        <div class="cv-hero">
            <div class="cv-hero-avatar" style="background:${bg};color:${fg}">${initials}</div>
            <div class="cv-hero-info">
                <h3>${data.fullname || '—'}</h3>
                <p>📧 ${data.email || '—'} &nbsp;|&nbsp; 📞 ${data.phone || '—'}</p>
                <p style="margin-top:4px;color:#1d4ed8;font-weight:600">🎯 ${data.job_title || '—'}</p>
            </div>
        </div>

        <div class="cv-meta" style="margin-bottom:20px">
            <div class="cv-meta-item">
                <label>Giới tính</label>
                <span>${data.sex || '—'}</span>
            </div>
            <div class="cv-meta-item">
                <label>Tuổi</label>
                <span>${data.age || '—'}</span>
            </div>
        </div>

        <div class="cv-section">
            <div class="cv-section-title">🛠 Kỹ năng</div>
            <div class="cv-row">${skillHtml}</div>
        </div>

        ${data.experience ? `
        <div class="cv-section">
            <div class="cv-section-title">💼 Kinh nghiệm</div>
            <div class="cv-text">${data.experience}</div>
        </div>` : ''}

        ${data.education ? `
        <div class="cv-section">
            <div class="cv-section-title">🎓 Học vấn</div>
            <div class="cv-text">${data.education}</div>
        </div>` : ''}

        <button class="cv-print-btn" onclick="window.print()">🖨 In / Lưu PDF</button>
    `;
    document.getElementById('cvModal').classList.add('open');
}

function closeCV(e, force) {
    if (force || (e && e.target === document.getElementById('cvModal')))
        document.getElementById('cvModal').classList.remove('open');
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.getElementById('cvModal').classList.remove('open');
});
</script>

</body>
</html>