<?php
declare(strict_types=1);

require __DIR__ . '/Backend/config/site.php';
require __DIR__ . '/Frontend/layouts/layout.php';

vynx_render_layout(function (array $routes) use ($plans, $useCases, $controlItems, $workflow, $faqs): void {
?>

<main id="home" class="flex-grow pt-32 pb-20 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto w-full">
    <section class="vynx-hero grid grid-cols-1 lg:grid-cols-2 gap-12 items-center min-h-[70vh] mb-32 reveal active">
        <div class="vynx-hero-copy flex flex-col gap-6 relative z-10">
            <div class="inline-flex items-center gap-2 glass-card rounded-full py-1 px-4 w-fit border-accent-pink/30 border">
                <span class="w-2 h-2 rounded-full bg-accent-pink animate-pulse"></span>
                <span class="font-label-mono text-label-mono text-accent-pink uppercase tracking-widest">Cloud VPS thế hệ mới</span>
            </div>
            <h1 class="font-display text-display text-on-surface">
                <span class="vynx-hero-static">VynxCloud giúp</span>
                <span class="vynx-type-line">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-accent-pink to-tertiary" data-vynx-typewriter data-phrases='["mua và quản lý","theo dõi vận hành","bot hỗ trợ khách","admin xử lý nhanh"]'>mua và quản lý</span><span class="vynx-type-caret" aria-hidden="true"></span>
                </span>
                <span class="vynx-hero-static">VPS gọn hơn.</span>
            </h1>
            <span class="vynx-nightmare-line">Cloud Ops After Dark</span>
            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-xl">
                VynxCloud là nền tảng Cloud VPS dark-tech cho mua gói VPS, thanh toán ví, quản lý MyVPS và hỗ trợ người dùng. Tất cả được thiết kế để triển khai nhanh, quản lý dễ và vận hành ổn định.
            </p>
            <div class="vynx-hero-bot-card glass-card">
                <div class="vynx-alise-avatar">
                    <img src="<?= vc_url('assets/images/alise/girl_blonde_deer_5.png') ?>" alt="Alise bot assistant" width="128" height="128" loading="eager">
                </div>
                <div>
                    <span>ALISE BOT CORE</span>
                    <strong>Bot hỗ trợ khách hàng và quản trị</strong>
                    <p>Chuẩn bị kết nối tư vấn gói VPS, nhắc việc admin và gom tín hiệu vận hành trong dashboard.</p>
                </div>
            </div>
            <div class="vynx-hero-actions flex flex-wrap gap-4 mt-4">
                <a class="btn-primary py-3 px-8 rounded-lg font-semibold flex items-center gap-2" href="<?= vc_url('products/') ?>">
                    Xem gói VPS <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                </a>
                <a class="btn-secondary py-3 px-8 rounded-lg font-semibold flex items-center gap-2" href="<?= vc_url('auth/register.php') ?>">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">terminal</span> Bắt đầu ngay
                </a>
            </div>
            <div class="vynx-trust flex items-center gap-6 mt-8 pt-8 border-t border-glass-border">
                <div class="flex flex-col">
                    <span class="font-headline-md text-headline-md font-bold text-on-surface">99.9%</span>
                    <span class="font-label-mono text-label-mono text-on-surface-variant">Uptime SLA</span>
                </div>
                <div class="flex flex-col">
                    <span class="font-headline-md text-headline-md font-bold text-on-surface">&lt;10s</span>
                    <span class="font-label-mono text-label-mono text-on-surface-variant">Deploy Time</span>
                </div>
                <div class="flex flex-col">
                    <span class="font-headline-md text-headline-md font-bold text-on-surface">MyVPS</span>
                    <span class="font-label-mono text-label-mono text-on-surface-variant">Self-service</span>
                </div>
            </div>
        </div>

        <div class="vynx-hero-visual hidden lg:block" aria-label="Minh họa bảng vận hành VPS VynxCloud">
            <div class="vynx-visual-shell">
                <div class="vynx-visual-rail" aria-hidden="true"></div>

                <div class="vynx-ops-board glass-card">
                    <div class="vynx-ops-head">
                        <div>
                            <span>VYNX OPS</span>
                            <strong>Control Center</strong>
                        </div>
                        <b>ONLINE</b>
                    </div>

                    <div class="vynx-ops-grid">
                        <div class="vynx-ops-stat">
                            <span>ACTIVE VPS</span>
                            <strong>24</strong>
                        </div>
                        <div class="vynx-ops-stat">
                            <span>QUEUE</span>
                            <strong>03</strong>
                        </div>
                        <div class="vynx-ops-stat">
                            <span>BOT REPLY</span>
                            <strong>98%</strong>
                        </div>
                    </div>

                    <div class="vynx-ops-bars">
                        <div style="--bar: 78%; --tone: var(--vynx-pink);"><span>CPU</span><i></i><b>78%</b></div>
                        <div style="--bar: 52%; --tone: var(--vynx-cyan);"><span>RAM</span><i></i><b>52%</b></div>
                        <div style="--bar: 34%; --tone: var(--vynx-green);"><span>DISK</span><i></i><b>34%</b></div>
                    </div>
                </div>

                <div class="vynx-node-card glass-card">
                    <span>NODE-ALPHA-01</span>
                    <strong>SSH reachable</strong>
                    <b>stable</b>
                </div>

                <div class="vynx-terminal-card glass-card">
                    <div class="vynx-terminal-top">
                        <span>TERMINAL</span>
                        <i></i><i></i><i></i>
                    </div>
                    <p>
                        &gt; setup vps --auto<br>
                        &gt; wallet verified<br>
                        &gt; service activated<span>_</span>
                    </p>
                </div>

                <div class="vynx-bot-signal glass-card">
                    <img src="<?= vc_url('assets/images/alise/girl_blonde_deer_5.png') ?>" alt="Alise bot assistant" width="96" height="96" loading="lazy">
                    <div>
                        <span>ALISE BOT</span>
                        <strong>3 việc cần xử lý</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="vynx-section reveal" id="pricing">
        <div class="vynx-section-head">
            <div>
                <span class="vynx-kicker">Bảng giá Cloud VPS</span>
                <h2>Gói VPS nổi bật</h2>
            </div>
            <a class="btn-secondary vynx-small-btn" href="<?= vc_url('products/') ?>">Xem toàn bộ gói VPS</a>
        </div>
        <div class="vynx-pricing-grid">
            <?php foreach ($plans as $index => $plan): ?>
                <article class="vynx-price-card glass-card <?= !empty($plan['featured']) ? 'is-featured' : '' ?>">
                    <div class="vynx-card-top">
                        <span><?= vc_e($plan['badge']) ?></span>
                        <?php if (!empty($plan['featured'])): ?><b>Phổ biến</b><?php endif; ?>
                    </div>
                    <h3><?= vc_e($plan['name']) ?></h3>
                    <p><?= vc_e($plan['desc']) ?></p>
                    <div class="vynx-price"><strong><?= vc_e($plan['price']) ?></strong><span>/tháng</span></div>
                    <ul>
                        <?php foreach ($plan['specs'] as $spec): ?>
                            <li><?= vc_e($spec) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a class="btn-primary vynx-card-btn" href="<?= vc_url('products/show.php?id=' . (int) ($plan['id'] ?? 0)) ?>">Chọn gói</a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="vynx-section reveal" id="control">
        <div class="vynx-control-grid">
            <div class="vynx-dashboard-mock glass-card">
                <div class="vynx-dashboard-head">
                    <span>MyVPS Control Center</span>
                    <b>ONLINE</b>
                </div>
                <div class="vynx-dashboard-list">
                    <div><span>vynx-web-01</span><b class="status-ok">Active</b></div>
                    <div><span>CPU / RAM / Disk</span><b>38% / 62% / 41%</b></div>
                    <div><span>SSH</span><b>root@198.51.100.24 -p 22</b></div>
                    <div><span>Gia hạn</span><b>Còn 26 ngày</b></div>
                </div>
            </div>
            <div class="vynx-control-copy">
                <span class="vynx-kicker">Quản lý VPS dễ dàng</span>
                <h2>Quản lý VPS trong một tài khoản</h2>
                <p>Sau khi thanh toán, tài khoản có thể theo dõi VPS đã mua, trạng thái dịch vụ, thông tin kết nối SSH, thời hạn sử dụng và lịch sử xử lý liên quan.</p>
                <div class="vynx-benefit-list">
                    <?php foreach ($controlItems as $item): ?>
                        <span><i></i><?= vc_e($item) ?></span>
                    <?php endforeach; ?>
                </div>
                <a class="btn-secondary vynx-small-btn" href="<?= vc_url('auth/login.php') ?>">Mở MyVPS</a>
            </div>
        </div>
    </section>

    <section class="vynx-section reveal" id="solutions">
        <div class="text-center mb-16">
            <span class="vynx-kicker mx-auto">Nhu cầu sử dụng</span>
            <h2 class="font-headline-lg text-headline-lg text-on-surface mb-4">Dùng VPS cho nhu cầu thực tế</h2>
            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl mx-auto">VynxCloud tập trung vào những nhu cầu phổ biến khi thuê VPS: chạy website, học quản trị Linux, triển khai API và vận hành tác vụ nền.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($useCases as $case): ?>
                <div class="glass-card rounded-2xl p-6 hover:-translate-y-2 transition-transform duration-300 group">
                    <div class="w-12 h-12 rounded-lg bg-surface-container-high flex items-center justify-center mb-6 group-hover:bg-accent-pink/20 transition-colors">
                        <span class="font-label-mono text-label-mono text-tertiary group-hover:text-accent-pink" aria-hidden="true"><?= vc_e($case['kicker']) ?></span>
                    </div>
                    <h3 class="font-headline-md text-lg font-semibold text-on-surface mb-2"><?= vc_e($case['title']) ?></h3>
                    <p class="font-body-md text-sm text-on-surface-variant"><?= vc_e($case['text']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="vynx-section reveal" id="workflow">
        <div class="text-center mb-16">
            <span class="vynx-kicker mx-auto">Quy trình</span>
            <h2 class="font-headline-lg text-headline-lg text-on-surface mb-4">Quy trình mua và quản lý rõ ràng</h2>
            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl mx-auto">Luồng sử dụng được chia theo từng bước rõ ràng, từ chọn gói đến thanh toán và theo dõi VPS sau khi được bàn giao.</p>
        </div>
        <div class="vynx-workflow-grid">
            <?php foreach ($workflow as $step): ?>
                <article class="vynx-step-card glass-card">
                    <span><?= vc_e($step['step']) ?></span>
                    <h3><?= vc_e($step['title']) ?></h3>
                    <p><?= vc_e($step['text']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="vynx-section reveal" id="faq">
        <div class="vynx-faq-grid">
            <div>
                <span class="vynx-kicker">FAQ</span>
                <h2>Câu hỏi thường gặp</h2>
                <p>Người dùng có thể xem các câu hỏi thường gặp về gói VPS, thanh toán, quản lý dịch vụ và hỗ trợ kỹ thuật.</p>
            </div>
            <div class="vynx-faq-list">
                <?php foreach ($faqs as $index => $faq): ?>
                    <details class="vynx-faq-item glass-card" <?= $index === 0 ? 'open' : '' ?>>
                        <summary><?= vc_e($faq['q']) ?></summary>
                        <p><?= vc_e($faq['a']) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="vynx-section reveal" id="support">
        <div class="vynx-cta-panel glass-card">
            <div>
                <span class="vynx-kicker">Hỗ trợ & góp ý</span>
                <h2>Sẵn sàng chọn gói Cloud VPS phù hợp?</h2>
                <p>Bắt đầu bằng một tài khoản VynxCloud để xem gói VPS, quản lý số dư ví, theo dõi đơn hàng và gửi phản hồi khi cần hỗ trợ.</p>
            </div>
            <div class="vynx-cta-actions">
                <a class="btn-primary vynx-small-btn" href="<?= vc_url('products/') ?>">Xem gói VPS</a>
                <a class="btn-secondary vynx-small-btn" href="<?= vc_url('auth/login.php') ?>">Gửi góp ý</a>
            </div>
        </div>
    </section>
</main>
<?php
}, [
    'title' => 'VynxCloud - Modern Cloud VPS',
    'description' => 'VynxCloud là nền tảng Cloud VPS dark-tech cho mua gói VPS, thanh toán ví, quản lý MyVPS và hỗ trợ người dùng.',
    'stylesheet' => 'assets/css/vynx-home.min.css',
    'body_class' => 'font-body-md text-body-md antialiased selection:bg-accent-pink selection:text-white min-h-screen flex flex-col',
]);
