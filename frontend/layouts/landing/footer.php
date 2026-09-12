    <?php
    $landingContactUrl = $landingContactUrl ?? 'https://t.me/meowdevsz';
    $landingProductPath = $landingProductPath ?? '/home?tab=vps';
    $landingZaloUrl = 'https://zalo.me/0888941220';
    $landingFacebookUrl = 'https://www.facebook.com/profile.php?id=61592777133895';
    $landingDiscordUrl = 'https://discord.com/users/embi_dev';
    $landingGithubUrl = 'https://github.com/EmBeHocCode';
    ?>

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
                    <p>Cloud VPS dễ triển khai, rõ chi phí và đủ linh hoạt để đi cùng workload của bạn.</p>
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
                    <span>Tiếp nhận yêu cầu 24/7</span>
                </div>

                <div class="landing-footer-contact">
                    <h2>Liên hệ</h2>
                    <a class="landing-footer-phone" href="tel:0888941220">
                        <i class="ri-phone-line" aria-hidden="true"></i>
                        0888941220
                    </a>
                    <div class="landing-footer-contact-row" aria-label="Kênh liên hệ Vynx">
                        <button class="landing-footer-contact-link" type="button" data-zalo-open aria-haspopup="dialog" aria-controls="landing-zalo-modal">
                            <img class="landing-footer-platform-icon" src="<?= htmlspecialchars($landingUrl('/assets/images/zalo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                            <span>Zalo</span>
                        </button>
                        <a href="<?= htmlspecialchars($landingFacebookUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook Em Hùng Commerce">
                            <i class="ri-facebook-circle-fill" aria-hidden="true"></i>
                            <span>Facebook</span>
                        </a>
                        <a href="<?= htmlspecialchars($landingContactUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Telegram meowdevsz">
                            <i class="ri-telegram-fill" aria-hidden="true"></i>
                            <span>Telegram</span>
                        </a>
                        <a href="<?= htmlspecialchars($landingDiscordUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Discord embi_dev">
                            <i class="ri-discord-fill" aria-hidden="true"></i>
                            <span>Discord</span>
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
                <p>Hạ tầng cloud cho sản phẩm cần vận hành ổn định.</p>
            </div>
        </div>
    </footer>

    <div class="landing-zalo-modal" id="landing-zalo-modal" data-zalo-modal hidden>
        <button class="landing-zalo-modal-backdrop" type="button" data-zalo-close aria-label="Đóng QR Zalo"></button>
        <div class="landing-zalo-dialog" role="dialog" aria-modal="true" aria-labelledby="landing-zalo-title">
            <button class="landing-zalo-close" type="button" data-zalo-close aria-label="Đóng">
                <i class="ri-close-line" aria-hidden="true"></i>
            </button>
            <span class="landing-zalo-kicker">Quét QR để nhắn Zalo</span>
            <h2 id="landing-zalo-title">Liên hệ Vynx qua Zalo</h2>
            <img src="<?= htmlspecialchars($landingUrl('/assets/images/contact/zalo-qr.png'), ENT_QUOTES, 'UTF-8') ?>" alt="QR Zalo Vynx" loading="lazy">
            <a href="<?= htmlspecialchars($landingZaloUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                Mở Zalo bằng số 0888941220
            </a>
        </div>
    </div>

    <?php require __DIR__ . '/support-chat.php'; ?>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= $landingJsVersion ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/ui-sounds.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= is_file($projectRoot . '/frontend/public/assets/js/ui-sounds.js') ? filemtime($projectRoot . '/frontend/public/assets/js/ui-sounds.js') : time() ?>"></script>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-support-chat.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= is_file($projectRoot . '/frontend/public/assets/js/landing-support-chat.js') ? filemtime($projectRoot . '/frontend/public/assets/js/landing-support-chat.js') : time() ?>"></script>
</body>
</html>
