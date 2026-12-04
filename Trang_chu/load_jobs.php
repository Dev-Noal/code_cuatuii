<?php
$conn = new mysqli("localhost", "root", "", "job_search");

// check lỗi kết nối
if ($conn->connect_error) {
    die("Kết nối DB lỗi: " . $conn->connect_error);
}

// input
$keyword = $_GET['keyword'] ?? '';
$location = $_GET['location'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

$salary = $_GET['salary'] ?? '';
$experience = $_GET['experience'] ?? '';
$jobtype = $_GET['jobtype'] ?? '';

$limit = 12;
$offset = ($page - 1) * $limit;

// LIKE
$kw = "%$keyword%";

// ===== ĐỊA ĐIỂM =====
// work_area là chữ nhập tay (VD: "Ha Noi", "TP.HCM", "Hà Nội"...) nên
// một thành phố được tìm theo nhiều cách viết khác nhau.
$location_groups = [
    ['Hà Nội', 'Ha Noi', 'Hanoi'],
    ['Hồ Chí Minh', 'Ho Chi Minh', 'HCM', 'Sài Gòn', 'Sai Gon'],
    ['Đà Nẵng', 'Da Nang', 'Danang'],
    ['Quy Nhơn', 'Quy Nhon'],
];

$loc_terms = [$location];
$loc_key = mb_strtolower(trim($location), 'UTF-8');
foreach ($location_groups as $group) {
    foreach ($group as $name) {
        if (mb_strtolower($name, 'UTF-8') === $loc_key) {
            $loc_terms = $group;
            break 2;
        }
    }
}

// điều kiện
$params = [$kw];
$types = "s";
$loc_conds = [];
foreach ($loc_terms as $term) {
    $loc_conds[] = "work_area LIKE ?";
    $params[] = "%$term%";
    $types .= "s";
}
$where = "WHERE title LIKE ? AND (" . implode(" OR ", $loc_conds) . ")";

// ===== lọc lương =====
if (!empty($salary) && strpos($salary, "-") !== false) {
    list($min, $max) = explode("-", $salary);
    $min = (int)$min;
    $max = (int)$max;
    $where .= " AND salary BETWEEN ? AND ?";
    $params[] = $min;
    $params[] = $max;
    $types .= "ii";
}

// ===== lọc kinh nghiệm =====
if ($experience !== "") {
    $where .= " AND experience >= ?";
    $params[] = (int)$experience;
    $types .= "i";
}

// ===== lọc loại job =====
if ($jobtype !== "") {
    $where .= " AND job_type = ?";
    $params[] = $jobtype;
    $types .= "s";
}

//// ===== COUNT =====
$count_sql = "SELECT COUNT(*) as total FROM Cong_viec $where";
$count_stmt = $conn->prepare($count_sql);

if (!$count_stmt) {
    die("SQL COUNT lỗi: " . $conn->error);
}

$count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_rows = $count_result->fetch_assoc()['total'] ?? 0;

$total_pages = max(1, ceil($total_rows / $limit));

//// ===== DATA =====
// Xếp xen kẽ giữa các công ty: mỗi công ty hiện 1 việc trước, rồi mới tới việc thứ 2...
// (tránh cả hàng dài việc làm của cùng một công ty)
$data_sql_mix = "
    SELECT t.* FROM (
        SELECT Cong_viec.*, Nha_tuyen_dung.company_name, Nha_tuyen_dung.logo,
               ROW_NUMBER() OVER (PARTITION BY Cong_viec.employer_id ORDER BY Cong_viec.job_id DESC) AS rn
        FROM Cong_viec
        JOIN Nha_tuyen_dung 
        ON Cong_viec.employer_id = Nha_tuyen_dung.employer_id
        $where
    ) t
    ORDER BY t.rn ASC, t.job_id DESC
    LIMIT ? OFFSET ?
";

// Truy vấn thường (dùng nếu MySQL/MariaDB quá cũ, không có ROW_NUMBER)
$data_sql_plain = "
    SELECT Cong_viec.*, Nha_tuyen_dung.company_name, Nha_tuyen_dung.logo
    FROM Cong_viec
    JOIN Nha_tuyen_dung 
    ON Cong_viec.employer_id = Nha_tuyen_dung.employer_id
    $where
    ORDER BY Cong_viec.job_id DESC
    LIMIT ? OFFSET ?
";

try {
    $data_stmt = $conn->prepare($data_sql_mix);
} catch (Throwable $e) {
    $data_stmt = false;
}
if (!$data_stmt) {
    $data_stmt = $conn->prepare($data_sql_plain);
}

if (!$data_stmt) {
    die("SQL DATA lỗi: " . $conn->error);
}

// thêm limit + offset
$params_data = $params;
$params_data[] = $limit;
$params_data[] = $offset;

$types_data = $types . "ii";

$data_stmt->bind_param($types_data, ...$params_data);
$data_stmt->execute();
$result = $data_stmt->get_result();

//// ===== HTML =====
$jobs_html = "";

while ($row = $result->fetch_assoc()) {
    $id       = urlencode($row['job_id']);   // job_id là chuỗi (VD: JOB001) nên không ép kiểu int
    $logo     = htmlspecialchars($row['logo']);
    $title    = htmlspecialchars($row['title']);
    $company  = htmlspecialchars($row['company_name']);
    $area     = htmlspecialchars($row['work_area']);
    $salary_t = number_format($row['salary']) . " USD";

    $jobs_html .= "
<div class='job-card' onclick=\"window.location.href='../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id={$id}'\">
    <div class='job-logo'>
        <img src='images/{$logo}'>
    </div>

    <div class='job-info'>
        <h4>{$title}</h4>
        <div class='company-name'>{$company}</div>
        <div class='job-meta-pill'>
            <span>{$salary_t}</span>
            <span>{$area}</span>
        </div>
    </div>

    <div class='favorite'>❤</div>
</div>";
}

// nếu không có job
if ($jobs_html == "") {
    $jobs_html = "<p>Không có việc phù hợp</p>";
}

echo json_encode([
    "jobs" => $jobs_html,
    "total_pages" => $total_pages
]);
?>