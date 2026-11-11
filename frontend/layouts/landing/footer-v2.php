<footer class="v2-footer" aria-label="Thông tin VynxCloud" data-footer-motion>
    <div class="landing-container">
        <div class="v2-footer-main">
            <div class="v2-footer-brand" data-footer-reveal>
                <a class="v2-footer-brand-link" href="<?= /* VYNX-FEATURE: LANDING_FOOTER | Footer V2 nhóm brand/sản phẩm/tài khoản/chính sách/liên hệ; data-footer-reveal là móc animation riêng. */ htmlspecialchars($landingUrl('/'), ENT_QUOTES, 'UTF-8') ?>" aria-label="VynxCloud - Trang chủ">
                    <?php if ($landingLogoUrl !== '') : ?>
                        <span class="v2-footer-logo"><img src="<?= htmlspecialchars($landingLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Vynx" width="110" height="36" loading="lazy"></span>
                    <?php else : ?>
                        <i class="ri-cloud-line" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span class="v2-footer-wordmark">VynxCloud<span>Cloud infrastructure</span></span>
                </a>
                <p>Cloud VPS dễ triển khai, rõ chi phí và đủ linh hoạt để đi cùng workload của bạn.</p>
                <a class="v2-footer-console" href="<?= htmlspecialchars($landingUrl('/home'), ENT_QUOTES, 'UTF-8') ?>">
                    <i class="ri-terminal-box-line" aria-hidden="true"></i><span>Truy cập Console</span><i class="ri-arrow-right-up-line" aria-hidden="true"></i>
                </a>
            </div>
            <nav class="v2-footer-navigation" aria-label="Điều hướng cuối trang">
                <div class="v2-footer-column" data-footer-reveal>
                    <h2>Sản phẩm</h2>
                    <ul>
                        <li><a href="<?= htmlspecialchars($landingUrl($landingProductPath), ENT_QUOTES, 'UTF-8') ?>">Cloud VPS</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/hosting'), ENT_QUOTES, 'UTF-8') ?>">Web Hosting</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/cronjob'), ENT_QUOTES, 'UTF-8') ?>">Cronjob</a></li>
                    </ul>
                </div>
                <div class="v2-footer-column" data-footer-reveal>
                    <h2>Tài khoản</h2>
                    <ul>
                        <?php if ($landingIsAuthenticated) : ?>
                        <li><a href="<?= htmlspecialchars($landingUrl('/home'), ENT_QUOTES, 'UTF-8') ?>">Mở Console</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/customer/profile'), ENT_QUOTES, 'UTF-8') ?>">Thông tin tài khoản</a></li>
                        <?php else : ?>
                        <li><a href="<?= htmlspecialchars($landingUrl('/login'), ENT_QUOTES, 'UTF-8') ?>">Đăng nhập Console</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/register'), ENT_QUOTES, 'UTF-8') ?>">Tạo tài khoản</a></li>
                        <?php endif; ?>
                        <li><a href="<?= htmlspecialchars($landingUrl('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>">Ticket hỗ trợ</a></li>
                    </ul>
                </div>
                <div class="v2-footer-column v2-footer-policies" data-footer-reveal>
                    <h2>Chính sách &amp; hỗ trợ</h2>
                    <ul>
                        <li><a href="<?= htmlspecialchars($landingUrl('/policies/terms'), ENT_QUOTES, 'UTF-8') ?>">Điều khoản sử dụng</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/policies/privacy'), ENT_QUOTES, 'UTF-8') ?>">Chính sách bảo mật</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/policies/payment-refund'), ENT_QUOTES, 'UTF-8') ?>">Thanh toán &amp; hoàn tiền</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/policies/service'), ENT_QUOTES, 'UTF-8') ?>">Chính sách dịch vụ</a></li>
                        <li><a href="<?= htmlspecialchars($landingUrl('/policies/support'), ENT_QUOTES, 'UTF-8') ?>">SLA &amp; hỗ trợ</a></li>
                    </ul>
                </div>
            </nav>
        </div>
        <div class="v2-footer-connect">
            <div class="v2-footer-contact" data-footer-reveal>
                <div class="v2-footer-contact-heading"><h2>Liên hệ</h2><span>Tiếp nhận yêu cầu 24/7</span></div>
                <div class="v2-footer-contact-links" aria-label="Kênh hỗ trợ trực tiếp">
                    <a class="v2-footer-pill v2-footer-phone" href="tel:0888941220"><i class="ri-phone-line" aria-hidden="true"></i><span>0888 941 220</span></a>
                    <button class="v2-footer-pill" type="button" data-zalo-open aria-haspopup="dialog" aria-controls="landing-zalo-modal">
                        <img src="<?= htmlspecialchars($landingUrl('/assets/images/zalo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="" width="20" height="20" loading="lazy"><span>Zalo</span><i class="ri-qr-code-line v2-footer-pill-tail" aria-hidden="true"></i>
                    </button>
                    <a class="v2-footer-pill" href="<?= htmlspecialchars($landingContactUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Telegram meowdevsz">
                        <i class="ri-telegram-fill" aria-hidden="true"></i><span>Telegram</span><i class="ri-arrow-right-up-line v2-footer-pill-tail" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="v2-footer-community" data-footer-reveal>
                <h2>Theo dõi Vynx</h2>
                <div class="v2-footer-socials" aria-label="Mạng xã hội Vynx">
                    <a class="v2-footer-social" href="<?= htmlspecialchars($landingFacebookUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook Em Hùng Commerce" data-tooltip="Facebook"><i class="ri-facebook-circle-fill" aria-hidden="true"></i><span>Facebook</span></a>
                    <a class="v2-footer-social" href="<?= htmlspecialchars($landingDiscordUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Discord embi_dev" data-tooltip="Discord"><i class="ri-discord-fill" aria-hidden="true"></i><span>Discord</span></a>
                    <a class="v2-footer-social" href="<?= htmlspecialchars($landingGithubUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="GitHub EmBeHocCode" data-tooltip="GitHub"><i class="ri-github-fill" aria-hidden="true"></i><span>GitHub</span></a>
                </div>
            </div>
        </div>
        <div class="v2-footer-bottom" data-footer-reveal>
            <p>© <?= date('Y') ?> VynxCloud. All rights reserved.</p>
            <div><span>Hạ tầng cho điều tiếp theo.</span><a class="v2-footer-top" href="#landing-main" aria-label="Về đầu trang" data-tooltip="Về đầu trang"><i class="ri-arrow-up-line" aria-hidden="true"></i></a></div>
        </div>
    </div>
</footer>
