<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pid = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? 'status'; $to = $_POST['to'] ?? '';
    $target = rows('SELECT user_id, username, role FROM tai_khoan WHERE user_id=?', [$pid])[0] ?? null;
    if (!$target) flash('Không tìm thấy tài khoản.', 'err');
    elseif ($do === 'reset') {
        if ($target['role'] === 'admin') flash('Không đặt lại mật khẩu của quản trị viên tại đây.', 'err');
        else {
            $tmp = 'Vlt@' . random_int(100000, 999999);
            db()->prepare('UPDATE tai_khoan SET password_hash=? WHERE user_id=?')->execute([password_hash($tmp, PASSWORD_DEFAULT), $pid]);
            flash('Mật khẩu mới của @' . $target['username'] . ' là: ' . $tmp . ' (hãy gửi cho người dùng và nhắc đổi mật khẩu).');
        }
    }
    elseif ($pid === (int)($_SESSION['user_id'] ?? 0)) flash('Bạn không thể khóa chính tài khoản đang đăng nhập.', 'err');
    elseif (isset(ACCOUNT_STATUS[$to])) {
        $clr = ($to === 'active' && has_col('tai_khoan', 'reject_reason')) ? ', reject_reason=NULL' : '';
        db()->prepare("UPDATE tai_khoan SET account_status=?$clr WHERE user_id=?")->execute([$to, $pid]);
        flash($to === 'locked' ? 'Đã khóa tài khoản.' : 'Đã kích hoạt / mở khóa tài khoản.');
    }
    redirect($_SERVER['REQUEST_URI']);
}

$q = trim($_GET['q'] ?? ''); $role = $_GET['role'] ?? ''; $status = $_GET['status'] ?? ''; $p = max(1, (int)($_GET['p'] ?? 1));
$w = []; $a = [];
if ($q !== '') { $w[] = '(t.username LIKE ? OR t.email LIKE ? OR h.full_name LIKE ? OR n.company_name LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%", "%$q%"); }
if ($role !== '') { $w[] = 't.role=?'; $a[] = $role; }
if ($status !== '') { $w[] = 't.account_status=?'; $a[] = $status; }
$from = 'FROM tai_khoan t LEFT JOIN ho_so_ung_vien h ON h.user_id=t.user_id LEFT JOIN nha_tuyen_dung n ON n.user_id=t.user_id ' . ($w ? 'WHERE ' . implode(' AND ', $w) : '');
$total = (int)one("SELECT COUNT(*) $from", $a);
$list = rows("SELECT t.user_id, t.username, t.email, t.role, t.account_status, h.full_name, n.company_name,
  (SELECT COUNT(*) FROM ung_tuyen u JOIN cv c ON c.cv_id=u.cv_id WHERE c.candidate_id=h.candidate_id) AS apps,
  (SELECT COUNT(*) FROM cong_viec j WHERE j.employer_id=n.employer_id) AS jobs
  $from ORDER BY t.user_id DESC LIMIT " . PER_PAGE . ' OFFSET ' . offset($p), $a);
$cnt = array_column(rows('SELECT role, COUNT(*) c FROM tai_khoan GROUP BY role'), 'c', 'role');
?>
<div class="top"><div><h1>Người dùng</h1><p class="lead"><?= number_format($total) ?> tài khoản. Khóa tài khoản sẽ chặn đăng nhập mà không mất dữ liệu.</p></div></div>

<div class="chips">
  <a href="?page=nguoi-dung" class="<?= $role === '' && $status === '' ? 'on' : '' ?>">Tất cả<em><?= array_sum($cnt) ?></em></a>
  <?php foreach (ROLES as $k => $lb): ?><a href="?page=nguoi-dung&role=<?= $k ?>" class="<?= $role === $k && $status === '' ? 'on' : '' ?>"><?= h($lb) ?><em><?= (int)($cnt[$k] ?? 0) ?></em></a><?php endforeach; ?>
  <a href="?page=nguoi-dung&status=locked" class="<?= $status === 'locked' ? 'on' : '' ?>">Đã khóa</a>
</div>
<form class="filters" method="get"><input type="hidden" name="page" value="nguoi-dung">
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Tìm theo tên, tên đăng nhập, email, công ty" aria-label="Tìm người dùng">
  <select name="role" aria-label="Loại tài khoản"><option value="">Mọi loại tài khoản</option><?= options(ROLES, $role) ?></select>
  <select name="status" aria-label="Trạng thái"><option value="">Mọi trạng thái</option><?= options(ACCOUNT_STATUS, $status) ?></select><button>Lọc</button></form>
<div class="card wrap">
<?php if (!$list): ?><p class="empty">Không có tài khoản nào.</p><?php else: ?>
<table>
  <thead><tr><th>Tài khoản</th><th>Email</th><th>Loại</th><th>Hoạt động</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
  <tbody>
  <?php foreach ($list as $r): $locked = $r['account_status'] === 'locked'; $isAdmin = $r['role'] === 'admin'; ?>
    <tr>
      <td><strong><?= h($r['company_name'] ?: ($r['full_name'] ?: $r['username'])) ?></strong><br><span class="muted">@<?= h($r['username']) ?></span></td>
      <td><?= h($r['email']) ?></td>
      <td><?= h(ROLES[$r['role']] ?? $r['role']) ?></td>
      <td class="muted"><?= $r['role'] === 'candidate' ? (int)$r['apps'] . ' hồ sơ đã nộp' : ($r['role'] === 'employer' ? (int)$r['jobs'] . ' tin đã đăng' : '—') ?></td>
      <td><?= badge($r['account_status'], ACCOUNT_STATUS) ?></td>
      <td><div class="acts">
        <?php if ($r['account_status'] === 'pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="to" value="active"><button class="sm">Duyệt</button></form><?php endif; ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="to" value="<?= $locked ? 'active' : 'locked' ?>"><button class="<?= $locked ? 'ghost' : 'danger' ?> sm"><?= $locked ? 'Mở khóa' : 'Khóa' ?></button></form>
        <?php if (!$isAdmin): ?><form method="post" onsubmit="return confirm('Đặt lại mật khẩu cho tài khoản này?')"><?= csrf_field() ?><input type="hidden" name="do" value="reset"><input type="hidden" name="id" value="<?= (int)$r['user_id'] ?>"><button class="ghost sm">Đặt lại mật khẩu</button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?= pager($total, $p) ?>