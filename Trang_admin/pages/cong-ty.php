<?php
$id = (int)($_GET['edit'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pid = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? '';
    try {
        if ($do === 'save') {
            db()->prepare('UPDATE nha_tuyen_dung SET company_name=?, company_phone=?, company_email=?, company_address=?, website_url=? WHERE employer_id=?')
                ->execute([trim($_POST['company_name']), trim($_POST['company_phone']), trim($_POST['company_email']), trim($_POST['company_address']), trim($_POST['website_url']), $pid]);
            flash('Đã lưu thông tin công ty.');
            redirect('?page=cong-ty');
        } elseif ($do === 'delete') {
            // Xóa cả hồ sơ công ty lẫn tài khoản đăng nhập của công ty đó (nếu để lại, email vẫn bị giữ và không đăng ký lại được).
            $uid = (int)one('SELECT user_id FROM nha_tuyen_dung WHERE employer_id=?', [$pid]);
            db()->beginTransaction();
            db()->prepare('DELETE FROM nha_tuyen_dung WHERE employer_id=?')->execute([$pid]);
            if ($uid) db()->prepare("DELETE FROM tai_khoan WHERE user_id=? AND role='employer'")->execute([$uid]);
            db()->commit();
            flash('Đã xóa công ty và tài khoản đăng nhập của công ty.');
        }
    } catch (PDOException $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash($do === 'delete' ? 'Không xóa được vì công ty này còn dữ liệu liên quan (tin tuyển dụng, hồ sơ ứng tuyển). Hãy xóa hoặc đóng các tin trước.' : 'Lỗi: ' . $e->getMessage(), 'err');
    }
    redirect($_SERVER['REQUEST_URI']);
}

if ($id):
    $c = rows('SELECT * FROM nha_tuyen_dung WHERE employer_id=?', [$id])[0] ?? null;
    if (!$c) { echo '<h1>Không tìm thấy công ty</h1><p><a href="?page=cong-ty">Quay lại danh sách</a></p>'; return; }
?>
<div class="top"><div><h1>Sửa thông tin công ty</h1><p class="lead">Mã công ty #<?= (int)$c['employer_id'] ?></p></div><a class="btn ghost" href="?page=cong-ty">Quay lại danh sách</a></div>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= $id ?>">
  <div class="field"><label for="n">Tên công ty</label><input id="n" name="company_name" required value="<?= h($c['company_name']) ?>"></div>
  <div class="two">
    <div class="field"><label for="p">Số điện thoại</label><input id="p" name="company_phone" value="<?= h($c['company_phone'] ?? '') ?>"></div>
    <div class="field"><label for="e">Email</label><input id="e" type="email" name="company_email" value="<?= h($c['company_email'] ?? '') ?>"></div>
  </div>
  <div class="field"><label for="a">Địa chỉ</label><input id="a" name="company_address" value="<?= h($c['company_address'] ?? '') ?>"></div>
  <div class="field"><label for="w">Website</label><input id="w" name="website_url" value="<?= h($c['website_url'] ?? '') ?>"></div>
  <div><button>Lưu thay đổi</button></div>
</form>
<?php return; endif;

$q = trim($_GET['q'] ?? ''); $p = max(1, (int)($_GET['p'] ?? 1));
$w = $q !== '' ? 'WHERE n.company_name LIKE ?' : ''; $a = $q !== '' ? ["%$q%"] : [];
$total = (int)one("SELECT COUNT(*) FROM nha_tuyen_dung n $w", $a);
$list = rows("SELECT n.employer_id, n.company_name, n.company_phone, n.company_email, n.company_address,
  (SELECT COUNT(*) FROM cong_viec j WHERE j.employer_id=n.employer_id) AS jobs FROM nha_tuyen_dung n $w
  ORDER BY n.company_name LIMIT " . PER_PAGE . ' OFFSET ' . offset($p), $a);
?>
<div class="top"><div><h1>Công ty</h1><p class="lead"><?= number_format($total) ?> nhà tuyển dụng.</p></div></div>
<form class="filters" method="get"><input type="hidden" name="page" value="cong-ty">
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Tìm theo tên công ty" aria-label="Tìm công ty"><button>Tìm</button></form>
<div class="card wrap">
<?php if (!$list): ?><p class="empty">Không có công ty nào.</p><?php else: ?>
<table>
  <thead><tr><th>Công ty</th><th>Liên hệ</th><th>Tin đăng</th><th>Thao tác</th></tr></thead>
  <tbody>
  <?php foreach ($list as $r): ?>
    <tr>
      <td><strong><?= h($r['company_name']) ?></strong><br><span class="muted"><?= h($r['company_address']) ?></span></td>
      <td><?= h($r['company_phone']) ?><br><span class="muted"><?= h($r['company_email']) ?></span></td>
      <td><?= (int)$r['jobs'] ?></td>
      <td><div class="acts">
        <a class="btn ghost sm" href="?page=cong-ty&edit=<?= (int)$r['employer_id'] ?>">Sửa</a>
        <form method="post" onsubmit="return confirm('Xóa công ty và cả tài khoản đăng nhập của công ty này? Không thể hoàn tác.')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$r['employer_id'] ?>"><button class="danger sm">Xóa</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?= pager($total, $p) ?>