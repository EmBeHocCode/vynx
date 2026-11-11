    <?php
    // VYNX-FEATURE: LANDING_FOOTER | Chuẩn bị liên hệ/social và route dùng chung cho footer thường/V2; không chứa xử lý ticket hay thanh toán.
    $landingContactUrl = trim((string)$db->site('telegram')) ?: $landingUrl('/customer/ticket');
    $landingProductPath = $landingProductPath ?? '/home?tab=vps';
    $landingZaloUrl = trim((string)$db->site('zalo'));
    if ($landingZaloUrl !== '' && !preg_match('~^https?://~i', $landingZaloUrl)) {
        $landingZaloUrl = 'https://zalo.me/' . rawurlencode($landingZaloUrl);
    }
    $landingHotline = (string)$db->site('hotline');
    $landingFacebookUrl = 'https://www.facebook.com/profile.php?id=61592777133895';
    $landingDiscordUrl = 'https://discord.com/users/embi_dev';
    $landingGithubUrl = 'https://github.com/EmBeHocCode';
    ?>

    <?php if (!empty($landingV2)) : ?>
    <?php require __DIR__ . '/footer-v2.php'; ?>
    <?php else : ?>
    <footer class="landing-footer">
        <div class="landing-container">
            <div class="landing-footer-grid">
                <div class="landing-footer-brand">
                    <a class="landing-brand" href="<?= htmlspecialchars($landingUrl('/'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Vynx - Trang chủ">
                        <?php if ($landingLogoUrl !== '') : ?>
                            <span class="landing-brand-logo-wrap">
                                <img class="landing-brand-logo" src="<?= htmlspecialchars($landingLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Vynx" loading="lazy">
                            </span>
                        <?php else : ?>
                            <span class="landing-brand-mark" aria-hidden="true"><i class="ri-cloud-line"></i></span>
                            <span class="landing-brand-name">Vynx</span>
                        <?php endif; ?>
                    </a>
                    <p>Khám phá dịch vụ cloud, xem cấu hình và quản lý tài khoản trong VynxCloud Console.</p>
                </div>

                <div class="landing-footer-column">
                    <h2>Sản phẩm</h2>
                    <a href="<?= htmlspecialchars($landingUrl($landingProductPath), ENT_QUOTES, 'UTF-8') ?>">Cloud VPS</a>
                    <a href="<?= htmlspecialchars($landingUrl('/hosting'), ENT_QUOTES, 'UTF-8') ?>">Web Hosting</a>
                    <a href="<?= htmlspecialchars($landingUrl('/cronjob'), ENT_QUOTES, 'UTF-8') ?>">Cronjob</a>
                </div>

                <div class="landing-footer-column">
                    <h2>Tài khoản</h2>
                    <?php if ($landingIsAuthenticated) : ?>
                        <a href="<?= htmlspecialchars($landingUrl('/home'), ENT_QUOTES, 'UTF-8') ?>">Mở Console</a>
                        <a href="<?= htmlspecialchars($landingUrl('/customer/profile'), ENT_QUOTES, 'UTF-8') ?>">Thông tin tài khoản</a>
                    <?php else : ?>
                        <a href="<?= htmlspecialchars($landingUrl('/login'), ENT_QUOTES, 'UTF-8') ?>">Đăng nhập Console</a>
                        <a href="<?= htmlspecialchars($landingUrl('/register'), ENT_QUOTES, 'UTF-8') ?>">Tạo tài khoản</a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($landingUrl('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>">Ticket hỗ trợ</a>
                </div>

                <div class="landing-footer-column">
                    <h2>Hỗ trợ</h2>
                    <a href="<?= htmlspecialchars($landingUrl('/policies/terms'), ENT_QUOTES, 'UTF-8') ?>">Điều khoản sử dụng</a>
                    <a href="<?= htmlspecialchars($landingUrl('/policies/privacy'), ENT_QUOTES, 'UTF-8') ?>">Chính sách bảo mật</a>
                    <a href="<?= htmlspecialchars($landingUrl('/policies/payment-refund'), ENT_QUOTES, 'UTF-8') ?>">Thanh toán & hoàn tiền</a>
                    <a href="<?= htmlspecialchars($landingUrl('/policies/service'), ENT_QUOTES, 'UTF-8') ?>">Chính sách dịch vụ</a>
                    <a href="<?= htmlspecialchars($landingUrl('/policies/support'), ENT_QUOTES, 'UTF-8') ?>">SLA & hỗ trợ</a>
                    <a href="<?= htmlspecialchars($landingContactUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Hỗ trợ nhanh</a>
                    <span>Trao đổi qua chat hoặc ticket</span>
                </div>

                <div class="landing-footer-contact">
                    <h2>Liên hệ</h2>
                    <?php if ($landingHotline !== ''): ?>
                    <a class="landing-footer-phone" href="tel:<?= htmlspecialchars(preg_replace('/[^+0-9]/', '', $landingHotline), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="ri-phone-line" aria-hidden="true"></i>
                        <?= htmlspecialchars($landingHotline, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <?php endif; ?>
                    <?php if ((string)$db->site('email') !== ''): ?>
                    <a href="mailto:<?= htmlspecialchars((string)$db->site('email'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$db->site('email'), ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endif; ?>
                    <div class="landing-footer-contact-row" aria-label="Kênh liên hệ Vynx">
                        <?php if ($landingZaloUrl !== ''): ?>
                        <a class="landing-footer-contact-link" href="<?= htmlspecialchars($landingZaloUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                            <img class="landing-footer-platform-icon" src="<?= htmlspecialchars($landingUrl('/assets/images/zalo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                            <span>Zalo</span>
                        </a>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($landingFacebookUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook Em Hùng Commerce">
                            <i class="ri-facebook-circle-fill" aria-hidden="true"></i>
                            <span>Facebook</span>
                        </a>
                        <a href="<?= htmlspecialchars($landingContactUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Liên hệ hỗ trợ">
                            <i class="ri-telegram-fill" aria-hidden="true"></i>
                            <span>Telegram</span>
                        </a>
                        <a href="https://discord.com/app" target="_blank" rel="noopener noreferrer" aria-label="Mở Discord, tìm tài khoản embi_dev">
                            <i class="ri-discord-fill" aria-hidden="true"></i>
                            <span>Discord: embi_dev</span>
                        </a>
                        <a href="<?= htmlspecialchars($landingGithubUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="GitHub EmBeHocCode">
                            <i class="ri-github-fill" aria-hidden="true"></i>
                            <span>GitHub</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="landing-footer-bottom">
                <p>© <?= date('Y') ?> Vynx. All rights reserved.</p>
                <p>Cấu hình rõ ràng. Quản lý tập trung.</p>
            </div>
        </div>
    </footer>
    <?php endif; ?>

    <?php if (!vynx_is_ai_account($data_user ?? [])) require __DIR__ . '/support-chat.php'; ?>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= $landingJsVersion ?>"></script>
    <?php if (!empty($landingV2)) : ?>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-footer.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-footer.js') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/vendor/gsap-3.13.0/gsap.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/vendor/gsap-3.13.0/ScrollTrigger.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-content-motion.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-content-motion.js') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-v2.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-v2.js') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-atmosphere.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-atmosphere.js') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-letter-glitch.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-letter-glitch.js') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-particles.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-particles.js') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-magic-bento.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-magic-bento.js') ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-pixel-magnet.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-pixel-magnet.js') ?>"></script>
    <?php endif; ?>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-support-chat.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= is_file($projectRoot . '/frontend/public/assets/js/landing-support-chat.js') ? filemtime($projectRoot . '/frontend/public/assets/js/landing-support-chat.js') : time() ?>"></script>
</body>
</html>
