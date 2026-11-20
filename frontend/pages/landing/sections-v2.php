<?php
// Chỉ xử lý hiển thị. Giá và URL đặt hàng vẫn lấy từ index.php.
$escape = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$url = static fn (string $path): string => $escape($landingUrl($path));
$asset = static fn (string $name): string => $url('/assets/images/landing/' . $name);
$capabilities = [
    ['Chọn đúng tài nguyên', 'CPU · RAM · Lưu trữ', 'M9 3H5v4M15 3h4v4M3 9v6m18-6v6M5 17v4h4m6 0h4v-4M8 8h8v8H8z'],
    ['Kiểm soát chi phí', 'Giá và chu kỳ trước khi mua', 'M4 7h16v13H4zM4 7V4h13v3M16 12h4v4h-4z'],
    ['Quản lý tập trung', 'Dịch vụ trong Console', 'M3 4h18v13H3zM8 21h8M12 17v4M7 8h3v5H7zM14 8h3m-3 4h3'],
    ['Kết nối hỗ trợ', 'Chat và hệ thống ticket', 'M4 13v-1a8 8 0 0 1 16 0v1M4 12H2v6h4v-6H4m16 0h2v6h-4v-6h2M18 18v3h-6'],
];
$cases = [
    ['website', 'Website & API', 'Không gian riêng cho ứng dụng.', 'Tách môi trường web, API và cơ sở dữ liệu theo nhu cầu. Chọn tài nguyên phù hợp với lượng truy cập và ứng dụng của bạn.', 'HTTP / HTTPS', "client → reverse proxy → application\n                      ↳ database", 'ri-window-line'],
    ['automation', 'Bot & Automation', 'Để tác vụ tiếp tục vận hành.', 'Dùng VPS thật cho bot, webhook hoặc worker. Dịch vụ Cronjob cung cấp lựa chọn lập lịch riêng trong danh mục.', 'SCHEDULE / WORKER', "schedule → task → result\nwebhook  → queue → worker", 'ri-robot-2-line'],
    ['development', 'Development', 'Thử bản mới trong môi trường riêng.', 'Tạo staging, chạy thử API hoặc chia sẻ môi trường phát triển cho nhóm trước khi đưa thay đổi vào sử dụng.', 'DEVELOP / TEST / RELEASE', "repository → staging → review\n                      ↳ release", 'ri-code-s-slash-line'],
    ['linux', 'Linux & DevOps', 'Chủ động với môi trường Linux.', 'Thực hành SSH, Docker và reverse proxy trên VPS thật. Kiểm tra hệ điều hành được hỗ trợ tại trang đặt dịch vụ.', 'SHELL / CONTAINERS', "ssh → linux host → containers\n                 ↳ reverse proxy", 'ri-terminal-window-line'],
    ['game', 'Game server', 'Một môi trường cho cộng đồng.', 'Đối chiếu CPU, RAM, kết nối và yêu cầu của trò chơi trước khi chọn VPS. Khả năng vận hành tùy thuộc cấu hình gói.', 'CLIENT / SERVER', "players → game service\n        ↳ persistent storage", 'ri-gamepad-line'],
    ['ai', 'AI service', 'Chọn tài nguyên theo mô hình.', 'Triển khai API hoặc ứng dụng AI khi tài nguyên đáp ứng yêu cầu. Kiểm tra CPU/RAM của gói; không mặc định có GPU.', 'APPLICATION / INFERENCE', "application → inference service\n            ↳ model storage", 'ri-brain-line'],
];
$caseNodes = [
    'website' => ['CLIENT', 'GATEWAY', 'APPLICATION', 'DATABASE'],
    'automation' => ['TRIGGER', 'SCHEDULER', 'WORKER', 'RESULT'],
    'development' => ['REPOSITORY', 'BUILD', 'STAGING', 'REVIEW'],
    'linux' => ['SSH CLIENT', 'LINUX HOST', 'CONTAINER', 'VOLUME'],
    'game' => ['PLAYERS', 'CONNECTION', 'GAME HOST', 'STATE'],
    'ai' => ['CLIENT', 'API', 'INFERENCE', 'MODEL'],
];
$nodePositions = [[20, 40], [210, 40], [400, 40], [400, 205]];
?>
<div class="v2-hero-stage" data-hero-stage>
    <section class="landing-hero landing-section" aria-labelledby="landing-hero-title">
        <?php require $projectRoot . '/frontend/layouts/landing/hero-glitch.php'; ?>
        <div class="landing-container landing-hero-grid">
            <div class="landing-hero-copy">
                <span class="landing-eyebrow" data-entrance><span class="v2-status-dot" aria-hidden="true"></span> VYNXCLOUD / CLOUD INFRASTRUCTURE</span>
                <h1 id="landing-hero-title" data-entrance><span class="v2-hero-line"><span data-hero-line data-shiny-text>Cloud VPS mạnh mẽ.</span></span> <span class="v2-hero-line"><span data-hero-line data-shiny-text>Vận hành thật nhẹ.</span></span></h1>
                <p data-entrance>Hạ tầng cho ý tưởng tiếp theo. Chọn tài nguyên rõ ràng, kiểm soát chi phí và quản lý dịch vụ trong một Console — để bạn tập trung vào sản phẩm.</p>
                <div class="landing-hero-actions" data-entrance>
                    <a class="landing-button landing-button-primary landing-button-lg" href="<?= $url($landingProductPath) ?>">Khám phá sản phẩm <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a>
                    <a class="landing-button landing-button-outline landing-button-lg" href="<?= $escape($landingContactUrl) ?>" target="_blank" rel="noopener noreferrer">Liên hệ tư vấn <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
                </div>
                <ul class="landing-hero-points" data-entrance aria-label="Thông tin dịch vụ">
                    <li><i class="ri-check-line" aria-hidden="true"></i> Cấu hình rõ ràng</li>
                    <li><i class="ri-check-line" aria-hidden="true"></i> Giá từ danh mục</li>
                    <li><i class="ri-check-line" aria-hidden="true"></i> Quản lý tập trung</li>
                </ul>
            </div>
        </div>
    </section>
    <section class="v2-console landing-container" id="console-preview" aria-labelledby="console-title" data-reveal="scale">
        <div class="v2-console-label"><h2 id="console-title">VynxCloud Console</h2><a href="<?= $url('/home') ?>">Mở Console <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
        <figure class="v2-console-frame">
            <div class="v2-browser-bar" aria-hidden="true"><span class="v2-browser-dots"><b></b><b></b><b></b></span><span>VynxCloud / Console / Dịch vụ</span><i class="ri-lock-line"></i></div>
            <a href="<?= $url('/home') ?>" aria-label="Khám phá giao diện VynxCloud Console"><img src="<?= $asset('console-management-demo.webp') ?>" width="960" height="640" alt="<?= $escape(vynx_presentation_label($db,'landing_preview_caption','Giao diện quản lý VPS từ website chính VynxCloud, hiển thị dữ liệu mô phỏng và không có kết nối SSH thật')) ?>" fetchpriority="high" decoding="async"></a>
            <figcaption><?= $escape(vynx_presentation_label($db,'landing_preview_caption','Giao diện quản lý VPS từ website chính · Dữ liệu trong ảnh là mô phỏng, không phải máy chủ đang vận hành. Xem danh mục để kiểm tra dịch vụ hiện có.')) ?></figcaption>
        </figure>
    </section>
