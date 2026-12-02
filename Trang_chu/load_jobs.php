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
$loc = "%$location%";

// điều kiện
$where = "WHERE title LIKE ? AND work_area LIKE ?";
$params = [$kw, $loc];
$types = "ss";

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
$data_sql = "
    SELECT Cong_viec.*, Nha_tuyen_dung.company_name, Nha_tuyen_dung.logo
    FROM Cong_viec
    JOIN Nha_tuyen_dung 
    ON Cong_viec.employer_id = Nha_tuyen_dung.employer_id
    $where
    LIMIT ? OFFSET ?
";

$data_stmt = $conn->prepare($data_sql);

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
   $jobs_html .= "
<div class='job-card' onclick=\"window.location.href='../Chi_tiet_viec_lam/Chi_tiet_viec_lam.php?id={$row['job_id']}'\">
    <div class='job-logo'>
        <img src='images/{$row['logo']}'>
    </div>

    <div class='job-info'>
        <h4>{$row['title']}</h4>
        <div class='company-name'>{$row['company_name']}</div>
        <div class='job-meta-pill'>
           <span> " . number_format($row['salary']) . "</span>
           <span class='divider'></span>
           <span> {$row['work_area']}</span>
        </div>
    </div>

    <div class='favorite'>
        ❤
    </div>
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