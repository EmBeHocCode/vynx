<footer class="vynx-footer">
    <div class="vynx-footer-grid">
        <div class="vynx-footer-brand">
            <a class="brand vynx-footer-brand-logo" href="<?= vc_url() ?>" aria-label="Về trang chủ VynxCloud">
                <img class="vynx-footer-logo" src="<?= vc_e(vc_url('assets/images/res/vynx-logo.png')) ?>" alt="VynxCloud" width="228" height="53" loading="lazy">
            </a>
            <p>Cloud VPS, ví thanh toán và MyVPS trong một tài khoản VynxCloud.</p>
        </div>
        <nav aria-label="Sản phẩm VynxCloud">
            <p class="vynx-footer-heading">Sản phẩm</p>
            <a href="<?= vc_url('products/') ?>">Cloud VPS</a>
            <a href="<?= vc_url('#control') ?>">Quản lý MyVPS</a>
            <a href="<?= vc_url('#workflow') ?>">Quy trình sử dụng</a>
        </nav>
        <nav aria-label="Tài khoản người dùng">
            <p class="vynx-footer-heading">Tài khoản</p>
            <a href="<?= vc_url('auth/login.php') ?>">Đăng nhập</a>
            <a href="<?= vc_url('auth/register.php') ?>">Đăng ký</a>
            <a href="<?= vc_url('auth/forgot-password.php') ?>">Quên mật khẩu</a>
        </nav>
        <nav aria-label="Hỗ trợ VynxCloud">
            <p class="vynx-footer-heading">Hỗ trợ</p>
            <a href="<?= vc_url('#faq') ?>">FAQ</a>
            <a href="<?= vc_url('#support') ?>">Gửi góp ý</a>
            <a href="<?= vc_url('#control') ?>">Theo dõi VPS</a>
        </nav>
    </div>
    <div class="vynx-footer-bottom">
        <span class="vynx-footer-status"><i aria-hidden="true"></i> Hệ thống đang hoạt động</span>
        <span>© <?= date('Y') ?> VynxCloud · Cloud VPS vận hành theo tài khoản</span>
    </div>
</footer>
<script src="<?= vc_url('assets/js/vynx.js') ?>?v=<?= vc_e((string) filemtime(dirname(__DIR__, 2) . '/assets/js/vynx.js')) ?>"></script>
</body>
</html>