</div>
<script>
// Khởi động khi HTML phần đầu trang đã được phân tích, không chờ các script, ảnh hoặc kết nối mạng phía sau.
if (window.VynxEntrance && window.VynxEntrance.start) window.VynxEntrance.start();
</script>

<section class="v2-capabilities" aria-label="Từ lựa chọn đến quản lý">
    <div class="landing-container v2-capability-grid">
        <?php foreach ($capabilities as [$title, $description, $path]) : ?>
        <div class="v2-capability" data-reveal="fade"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $escape($path) ?>"/></svg><div><strong><?= $escape($title) ?></strong><span><?= $escape($description) ?></span></div></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="landing-section v2-services" id="dich-vu" aria-labelledby="services-title">
    <div class="landing-container">
        <div class="landing-section-heading landing-section-heading-split" data-reveal="fade"><div><span class="landing-section-kicker">01 / DANH MỤC DỊCH VỤ</span><h2 id="services-title">Hạ tầng phù hợp.<br>Khởi đầu đúng chỗ.</h2></div><p>Từ một website đến tác vụ tự động.<br>Chọn dịch vụ theo cách bạn làm việc.</p></div>
        <div class="v2-service-grid">
            <article class="v2-service-card" data-reveal="slide">
                <a class="v2-service-visual v2-rack-visual" href="<?= $url($landingProductPath) ?>" aria-label="Xem danh mục Cloud VPS"><img src="<?= $asset('server-racks.webp') ?>" width="768" height="512" alt="Minh họa máy chủ rack bằng kim loại graphite, không phải ảnh hạ tầng VynxCloud" loading="lazy" decoding="async"><span class="v2-visual-label">COMPUTE / INFRASTRUCTURE</span></a>
                <div class="v2-service-copy"><span class="v2-mono">01 / COMPUTE</span><h3>Cloud VPS</h3><p>Chọn CPU, RAM, lưu trữ và chu kỳ. Theo dõi dịch vụ trong Console.</p><a class="landing-text-link" href="<?= $url($landingProductPath) ?>">Xem gói VPS <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
            </article>
            <article class="v2-service-card" data-reveal="slide">
                <a class="v2-service-visual v2-hosting-visual" href="<?= $url('/hosting') ?>" aria-label="Xem danh mục Web Hosting"><img src="<?= $asset('hosting-live.webp') ?>" width="1000" height="600" alt="Ảnh chụp danh mục Web Hosting thật từ VynxCloud Console" loading="lazy" decoding="async"><span class="v2-visual-label">WEB / HOSTING CATALOG</span></a>
                <div class="v2-service-copy"><span class="v2-mono">02 / WEB</span><h3>Web Hosting</h3><p>Khám phá gói hosting, tài nguyên và điều kiện sử dụng trước khi lựa chọn.</p><a class="landing-text-link" href="<?= $url('/hosting') ?>">Khám phá hosting <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
            </article>
            <article class="v2-service-card" data-reveal="slide">
                <a class="v2-service-visual v2-cron-visual" href="<?= $url('/cronjob') ?>" aria-label="Xem dịch vụ Cronjob"><img src="<?= $asset('automation-nodes.webp') ?>" width="768" height="512" alt="Minh họa các nút xử lý công nghiệp kết nối thành luồng tự động hóa" loading="lazy" decoding="async"><span class="v2-visual-label">SCHEDULE / EXECUTE / REPEAT</span></a>
                <div class="v2-service-copy"><span class="v2-mono">03 / AUTOMATION</span><h3>Cronjob</h3><p>Lập lịch tác vụ, theo dõi các tùy chọn và quản lý công việc định kỳ.</p><a class="landing-text-link" href="<?= $url('/cronjob') ?>">Xem dịch vụ cronjob <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
            </article>
        </div>
        <p class="v2-asset-note">Server rack và mạng kết nối là hình minh họa. Ảnh giao diện chụp từ Console công khai; giá và tính khả dụng xem tại danh mục.</p>
    </div>
