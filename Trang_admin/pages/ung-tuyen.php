<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0); $to = $_POST['to'] ?? '';
    if (isset(APP_STATUS[$to])) {
        $pdo = db();
        try {
            $old = one('SELECT application_status FROM ung_tuyen WHERE application_id=?', [$id]);
            if ($old !== false && $old !== $to) {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE ung_tuyen SET application_status=? WHERE application_id=?')->execute([$to, $id]);
                $pdo->prepare('INSERT INTO lich_su_trang_thai_ung_tuyen (application_id, old_status, new_status, changed_by_user_id, note) VALUES (?,?,?,?,?)')
                    ->execute([$id, $old, $to, $_SESSION['user_id'] ?? null, 'Cập nhật bởi quản trị viên']);
                $pdo->commit();
                flash('Đã chuyển hồ sơ #' . $id . ' sang "' . APP_STATUS[$to] . '".');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('Không đổi được trạng thái: ' . $e->getMessage(), 'err');
        }
    }
    redirect($_SERVER['REQUEST_URI']);
}

$q = trim($_GET['q'] ?? ''); $st = $_GET['st'] ?? ''; $p = max(1, (int)($_GET['p'] ?? 1));
$w = []; $a = [];
if ($q !== '') { $w[] = '(h.full_name LIKE ? OR j.title LIKE ? OR n.company_name LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%"); }
if ($st !== '') { $w[] = 'u.application_status=?'; $a[] = $st; }
$from = 'FROM ung_tuyen u JOIN cv c ON c.cv_id=u.cv_id LEFT JOIN ho_so_ung_vien h ON h.candidate_id=c.candidate_id
  JOIN cong_viec j ON j.job_id=u.job_id JOIN nha_tuyen_dung n ON n.employer_id=j.employer_id ' . ($w ? 'WHERE ' . implode(' AND ', $w) : '');
$total = (int)one("SELECT COUNT(*) $from", $a);
$list = rows("SELECT u.application_id, u.applied_at, u.application_status, h.full_name, j.title, n.company_name $from
  ORDER BY u.applied_at DESC LIMIT " . PER_PAGE . ' OFFSET ' . offset($p), $a);
?>
<div class="top"><div><h1>Ứng tuyển</h1><p class="lead"><?= number_format($total) ?> hồ sơ<?= ($q || $st) ? ' phù hợp bộ lọc' : '' ?>.</p></div></div>
<form class="filters" method="get">
  <input type="hidden" name="page" value="ung-tuyen">
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Tìm theo ứng viên, việc làm, công ty" aria-label="Tìm hồ sơ">
  <select name="st" aria-label="Trạng thái"><option value="">Mọi trạng thái</option><?= options(APP_STATUS, $st) ?></select>
  <button>Lọc</button>
</form>
<div class="card wrap">
<?php if (!$list): ?><p class="empty">Không có hồ sơ nào.</p><?php else: ?>
<table>
  <thead><tr><th>Mã</th><th>Ứng viên</th><th>Việc làm</th><th>Ngày nộp</th><th>Trạng thái</th><th>Đổi trạng thái</th></tr></thead>
  <tbody>
  <?php foreach ($list as $r): ?>
    <tr>
      <td>#<?= (int)$r['application_id'] ?></td>
      <td><strong><?= h($r['full_name'] ?: 'Chưa có tên') ?></strong></td>
      <td><?= h($r['title']) ?><br><span class="muted"><?= h($r['company_name']) ?></span></td>
      <td><?= dt($r['applied_at'], 'd/m/Y H:i') ?></td>
      <td><?= badge($r['application_status'], APP_STATUS) ?></td>
      <td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['application_id'] ?>">
        <select name="to" aria-label="Trạng thái mới"><?= options(APP_STATUS, $r['application_status']) ?></select><button class="sm">Lưu</button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?= pager($total, $p) ?>
