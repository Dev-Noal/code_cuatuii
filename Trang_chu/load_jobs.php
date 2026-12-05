<?php
header('Content-Type: application/json; charset=utf-8');

// ================= KẾT NỐI MYSQL (XAMPP) =================
// Mặc định XAMPP: user = root, mật khẩu rỗng. Đổi DB_NAME cho đúng tên database bạn đã import vào phpMyAdmin.
const DB_HOST = 'localhost';
const DB_NAME = 'ViecLamTot';
const DB_USER = 'root';
const DB_PASS = '';

// true: hiện nội dung lỗi để dễ sửa khi làm bài. Đổi thành false khi nộp.
const DEBUG = true;

function get_pdo()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Thoát ký tự đặc biệt của LIKE trong MySQL (mặc định dùng dấu \ làm ký tự escape)
function like_escape($s)
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

// 6175000 -> "6,2"   |   13000000 -> "13"
function fmt_trieu($n)
{
    $s = number_format(((float)$n) / 1000000, 1, ',', '.');
    $s = rtrim($s, '0');
    return rtrim($s, ',');
}

function salary_text($min, $max, $cur)
{
    $has_min = $min !== null && (float)$min > 0;
    $has_max = $max !== null && (float)$max > 0;
    $cur = strtoupper(trim((string)$cur));

    if (!$has_min && !$has_max) return 'Thỏa thuận';

    if ($cur === 'VND' || $cur === '') {
        if ($has_min && $has_max) return fmt_trieu($min) . ' - ' . fmt_trieu($max) . ' triệu';
        if ($has_min) return 'Từ ' . fmt_trieu($min) . ' triệu';
        return 'Đến ' . fmt_trieu($max) . ' triệu';
    }

    if ($has_min && $has_max) return number_format((float)$min) . ' - ' . number_format((float)$max) . ' ' . $cur;
    if ($has_min) return 'Từ ' . number_format((float)$min) . ' ' . $cur;
    return 'Đến ' . number_format((float)$max) . ' ' . $cur;
}

