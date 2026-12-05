<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-briefcase"></i>
        <span>Tìm Việc</span>
    </div>

    <nav class="sidebar-nav">
        <a href="hosocanhan.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'hosocanhan.php' || basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : '' ?>">
    <i class="fas fa-user"></i>
    <span>Hồ sơ</span>
</a>

        <a href="cv.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'cv.php') ? 'active' : '' ?>">
            <i class="fas fa-file-pdf"></i>
            <span>CV của tôi</span>
        </a>

        <a href="vieclamdaungtuyen.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'vieclamdaungtuyen.php') ? 'active' : '' ?>">
    <i class="fas fa-clipboard-list"></i>
    <span>Việc đã ứng tuyển</span>
</a>

        <a href="caidat.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'caidat.php') ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Cài đặt</span>
        </a>
    </nav>
</div>

<style>
/* ===== SIDEBAR ===== */
.sidebar {
    width: 260px;
    min-height: 100vh;
    background: #1B435B; /* MÀU XANH NÚT ĐĂNG NHẬP */
    padding: 30px 0;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    height: fit-content;
    position: sticky;
    top: 20px;
    border-radius: 16px;
    box-shadow: 0 4px 15px rgba(27, 67, 91, 0.15);
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 25px 30px 25px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar-brand i {
    font-size: 24px;
    color: #ffffff;
    background: rgba(255, 255, 255, 0.15);
    padding: 10px;
    border-radius: 12px;
}

.sidebar-brand span {
    font-size: 20px;
    font-weight: 700;
    color: #ffffff;
}

.sidebar-nav {
    padding: 15px 12px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 16px;
    border-radius: 10px;
    text-decoration: none;
    color: rgba(255, 255, 255, 0.7);
    font-weight: 500;
    font-size: 15px;
    transition: all 0.2s;
}

.nav-link i {
    width: 20px;
    font-size: 16px;
    text-align: center;
    color: rgba(255, 255, 255, 0.5);
    transition: all 0.2s;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
}

.nav-link:hover i {
    color: #ffffff;
}

.nav-link.active {
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
    font-weight: 600;
}

.nav-link.active i {
    color: #ffffff;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        min-height: auto;
        border-radius: 12px;
        position: relative;
        top: 0;
    }
    .sidebar-nav {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;
        padding: 10px 12px;
    }
    .nav-link {
        padding: 8px 14px;
        font-size: 13px;
    }
    .nav-link span {
        display: none;
    }
    .sidebar-brand {
        justify-content: center;
        padding-bottom: 15px;
    }
}
</style>