</section>

<section class="landing-section v2-benefits" id="loi-ich" aria-labelledby="benefits-title">
    <div class="landing-container">
        <div class="landing-section-heading" data-reveal="fade"><span class="landing-section-kicker">02 / VÌ SAO VYNX</span><h2 id="benefits-title">Ít bước vận hành.<br>Nhiều không gian phát triển.</h2><p>Thông tin ở đúng nơi, từ khi chọn gói đến lúc quản lý dịch vụ.</p></div>
        <div class="v2-bento-grid">
            <article class="v2-bento v2-bento-console" data-reveal="scale"><div><span class="v2-mono">CONTROL / CONSOLE</span><h3>Một nơi cho dịch vụ của bạn.</h3><p>Xem dịch vụ đã mua, thời hạn và các thao tác được hỗ trợ trong tài khoản.</p><a class="landing-text-link" href="<?= $url('/home') ?>">Truy cập Console <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div><img src="<?= $asset('console-live.webp') ?>" width="1440" height="900" alt="Giao diện Console VynxCloud ở trang danh mục VPS công khai" loading="lazy" decoding="async"></article>
            <article class="v2-bento v2-bento-resources" data-reveal="scale"><span class="v2-mono">RESOURCES / CONFIGURATION</span><h3>Cấu hình dễ so sánh.</h3><p>CPU, RAM và lưu trữ được lấy từ danh mục gói.</p><dl><div><dt>CPU</dt><dd>Tài nguyên xử lý</dd></div><div><dt>RAM</dt><dd>Bộ nhớ ứng dụng</dd></div><div><dt>Storage</dt><dd>Dung lượng lưu trữ</dd></div></dl><img class="v2-resource-racks" src="<?= $asset('server-racks.webp') ?>" width="768" height="512" alt="" loading="lazy" decoding="async"></article>
            <article class="v2-bento" data-reveal="fade"><i class="ri-wallet-3-line" aria-hidden="true"></i><h3>Chi phí trong tầm kiểm soát.</h3><p>Kiểm tra giá và chu kỳ trước khi thanh toán. Tra cứu giao dịch ngay trong tài khoản.</p><a class="landing-text-link" href="<?= $url('/customer/invoice') ?>">Lịch sử thanh toán <i class="ri-arrow-right-line" aria-hidden="true"></i></a></article>
            <article class="v2-bento" data-reveal="fade"><i class="ri-terminal-box-line" aria-hidden="true"></i><h3>Chọn môi trường phù hợp.</h3><p>Hệ điều hành và tùy chọn tương thích hiển thị tại trang đặt VPS, tùy theo gói.</p><div class="v2-system-tags"><span>Linux</span><span>VPS</span><span>Console</span></div></article>
            <article class="v2-bento v2-bento-network" data-reveal="fade"><img src="<?= $asset('automation-nodes.webp') ?>" width="768" height="512" alt="" loading="lazy" decoding="async"><div><i class="ri-customer-service-2-line" aria-hidden="true"></i><h3>Kết nối hỗ trợ có ngữ cảnh.</h3><p>Trao đổi qua chat hoặc gửi ticket từ tài khoản. Thời gian xử lý theo chính sách hỗ trợ.</p><?php if (!vynx_is_ai_account($data_user ?? [])) : ?><button class="landing-text-link" type="button" data-support-chat-open>Mở chat hỗ trợ <i class="ri-arrow-right-line" aria-hidden="true"></i></button><?php else : ?><a class="landing-text-link" href="<?= $url('/home') ?>">Mở Console <i class="ri-arrow-right-line" aria-hidden="true"></i></a><?php endif; ?></div></article>
        </div>
    </div>