try {
    $pdo = get_pdo();

    // ================= INPUT =================
    $keyword  = trim($_GET['keyword']  ?? '');
    $location = trim($_GET['location'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $jobtype  = trim($_GET['jobtype']  ?? '');
    $salary   = trim($_GET['salary']   ?? '');
    $page     = max(1, (int)($_GET['page'] ?? 1));

    $limit = 12;

    // ================= ĐỊA ĐIỂM =================
    // work_location là chữ nhập tay (VD: "TP. Hồ Chí Minh", "Quy Nhơn, Bình Định")
    // nên một thành phố được tìm theo nhiều cách viết.
    $location_groups = [
        ['Hà Nội', 'Ha Noi', 'Hanoi'],
        ['Hồ Chí Minh', 'Ho Chi Minh', 'HCM', 'Sài Gòn', 'Sai Gon'],
        ['Đà Nẵng', 'Da Nang', 'Danang'],
        ['Quy Nhơn', 'Quy Nhon'],
    ];

    // ================= ĐIỀU KIỆN =================
    // Chỉ hiện tin đang tuyển (published) và chưa quá hạn nộp.
    $where  = ["j.job_status = 'published'", "(j.deadline IS NULL OR j.deadline >= CURDATE())"];
    $params = [];

    // Từ khóa: tìm theo tên vị trí hoặc tên công ty
    if ($keyword !== '') {
        $where[] = "(j.title LIKE :kw1 OR n.company_name LIKE :kw2)";
        $params[':kw1'] = '%' . like_escape($keyword) . '%';
        $params[':kw2'] = '%' . like_escape($keyword) . '%';
    }

    // Địa điểm
    if ($location !== '') {
        $loc_terms = [$location];
        $loc_key = mb_strtolower($location, 'UTF-8');
        foreach ($location_groups as $group) {
            foreach ($group as $name) {
                if (mb_strtolower($name, 'UTF-8') === $loc_key) {
                    $loc_terms = $group;
                    break 2;
                }
            }
        }
        $loc_conds = [];
        foreach ($loc_terms as $i => $term) {
            $loc_conds[] = "j.work_location LIKE :loc{$i}";
            $params[":loc{$i}"] = '%' . like_escape($term) . '%';
        }
        $where[] = '(' . implode(' OR ', $loc_conds) . ')';
    }

    // Danh mục nghề (bảng danh_muc_nghe)
    if ($category !== '') {
        $where[] = 'dm.category_name = :cat';
        $params[':cat'] = $category;
    }

    // Loại công việc (bảng loai_hinh_lam_viec): Toàn thời gian, Bán thời gian, Thực tập, Hợp đồng
    if ($jobtype !== '') {
        $where[] = 'lh.work_type_name = :wt';
        $params[':wt'] = $jobtype;
    }

    // Mức lương (VND/tháng), dạng "min-max". Tin được tính nếu khoảng lương của tin giao với khoảng chọn.
    if ($salary !== '' && strpos($salary, '-') !== false) {
        list($smin, $smax) = array_map('floatval', explode('-', $salary, 2));
        $where[] = '(j.salary_max IS NULL OR j.salary_max >= :smin) AND (j.salary_min IS NULL OR j.salary_min <= :smax)';
        $params[':smin'] = $smin;
        $params[':smax'] = $smax;
    }

    $from = "FROM cong_viec j
             JOIN nha_tuyen_dung n      ON n.employer_id  = j.employer_id
             JOIN danh_muc_nghe dm      ON dm.category_id = j.category_id
             JOIN loai_hinh_lam_viec lh ON lh.work_type_id = j.work_type_id
             WHERE " . implode(' AND ', $where);

    // ================= ĐẾM =================
    $count_stmt = $pdo->prepare("SELECT COUNT(*) AS total $from");
    $count_stmt->execute($params);
    $total_rows  = (int)$count_stmt->fetch()['total'];
    $total_pages = max(1, (int)ceil($total_rows / $limit));

    if ($page > $total_pages) $page = $total_pages;
    $offset = ($page - 1) * $limit;

    // ================= DỮ LIỆU =================
    // Xếp xen kẽ giữa các công ty: mỗi công ty hiện 1 việc trước, rồi mới tới việc thứ 2...
    // (ROW_NUMBER cần MySQL 8+ hoặc MariaDB 10.2+; XAMPP bản mới đều có)
    $data_sql = "
        SELECT t.* FROM (
            SELECT j.job_id, j.title, j.salary_min, j.salary_max, j.salary_currency, j.work_location,
                   n.company_name, n.logo_path, lh.work_type_name,
                   ROW_NUMBER() OVER (PARTITION BY j.employer_id ORDER BY j.job_id DESC) AS rn
            $from
        ) t
        ORDER BY t.rn ASC, t.job_id DESC
        LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

    $data_stmt = $pdo->prepare($data_sql);
    $data_stmt->execute($params);
    $rows = $data_stmt->fetchAll();

    // ================= HTML =================
    $logo_dir  = __DIR__ . '/images/';
    $jobs_html = '';

    foreach ($rows as $row) {
        $id       = (int)$row['job_id'];
        $title    = h($row['title']);
        $company  = h($row['company_name']);
        $area     = h($row['work_location']);
        $type     = h($row['work_type_name']);
        $salary_t = h(salary_text($row['salary_min'], $row['salary_max'], $row['salary_currency']));

        // Logo: có file trong Trang_chu/images thì dùng, không có thì hiện chữ cái đầu của công ty
        $logo_file = trim((string)$row['logo_path']) !== '' ? basename($row['logo_path']) : '';
        if ($logo_file !== '' && is_file($logo_dir . $logo_file)) {
            $logo_html = "<img src='images/" . rawurlencode($logo_file) . "' alt=''>";
        } else {
            $initial   = mb_strtoupper(mb_substr((string)$row['company_name'], 0, 1, 'UTF-8'), 'UTF-8');
            $logo_html = "<span class='logo-letter'>" . h($initial) . "</span>";
        }

        $jobs_html .= "
<div class='job-card' onclick=\"window.location.href='../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id={$id}'\">
    <div class='job-logo'>{$logo_html}</div>

    <div class='job-info'>
        <h4>{$title}</h4>
        <div class='company-name'>{$company}</div>
        <div class='job-meta-pill'>
            <span>{$salary_t}</span>
            <span>{$area}</span>
            <span>{$type}</span>
        </div>
    </div>

    <div class='favorite'>❤</div>
</div>";
    }

    if ($jobs_html === '') {
        $jobs_html = '<p>Không có việc phù hợp</p>';
    }

    echo json_encode([
        'jobs'        => $jobs_html,
        'total_pages' => $total_pages,
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    $msg = DEBUG ? 'Lỗi: ' . $e->getMessage() : 'Không tải được danh sách việc làm.';
    echo json_encode([
        'jobs'        => '<p>' . h($msg) . '</p>',
        'total_pages' => 1,
    ], JSON_UNESCAPED_UNICODE);
}