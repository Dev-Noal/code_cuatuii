<?php
// Duyệt tài khoản nhà tuyển dụng vừa đăng ký (tai_khoan.role = 'employer', account_status = 'pending').
//   Duyệt   -> 'active' : nhà tuyển dụng đăng nhập và đăng tin được.
//   Từ chối -> 'locked' : chặn đăng nhập, lưu lý do vào tai_khoan.reject_reason để nhà tuyển dụng thấy khi đăng nhập.
//              Có thể "Duyệt lại" ở tab "Đã từ chối / khóa".
$tab    = ($_GET['tab'] ?? 'pending') === 'locked' ? 'locked' : 'pending';
$hasWhy = has_col('tai_khoan', 'reject_reason');   // cần chạy cap-nhat-duyet-ntd.sql một lần

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $uid  = (int)($_POST['id'] ?? 0);
    $do   = $_POST['do'] ?? '';
    $back = ($_POST['tab'] ?? '') === 'locked' ? 'locked' : 'pending';
    try {
        if ($do === 'approve') {
            $clr = $hasWhy ? ', reject_reason=NULL' : '';
            $st = db()->prepare("UPDATE tai_khoan SET account_status='active'$clr WHERE user_id=? AND role='employer' AND account_status IN ('pending','locked')");
            $st->execute([$uid]);
            if ($st->rowCount()) flash('Đã duyệt tài khoản. Nhà tuyển dụng có thể đăng nhập và đăng tin.');
            else flash('Tài khoản này đã được xử lý trước đó.', 'err');
        } elseif ($do === 'reject') {
            $why = trim($_POST['reason'] ?? '');
            if ($why === '') {
                flash('Hãy nhập lý do từ chối để nhà tuyển dụng biết cần sửa gì.', 'err');
            } elseif (!$hasWhy) {
                flash('Chưa có cột lưu lý do. Hãy chạy file cap-nhat-duyet-ntd.sql trong phpMyAdmin rồi thử lại.', 'err');
            } else {
                $st = db()->prepare("UPDATE tai_khoan SET account_status='locked', reject_reason=? WHERE user_id=? AND role='employer' AND account_status='pending'");
                $st->execute([mb_substr($why, 0, 255), $uid]);
                if ($st->rowCount()) flash('Đã từ chối tài khoản và lưu lý do. Nhà tuyển dụng sẽ thấy lý do khi đăng nhập.');
                else flash('Tài khoản này đã được xử lý trước đó.', 'err');
            }
        }
    } catch (PDOException $e) {
        flash('Lỗi: ' . $e->getMessage(), 'err');
    }
    redirect('?page=duyet-ntd&tab=' . $back);
}