</section>

<section class="landing-section landing-products" id="san-pham" aria-labelledby="products-title">
    <div class="landing-container">
        <div class="landing-section-heading landing-section-heading-split" data-reveal="fade"><div><span class="landing-section-kicker">03 / BẢNG GIÁ CLOUD VPS</span><h2 id="products-title">Bắt đầu vừa đủ.<br>Mở rộng theo nhu cầu.</h2><p>Giá theo tháng từ danh mục hiện tại. Kiểm tra chu kỳ và tùy chọn khi đặt dịch vụ.</p></div><a class="landing-text-link" href="<?= $url($landingProductPath) ?>">Tất cả cấu hình <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
        <aside class="v2-pricing-notice"><i class="ri-information-line" aria-hidden="true"></i><p><strong>Kiểm tra nhãn DEMO trước khi chọn.</strong> Gói có nhãn DEMO không phải cam kết cấp máy chủ hoặc SSH/RDP thật. DEMO không đồng nghĩa miễn phí: kiểm tra phạm vi trải nghiệm và khoản trừ từ số dư ví tại bước thanh toán.</p></aside>
        <div class="landing-plan-grid">
            <?php foreach ($landingPlans as $plan) : ?>
            <article class="landing-plan-card<?= $plan['featured'] ? ' is-featured' : '' ?>" data-reveal="fade">
                <div class="landing-plan-header"><span class="v2-mono"><?= !empty($plan['is_demo']) ? $escape(vynx_presentation_label($db,'landing_plan_label','DEMO / MÔ PHỎNG')) : 'CLOUD VPS' ?></span><h3><?= $escape($plan['name']) ?></h3></div>
                <div class="landing-plan-price"><?php if ($plan['price'] !== null) : ?><strong><?= format_cash($plan['price']) ?>đ</strong><span>/ tháng</span><?php else : ?><strong>Xem giá</strong><span>tại trang sản phẩm</span><?php endif; ?></div>
                <ul class="landing-plan-specs"><?php foreach ($plan['specs'] as $spec) : ?><li><span><?= $escape($spec['label']) ?></span><strong><?= $escape($spec['value']) ?><?= $spec['unit'] !== '' ? ' ' . $escape($spec['unit']) : '' ?></strong></li><?php endforeach; ?></ul>
                <p class="v2-plan-note"><?= !empty($plan['is_demo']) ? 'Gói DEMO · Kiểm tra giới hạn tại trang đăng ký.' : 'Xem hệ điều hành và tùy chọn tại bước đăng ký.' ?></p>
                <?php $planHref = $plan['id'] !== '' ? '/vps?package=' . rawurlencode($plan['id']) : $landingProductPath; ?>
                <a class="landing-button <?= $plan['featured'] ? 'landing-button-primary' : 'landing-button-outline' ?> landing-plan-action" href="<?= $url($planHref) ?>"><?= !empty($plan['is_demo']) ? 'Xem gói demo' : 'Xem cấu hình' ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
            </article>
            <?php endforeach; ?>
            <?php if ($landingPlans === []) : ?><div class="v2-pricing-empty"><i class="ri-server-line" aria-hidden="true"></i><h3>Kiểm tra cấu hình tại danh mục.</h3><p>Bảng giá chưa tải được. Mở danh mục để xem giá và tình trạng gói trước khi đặt.</p><a class="landing-button landing-button-outline" href="<?= $url($landingProductPath) ?>">Xem danh mục VPS <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div><?php endif; ?>
        </div>
    </div>
