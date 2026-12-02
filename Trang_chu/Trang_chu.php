<?php
session_start();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc Làm Tốt</title>
    <link rel="stylesheet" href="Trang_chu.css">
</head>
<body>
    <header class="header">
    <div class="left">
        <div class="logo">
            <img src="images/logo.png" class="logo" style="height: 123px; width: 184px;">
        </div>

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

        <a href="#" class="icon-btn">
            <img src="images/bell.png">
        </a>

        <a href="#" class="icon-btn">
            <img src="images/messenger.png">
        </a>

        <div class="profile-box">
    <?php if(isset($_SESSION['fullname'])): ?>
        <div style="display: flex; align-items: center; gap: 10px;">
            <img src="images/avartar.png" class="avatar" style="width: 40px; height: 40px; border-radius: 50%;">
            <span style="color: #1B435B;"><?php echo $_SESSION['fullname']; ?></span>
        </div>
    <?php endif; ?>
    <span class="arrow">▼</span>
    <div class="dropdown-menu">
        <a href="../Trang_nguoi_dung/hosocanhan.php">Hồ sơ cá nhân</a>
        <a href="../Trang_nguoi_dung/cv.php">CV của tôi</a>
        <a href="../Trang_nguoi_dung/vieclamdaungtuyen.php">Việc đã ứng tuyển</a>
        <a href="../sign_in/log_out.php" class="logout-btn">Đăng xuất</a>
    </div>
</div>

        </div>

    </div>

<?php }else{ ?>

    <!-- Chưa đăng nhập -->

    <a href="../sign_in/register.php" class="register-box">
        Đăng ký
    </a>

    <a href="../sign_in/index.php" class="login-box">
        Đăng nhập
    </a>

<?php } ?>
            <a href="#" class="post-job">Đăng tuyển & Tìm hồ sơ</a>
        </div>
    </header>

    <div class="container">
        <div class="abc-section">
             <img src="images/banner_2.png" class="banner-overlay">
             <div class="job-position">
        </div>

       <form method="GET" action="/Nhom_5_CNTT47E/Trang_tim_kiem_viec_lam/index.php" class="search-box">
    <input type="text" name="keyword" placeholder="Vị trí tuyển dụng, Tên công ty">
    <div class="divider"></div>
    <input type="text" name="location" placeholder="Địa điểm"> 
    <button type="submit" class="search-btn">
        <img src="images/search_24dp_1F1F1F_FILL0_wght400_GRAD0_opsz24.png"> 
        Tìm Kiếm
    </button>
</form>

    </div>
</div>

<div class="cards">

<div class="card category-card">
    <h3>Danh Mục Nghề Nghiệp</h3>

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


    <div class="card cv-card">
    <img src="images/cv.png" class="card-icon">
    <h3>Tạo CV chuyên nghiệp</h3>
    <p> Chỉ mất 5 phút để bạn có thể tạo cơ hội đăng ký ứng tuyển ngay</p>
    <hr class="card-divider">
    <button class="start-btn green">Bắt đầu ngay</button>
    <img src="images/cv1.png" class="bg-watermark">
</div>


    <div class="card recruit-card">
        <img src="images/post_bai.png" class="card-icon">
        <h3>Đăng tin tuyển dụng</h3>
        <p>tiếp cận hơn 1 triệu ứng viên tiềm năng mới tháng. Đăng tin ngay hôm nay!</p>
        <hr class="card-divider">
        <button class="start-btn purple">Bắt đầu ngay</button>
        <img src="images/post_bai1.png" class="bg-watermark">
    </div>
    </div> 

<div class="job-header">

    <h2>Việc làm nổi bật</h2>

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
            <div onclick="changeFilterType('experience', event)">Kinh nghiệm</div>
            <div onclick="changeFilterType('location', event)">Địa điểm</div>
            <div onclick="changeFilterType('jobtype', event)">Loại công việc</div>
        </div>
    </div>

    <div id="filter-options"></div>

</div>


        <div class="job-grid" id="job-list">
    <!-- job sẽ load ở đây -->
</div>

        <div class="why-us">

    <h2>Tại sao chọn chúng tôi</h2>

    <div class="why-list">

        <div class="why-card">
           <img src="images/bao_ve.png" class="logo"> 
            <h3>Việc làm uy tín</h3>
            <p>
                Hàng nghìn cơ hội việc làm chất lượng từ các doanh nghiệp
                đã được xác thực thông tin rõ ràng
            </p>
        </div>

        <div class="why-card">
             <img src="images/bong_den.png" class="logo">
            <h3>Gợi ý thông minh</h3>
            <p>
                Hệ thống đề xuất việc làm phù hợp dựa trên kỹ năng,
                kinh nghiệm và mong muốn của bạn
            </p>
        </div>

        <div class="why-card">
             <img src="images/cong_ty.png" class="logo">
            <h3>Nhà tuyển dụng hàng đầu</h3>
            <p>
                Kết nối trực tiếp với các công ty lớn,
                môi trường chuyên nghiệp và cơ hội phát triển
            </p>
        </div>

    </div>

