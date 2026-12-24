<?php
if (isset($_GET['csv'])) {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ung-tuyen-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Mã hồ sơ', 'Ứng viên', 'Việc làm', 'Công ty', 'Ngày nộp', 'Trạng thái']);
    foreach (rows("SELECT u.application_id, h.full_name, j.title, n.company_name, u.applied_at, u.application_status
      FROM ung_tuyen u JOIN cv c ON c.cv_id=u.cv_id LEFT JOIN ho_so_ung_vien h ON h.candidate_id=c.candidate_id
      JOIN cong_viec j ON j.job_id=u.job_id JOIN nha_tuyen_dung n ON n.employer_id=j.employer_id ORDER BY u.applied_at DESC") as $r)
        fputcsv($o, [$r['application_id'], $r['full_name'], $r['title'], $r['company_name'], $r['applied_at'], APP_STATUS[$r['application_status']] ?? $r['application_status']]);
    exit;
}
$top = rows('SELECT n.company_name, COUNT(DISTINCT j.job_id) jobs, COUNT(u.application_id) apps FROM nha_tuyen_dung n
  LEFT JOIN cong_viec j ON j.employer_id=n.employer_id LEFT JOIN ung_tuyen u ON u.job_id=j.job_id
  GROUP BY n.employer_id, n.company_name ORDER BY apps DESC, jobs DESC LIMIT 8');
$months = rows("SELECT DATE_FORMAT(applied_at, '%m/%Y') m, COUNT(*) c FROM ung_tuyen GROUP BY DATE_FORMAT(applied_at, '%Y-%m'), m ORDER BY DATE_FORMAT(applied_at, '%Y-%m') DESC LIMIT 6");
$mMax = max(1, (int)max(array_column($months, 'c') ?: [1]));
?>
<div class="top"><div><h1>Báo cáo</h1><p class="lead">Số liệu tuyển dụng toàn hệ thống.</p></div><a class="btn" href="?page=bao-cao&csv=1">Tải danh sách ứng tuyển (CSV)</a></div>
<div class="grid2">
  <section class="card"><h2>Công ty nhận nhiều hồ sơ nhất</h2>
    <?php if (!$top): ?><p class="empty">Chưa có dữ liệu.</p><?php else: ?>
    <table><thead><tr><th>Công ty</th><th>Tin đăng</th><th>Hồ sơ</th></tr></thead><tbody>
      <?php foreach ($top as $r): ?><tr><td><?= h($r['company_name']) ?></td><td><?= (int)$r['jobs'] ?></td><td><strong><?= (int)$r['apps'] ?></strong></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
  <section class="card"><h2>Hồ sơ nộp theo tháng</h2>
    <?php if (!$months): ?><p class="empty">Chưa có dữ liệu.</p><?php endif; ?>
    <div class="bars"><?php foreach ($months as $r): ?>
      <div class="bar"><span><?= h($r['m']) ?></span><i style="width:<?= round($r['c'] / $mMax * 100) ?>%"></i><b><?= (int)$r['c'] ?></b></div>
    <?php endforeach; ?></div>
  </section>
</div>
