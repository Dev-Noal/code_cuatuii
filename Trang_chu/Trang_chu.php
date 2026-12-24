<?php
session_start();

// Lấy tên + ảnh đại diện mới nhất từ DB (bảng ho_so_ung_vien) để header luôn khớp với trang Hồ sơ cá nhân
$hdr_name   = $_SESSION['fullname'] ?? ($_SESSION['username'] ?? '');
$hdr_avatar = 'images/avartar.png';   // ảnh mặc định

if (isset($_SESSION['username']) || isset($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/../Trang_nguoi_dung/db_moi.php';
        $pdo_hdr = get_pdo();

        if (isset($_SESSION['user_id']) && ctype_digit((string)$_SESSION['user_id'])) {
            $st = $pdo_hdr->prepare('SELECT h.full_name, h.avatar_path FROM ho_so_ung_vien h WHERE h.user_id = ?');
            $st->execute([(int)$_SESSION['user_id']]);
        } else {
            $st = $pdo_hdr->prepare('SELECT h.full_name, h.avatar_path FROM ho_so_ung_vien h
                                     JOIN tai_khoan t ON t.user_id = h.user_id WHERE t.username = ?');
            $st->execute([$_SESSION['username']]);
        }
        $row = $st->fetch();
        if ($row) {
            if (!empty($row['full_name'])) {
                $hdr_name = $row['full_name'];
                $_SESSION['fullname'] = $row['full_name'];
            }
            // avatar_path lưu dạng "uploads/avatars/xxx.jpg" (tính từ thư mục Trang_nguoi_dung)
            $rel = ltrim(str_replace('\\', '/', trim((string)$row['avatar_path'])), '/');
            if ($rel !== '' && strpos($rel, '..') === false
                && is_file(__DIR__ . '/../Trang_nguoi_dung/' . $rel)) {
                $hdr_avatar = '../Trang_nguoi_dung/' . $rel;
            }
        }
    } catch (Throwable $e) {
        // lỗi DB thì giữ ảnh mặc định, không làm hỏng trang chủ
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc Làm Tốt - Tìm việc làm nhanh, uy tín</title>
    <link rel="stylesheet" href="Trang_chu.css">
    <link rel="stylesheet" href="Trang_chu_them.css">
    <style>
        /* Nút thông báo + tin nhắn trên thanh header */
        .user-menu .icon-btn {
            display: inline-flex !important; align-items: center; justify-content: center;
            width: 44px !important; height: 44px !important; padding: 0 !important;
            border-radius: 50% !important; background: #f1f5f9 !important; color: #1B435B !important;
            border: 1px solid #e2e8f0 !important; box-shadow: none !important;
            text-decoration: none; transition: .25s;
        }
        .user-menu .icon-btn:hover {
            background: #1B435B !important; color: #fff !important; border-color: #1B435B !important;
            transform: translateY(-2px); box-shadow: 0 8px 18px rgba(27, 67, 91, .28) !important;
        }
        .user-menu .icon-btn svg { display: block; }
    </style>
</head>
<body>

    <!-- ================= HEADER ================= -->
    <header class="header">
        <div class="left">
            <a href="Trang_chu.php" class="brand">
                <img src="images/logo.png" alt="Việc Làm Tốt">
            </a>

            <div class="navbar">
                <div class="nav-item">
                    Công cụ <span>▼</span>
                    <div class="dropdown">
                        <div>Viết CV</div>
                        <div>Tính lương</div>
                        <div>So sánh lương</div>
                    </div>
                </div>

                <div class="nav-item">
                    Việc làm <span>▼</span>
                    <div class="dropdown">
                        <div>Việc làm IT</div>
                        <div>Việc làm Marketing</div>
                        <div>Việc làm Part-time</div>
                    </div>
                </div>

                <div class="nav-item">
                    Cẩm nang nghề nghiệp <span>▼</span>
                    <div class="dropdown">
                        <div>Phỏng vấn</div>
                        <div>CV & Portfolio</div>
                        <div>Kỹ năng mềm</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="auth-buttons">
        <?php if(isset($_SESSION['username'])){ ?>

            <!-- Đã đăng nhập -->
            <div class="user-menu">
                <a href="#" class="icon-btn" title="Thông báo" aria-label="Thông báo"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></a>
                <a href="#" class="icon-btn" title="Tin nhắn" aria-label="Tin nhắn"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.7-.8L3 21l1.9-5.1A8.4 8.4 0 1 1 21 11.5z"/></svg></a>

                <div class="profile-box">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="<?php echo htmlspecialchars($hdr_avatar); ?>" class="avatar" alt="" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                        <span style="color: #1B435B; font-weight: 600; font-size: 14px;"><?php echo htmlspecialchars($hdr_name); ?></span>
                    </div>
                    <span class="arrow">▼</span>
                    <div class="dropdown-menu">
                        <?php if (($_SESSION['user_type'] ?? '') === 'employer'): ?>
                            <a href="../Trang_nha_tuyen_dung/index.php">Bảng điều khiển</a>
                            <a href="../Trang_nha_tuyen_dung/index.php?tab=ung-vien">Hồ sơ ứng viên</a>
                            <a href="../Trang_nha_tuyen_dung/index.php?tab=cong-ty">Hồ sơ công ty</a>
                            <a href="../Trang_nha_tuyen_dung/logout.php" class="logout-btn">Đăng xuất</a>
                        <?php else: ?>
                            <a href="../Trang_nguoi_dung/hosocanhan.php">Hồ sơ cá nhân</a>
                            <a href="../Trang_nguoi_dung/cv.php">CV của tôi</a>
                            <a href="../Trang_nguoi_dung/vieclamdaungtuyen.php">Việc đã ứng tuyển</a>
                            <a href="../sign_in/log_out.php" class="logout-btn">Đăng xuất</a>
                        <?php endif ?>
                    </div>
                </div>
            </div>

        <?php }else{ ?>

            <!-- Chưa đăng nhập -->
            <a href="../sign_in/register.php" class="register-box">Đăng ký</a>
            <a href="../sign_in/index.php" class="login-box">Đăng nhập</a>

        <?php } ?>
            <a href="../Trang_nha_tuyen_dung/index.php" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
        </div>
    </header>

    <!-- ================= HERO ================= -->
    <section class="hero">
        <svg class="hero-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,50 C240,100 480,10 720,40 C960,70 1200,100 1440,45 L1440,90 L0,90 Z" fill="#f3f6f8"/></svg>
        <div class="hero-inner">
            <div class="hero-text">
                <span class="hero-badge"><i></i> Hàng nghìn cơ hội việc làm đang chờ bạn</span>
                <h1>Tìm việc làm <em>mơ ước</em><br>Xây dựng sự nghiệp vững chắc</h1>
                <p class="hero-sub">Kết nối trực tiếp với các nhà tuyển dụng uy tín. Tạo CV, tìm việc và ứng tuyển chỉ trong vài phút.</p>

                <form method="GET" action="../Trang_tim_kiem_viec_lam/index.php" class="search-box">
                    <input type="text" name="keyword" placeholder="Vị trí tuyển dụng, Tên công ty">
                    <div class="divider"></div>
                    <input type="text" name="location" placeholder="Địa điểm">
                    <button type="submit" class="search-btn">
                        <img src="images/search_24dp_1F1F1F_FILL0_wght400_GRAD0_opsz24.png" alt="">
                        Tìm Kiếm
                    </button>
                </form>

                <div class="hero-tags">
                    <span>Phổ biến:</span>
                    <button type="button" onclick="selectCategory('Công nghệ thông tin')">IT</button>
                    <button type="button" onclick="selectCategory('Marketing - Truyền thông')">Marketing</button>
                    <button type="button" onclick="selectCategory('Kế toán - Tài chính')">Kế toán</button>
                    <button type="button" onclick="selectCategory('Kinh doanh - Bán hàng')">Kinh doanh</button>
                    <button type="button" onclick="selectCategory('Thiết kế - Sáng tạo')">Thiết kế</button>
                </div>

                <div class="hero-stats">
                    <div><b>10.000+</b><span>Việc làm</span></div>
                    <div><b>2.500+</b><span>Nhà tuyển dụng</span></div>
                    <div><b>1 triệu+</b><span>Ứng viên</span></div>
                </div>
            </div>

            <div class="hero-art">
                <img src="images/banner_2.png" alt="Tìm việc cùng Việc Làm Tốt">
                <span class="glass-chip c1">💰 Lương hấp dẫn</span>
                <span class="glass-chip c2">⚡ Ứng tuyển nhanh</span>
                <span class="glass-chip c3">✅ Nhà tuyển dụng xác thực</span>
            </div>
        </div>
    </section>

    <!-- ================= 3 THẺ CHỨC NĂNG ================= -->
    <div class="cards reveal">

        <!-- Danh mục nghề nghiệp -->
        <div class="card category-card">
            <div class="card-head">
                <h3>Danh Mục Nghề Nghiệp</h3>
                <p>Chọn ngành nghề bạn quan tâm để xem việc làm phù hợp</p>
            </div>

            <div class="category-list" id="category-list">
                <!-- JS sẽ render -->
            </div>

            <hr class="card-divider1">

            <div class="card-footer">
                <span id="category-page">Trang 1/1</span>
                <div class="nav-group">
                    <button id="prevCategoryBtn" class="nav-btn left" onclick="prevCategory()"></button>
                    <button id="nextCategoryBtn" class="nav-btn right" onclick="nextCategory()"></button>
                </div>
            </div>
        </div>

        <!-- Tạo CV -->
        <div class="card promo-card cv-card">
            <div class="promo-body">
                <span class="promo-tag">📄 Dành cho ứng viên</span>
                <h3>Tạo CV chuyên nghiệp</h3>
                <p>Chỉ mất 5 phút để tạo CV ấn tượng và ứng tuyển ngay.</p>
                <a href="../Trang_nguoi_dung/cv.php" class="start-btn green">Bắt đầu ngay →</a>
            </div>
            <div class="promo-art">
                <div class="paper back"></div>
                <div class="paper front">
                    <div class="row"><div class="ava"></div><div style="flex:1"><div class="ln dark w90"></div><div class="ln w70" style="margin:0"></div></div></div>
                    <div class="ln w90"></div><div class="ln w70"></div><div class="ln w90"></div><div class="ln w50"></div>
                    <div class="chips"><i></i><i></i><i></i></div>
                </div>
                <div class="float-badge">✓ CV hoàn thành</div>
            </div>
        </div>

        <!-- Đăng tin tuyển dụng -->
        <div class="card promo-card recruit-card">
            <div class="promo-body">
                <span class="promo-tag">🏢 Dành cho nhà tuyển dụng</span>
                <h3>Đăng tin tuyển dụng</h3>
                <p>Tiếp cận hơn 1 triệu ứng viên tiềm năng mỗi tháng.</p>
                <a href="../Trang_nha_tuyen_dung/index.php" class="start-btn purple">Đăng tin ngay →</a>
            </div>
            <div class="promo-art">
                <div class="panel">
                    <div class="cand"><div class="ava"></div><div class="meta"><i></i><i></i></div><i class="ok">✓</i></div>
                    <div class="cand"><div class="ava"></div><div class="meta"><i></i><i></i></div><i class="ok">✓</i></div>
                    <div class="cand"><div class="ava"></div><div class="meta"><i></i><i></i></div><i class="ok wait">…</i></div>
                </div>
                <div class="float-badge orange">+12 ứng viên mới</div>
            </div>
        </div>

    </div>

    <!-- ================= VIỆC LÀM NỔI BẬT ================= -->
    <section class="section reveal" id="jobs">

        <div class="job-header">
            <div>
                <h2>Việc làm nổi bật</h2>
                <p class="section-sub">Cơ hội mới nhất từ các nhà tuyển dụng hàng đầu</p>
            </div>

            <div class="pagination">
                <button id="prevBtn" class="nav-btn left"></button>
                <span class="page-box" id="page-info">Trang 1/1</span>
                <button id="nextBtn" class="nav-btn right"></button>
            </div>
        </div>

        <div class="filter-container">
            <div class="filter-menu">
                <button class="menu" onclick="toggleMenu()">
                    ☰ Lọc theo: <span id="filter-title">Mức lương</span> ▼
                </button>

                <div id="menu-dropdown" class="menu-dropdown">
                    <div onclick="changeFilterType('salary', event)">Mức lương</div>
                    <div onclick="changeFilterType('location', event)">Địa điểm</div>
                    <div onclick="changeFilterType('jobtype', event)">Loại công việc</div>
                </div>
            </div>

            <div id="filter-options"></div>

            <!-- Nhãn danh mục đang chọn (JS hiện khi bấm vào một danh mục) -->
            <div id="active-category" class="active-cat" style="display:none"></div>
        </div>

        <div class="job-grid" id="job-list">
            <!-- job sẽ load ở đây -->
        </div>
    </section>

    <!-- ================= VIỆC LÀM THEO ĐỊA ĐIỂM ================= -->
    <section class="section reveal">
        <div class="section-head">
            <span class="eyebrow">Khám phá</span>
            <h2>Việc làm theo địa điểm</h2>
        </div>

        <div class="loc-grid">
            <div class="loc-card l1" data-emoji="🏙️" onclick="selectLocation('Hà Nội')"><h3>Hà Nội</h3><span>Xem việc làm →</span></div>
            <div class="loc-card l2" data-emoji="🌆" onclick="selectLocation('Hồ Chí Minh')"><h3>Hồ Chí Minh</h3><span>Xem việc làm →</span></div>
            <div class="loc-card l3" data-emoji="🌉" onclick="selectLocation('Đà Nẵng')"><h3>Đà Nẵng</h3><span>Xem việc làm →</span></div>
            <div class="loc-card l4" data-emoji="🏖️" onclick="selectLocation('Quy Nhơn')"><h3>Quy Nhơn</h3><span>Xem việc làm →</span></div>
        </div>
    </section>

    <!-- ================= CÁCH HOẠT ĐỘNG ================= -->
    <section class="section reveal">
        <div class="section-head">
            <span class="eyebrow">Đơn giản & nhanh chóng</span>
            <h2>Tìm việc chỉ với 3 bước</h2>
        </div>

        <div class="steps">
            <div class="step">
                <div class="step-num">1</div>
                <h3>Tạo hồ sơ & CV</h3>
                <p>Đăng ký tài khoản và tạo CV chuyên nghiệp chỉ trong 5 phút.</p>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <h3>Tìm việc phù hợp</h3>
                <p>Tìm kiếm và lọc theo mức lương, loại công việc, địa điểm bạn mong muốn.</p>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <h3>Ứng tuyển ngay</h3>
                <p>Gửi hồ sơ trực tiếp đến nhà tuyển dụng và theo dõi kết quả.</p>
            </div>
        </div>
    </section>

    <!-- ================= TẠI SAO CHỌN CHÚNG TÔI ================= -->
    <section class="section why-us reveal">
        <div class="section-head">
            <span class="eyebrow">Lợi ích</span>
            <h2>Tại sao chọn chúng tôi</h2>
        </div>

        <div class="why-list">
            <div class="why-card">
                <div class="why-icon"><img src="images/bao_ve.png" alt=""></div>
                <h3>Việc làm uy tín</h3>
                <p>Hàng nghìn cơ hội việc làm chất lượng từ các doanh nghiệp đã được xác thực thông tin rõ ràng</p>
            </div>

            <div class="why-card">
                <div class="why-icon"><img src="images/bong_den.png" alt=""></div>
                <h3>Gợi ý thông minh</h3>
                <p>Hệ thống đề xuất việc làm phù hợp dựa trên kỹ năng, kinh nghiệm và mong muốn của bạn</p>
            </div>

            <div class="why-card">
                <div class="why-icon"><img src="images/cong_ty.png" alt=""></div>
                <h3>Nhà tuyển dụng hàng đầu</h3>
                <p>Kết nối trực tiếp với các công ty lớn, môi trường chuyên nghiệp và cơ hội phát triển</p>
            </div>
        </div>
    </section>

    <!-- ================= ĐỐI TÁC ================= -->
    <section class="section partners reveal">
        <div class="section-head">
            <span class="eyebrow">Được tin tưởng bởi</span>
            <h2>Đối Tác</h2>
        </div>

        <div class="partner-logos">
            <div class="partner-placeholder"><img src="images/Vinamilk_logo.jpg" alt="Vinamilk"></div>
            <div class="partner-placeholder"><img src="images/lazada_logo.jpg" alt="Lazada"></div>
            <div class="partner-placeholder"><img src="images/shoppe.png" alt="Shopee"></div>
            <div class="partner-placeholder"><img src="images/VNG.png" alt="VNG"></div>
            <div class="partner-placeholder"><img src="images/tiki_logo.png" alt="Tiki"></div>
            <div class="partner-placeholder"><img src="images/grab_logo.jpg" alt="Grab"></div>
        </div>
    </section>

    <!-- ================= CTA ================= -->
    <section class="cta reveal">
        <div class="cta-box">
            <div>
                <h2>Sẵn sàng cho bước tiến tiếp theo?</h2>
                <p>Tham gia cùng hàng nghìn ứng viên và nhà tuyển dụng trên Việc Làm Tốt.</p>
            </div>
            <div class="cta-actions">
                <a href="../sign_in/register.php" class="btn-light">Tạo tài khoản miễn phí</a>
                <a href="../Trang_nha_tuyen_dung/index.php" class="btn-outline">Dành cho nhà tuyển dụng</a>
            </div>
        </div>
    </section>

    <!-- ================= FOOTER ================= -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-about">
                <img src="images/logo.png" alt="Việc Làm Tốt">
                <p>Nền tảng tìm kiếm việc làm hàng đầu</p>
            </div>

            <div class="footer-links">
                <h4>Về chúng tôi</h4>
                <ul>
                    <li><a href="#">Giới thiệu</a></li>
                    <li><a href="#">Điều khoản</a></li>
                    <li><a href="#">Bảo mật</a></li>
                </ul>
            </div>

            <div class="footer-links">
                <h4>Liên hệ</h4>
                <ul>
                    <li><span class="icon-placeholder-small"><img src="images/phone.png" alt=""></span> 0353550454</li>
                    <li><span class="icon-placeholder-small"><img src="images/mail.png" alt=""></span> muongnguyen56@gmail.com</li>
                    <li><span class="icon-placeholder-small"><img src="images/map.png" alt=""></span> 170 An Dương Vương, TP. Quy Nhơn, Bình Định</li>
                </ul>
            </div>

            <div class="footer-media">
                <img src="images/mxh.png" alt="Mạng xã hội">
            </div>
        </div>

        <div class="copyright">
            © 2026 ViecLamTot. Build your career with us 🚀
        </div>
    </footer>

<button class="to-top" id="toTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Lên đầu trang">↑</button>

<script>
document.documentElement.classList.add("js");
let currentPage = 1;
let totalPages = 1;

let currentFilterType = "salary";

// Danh mục đang chọn (tên trong bảng danh_muc_nghe). Rỗng = tất cả
let currentCategory = "";

// ================= FILTER =================
let filters = {
    salary: "",
    location: "",
    jobtype: ""
};

// Lương tính theo VND/tháng (cột salary_min, salary_max)
const filterData = {
    salary: [
        { label: "Tất cả", value: "" },
        { label: "Dưới 5 triệu", value: "0-5000000" },
        { label: "5 - 10 triệu", value: "5000000-10000000" },
        { label: "10 - 20 triệu", value: "10000000-20000000" },
        { label: "Trên 20 triệu", value: "20000000-999999999" }
    ],
    location: [
        { label: "Tất cả", value: "" },
        { label: "Hà Nội", value: "Hà Nội" },
        { label: "Hồ Chí Minh", value: "Hồ Chí Minh" },
        { label: "Đà Nẵng", value: "Đà Nẵng" },
        { label: "Quy Nhơn", value: "Quy Nhơn" },
        { label: "Nha Trang", value: "Nha Trang" },
        { label: "Đà Lạt", value: "Đà Lạt" },
        { label: "Cần Thơ", value: "Cần Thơ" },
        { label: "Hải Phòng", value: "Hải Phòng" },
        { label: "Huế", value: "Huế" },
        { label: "Bình Dương", value: "Bình Dương" },
        { label: "Buôn Ma Thuột", value: "Buôn Ma Thuột" },
        { label: "Gia Nghĩa", value: "Gia Nghĩa" }
    ],
    // Giá trị trùng với work_type_name trong bảng loai_hinh_lam_viec
    jobtype: [
        { label: "Tất cả", value: "" },
        { label: "Toàn thời gian", value: "Toàn thời gian" },
        { label: "Bán thời gian", value: "Bán thời gian" },
        { label: "Thực tập", value: "Thực tập" },
        { label: "Hợp đồng", value: "Hợp đồng" }
    ]
};

// ================= CATEGORY =================
// Trùng với category_name trong bảng danh_muc_nghe
let categories = [
    "Công nghệ thông tin", "Marketing - Truyền thông", "Kinh doanh - Bán hàng",
    "Kế toán - Tài chính", "Nhân sự - Hành chính", "Thiết kế - Sáng tạo",
    "Giáo dục - Đào tạo", "Du lịch - Nhà hàng - Khách sạn", "Vận tải - Logistics",
    "Kỹ thuật - Sản xuất", "Y tế - Dược phẩm", "Xây dựng - Kiến trúc",
    "Nông nghiệp - Môi trường", "Thương mại điện tử", "Chăm sóc khách hàng"
];

const catColors = [
    ["#e0f2fe", "#bae6fd"], ["#dcfce7", "#bbf7d0"], ["#fef3c7", "#fde68a"],
    ["#fce7f3", "#fbcfe8"], ["#ede9fe", "#ddd6fe"], ["#ffedd5", "#fed7aa"]
];

let categoryPage = 1;
let categoryPerPage = 6;

const categoryIcons = {
    "Công nghệ thông tin": "💻", "Marketing - Truyền thông": "📣", "Kinh doanh - Bán hàng": "💼",
    "Kế toán - Tài chính": "🧮", "Nhân sự - Hành chính": "👥", "Thiết kế - Sáng tạo": "🎨",
    "Giáo dục - Đào tạo": "🎓", "Du lịch - Nhà hàng - Khách sạn": "✈️", "Vận tải - Logistics": "🚚",
    "Kỹ thuật - Sản xuất": "🏭", "Y tế - Dược phẩm": "🩺", "Xây dựng - Kiến trúc": "🏗️",
    "Nông nghiệp - Môi trường": "🌱", "Thương mại điện tử": "🛒", "Chăm sóc khách hàng": "🎧"
};

// ================= LOAD JOB =================
function loadJobs(page) {
    let keyword = document.querySelector("input[name='keyword']")?.value || "";
    let locationInput = document.querySelector("input[name='location']")?.value || "";

    let finalLocation = filters.location !== "" ? filters.location : locationInput;

    let url = `load_jobs.php?page=${page}`
        + `&keyword=${encodeURIComponent(keyword)}`
        + `&location=${encodeURIComponent(finalLocation)}`
        + `&category=${encodeURIComponent(currentCategory)}`
        + `&salary=${encodeURIComponent(filters.salary)}`
        + `&jobtype=${encodeURIComponent(filters.jobtype)}`;

    fetch(url)
        .then(res => res.text())
        .then(text => {
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                // server trả về lỗi PHP/SQL (không phải JSON) → hiện ra để dễ sửa
                const box = document.createElement("div");
                box.textContent = text.substring(0, 400);
                document.getElementById("job-list").innerHTML =
                    "<p><b>Lỗi tải việc làm từ server:</b><br>" + box.innerHTML + "</p>";
                return;
            }

            document.getElementById("job-list").innerHTML = data.jobs || "";

            currentPage = page;
            totalPages = data.total_pages || 1;

            document.getElementById("page-info").innerText =
                `Trang ${currentPage}/${totalPages}`;

            document.getElementById("prevBtn").disabled = currentPage === 1;
            document.getElementById("nextBtn").disabled = currentPage === totalPages;
        })
        .catch(err => {
            document.getElementById("job-list").innerHTML =
                "<p>Không kết nối được tới server (load_jobs.php).</p>";
        });
}

// ================= PAGINATION =================
function nextPage() {
    if (currentPage < totalPages) loadJobs(currentPage + 1);
}

function prevPage() {
    if (currentPage > 1) loadJobs(currentPage - 1);
}

// ================= FILTER =================
// Chỉ áp dụng MỘT bộ lọc tại một thời điểm (tránh các điều kiện chồng nhau)
function resetFilters() {
    Object.keys(filters).forEach(k => filters[k] = "");
}

const filterNames = {
    salary: "Mức lương",
    location: "Địa điểm",
    jobtype: "Loại công việc"
};

function markMenuItem(type) {
    const order = ["salary", "location", "jobtype"];
    document.querySelectorAll("#menu-dropdown div").forEach((el, i) => {
        el.classList.toggle("active", order[i] === type);
    });
}

function changeFilterType(type, event) {
    currentFilterType = type;
    resetFilters();                       // bỏ lọc của loại trước

    markMenuItem(type);
    document.getElementById("filter-title").innerText = filterNames[type];
    renderFilterOptions();

    document.getElementById("menu-dropdown").classList.remove("show");
    loadJobs(1);
}

function renderFilterOptions() {
    let container = document.getElementById("filter-options");
    let html = "";

    filterData[currentFilterType].forEach(item => {
        const isActive = filters[currentFilterType] === item.value ? "active" : "";
        html += `
            <button class="filter-btn ${isActive}"
                onclick="selectFilter('${currentFilterType}', '${item.value}', this)">
                ${item.label}
            </button>
        `;
    });

    container.innerHTML = html;
}

function selectFilter(type, value, el) {
    document.querySelectorAll("#filter-options .filter-btn")
        .forEach(btn => btn.classList.remove("active"));

    el.classList.add("active");

    resetFilters();                       // xoá các bộ lọc khác
    filters[type] = value;

    currentPage = 1;
    totalPages = 1;

    loadJobs(1);
}

// ================= MENU =================
function toggleMenu() {
    const menu = document.getElementById("menu-dropdown");
    menu.classList.toggle("show");
}

// ================= CATEGORY =================
function renderCategories() {
    let start = (categoryPage - 1) * categoryPerPage;
    let end = start + categoryPerPage;

    let currentItems = categories.slice(start, end);

    let html = "";
    currentItems.forEach((item, i) => {
        const c = catColors[(start + i) % catColors.length];
        html += `<p onclick="selectCategory('${item}')"><span class="cat-ico" style="--c1:${c[0]};--c2:${c[1]}">${categoryIcons[item] || "📁"}</span>${item}</p>`;
    });

    document.getElementById("category-list").innerHTML = html;

    let totalPages = Math.ceil(categories.length / categoryPerPage);

    document.getElementById("category-page").innerText =
        `${categoryPage}/${totalPages}`;

    document.getElementById("prevCategoryBtn").disabled = categoryPage === 1;
    document.getElementById("nextCategoryBtn").disabled = categoryPage === totalPages;
}

function nextCategory() {
    let totalPages = Math.ceil(categories.length / categoryPerPage);
    if (categoryPage < totalPages) {
        categoryPage++;
        renderCategories();
    }
}

function prevCategory() {
    if (categoryPage > 1) {
        categoryPage--;
        renderCategories();
    }
}

// Hiện / ẩn nhãn "Danh mục: ..." cạnh bộ lọc
function showActiveCategory() {
    const box = document.getElementById("active-category");
    if (currentCategory === "") {
        box.style.display = "none";
        box.innerHTML = "";
        return;
    }
    box.style.display = "inline-flex";
    box.innerHTML = `Danh mục: ${currentCategory} <button type="button" onclick="clearCategory()" aria-label="Bỏ danh mục">✕</button>`;
}

function clearCategory() {
    currentCategory = "";
    showActiveCategory();
    loadJobs(1);
}

// click danh mục / từ khoá phổ biến → lọc việc làm theo danh mục (bảng danh_muc_nghe) và cuộn xuống danh sách
function selectCategory(category) {
    currentCategory = category;
    document.querySelector("input[name='keyword']").value = "";
    showActiveCategory();
    loadJobs(1);
    document.getElementById("jobs").scrollIntoView({ behavior: "smooth" });
}

// click thẻ địa điểm → lọc việc làm theo nơi làm việc
function selectLocation(city) {
    document.querySelector("input[name='location']").value = "";
    resetFilters();
    filters.location = city;
    currentFilterType = "location";

    markMenuItem("location");
    document.getElementById("filter-title").innerText = filterNames.location;
    renderFilterOptions();

    loadJobs(1);
    document.getElementById("jobs").scrollIntoView({ behavior: "smooth" });
}

// hiệu ứng hiện dần khi cuộn tới
const revealObserver = new IntersectionObserver(entries => {
    entries.forEach(en => {
        if (en.isIntersecting) { en.target.classList.add("in"); revealObserver.unobserve(en.target); }
    });
}, { threshold: 0.12 });
document.querySelectorAll(".reveal").forEach(el => revealObserver.observe(el));

// nút lên đầu trang
window.addEventListener("scroll", () => {
    document.getElementById("toTop").classList.toggle("show", window.scrollY > 500);
});

document.addEventListener("click", function(e) {
    const menu = document.getElementById("menu-dropdown");
    const button = document.querySelector(".menu");

    if (!menu.contains(e.target) && !button.contains(e.target)) {
        menu.classList.remove("show");
    }
});

document.querySelectorAll(".nav-item").forEach(item => {
    item.addEventListener("click", function(e) {
        document.querySelectorAll(".nav-item")
            .forEach(i => i.classList.remove("active"));

        this.classList.toggle("active");

        e.stopPropagation();
    });
});

// click ngoài → đóng menu
document.addEventListener("click", function() {
    document.querySelectorAll(".nav-item")
        .forEach(i => i.classList.remove("active"));
});

// ================= INIT =================
window.onload = function() {
    document.getElementById("prevBtn").onclick = prevPage;
    document.getElementById("nextBtn").onclick = nextPage;
    loadJobs(1);

    renderFilterOptions();
    renderCategories();
};

// menu hồ sơ (chỉ có khi đã đăng nhập)
const profileBox = document.querySelector('.profile-box');
if (profileBox) {
    profileBox.onclick = function() {
        document.querySelector('.dropdown-menu').classList.toggle('show');
    };
}
</script>
</body>
</html>