$cnt = [
  'pending' => (int)one("SELECT COUNT(*) FROM tai_khoan WHERE role='employer' AND account_status='pending'"),
  'locked'  => (int)one("SELECT COUNT(*) FROM tai_khoan WHERE role='employer' AND account_status='locked'"),
];
$p     = max(1, (int)($_GET['p'] ?? 1));
$order = $tab === 'pending' ? 'ASC' : 'DESC';
$regAt = has_col('tai_khoan', 'created_at') ? 't.created_at' : 'NULL';
$whyC  = $hasWhy ? 't.reject_reason' : 'NULL';
$list  = rows("SELECT t.user_id AS uid, t.username, t.email AS login_email, $regAt AS reg_at, $whyC AS why, n.*
  FROM tai_khoan t LEFT JOIN nha_tuyen_dung n ON n.user_id = t.user_id
  WHERE t.role='employer' AND t.account_status=? ORDER BY t.user_id $order LIMIT " . PER_PAGE . ' OFFSET ' . offset($p), [$tab]);
?>
<div class="top"><div><h1>Duyệt nhà tuyển dụng</h1><p class="lead">Xem thông tin công ty vừa đăng ký rồi duyệt hoặc từ chối. Chỉ tài khoản đã duyệt mới đăng nhập và đăng tin được.</p></div></div>

<?php if (!$hasWhy): ?>
  <div class="notice err">Chưa lưu được lý do từ chối: hãy chạy file <b>cap-nhat-duyet-ntd.sql</b> trong phpMyAdmin (chỉ một lần).</div>
<?php endif; ?>

<div class="filters">
  <a class="btn <?= $tab === 'pending' ? '' : 'ghost' ?> sm" href="?page=duyet-ntd&tab=pending">Chờ duyệt (<?= $cnt['pending'] ?>)</a>
  <a class="btn <?= $tab === 'locked' ? '' : 'ghost' ?> sm" href="?page=duyet-ntd&tab=locked">Đã từ chối / khóa (<?= $cnt['locked'] ?>)</a>
</div>

<?php if (!$list): ?>
  <div class="card"><p class="empty"><?= $tab === 'pending' ? 'Không còn nhà tuyển dụng nào chờ duyệt. 🎉' : 'Chưa có tài khoản nhà tuyển dụng nào bị từ chối hoặc khóa.' ?></p></div>
<?php endif; ?>

<?php foreach ($list as $r):
  $co  = $r['company_name'] ?? '';
  $ten = trim((string)($r['contact_name'] ?? ''));
  $gt  = trim((string)($r['contact_gender'] ?? ''));
  $sdt = ($r['contact_phone'] ?? '') ?: ($r['company_phone'] ?? '');
?>
<section class="card">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px">
    <div>
      <h2 style="margin-bottom:2px"><?= h($co ?: '(Chưa có hồ sơ công ty)') ?></h2>
      <span class="muted"><?= h($r['company_address'] ?? '') ?: '—' ?></span>
    </div>
    <div><?= badge($tab, ACCOUNT_STATUS) ?></div>
  </div>

  <div class="two" style="margin-bottom:14px">
    <div>
      <p><span class="muted">Người liên hệ:</span> <b><?= h($ten ?: '—') ?></b><?= $gt ? ' (' . h($gt) . ')' : '' ?></p>
      <p><span class="muted">Số điện thoại:</span> <b><?= h($sdt ?: '—') ?></b></p>
      <p><span class="muted">Email công ty:</span> <b><?= h($r['company_email'] ?? '') ?: '—' ?></b></p>
    </div>
    <div>
      <p><span class="muted">Tên đăng nhập:</span> <b><?= h($r['username']) ?></b></p>
      <p><span class="muted">Email đăng nhập:</span> <b><?= h($r['login_email']) ?></b></p>
      <p><span class="muted">Ngày đăng ký:</span> <b><?= dt($r['reg_at'], 'd/m/Y H:i') ?></b></p>
    </div>
  </div>
  <?php if (!$co): ?><p class="muted" style="margin-bottom:12px">Tài khoản này chưa có hồ sơ công ty trong bảng nha_tuyen_dung (dữ liệu đăng ký bị thiếu).</p><?php endif; ?>

  <?php if ($tab === 'locked'): ?>
    <p style="margin-bottom:12px"><b>Lý do:</b> <?= h($r['why'] ?? '') ?: '<span class="muted">(không ghi lý do, có thể do khóa thủ công)</span>' ?></p>
  <?php endif; ?>

  <div class="acts">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="approve"><input type="hidden" name="tab" value="<?= h($tab) ?>"><input type="hidden" name="id" value="<?= (int)$r['uid'] ?>">
      <button><?= $tab === 'pending' ? '✓ Duyệt tài khoản' : '✓ Duyệt lại' ?></button></form>
    <?php if ($tab === 'pending'): ?>
    <form method="post" style="flex:1;min-width:260px"><?= csrf_field() ?><input type="hidden" name="do" value="reject"><input type="hidden" name="tab" value="pending"><input type="hidden" name="id" value="<?= (int)$r['uid'] ?>">
      <input name="reason" maxlength="255" required placeholder="Lý do từ chối (bắt buộc)" style="flex:1;min-width:180px"><button class="danger">Từ chối</button></form>
    <?php endif; ?>
    <?php if (!empty($r['employer_id'])): ?><a class="btn ghost" href="?page=cong-ty&edit=<?= (int)$r['employer_id'] ?>">Xem / sửa công ty</a><?php endif; ?>
  </div>
</section>
<?php endforeach; ?>
<?= pager($cnt[$tab], $p) ?>