</section>

<section class="landing-section v2-use-cases" id="use-case" aria-labelledby="use-case-title">
    <div class="landing-container">
        <div class="landing-section-heading" data-reveal="fade"><span class="landing-section-kicker">04 / Ý TƯỞNG TRIỂN KHAI</span><h2 id="use-case-title">Dành cho cách bạn xây dựng.</h2><p>Chọn tài nguyên theo yêu cầu của ứng dụng và môi trường vận hành.</p></div>
        <div class="v2-use-showcase" data-use-cases data-reveal="fade">
            <div class="v2-use-tabs" role="tablist" aria-label="Nhu cầu sử dụng VPS" hidden><?php foreach ($cases as $index => $case) : ?><button type="button" role="tab" id="tab-<?= $escape($case[0]) ?>" aria-controls="panel-<?= $escape($case[0]) ?>" aria-selected="<?= $index === 0 ? 'true' : 'false' ?>" tabindex="<?= $index === 0 ? '0' : '-1' ?>"><i class="<?= $escape($case[6]) ?>" aria-hidden="true"></i><?= $escape($case[1]) ?></button><?php endforeach; ?></div>
            <div class="v2-use-panels">
                <?php foreach ($cases as $index => $case) : ?>
                <article class="v2-use-panel" id="panel-<?= $escape($case[0]) ?>" data-use-panel>
                    <div class="v2-use-copy">
                        <span class="v2-mono"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?> / <?= $escape($case[1]) ?></span>
                        <h3><?= $escape($case[2]) ?></h3><p><?= $escape($case[3]) ?></p>
                        <a class="landing-text-link" href="<?= $url($case[0] === 'automation' ? '/cronjob' : $landingProductPath) ?>">Khám phá dịch vụ <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a>
                    </div>
                    <figure class="v2-signal-figure" data-signal-figure>
                        <div class="v2-signal-heading"><span class="v2-mono"><?= $escape($case[4]) ?></span><span class="v2-signal-kind">ARCHITECTURE STUDY</span></div>
                        <div class="v2-signal-stage">
                            <img class="v2-signal-art" src="<?= $asset($case[0] === 'game' || $case[0] === 'linux' ? 'server-racks.webp' : 'automation-nodes.webp') ?>" width="768" height="512" alt="" loading="lazy" decoding="async">
                            <svg class="v2-signal-map" viewBox="0 0 560 300" role="img" aria-labelledby="signal-title-<?= $escape($case[0]) ?>">
                                <title id="signal-title-<?= $escape($case[0]) ?>">Sơ đồ gợi ý <?= $escape($case[1]) ?>: <?= $escape(implode(' → ', $caseNodes[$case[0]])) ?></title>
                                <g fill="none" class="v2-signal-routes"><path d="M160 72H210"/><path d="M350 72H400"/><path d="M470 104V205"/><path d="M280 104V237H400" class="v2-signal-return"/></g>
                                <g fill="none" class="v2-signal-traces"><?php foreach (['M160 72H210', 'M350 72H400', 'M470 104V205'] as $path) : ?><path data-signal-segment pathLength="1" d="<?= $escape($path) ?>"/><?php endforeach; ?></g>
                                <?php foreach ($caseNodes[$case[0]] as $nodeIndex => $node) : [$x, $y] = $nodePositions[$nodeIndex]; ?>
                                <g class="v2-signal-node" data-signal-node transform="translate(<?= $x ?> <?= $y ?>)">
                                    <rect width="140" height="64" rx="3"/><path d="M0 12V0H12M128 64H140V52" class="v2-node-corners"/>
                                    <text x="12" y="19" class="v2-node-index">0<?= $nodeIndex + 1 ?> /</text><text x="12" y="43" class="v2-node-label"><?= $escape($node) ?></text>
                                    <circle cx="140" cy="32" r="3" class="v2-node-port"/>
                                </g>
                                <?php endforeach; ?>
                                <text x="20" y="235" class="v2-signal-annotation"><?= $case[0] === 'automation' ? '*/5 * * * *' : 'WORKLOAD → INFRASTRUCTURE' ?></text>
                                <text x="20" y="255" class="v2-signal-annotation">LOGICAL FLOW / <?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></text>
                            </svg>
                        </div>
                        <figcaption><span><strong data-signal-status aria-live="polite">Sơ đồ gợi ý</strong><small>Minh họa kiến trúc · Không phải dữ liệu vận hành</small></span><button type="button" class="v2-signal-play" data-signal-play hidden><i class="ri-play-line" aria-hidden="true"></i> Phát luồng</button></figcaption>
                    </figure>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="landing-section landing-process" id="bat-dau" aria-labelledby="process-title">
    <div class="landing-container"><div class="landing-section-heading" data-reveal="fade"><span class="landing-section-kicker">05 / BẮT ĐẦU VỚI VYNX</span><h2 id="process-title">Ba bước. Một luồng rõ ràng.</h2></div><ol class="landing-process-grid"><li data-reveal="fade"><span>01</span><i class="ri-layout-grid-line" aria-hidden="true"></i><h3>Chọn dịch vụ</h3><p>Xem tài nguyên, chu kỳ và nhãn DEMO. Đối chiếu với nhu cầu trước khi chọn.</p></li><li data-reveal="fade"><span>02</span><i class="ri-secure-payment-line" aria-hidden="true"></i><h3>Xác nhận thanh toán</h3><p>Đăng nhập, kiểm tra số tiền và điều khoản rồi thanh toán theo luồng hiện có.</p></li><li data-reveal="fade"><span>03</span><i class="ri-dashboard-3-line" aria-hidden="true"></i><h3>Quản lý trong Console</h3><p>Theo dõi trạng thái xử lý, thời hạn và thao tác khả dụng của dịch vụ trong tài khoản.</p></li></ol></div>
