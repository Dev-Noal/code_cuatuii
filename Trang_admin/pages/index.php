<?php
require __DIR__ . '/bootstrap.php';
require_admin();

$nav = [
    'tong-quan'  => ['Tổng quan',  'fa-gauge'],
    'kiem-duyet' => ['Kiểm duyệt', 'fa-clipboard-check'],
    'duyet-ntd'  => ['Duyệt NTD', 'fa-user-check'],
    'ung-tuyen'  => ['Ứng tuyển',  'fa-file-lines'],
    'viec-lam'   => ['Việc làm',   'fa-briefcase'],
    'cong-ty'    => ['Công ty',    'fa-building'],
    'nguoi-dung' => ['Người dùng', 'fa-users'],
    'bao-cao'    => ['Báo cáo',    'fa-chart-column'],
];
$page = $_GET['page'] ?? 'tong-quan';
if (!isset($nav[$page])) $page = 'tong-quan';
try { $pendingJobs = (int)one("SELECT COUNT(*) FROM cong_viec WHERE job_status='pending'"); } catch (PDOException $e) { $pendingJobs = 0; }
try { $pendingEmp = (int)one("SELECT COUNT(*) FROM tai_khoan WHERE role='employer' AND account_status='pending'"); } catch (PDOException $e) { $pendingEmp = 0; }

ob_start();
try { include __DIR__ . "/pages/$page.php"; }
catch (PDOException $e) { echo '<div class="notice err">Lỗi truy vấn: ' . h($e->getMessage()) . '</div>'; }
$content = ob_get_clean();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($nav[$page][0]) ?> – Quản trị ViecLamTot</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<aside class="side">
  <a class="brand" href="?page=tong-quan"><i><i class="fa-solid fa-briefcase" aria-hidden="true"></i></i><div>Việc Làm Tốt<small>Trang quản trị</small></div></a>
  <nav>
    <?php foreach ($nav as $k => [$label, $icon]): ?>
      <a href="?page=<?= $k ?>" class="<?= $k === $page ? 'on' : '' ?>">
        <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><?= h($label) ?>
        <?php if ($k === 'kiem-duyet' && $pendingJobs): ?><span class="pill"><?= $pendingJobs ?></span><?php elseif ($k === 'duyet-ntd' && $pendingEmp): ?><span class="pill"><?= $pendingEmp ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="who">
    <span><i class="fa-regular fa-circle-user" aria-hidden="true"></i> <?= h($_SESSION['username'] ?? 'admin') ?></span>
    <a href="../Trang_chu/Trang_chu.php">Xem website</a>
    <a href="../sign_in/log_out.php">Đăng xuất</a>
  </div>
</aside>
<main>
  <?php if ($flash): ?><div class="notice <?= $flash[1] ?>" role="status"><?= h($flash[0]) ?></div><?php endif; ?>
  <?= $content ?>
</main>
</body>
</html>
