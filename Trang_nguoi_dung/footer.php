<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-about">
            <img src="images/logo.png" style="height: 123px; width: 184px;" alt="Logo">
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
                <li>
                    <span class="icon-placeholder-small">
                        <img src="images/phone.png" alt="Phone">
                    </span> 0353550454
                </li>
                <li>
                    <span class="icon-placeholder-small">
                        <img src="images/mail.png" alt="Email">
                    </span> muongnguyen56@gmail.com
                </li>
                <li>
                    <span class="icon-placeholder-small">
                        <img src="images/map.png" alt="Map">
                    </span> 170 An Dương Vương, TP. Quy Nhơn, Bình Định
                </li>
            </ul>
        </div>
        <div class="footer-media">
            <img src="images/mxh.png" style="height: 135px; width: 203px;" alt="Mạng xã hội">
        </div>
    </div>
    <div class="copyright">
        © 2026 ViecLamTot. Build your career with us 🚀
    </div>
</footer>

<style>
/* ===== FOOTER ===== */
.footer {
    background: white;
    border-radius: 0px;
    width: 100%;
    color: white;
    margin-top: 50px;
}

.footer-content {
    background-image: url("images/banner.png");
    display: grid;
    grid-template-columns: 2fr 2fr 2fr 2fr;
    gap: 40px;
    padding: 40px 60px;
    align-items: start;
}

.footer-about p {
    font-size: 16px;
    font-weight: 600;
    color: white;
    margin-bottom: 20px;
}

.footer-links h4 {
    color: white;
    margin-bottom: 15px;
    font-size: 20px;
    font-weight: 700;
}

.footer-links ul {
    list-style: none;
    padding: 0;
}

.footer-links li {
    font-size: 16px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    color: white;
}

.footer-links a {
    font-size: 16px;
    font-weight: 600;
    color: white;
    text-decoration: none;
}

.footer-links a:hover {
    color: #00b14f;
}

.footer-media {
    margin-top: -50px;
    margin-left: 80px;
}

.copyright {
    background-image: url("images/banner.png");
    text-align: center;
    padding: 20px;
    border-top: 0px;
    color: white;
    font-weight: 600;
}

.icon-placeholder-small {
    width: 12px;
    height: 12px;
    background-color: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-right: 6px;
}

/* ===== RESPONSIVE FOOTER ===== */
@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        gap: 30px;
        padding: 30px 20px;
    }
    .footer-media {
        margin-top: 0;
        margin-left: 0;
    }
}
</style>