</section>

<section class="landing-section v2-policies" aria-labelledby="policies-title"><div class="landing-container"><div class="landing-section-heading" data-reveal="fade"><span class="landing-section-kicker">THÔNG TIN TRƯỚC KHI MUA</span><h2 id="policies-title">Quyết định với đủ thông tin.</h2></div><div class="v2-policy-links"><a href="<?= $url('/policies/service') ?>"><i class="ri-file-shield-2-line" aria-hidden="true"></i><span><strong>Chính sách dịch vụ</strong><small>Phạm vi và điều kiện sử dụng.</small></span><i class="ri-arrow-right-up-line" aria-hidden="true"></i></a><a href="<?= $url('/policies/payment-refund') ?>"><i class="ri-bank-card-line" aria-hidden="true"></i><span><strong>Thanh toán & hoàn tiền</strong><small>Thông tin xử lý giao dịch.</small></span><i class="ri-arrow-right-up-line" aria-hidden="true"></i></a><a href="<?= $url('/policies/privacy') ?>"><i class="ri-lock-line" aria-hidden="true"></i><span><strong>Quyền riêng tư</strong><small>Cách sử dụng và bảo vệ dữ liệu.</small></span><i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div></div></section>

<section class="landing-section landing-faq" id="faq" aria-labelledby="faq-title"><div class="landing-container landing-faq-layout"><div class="landing-section-heading landing-faq-heading" data-reveal="fade"><span class="landing-section-kicker">06 / CÂU HỎI THƯỜNG GẶP</span><h2 id="faq-title">Bạn hỏi.<br>Vynx giải đáp.</h2><p>Cần trao đổi về cấu hình hoặc dịch vụ?</p><?php if (!vynx_is_ai_account($data_user ?? [])) : ?><button class="landing-text-link" type="button" data-support-chat-open>Chat hỗ trợ <i class="ri-arrow-right-line" aria-hidden="true"></i></button><?php else : ?><a class="landing-text-link" href="<?= $url('/home') ?>">Mở Console <i class="ri-arrow-right-line" aria-hidden="true"></i></a><?php endif; ?></div><div class="landing-faq-list" data-reveal="fade">
    <?php $faqs = [
        ['Gói DEMO có máy chủ thật không?', 'Không mặc định được cấp máy chủ hoặc kết nối SSH/RDP thật khi chọn gói gắn nhãn DEMO. Kiểm tra phạm vi trải nghiệm, nhãn gói và số tiền tại trang đăng ký trước khi thanh toán.'],
        ['Giá hiển thị tính theo chu kỳ nào?', 'Bảng giá landing tính theo tháng từ danh mục hiện tại. Giá, chu kỳ và các tùy chọn được xác nhận tại trang đặt dịch vụ.'],
        ['Cloud VPS được triển khai trong bao lâu?', 'Sau khi đơn hàng và thanh toán được xác nhận, hệ thống tiếp nhận và xử lý dịch vụ. Kiểm tra trạng thái trong Console; thời gian xử lý phụ thuộc gói và nhà cung cấp.'],
        ['Tôi nên chọn bao nhiêu CPU và RAM?', 'Cấu hình phụ thuộc ứng dụng, lượng truy cập và dung lượng cần lưu trữ. Gửi thông tin dự án qua chat hoặc ticket để trao đổi trước khi chọn.'],
        ['Thanh toán xong, tôi theo dõi ở đâu?', vynx_presentation_label($db,'landing_tracking','Mở Console và vào lịch sử Cloud VPS để xem trạng thái xử lý, thời hạn và thông tin dịch vụ. Với gói có nhãn DEMO, không dùng thông tin mô phỏng để kết nối máy chủ thật.')],
        ['Có những hệ điều hành nào?', 'Các lựa chọn tương thích được hiển thị tại trang đặt VPS, tùy theo gói và nhà cung cấp. Kiểm tra hệ điều hành cùng điều kiện của gói trước khi xác nhận.'],
        ['Có thể nâng cấp khi nhu cầu tăng không?', 'Các tùy chọn nâng cấp phụ thuộc gói và hạ tầng hiện tại. Kiểm tra thao tác khả dụng trong Console hoặc gửi ticket hỗ trợ.'],
        ['Vynx có hỗ trợ cài đặt phần mềm không?', 'Đội ngũ hỗ trợ hướng dẫn các vấn đề liên quan đến dịch vụ. Phạm vi cài đặt chuyên sâu được trao đổi theo yêu cầu cụ thể. Tiếp nhận yêu cầu 24/7 không đồng nghĩa xử lý ngay lập tức.'],
    ]; foreach ($faqs as [$question, $answer]) : ?><details><summary><?= $escape($question) ?><i class="ri-add-line" aria-hidden="true"></i></summary><div class="v2-faq-answer"><p><?= $escape($answer) ?></p></div></details><?php endforeach; ?>