</div>

        <div class="partners">
            <h2>Đối Tác</h2>
            <div class="partner-logos">
                <div class="partner-placeholder">
                   <img src="images/Vinamilk_logo.jpg" class="logo">
                </div>
                <div class="partner-placeholder">
                   <img src="images/lazada_logo.jpg" class="logo">
                </div>
                <div class="partner-placeholder">
                   <img src="images/shoppe.png" class="logo">
                </div>
                <div class="partner-placeholder">
                    <img src="images/VNG.png" class="logo">
                </div>
                <div class="partner-placeholder">
                    <img src="images/tiki_logo.png" class="logo">
                </div>
                <div class="partner-placeholder">
                   <img src="images/grab_logo.jpg" class="logo">
                </div>
            </div>
        </div>

        <footer class="footer">
            <div class="footer-content">
                <div class="footer-about">
                    <img src="images/logo.png" class="logo" style="height: 123px; width: 184px;">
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
                        <li><span class="icon-placeholder-small">
                            <img src="images/phone.png">
                        </span> 0353550454</li>
                        <li><span class="icon-placeholder-small">
                            <img src="images/mail.png">
                        </span> muongnguyen56@gmail.com</li>
                        <li><span class="icon-placeholder-small">
                            <img src="images/map.png">
                        </span> 170 An Dương Vương, TP. Quy Nhơn, Bình Định</li>
                    </ul>
                </div>
                <div class="footer-media">
                  <img src="images/mxh.png" class="logo" style="height: 135px; width: 203px;">
                </div>
           </div>
            <div class="copyright">
                © 2026 ViecLamTot. Build your career with us 🚀
            </div>
        </footer>
    </div>

<script>
let currentPage = 1;
let totalPages = 1;

let currentFilterType = "salary";

// ================= FILTER =================
let filters = {
    salary: "",
    experience: "",
    location: "",
    jobtype: ""
};

const filterData = {
    salary: [
        { label: "Tất cả", value: "" },
        { label: "Dưới 1000 USD", value: "0-1000" },
        { label: "Từ 1000 - 2000 USD", value: "1000-2000" },
        { label: "Từ 2000 - 3000 USD", value: "2000-3000" }
    ],
    experience: [
        { label: "Tất cả", value: "" },
        { label: "Không yêu cầu", value: "0" },
        { label: "1 năm", value: "1" },
        { label: "2+ năm", value: "2" }
    ],
    location: [
        { label: "Tất cả", value: "" },
        { label: "Đà Nẵng", value: "Đà Nẵng" },
        { label: "Hà Nội", value: "Hà Nội" }
    ],
    jobtype: [
        { label: "Tất cả", value: "" },
        { label: "Full-time", value: "full" },
        { label: "Part-time", value: "part" }
    ]
};

// ================= CATEGORY =================
let categories = [
    "Kinh Doanh", "Ngân hàng", "IT", "Bất động sản", "Xây dựng",
    "Marketing", "Nhân sự", "Thiết kế", "Logistics", "Du lịch",
    "Giáo dục", "Y tế", "Kế toán", "Luật", "Bán lẻ",
    "Xuất nhập khẩu", "Sản xuất", "QA/QC", "Game", "AI",
    "Data", "DevOps", "Tester", "Support", "Freelancer"
];

let categoryPage = 1;
let categoryPerPage = 5;

// ================= LOAD JOB =================
function loadJobs(page) {
    let keyword = document.querySelector("input[name='keyword']")?.value || "";
    let locationInput = document.querySelector("input[name='location']")?.value || "";

    let finalLocation = filters.location !== "" ? filters.location : locationInput;

    let url = `load_jobs.php?page=${page}&keyword=${keyword}&location=${finalLocation}&salary=${filters.salary}&experience=${filters.experience}&jobtype=${filters.jobtype}`;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            document.getElementById("job-list").innerHTML = data.jobs || "";

            // 🔥 FIX CHUẨN
            currentPage = page;
            totalPages = data.total_pages || 1;

            document.getElementById("page-info").innerText =
                `Trang ${currentPage}/${totalPages}`;

            document.getElementById("prevBtn").disabled = currentPage === 1;
            document.getElementById("nextBtn").disabled = currentPage === totalPages;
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
function changeFilterType(type, event) {
    currentFilterType = type;

    document.querySelectorAll("#menu-dropdown div")
        .forEach(el => el.classList.remove("active"));

    event.target.classList.add("active");

    const nameMap = {
        salary: "Mức lương",
        experience: "Kinh nghiệm",
        location: "Địa điểm",
        jobtype: "Loại công việc"
    };

    document.getElementById("filter-title").innerText = nameMap[type];

    renderFilterOptions();

    document.getElementById("menu-dropdown").classList.remove("show");
}

function renderFilterOptions() {
    let container = document.getElementById("filter-options");
    let html = "";

    filterData[currentFilterType].forEach(item => {
        html += `
            <button class="filter-btn"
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

    filters[type] = value;

    // 🔥 FIX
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
    currentItems.forEach(item => {
        html += `<p onclick="selectCategory('${item}')">${item}</p>`;
    });

    document.getElementById("category-list").innerHTML = html;

    let totalPages = Math.ceil(categories.length / categoryPerPage);

    document.getElementById("category-page").innerText =
        `${categoryPage}/${totalPages}`;

    // disable nút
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

// 🔥 click category → filter job
function selectCategory(category) {
    filters.keyword = category;
    document.querySelector("input[name='keyword']").value = category;
    loadJobs(1);
}

document.addEventListener("click", function(e) {
    const menu = document.getElementById("menu-dropdown");
    const button = document.querySelector(".menu");

    if (!menu.contains(e.target) && !button.contains(e.target)) {
        menu.classList.remove("show");
    }
});


document.querySelectorAll(".nav-item").forEach(item => {
    item.addEventListener("click", function(e) {

        // đóng hết menu khác
        document.querySelectorAll(".nav-item")
            .forEach(i => i.classList.remove("active"));

        // mở cái đang click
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
    // job
    document.getElementById("prevBtn").onclick = prevPage;
    document.getElementById("nextBtn").onclick = nextPage;
    loadJobs(1);

    // filter
    renderFilterOptions();

    // category
    renderCategories();
};

document.querySelector('.profile-box').onclick = function() {

    document.querySelector('.dropdown-menu')
        .classList.toggle('show');

}
</script>
</body>
</html>