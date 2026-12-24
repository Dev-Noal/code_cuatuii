<?php
$id = (int)($_GET['edit'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pid = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? '';
    try {
        if ($do === 'status' && isset(JOB_STATUS[$_POST['to'] ?? ''])) {
            db()->prepare('UPDATE cong_viec SET job_status=? WHERE job_id=?')->execute([$_POST['to'], $pid]);
            flash('Đã cập nhật trạng thái tin tuyển dụng.');
        } elseif ($do === 'delete') {
            db()->prepare('DELETE FROM cong_viec WHERE job_id=?')->execute([$pid]);
            flash('Đã xóa tin tuyển dụng.');
        } elseif ($do === 'save' && isset(JOB_STATUS[$_POST['job_status'] ?? ''])) {
            db()->prepare('UPDATE cong_viec SET title=?, work_location=?, deadline=?, job_status=?, salary_min=?, salary_max=? WHERE job_id=?')
                ->execute([trim($_POST['title']), trim($_POST['work_location']), $_POST['deadline'] ?: null, $_POST['job_status'],
                           $_POST['salary_min'] !== '' ? (int)$_POST['salary_min'] : null, $_POST['salary_max'] !== '' ? (int)$_POST['salary_max'] : null, $pid]);
            flash('Đã lưu thay đổi.');
            redirect('?page=viec-lam');
        }
    } catch (PDOException $e) {
        flash($do === 'delete' ? 'Không xóa được vì tin này đã có hồ sơ hoặc dữ liệu liên quan. Hãy chuyển sang "Đã đóng" thay vì xóa.' : 'Lỗi: ' . $e->getMessage(), 'err');
    }
    redirect($_SERVER['REQUEST_URI']);
}

if ($id):
    $j = rows('SELECT * FROM cong_viec WHERE job_id=?', [$id])[0] ?? null;
    if (!$j) { echo '<h1>Không tìm thấy tin tuyển dụng</h1><p><a href="?page=viec-lam">Quay lại danh sách</a></p>'; return; }
?>
<div class="top"><div><h1>Sửa tin tuyển dụng</h1><p class="lead">Mã tin #<?= (int)$j['job_id'] ?></p></div><a class="btn ghost" href="?page=viec-lam">Quay lại danh sách</a></div>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= $id ?>">
  <div class="field"><label for="t">Tiêu đề</label><input id="t" name="title" required value="<?= h($j['title']) ?>"></div>
  <div class="two">
    <div class="field"><label for="l">Địa điểm làm việc</label><input id="l" name="work_location" value="<?= h($j['work_location'] ?? '') ?>"></div>
    <div class="field"><label for="d">Hạn nộp hồ sơ</label><input id="d" type="date" name="deadline" value="<?= h($j['deadline'] ?? '') ?>"></div>
  </div>
  <div class="two">
    <div class="field"><label for="a">Lương tối thiểu (VND)</label><input id="a" type="number" min="0" name="salary_min" value="<?= h($j['salary_min'] ?? '') ?>"></div>
    <div class="field"><label for="b">Lương tối đa (VND)</label><input id="b" type="number" min="0" name="salary_max" value="<?= h($j['salary_max'] ?? '') ?>"></div>
  </div>
  <div class="field"><label for="s">Trạng thái</label><select id="s" name="job_status"><?= options(JOB_STATUS, $j['job_status']) ?></select></div>
  <div><button>Lưu thay đổi</button></div>
</form>
<?php return; endif;

$q = trim($_GET['q'] ?? ''); $st = $_GET['st'] ?? ''; $p = max(1, (int)($_GET['p'] ?? 1));
$w = []; $a = [];
if ($q !== '') { $w[] = '(j.title LIKE ? OR n.company_name LIKE ?)'; array_push($a, "%$q%", "%$q%"); }
if ($st !== '') { $w[] = 'j.job_status=?'; $a[] = $st; }
$from = 'FROM cong_viec j JOIN nha_tuyen_dung n ON n.employer_id=j.employer_id ' . ($w ? 'WHERE ' . implode(' AND ', $w) : '');
$total = (int)one("SELECT COUNT(*) $from", $a);
$list = rows("SELECT j.job_id, j.title, j.work_location, j.job_status, j.deadline, j.salary_min, j.salary_max, j.salary_currency, n.company_name, n.employer_id,
  " . (has_col('cong_viec', 'reject_reason') ? 'j.reject_reason' : 'NULL AS reject_reason') . ",
  (SELECT COUNT(*) FROM ung_tuyen u WHERE u.job_id=j.job_id) AS apps $from ORDER BY j.job_id DESC LIMIT " . PER_PAGE . ' OFFSET ' . offset($p), $a);
?>
<div class="top"><div><h1>Việc làm</h1><p class="lead"><?= number_format($total) ?> tin tuyển dụng. Nhà tuyển dụng tự đăng tin; quản trị viên duyệt, sửa, đóng hoặc xóa.</p></div></div>
<?php $cnt = array_column(rows('SELECT job_status s, COUNT(*) c FROM cong_viec GROUP BY job_status'), 'c', 's'); ?>
<div class="chips">
  <a href="?page=viec-lam" class="<?= $st === '' ? 'on' : '' ?>">Tất cả<em><?= array_sum($cnt) ?></em></a>
  <?php foreach (JOB_STATUS as $k => $lb): if (empty($cnt[$k])) continue; ?><a href="?page=viec-lam&st=<?= $k ?>" class="<?= $st === $k ? 'on' : '' ?>"><?= h($lb) ?><em><?= (int)$cnt[$k] ?></em></a><?php endforeach; ?>
</div>
<form class="filters" method="get">
  <input type="hidden" name="page" value="viec-lam">
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Tìm theo tiêu đề hoặc công ty" aria-label="Tìm việc làm">
  <select name="st" aria-label="Trạng thái"><option value="">Mọi trạng thái</option><?= options(JOB_STATUS, $st) ?></select>
  <button>Lọc</button>
</form>
<div class="card wrap">
<?php if (!$list): ?><p class="empty">Không có tin tuyển dụng nào.</p><?php else: ?>
<table>
  <thead><tr><th>Tin tuyển dụng</th><th>Lương</th><th>Hạn nộp</th><th>Hồ sơ</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
  <tbody>
  <?php foreach ($list as $r): $open = $r['job_status'] === 'published'; ?>
    <tr>
      <td><strong><?= h($r['title']) ?></strong><br><span class="muted"><?= h($r['company_name']) ?><?= $r['work_location'] ? ' · ' . h($r['work_location']) : '' ?></span><?php if ($r['job_status'] === 'rejected' && $r['reject_reason']): ?><br><span class="warnline">Lý do từ chối: <?= h($r['reject_reason']) ?></span><?php endif; ?></td>
      <td><?= h(salary($r['salary_min'], $r['salary_max'], $r['salary_currency'])) ?></td>
      <td><?= dt($r['deadline']) ?></td>
      <td><?= (int)$r['apps'] ?></td>
      <td><?= badge($r['job_status'], JOB_STATUS) ?></td>
      <td><div class="acts">
        <a class="btn ghost sm" target="_blank" href="../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id=<?= (int)$r['job_id'] ?>">Xem</a>
        <a class="btn ghost sm" href="?page=viec-lam&edit=<?= (int)$r['job_id'] ?>">Sửa</a>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="status"><input type="hidden" name="id" value="<?= (int)$r['job_id'] ?>">
          <input type="hidden" name="to" value="<?= $open ? 'closed' : 'published' ?>"><button class="<?= $r['job_status'] === 'pending' ? '' : 'ghost' ?> sm"><?= $open ? 'Đóng tin' : ($r['job_status'] === 'pending' ? 'Duyệt' : 'Mở lại') ?></button></form>
        <form method="post" onsubmit="return confirm('Xóa tin này? Không thể hhoàn tác.')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$r['job_id'] ?>"><button class="danger sm">Xóa</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?= pager($total, $p) ?>