</div></div></section>


<?php require dirname(__DIR__,2).'/components/landing-reviews.php'; ?>

<section class="landing-final-cta" aria-labelledby="final-cta-title" data-pixel-magnet='{"count":50,"flow":"contract","spread":0.5,"follow":6,"decay":1.2,"color":"#852541","hotColor":"#f70052","cursorInteraction":true,"velocityActivation":true,"backgroundColor":"transparent"}'><div class="landing-container"><div class="landing-final-cta-card" data-reveal="scale"><div><span class="landing-section-kicker">Ý TƯỞNG CỦA BẠN. KHÔNG GIAN CỦA BẠN.</span><h2 id="final-cta-title">Xây điều tiếp theo.<br>Bắt đầu cùng Vynx.</h2><p>Chọn tài nguyên phù hợp, kiểm tra điều kiện và bắt đầu.</p></div><div class="landing-final-actions"><a class="landing-button landing-button-primary landing-button-lg" href="<?= $url($landingProductPath) ?>">Khám phá sản phẩm <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a><a class="landing-button landing-button-outline landing-button-lg" href="<?= $url($landingIsAuthenticated ? '/customer/history/vps' : '/register') ?>"><?= $landingIsAuthenticated ? 'Dịch vụ của tôi' : 'Tạo tài khoản' ?></a></div></div></div></section>
