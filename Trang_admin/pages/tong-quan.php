<?php
$n = fn($sql) => (int)one($sql);
$kpi = [
  ['Tin chờ duyệt',          $n("SELECT COUNT(*) FROM cong_viec WHERE job_status='pending'"), '?page=kiem-duyet', 'fa-clipboard-check', 't3'],
  ['Nhà tuyển dụng chờ duyệt', $n("SELECT COUNT(*) FROM tai_khoan WHERE role='employer' AND account_status='pending'"), '?page=duyet-ntd', 'fa-user-check', 't4'],
  ['Việc làm đang tuyển',    $n("SELECT COUNT(*) FROM cong_viec WHERE job_status='published'"), '?page=viec-lam&st=published', 'fa-briefcase', 't1'],
  ['Tổng hồ sơ ứng tuyển',   $n('SELECT COUNT(*) FROM ung_tuyen'), '?page=ung-tuyen', 'fa-file-lines', 't2'],
  ['Công ty',                $n('SELECT COUNT(*) FROM nha_tuyen_dung'), '?page=cong-ty', 'fa-building', 't5'],
  ['Ứng viên',               $n("SELECT COUNT(*) FROM tai_khoan WHERE role='candidate'"), '?page=nguoi-dung&role=candidate', 'fa-users', 't2'],
  ['Tài khoản bị khóa',      $n("SELECT COUNT(*) FROM tai_khoan WHERE account_status='locked'"), '?page=nguoi-dung&status=locked', 'fa-lock', 't6'],
];
$jobsWait = rows("SELECT j.job_id, j.title, j.created_at, n.company_name FROM cong_viec j JOIN nha_tuyen_dung n ON n.employer_id=j.employer_id WHERE j.job_status='pending' ORDER BY j.created_at ASC LIMIT 5");
$empWait  = rows("SELECT t.user_id, t.email, n.company_name FROM tai_khoan t LEFT JOIN nha_tuyen_dung n ON n.user_id=t.user_id WHERE t.role='employer' AND t.account_status='pending' ORDER BY t.user_id ASC LIMIT 5");
$soon = rows("SELECT j.job_id, j.title, j.deadline, n.company_name FROM cong_viec j JOIN nha_tuyen_dung n ON n.employer_id=j.employer_id
  WHERE j.job_status='published' AND j.deadline BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY j.deadline LIMIT 5");
$act = rows("SELECT h.changed_at, h.new_status, h.note, f.full_name, j.title, n.company_name
  FROM lich_su_trang_thai_ung_tuyen h
  JOIN ung_tuyen u ON u.application_id=h.application_id
  JOIN cv c ON c.cv_id=u.cv_id
  LEFT JOIN ho_so_ung_vien f ON f.candidate_id=c.candidate_id
  JOIN cong_viec j ON j.job_id=u.job_id JOIN nha_tuyen_dung n ON n.employer_id=j.employer_id
  ORDER BY h.changed_at DESC LIMIT 7");
$topCo = rows("SELECT n.company_name, COUNT(j.job_id) c FROM nha_tuyen_dung n JOIN cong_viec j ON j.employer_id=n.employer_id WHERE j.job_status='published' GROUP BY n.employer_id, n.company_name ORDER BY c DESC LIMIT 5");
$topMax = max(1, (int)max(array_column($topCo, 'c') ?: [1]));
$by = rows('SELECT application_status s, COUNT(*) c FROM ung_tuyen GROUP BY application_status ORDER BY c DESC');
$byMax = max(1, (int)max(array_column($by, 'c') ?: [1]));

$appD = array_column(rows('SELECT DATE(applied_at) d, COUNT(*) c FROM ung_tuyen WHERE applied_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d'), 'c', 'd');
$jobD = array_column(rows('SELECT DATE(created_at) d, COUNT(*) c FROM cong_viec WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d'), 'c', 'd');
$days = [];
for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[$d] = [(int)($appD[$d] ?? 0), (int)($jobD[$d] ?? 0)]; }
$dMax = max(1, max(array_map('max', $days)));
$say = ['viewed' => 'đã xem hồ sơ', 'interview' => 'được mời phỏng vấn', 'accepted' => 'được nhận', 'rejected' => 'bị từ chối', 'pending' => 'nộp hồ sơ', 'withdrawn' => 'rút hồ sơ'];
?>
<div class="top"><div><h1>Bảng điều khiển</h1><p class="lead">
  <?= ($kpi[0][1] + $kpi[1][1]) ? 'Có <b>' . ($kpi[0][1] + $kpi[1][1]) . ' mục</b> đang chờ bạn duyệt.' : 'Không có mục nào chờ duyệt.' ?></p></div>
  <?php if ($kpi[0][1]): ?><a class="btn ghost" href="?page=kiem-duyet">Duyệt tin ngay</a><?php endif; ?></div>

<div class="kpi">
  <?php foreach ($kpi as [$l, $c, $u, $ic, $t]): ?>
    <a class="k" href="<?= h($u) ?>"><span class="ic <?= $t ?>"><i class="fa-solid <?= h($ic) ?>"></i></span><div><b><?= number_format($c) ?></b><span><?= h($l) ?></span></div></a>
  <?php endforeach; ?>
</div>

<div class="grid3">
  <section class="card">
    <h2>Việc cần xử lý</h2>
    <?php if (!$jobsWait && !$empWait): ?><p class="empty">Mọi thứ đã được xử lý.</p><?php endif; ?>
    <?php foreach ($jobsWait as $r): ?>
      <div class="row"><span class="av"><i class="fa-solid fa-briefcase"></i></span><div class="g"><b><?= h($r['title']) ?></b><span class="muted"><?= h($r['company_name']) ?> · gửi <?= dt($r['created_at']) ?></span></div><a class="btn sm" href="?page=kiem-duyet">Duyệt tin</a></div>
    <?php endforeach; ?>
    <?php foreach ($empWait as $r): ?>
      <div class="row"><span class="av" style="background:#ede9fe;color:#6d28d9"><i class="fa-solid fa-building"></i></span><div class="g"><b><?= h($r['company_name'] ?: $r['email']) ?></b><span class="muted">Đăng ký tài khoản nhà tuyển dụng</span></div><a class="btn sm" href="?page=duyet-ntd">Xem</a></div>
    <?php endforeach; ?>
  </section>

  <section class="card">
    <h2>Hoạt động gần đây</h2>
    <?php if (!$act): ?><p class="empty">Chưa có hoạt động.</p><?php endif; ?>
    <?php foreach ($act as $r): ?>
      <div class="row"><span class="av"><?= h(mb_strtoupper(mb_substr(trim((string)strrchr(' ' . trim((string)$r['full_name']), ' ')), 0, 1)) ?: '?') ?></span>
        <div class="g"><b><?= h($r['full_name'] ?: 'Ứng viên') ?> <?= h($say[$r['new_status']] ?? $r['new_status']) ?></b><span class="muted"><?= h($r['title']) ?> · <?= h($r['company_name']) ?></span></div>
        <span class="muted"><?= dt($r['changed_at'], 'd/m H:i') ?></span></div>
    <?php endforeach; ?>
  </section>
</div>

<div class="grid2" style="margin-bottom:20px">
  <section class="card">
    <h2>14 ngày gần đây</h2>
    <div class="dual" role="img" aria-label="Hồ sơ nộp và tin đăng mỗi ngày">
      <?php foreach ($days as $d => [$a, $b]): ?><div class="c" title="<?= dt($d) ?>: <?= $a ?> hồ sơ, <?= $b ?> tin"><div class="a" style="height:<?= round($a / $dMax * 100) ?>%"></div><div class="b" style="height:<?= round($b / $dMax * 100) ?>%"></div></div><?php endforeach; ?>
    </div>
    <div class="legend"><span><i style="background:var(--teal)"></i>Hồ sơ nộp (<?= array_sum(array_column($days, 0)) ?>)</span><span><i style="background:var(--orange)"></i>Tin đăng mới (<?= array_sum(array_column($days, 1)) ?>)</span></div>
  </section>
  <section class="card">
    <h2>Hồ sơ theo trạng thái</h2>
    <?php if (!$by): ?><p class="empty">Chưa có hồ sơ ứng tuyển.</p><?php endif; ?>
    <div class="bars"><?php foreach ($by as $r): ?>
      <div class="bar"><span><?= h(APP_STATUS[$r['s']] ?? $r['s']) ?></span><i style="width:<?= round($r['c'] / $byMax * 100) ?>%"></i><b><?= (int)$r['c'] ?></b></div>
    <?php endforeach; ?></div>
  </section>
</div>

<div class="grid2">
  <section class="card">
    <h2>Công ty tuyển nhiều nhất</h2>
    <?php if (!$topCo): ?><p class="empty">Chưa có tin đang tuyển.</p><?php endif; ?>
    <div class="bars"><?php foreach ($topCo as $r): ?>
      <div class="bar"><span title="<?= h($r['company_name']) ?>" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($r['company_name']) ?></span><i style="width:<?= round($r['c'] / $topMax * 100) ?>%"></i><b><?= (int)$r['c'] ?></b></div>
    <?php endforeach; ?></div>
  </section>
  <section class="card">
    <h2>Tin hết hạn trong 7 ngày</h2>
    <?php if (!$soon): ?><p class="empty">Chưa có tin nào sắp hết hạn.</p><?php endif; ?>
    <?php foreach ($soon as $r): ?>
      <div class="row"><div class="g"><b><?= h($r['title']) ?></b><span class="muted"><?= h($r['company_name']) ?></span></div><span class="badge warn"><?= dt($r['deadline']) ?></span></div>
    <?php endforeach; ?>
  </section>
</div>