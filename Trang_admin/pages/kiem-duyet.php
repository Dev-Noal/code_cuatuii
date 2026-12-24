<?php
// Kiểm duyệt tin tuyển dụng: tin ở trạng thái 'pending' chờ quản trị viên duyệt hoặc từ chối.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pid = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? '';
    try {
        if ($do === 'approve') {
            db()->prepare("UPDATE cong_viec SET job_status='published', reject_reason=NULL WHERE job_id=? AND job_status='pending'")->execute([$pid]);
            flash('Đã duyệt tin. Tin đã được đăng công khai.');
        } elseif ($do === 'reject') {
            $why = trim($_POST['reason'] ?? '');
            if ($why === '') { flash('Hãy nhập lý do từ chối để nhà tuyển dụng biết cần sửa gì.', 'err'); }
            else {
                db()->prepare("UPDATE cong_viec SET job_status='rejected', reject_reason=? WHERE job_id=? AND job_status='pending'")->execute([mb_substr($why, 0, 255), $pid]);
                flash('Đã từ chối tin và lưu lý do.');
            }
        }
    } catch (PDOException $e) {
        flash('Lỗi: ' . $e->getMessage() . ' — hãy chạy file cap-nhat-database.sql trong phpMyAdmin.', 'err');
    }
    redirect('?page=kiem-duyet');
}

$tab = ($_GET['tab'] ?? 'pending') === 'rejected' ? 'rejected' : 'pending';
$cnt = [
  'pending'  => (int)one("SELECT COUNT(*) FROM cong_viec WHERE job_status='pending'"),
  'rejected' => (int)one("SELECT COUNT(*) FROM cong_viec WHERE job_status='rejected'"),
];
$p = max(1, (int)($_GET['p'] ?? 1));
$list = rows("SELECT j.job_id, j.title, j.work_location, j.deadline, j.salary_min, j.salary_max, j.salary_currency,
    j.description, j.requirements, j.created_at, n.company_name
  FROM cong_viec j JOIN nha_tuyen_dung n ON n.employer_id=j.employer_id
  WHERE j.job_status=? ORDER BY j.created_at ASC, j.job_id ASC LIMIT " . PER_PAGE . ' OFFSET ' . offset($p), [$tab]);
$reasons = [];
if ($tab === 'rejected' && $list) {
    try { $reasons = array_column(rows('SELECT job_id, reject_reason FROM cong_viec WHERE job_status=?', ['rejected']), 'reject_reason', 'job_id'); } catch (PDOException $e) {}
}
?>
<div class="top"><div><h1>Kiểm duyệt tin</h1><p class="lead">Duyệt tin tuyển dụng do nhà tuyển dụng đăng trước khi hiển thị trên website.</p></div></div>

<div class="filters">
  <a class="btn <?= $tab === 'pending' ? '' : 'ghost' ?> sm" href="?page=kiem-duyet&tab=pending">Chờ duyệt (<?= $cnt['pending'] ?>)</a>
  <a class="btn <?= $tab === 'rejected' ? '' : 'ghost' ?> sm" href="?page=kiem-duyet&tab=rejected">Đã từ chối (<?= $cnt['rejected'] ?>)</a>
</div>

<?php if (!$list): ?>
  <div class="card"><p class="empty"><?= $tab === 'pending' ? 'Không còn tin nào chờ duyệt. 🎉' : 'Chưa có tin nào bị từ chối.' ?></p></div>
<?php endif; ?>

<?php foreach ($list as $r): ?>
<section class="card">
  <div class="top" style="all:unset;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px">
    <div>
      <h2 style="margin-bottom:2px"><?= h($r['title']) ?></h2>
      <span class="muted"><?= h($r['company_name']) ?><?= $r['work_location'] ? ' · ' . h($r['work_location']) : '' ?> · Gửi lúc <?= dt($r['created_at'], 'd/m/Y H:i') ?></span>
    </div>
    <div><?= badge($tab, JOB_STATUS) ?></div>
  </div>
  <p class="muted" style="margin-bottom:10px">Lương: <b><?= h(salary($r['salary_min'], $r['salary_max'], $r['salary_currency'])) ?></b> · Hạn nộp: <b><?= dt($r['deadline']) ?></b></p>
  <details style="margin-bottom:14px">
    <summary style="cursor:pointer;font-weight:700;color:var(--navy)">Xem nội dung tin</summary>
    <div style="margin-top:10px;white-space:pre-line;line-height:1.7"><b>Mô tả công việc</b>
<?= h($r['description'] ?: '(chưa có)') ?>

<b>Yêu cầu</b>
<?= h($r['requirements'] ?: '(chưa có)') ?></div>
  </details>

  <?php if ($tab === 'pending'): ?>
  <div class="acts">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="approve"><input type="hidden" name="id" value="<?= (int)$r['job_id'] ?>"><button>✓ Duyệt tin</button></form>
    <form method="post" style="flex:1;min-width:260px"><?= csrf_field() ?><input type="hidden" name="do" value="reject"><input type="hidden" name="id" value="<?= (int)$r['job_id'] ?>">
      <input name="reason" maxlength="255" required placeholder="Lý do từ chối (bắt buộc)" style="flex:1;min-width:180px"><button class="danger">Từ chối</button></form>
    <a class="btn ghost" href="?page=viec-lam&edit=<?= (int)$r['job_id'] ?>">Sửa tin</a>
  </div>
  <?php else: ?>
  <p><b>Lý do:</b> <?= h($reasons[$r['job_id']] ?? '') ?: '<span class="muted">(không ghi)</span>' ?></p>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?= pager($cnt[$tab], $p) ?>