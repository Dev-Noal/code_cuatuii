<?php
require __DIR__ . '/bootstrap.php';
require_admin();

// Menu chia nhóm: [khóa => [tên, icon]]
$groups = [
    'Tổng quan' => ['tong-quan' => ['Bảng điều khiển', 'fa-gauge']],
    'Kiểm duyệt' => [
        'kiem-duyet' => ['Duyệt tin tuyển dụng', 'fa-clipboard-check'],
        'duyet-ntd'  => ['Duyệt nhà tuyển dụng', 'fa-user-check'],
    ],
    'Quản lý' => [
        'viec-lam'   => ['Việc làm',   'fa-briefcase'],
        'ung-tuyen'  => ['Ứng tuyển',  'fa-file-lines'],
        'cong-ty'    => ['Công ty',    'fa-building'],
        'nguoi-dung' => ['Người dùng', 'fa-users'],
    ],
    'Thống kê' => ['bao-cao' => ['Báo cáo', 'fa-chart-column']],
];
$nav = [];
foreach ($groups as $items) foreach ($items as $k => $v) $nav[$k] = $v;

$page = $_GET['page'] ?? 'tong-quan';
if (!isset($nav[$page])) $page = 'tong-quan';
try { $pendingJobs = (int)one("SELECT COUNT(*) FROM cong_viec WHERE job_status='pending'"); } catch (PDOException $e) { $pendingJobs = 0; }
try { $pendingEmp = (int)one("SELECT COUNT(*) FROM tai_khoan WHERE role='employer' AND account_status='pending'"); } catch (PDOException $e) { $pendingEmp = 0; }
$badge = ['kiem-duyet' => $pendingJobs, 'duyet-ntd' => $pendingEmp];
$todo = $pendingJobs + $pendingEmp;

ob_start();
try { include __DIR__ . "/pages/$page.php"; }
catch (PDOException $e) { echo '<div class="notice err">Lỗi truy vấn: ' . h($e->getMessage()) . '</div>'; }
$content = ob_get_clean();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$ten = $_SESSION['username'] ?? 'admin';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($nav[$page][0]) ?> – Quản trị Việc Làm Tốt</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<header class="hd">
  <div class="l">
    <a class="logo" href="?page=tong-quan"><img src="../Trang_chu/images/logo.png" alt="Việc Làm Tốt"></a>
    <span class="tag"><i class="fa-solid fa-shield-halved"></i> Trang quản trị</span>
  </div>
  <div class="r">
    <a class="ib" href="?page=<?= $pendingJobs ? 'kiem-duyet' : 'duyet-ntd' ?>" title="Việc cần xử lý" aria-label="Việc cần xử lý"><i class="fa-regular fa-bell"></i><?php if ($todo): ?><span class="n"><?= $todo > 9 ? '9+' : $todo ?></span><?php endif; ?></a>
    <a class="ib" href="../Trang_chu/Trang_chu.php" title="Xem website" aria-label="Xem website"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
    <div class="pm" tabindex="0">
      <div class="pbox"><span class="ava"><?= h(mb_strtoupper(mb_substr($ten, 0, 1))) ?></span><span class="nm"><?= h($ten) ?></span><span style="font-size:10px;color:var(--sub)">▼</span></div>
      <div class="dd"><div>
        <a href="../Trang_chu/Trang_chu.php">Xem website</a>
        <a class="x" href="../sign_in/log_out.php">Đăng xuất</a>
      </div></div>
    </div>
  </div>
</header>

<div class="shell">
  <aside class="side">
    <?php foreach ($groups as $gname => $items): ?>
      <div class="gl"><?= h($gname) ?></div>
      <?php foreach ($items as $k => [$label, $icon]): ?>
        <a href="?page=<?= $k ?>" class="<?= $k === $page ? 'on' : '' ?>">
          <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><?= h($label) ?>
          <?php if (!empty($badge[$k])): ?><span class="pill"><?= (int)$badge[$k] ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </aside>
  <main>
    <?php if ($flash): ?><div class="notice <?= h($flash[1]) ?>" role="status"><?= h($flash[0]) ?></div><?php endif; ?>
    <?= $content ?>
  </main>
</div>
</body>
</html>