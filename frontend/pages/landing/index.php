<?php
$projectRoot = realpath(dirname(__DIR__, 3));
if ($projectRoot === false) {
    http_response_code(500);
    exit('Không thể xác định thư mục dự án.');
}

// Internal rewrites keep Apache's global document root on subfolder installs.
// Normalize it only for this standalone landing request so project services
// and bootstrap includes always resolve against the Vynx source directory.
$_SERVER['DOCUMENT_ROOT'] = $projectRoot;

require_once $projectRoot . '/backend/bootstrap/init.php';

$landingIsAuthenticated = !empty($user) && !empty($data_user);
$landingAccountLabel = $landingIsAuthenticated
    ? (string) (($data_user['provider'] ?? '') === 'google'
        ? ($data_user['name'] ?? $data_user['username'] ?? 'Tài khoản')
        : ($data_user['username'] ?? 'Tài khoản'))
    : '';

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$landingBasePath = rtrim(str_replace('/index.php', '', $scriptName), '/');
if ($landingBasePath === '/') {
    $landingBasePath = '';
}

$landingUrl = static function (string $path) use ($landingBasePath): string {
    if ($path === '' || preg_match('~^(?:https?:)?//|^#~i', $path)) {
        return $path;
    }

    $normalizedPath = '/' . ltrim($path, '/');
    return $landingBasePath . $normalizedPath;
};

$landingProductPath = '/home?tab=vps';
$landingContactUrl = trim((string)$db->site('telegram')) ?: $landingUrl('/customer/ticket');
$landingOfficeMapUrl = 'https://maps.app.goo.gl/rsovxwU89SuX1MKKA';
$landingOfficeMapEmbedUrl = 'https://www.google.com/maps?q=10.9575655,106.7118247&z=16&output=embed';

$landingLogoUrl = trim((string) ($db->site('logo') ?? ''));
if ($landingLogoUrl !== '' && !preg_match('~^(?:https?:)?//~i', $landingLogoUrl)) {
    $landingLogoUrl = $landingUrl($landingLogoUrl);
}

$landingAvatarUrl = $landingIsAuthenticated
    ? $landingUrl(user_avatar_url($data_user))
    : '';
$landingAvatarFrameUrl = $landingIsAuthenticated
    ? user_avatar_frame_url($data_user)
    : '';
$landingAvatarHasFrame = $landingAvatarFrameUrl !== '';
if ($landingAvatarHasFrame) {
    $landingAvatarFrameUrl = $landingUrl($landingAvatarFrameUrl);
}

$landingTitle = (string)$db->site('title');
$landingDescription = (string)$db->site('description');
$landingFavicon = (string)($db->site('favicon') ?? '');
if ($landingFavicon !== '' && !preg_match('~^(?:https?:)?//~i', $landingFavicon)) {
    $landingFavicon = $landingUrl($landingFavicon);
}

$landingCssPath = $projectRoot . '/frontend/public/assets/css/landing.css';
$landingJsPath = $projectRoot . '/frontend/public/assets/js/landing.js';
$landingCssVersion = is_file($landingCssPath) ? (string)filemtime($landingCssPath) : (string)time();
$landingJsVersion = is_file($landingJsPath) ? (string)filemtime($landingJsPath) : (string)time();

$landingPlans = [];
$landingPlanNames = ['Starter', 'Growth', 'Performance'];

try {
    $vpsApi = new TdhostAPI();
    $vpsResponse = $vpsApi->getProducts('vps');
    $vpsMargin = (float)($db->site('vps_profit_margin_percent') ?: 0);

    if (($vpsResponse['error'] ?? 1) === 0 && !empty($vpsResponse['data']) && is_array($vpsResponse['data'])) {
        foreach (array_slice($vpsResponse['data'], 0, 3) as $index => $plan) {
            $monthlyAmount = (float)($plan['pricing']['monthly']['amount'] ?? 0);
            $monthlyPrice = $monthlyAmount + ($monthlyAmount * $vpsMargin / 100);

            $landingPlans[] = [
                'id' => (string)($plan['id'] ?? ''),
                'label' => $landingPlanNames[$index] ?? ('Gói ' . ($index + 1)),
                'name' => (string)($plan['name'] ?? 'Cloud VPS'),
                'price' => $monthlyPrice,
                'cpu' => (string)($plan['cpu'] ?? '1'),
                'ram' => (string)($plan['ram'] ?? '1'),
                'disk' => (string)($plan['disk'] ?? '20'),
                'bandwidth' => (string)($plan['bandwidth'] ?? 'Theo cấu hình'),
                'featured' => $index === 1,
            ];
        }
    }
} catch (Throwable $error) {
    $landingPlans = [];
}

if ($landingPlans === []) {
    $landingPlans = [
        ['id' => '', 'label' => 'Starter', 'name' => 'Cloud VPS cơ bản', 'price' => null, 'cpu' => '1+', 'ram' => '1+', 'disk' => '20+', 'bandwidth' => 'Theo cấu hình', 'featured' => false],
        ['id' => '', 'label' => 'Growth', 'name' => 'Cloud VPS linh hoạt', 'price' => null, 'cpu' => '2+', 'ram' => '4+', 'disk' => '30+', 'bandwidth' => 'Theo cấu hình', 'featured' => true],
        ['id' => '', 'label' => 'Performance', 'name' => 'Cloud VPS hiệu năng', 'price' => null, 'cpu' => '4+', 'ram' => '8+', 'disk' => '50+', 'bandwidth' => 'Theo cấu hình', 'featured' => false],
    ];
}

require $projectRoot . '/frontend/layouts/landing/header.php';
?>

<?php if ((string)$db->site('notice_home') !== ''): ?>
<div class="landing-container"><div class="vynx-admin-content" data-admin-content="notice_home"><?= $db->site('notice_home') ?></div></div>
<?php endif; ?>
<section class="landing-hero landing-section" aria-labelledby="landing-hero-title">
    <div class="landing-container landing-hero-grid">
        <div class="landing-hero-copy">
            <span class="landing-eyebrow"><i class="ri-flashlight-line" aria-hidden="true"></i> Hạ tầng cloud sẵn sàng cho dự án thật</span>
            <h1 id="landing-hero-title">Cloud VPS mạnh mẽ.<br><span>Vận hành thật nhẹ.</span></h1>
            <p>Triển khai dịch vụ trong vài phút với cấu hình rõ ràng, hiệu năng ổn định và Console dễ quản lý — để bạn dành thời gian cho sản phẩm, không phải xử lý hạ tầng.</p>

            <div class="landing-hero-actions">
                <a class="landing-button landing-button-primary landing-button-lg" href="<?= htmlspecialchars($landingUrl($landingProductPath), ENT_QUOTES, 'UTF-8') ?>">
                    Khám phá sản phẩm <i class="ri-arrow-right-line" aria-hidden="true"></i>
                </a>
                <a class="landing-button landing-button-outline landing-button-lg" href="<?= htmlspecialchars($landingContactUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <i class="ri-telegram-line" aria-hidden="true"></i>
                    Liên hệ
                </a>
            </div>

            <ul class="landing-hero-points" aria-label="Cam kết dịch vụ">
                <li><i class="ri-check-line" aria-hidden="true"></i> Giá hiển thị rõ ràng</li>
                <li><i class="ri-check-line" aria-hidden="true"></i> NVMe hiệu năng cao</li>
                <li><i class="ri-check-line" aria-hidden="true"></i> Hỗ trợ kỹ thuật 24/7</li>
            </ul>
        </div>
    </div>
</section>

<section class="landing-proof" aria-label="Chỉ số nổi bật">
    <div class="landing-container landing-proof-wrap">
        <div class="landing-proof-mascot" aria-hidden="true">
            <span></span>
            <i class="ri-cloud-line"></i>
        </div>
        <div class="landing-proof-grid">
            <div class="landing-proof-item"><i class="ri-shield-check-line" aria-hidden="true"></i><strong>99,9%</strong><span>Uptime mục tiêu</span></div>
            <div class="landing-proof-item"><i class="ri-hard-drive-3-line" aria-hidden="true"></i><strong>NVMe SSD</strong><span>Lưu trữ hiệu năng cao</span></div>
            <div class="landing-proof-item"><i class="ri-customer-service-2-line" aria-hidden="true"></i><strong>24/7</strong><span>Hỗ trợ kỹ thuật</span></div>
            <div class="landing-proof-item"><i class="ri-rocket-2-line" aria-hidden="true"></i><strong>Vài phút</strong><span>Khởi tạo VPS</span></div>
        </div>
    </div>
</section>

<section class="landing-section landing-shared-infra" id="ha-tang" aria-labelledby="shared-infra-title">
    <div class="landing-container">
        <div class="landing-section-heading landing-section-heading-split">
            <div>
                <span class="landing-section-kicker">HẠ TẦNG CHUNG</span>
                <h2 id="shared-infra-title">Mọi gói VPS đều dùng chung nền tảng ổn định</h2>
                <p>Dù bắt đầu từ gói nhỏ hay nâng cấp lên cấu hình cao hơn, bạn vẫn có các thành phần cốt lõi để triển khai website, bot, API và môi trường học tập một cách rõ ràng.</p>
            </div>
            <a class="landing-text-link" href="<?= htmlspecialchars($landingUrl($landingProductPath), ENT_QUOTES, 'UTF-8') ?>">Xem gói Cloud VPS <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
        </div>

        <div class="landing-infra-feature-grid">
            <article><i class="ri-cpu-line" aria-hidden="true"></i><h3>CPU hiệu năng cao</h3><p>Tài nguyên xử lý riêng, phù hợp chạy website, API, bot và tác vụ nền.</p></article>
            <article><i class="ri-hard-drive-3-line" aria-hidden="true"></i><h3>SSD/NVMe</h3><p>Lưu trữ tốc độ cao giúp hệ điều hành và ứng dụng phản hồi nhanh hơn.</p></article>
            <article><i class="ri-global-line" aria-hidden="true"></i><h3>IPv4 riêng</h3><p>Dễ cấu hình domain, website, panel quản trị và dịch vụ kết nối từ xa.</p></article>
            <article><i class="ri-terminal-box-line" aria-hidden="true"></i><h3>Linux / Windows</h3><p>Lựa chọn hệ điều hành theo nhu cầu SSH, RDP, web server hoặc học DevOps.</p></article>
            <article><i class="ri-dashboard-3-line" aria-hidden="true"></i><h3>Console quản lý</h3><p>Theo dõi dịch vụ, lịch sử đơn hàng, gia hạn và thao tác VPS trong một nơi.</p></article>
            <article><i class="ri-customer-service-2-line" aria-hidden="true"></i><h3>Hỗ trợ kỹ thuật</h3><p>Ticket và kênh liên hệ giúp bạn xử lý nhanh các vấn đề khi vận hành.</p></article>
        </div>
    </div>
</section>

<section class="landing-section landing-visual-showcase" aria-labelledby="visual-showcase-title">
    <div class="landing-container landing-showcase-grid">
        <article class="landing-showcase-main">
            <figure class="landing-showcase-media">
                <img src="<?= htmlspecialchars($landingUrl('/assets/images/landing/vynx-operations-showcase.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Không gian vận hành Cloud VPS Vynx" loading="lazy">
                <figcaption><i class="ri-shield-star-line" aria-hidden="true"></i> Cloud, bảo mật và vận hành tập trung</figcaption>
            </figure>
            <div class="landing-showcase-copy">
                <span class="landing-section-kicker">TRẢI NGHIỆM DỊCH VỤ</span>
                <h2 id="visual-showcase-title">Không chỉ bán cấu hình, Vynx giúp khách dễ hình dung cách VPS được vận hành</h2>
                <p>Landing page cần có hình ảnh để khách cảm nhận được sản phẩm: từ lựa chọn hệ điều hành, thanh toán, nhận thông tin kết nối đến quản lý dịch vụ trên Console.</p>
            </div>
        </article>

        <div class="landing-showcase-side">
            <article class="landing-showcase-card">
                <div class="landing-showcase-thumb is-photo">
                    <img src="<?= htmlspecialchars($landingUrl('/assets/images/landing/vynx-datacenter-card.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Hạ tầng data center cho Cloud VPS" loading="lazy">
                </div>
                <div>
                    <h3>Hạ tầng vận hành</h3>
                    <p>Hình dung rõ hơn nền tảng server, lưu trữ và kết nối phía sau mỗi gói VPS.</p>
                </div>
            </article>

            <article class="landing-showcase-card">
                <div class="landing-showcase-thumb is-photo">
                    <img src="<?= htmlspecialchars($landingUrl('/assets/images/landing/vynx-support-console-card.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Console và hỗ trợ khách hàng Vynx" loading="lazy">
                </div>
                <div>
                    <h3>Console & hỗ trợ</h3>
                    <p>Khách có nền tảng quản lý dịch vụ, ticket và hướng dẫn kết nối dễ nhìn.</p>
                </div>
            </article>

            <article class="landing-showcase-card">
                <div class="landing-showcase-thumb is-os">
                    <img src="<?= htmlspecialchars($landingUrl('/assets/images/ubuntu.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Ubuntu" loading="lazy">
                    <img src="<?= htmlspecialchars($landingUrl('/assets/images/windows.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Windows" loading="lazy">
                    <img src="<?= htmlspecialchars($landingUrl('/assets/images/debian.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Debian" loading="lazy">
                </div>
                <div>
                    <h3>Hệ điều hành sẵn sàng</h3>
                    <p>Gợi ý Linux/Windows theo nhu cầu SSH, RDP, website hoặc môi trường học tập.</p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="landing-section landing-benefits" id="loi-ich" aria-labelledby="benefits-title">
    <div class="landing-container">
        <div class="landing-section-heading">
            <span class="landing-section-kicker">VÌ SAO CHỌN VYNX</span>
            <h2 id="benefits-title">Hạ tầng đủ mạnh, trải nghiệm đủ gọn</h2>
            <p>Mọi điểm chạm đều hướng tới một mục tiêu: đưa workload lên cloud nhanh hơn và quản lý dễ hơn mỗi ngày.</p>
        </div>

        <div class="landing-benefit-grid">
            <article class="landing-benefit-card">
                <i class="ri-rocket-2-line" aria-hidden="true"></i>
                <h3>Triển khai trong vài phút</h3>
                <p>Chọn cấu hình, hệ điều hành và bắt đầu ngay mà không cần quy trình chờ đợi phức tạp.</p>
            </article>
            <article class="landing-benefit-card">
                <i class="ri-speed-up-line" aria-hidden="true"></i>
                <h3>Hiệu năng ổn định</h3>
                <p>CPU, RAM và NVMe được trình bày rõ ràng để bạn chọn đúng tài nguyên cho workload thực tế.</p>
            </article>
            <article class="landing-benefit-card">
                <i class="ri-wallet-3-line" aria-hidden="true"></i>
                <h3>Chi phí dễ dự toán</h3>
                <p>Mức giá và chu kỳ thanh toán minh bạch, giúp kiểm soát ngân sách ngay từ đầu.</p>
            </article>
            <article class="landing-benefit-card">
                <i class="ri-customer-service-2-line" aria-hidden="true"></i>
                <h3>Có người hỗ trợ</h3>
                <p>Khi gặp vấn đề về dịch vụ, đội ngũ kỹ thuật sẵn sàng đồng hành qua hệ thống ticket.</p>
            </article>
            <article class="landing-benefit-card">
                <i class="ri-bank-card-line" aria-hidden="true"></i>
                <h3>Thanh toán tự động</h3>
                <p>Luồng nạp tiền và thanh toán giúp quá trình mua dịch vụ rõ ràng, dễ theo dõi hơn.</p>
            </article>
            <article class="landing-benefit-card">
                <i class="ri-file-list-3-line" aria-hidden="true"></i>
                <h3>Lịch sử minh bạch</h3>
                <p>Đơn hàng, biến động số dư và trạng thái dịch vụ được gom lại để bạn kiểm tra khi cần.</p>
            </article>
        </div>
    </div>
</section>

<section class="landing-section landing-products" id="san-pham" aria-labelledby="products-title">
    <div class="landing-container">
        <div class="landing-section-heading landing-section-heading-split">
            <div>
                <span class="landing-section-kicker">CẤU HÌNH NỔI BẬT</span>
                <h2 id="products-title">Bắt đầu vừa đủ, nâng cấp khi cần</h2>
                <p>Cấu hình thật từ danh mục Cloud VPS Vynx, đã bao gồm mức điều chỉnh giá hiện tại của hệ thống.</p>
            </div>
            <a class="landing-text-link" href="<?= htmlspecialchars($landingUrl($landingProductPath), ENT_QUOTES, 'UTF-8') ?>">Xem toàn bộ cấu hình <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
        </div>

        <div class="landing-plan-grid">
            <?php foreach ($landingPlans as $plan) : ?>
            <article class="landing-plan-card<?= $plan['featured'] ? ' is-featured' : '' ?>">
                <?php if ($plan['featured']) : ?><span class="landing-plan-badge">Được chọn nhiều</span><?php endif; ?>
                <div class="landing-plan-header">
                    <span><?= htmlspecialchars($plan['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <h3><?= htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                </div>

                <div class="landing-plan-price">
                    <?php if ($plan['price'] !== null) : ?>
                        <strong><?= format_cash($plan['price']) ?>đ</strong><span>/ tháng</span>
                    <?php else : ?>
                        <strong>Xem giá</strong><span>tại trang sản phẩm</span>
                    <?php endif; ?>
                </div>

                <ul class="landing-plan-specs">
                    <li><span><i class="ri-cpu-line" aria-hidden="true"></i> vCPU</span><strong><?= htmlspecialchars($plan['cpu'], ENT_QUOTES, 'UTF-8') ?> Core</strong></li>
                    <li><span><i class="ri-ram-2-line" aria-hidden="true"></i> RAM</span><strong><?= htmlspecialchars($plan['ram'], ENT_QUOTES, 'UTF-8') ?> GB</strong></li>
                    <li><span><i class="ri-hard-drive-3-line" aria-hidden="true"></i> NVMe</span><strong><?= htmlspecialchars($plan['disk'], ENT_QUOTES, 'UTF-8') ?> GB</strong></li>
                    <li><span><i class="ri-global-line" aria-hidden="true"></i> Băng thông</span><strong><?= htmlspecialchars($plan['bandwidth'], ENT_QUOTES, 'UTF-8') ?></strong></li>
                </ul>

                <?php $planHref = $plan['id'] !== '' ? '/vps?package=' . rawurlencode($plan['id']) : $landingProductPath; ?>
                <a class="landing-button <?= $plan['featured'] ? 'landing-button-primary' : 'landing-button-outline' ?> landing-plan-action" href="<?= htmlspecialchars($landingUrl($planHref), ENT_QUOTES, 'UTF-8') ?>">Chọn cấu hình</a>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="landing-section landing-use-cases" id="use-case" aria-labelledby="use-case-title">
    <div class="landing-container">
        <div class="landing-section-heading">
            <span class="landing-section-kicker">DÙNG CHO CÔNG VIỆC GÌ?</span>
            <h2 id="use-case-title">Một nền tảng, nhiều kiểu workload</h2>
            <p>Từ dự án cá nhân đến hệ thống đang tăng trưởng, Cloud VPS giúp bạn chủ động môi trường và tài nguyên.</p>
        </div>

        <div class="landing-use-grid">
            <article><i class="ri-window-line" aria-hidden="true"></i><div><h3>Website & thương mại điện tử</h3><p>Chạy website, API và cơ sở dữ liệu với tài nguyên riêng, dễ theo dõi hơn shared hosting.</p></div></article>
            <article><i class="ri-robot-2-line" aria-hidden="true"></i><div><h3>Bot & tự động hóa</h3><p>Duy trì bot, worker, webhook và tác vụ nền liên tục mà không phụ thuộc máy cá nhân.</p></div></article>
            <article><i class="ri-gamepad-line" aria-hidden="true"></i><div><h3>Game server</h3><p>Tự kiểm soát cấu hình, port và môi trường vận hành cho cộng đồng của bạn.</p></div></article>
            <article><i class="ri-terminal-window-line" aria-hidden="true"></i><div><h3>Học Linux & DevOps</h3><p>Thực hành SSH, Docker, reverse proxy và CI/CD trên môi trường thật, tách biệt.</p></div></article>
            <article><i class="ri-brain-line" aria-hidden="true"></i><div><h3>AI service & inference API</h3><p>Triển khai service AI phù hợp tài nguyên CPU/RAM và nâng cấu hình khi nhu cầu tăng.</p></div></article>
            <article><i class="ri-code-s-slash-line" aria-hidden="true"></i><div><h3>Môi trường phát triển</h3><p>Tạo staging, test server hoặc sandbox dùng chung cho nhóm mà không ảnh hưởng production.</p></div></article>
        </div>
    </div>
</section>

<section class="landing-section landing-process" aria-labelledby="process-title">
    <div class="landing-container">
        <div class="landing-section-heading">
            <span class="landing-section-kicker">QUY TRÌNH GỌN</span>
            <h2 id="process-title">Từ lựa chọn đến vận hành trong 3 bước</h2>
        </div>

        <ol class="landing-process-grid">
            <li><span>01</span><i class="ri-layout-grid-line" aria-hidden="true"></i><h3>Chọn cấu hình</h3><p>So sánh CPU, RAM, NVMe và chu kỳ thanh toán theo đúng workload.</p></li>
            <li><span>02</span><i class="ri-secure-payment-line" aria-hidden="true"></i><h3>Hoàn tất thanh toán</h3><p>Đăng nhập, tạo đơn hàng và xác nhận thanh toán trong luồng hiện có của Vynx.</p></li>
            <li><span>03</span><i class="ri-dashboard-3-line" aria-hidden="true"></i><h3>Quản lý trên Console</h3><p>Theo dõi dịch vụ, gia hạn và thực hiện các thao tác cần thiết tại một nơi.</p></li>
        </ol>
    </div>
</section>

<section class="landing-section landing-compare" id="so-sanh" aria-labelledby="compare-title">
    <div class="landing-container">
        <div class="landing-section-heading">
            <span class="landing-section-kicker">SO SÁNH NHANH</span>
            <h2 id="compare-title">Khác biệt giữa VPS thường và Vynx Cloud VPS</h2>
            <p>Một bảng gọn để bạn hiểu vì sao nên chọn dịch vụ có console, lịch sử, hỗ trợ và luồng quản lý rõ ràng thay vì chỉ nhận một máy chủ rời rạc.</p>
        </div>

        <div class="landing-compare-grid">
            <article class="landing-compare-card">
                <span class="landing-compare-label">VPS thường</span>
                <h3>Phù hợp khi chỉ cần một máy chủ cơ bản</h3>
                <ul>
                    <li><i class="ri-close-circle-line" aria-hidden="true"></i> Thao tác thủ công nhiều hơn</li>
                    <li><i class="ri-close-circle-line" aria-hidden="true"></i> Khó theo dõi lịch sử đơn hàng và gia hạn</li>
                    <li><i class="ri-close-circle-line" aria-hidden="true"></i> Hỗ trợ thường tách rời khỏi trang quản lý</li>
                    <li><i class="ri-close-circle-line" aria-hidden="true"></i> Người mới dễ thiếu hướng dẫn kết nối</li>
                </ul>
            </article>

            <article class="landing-compare-card is-vynx">
                <span class="landing-compare-label">Vynx Cloud VPS</span>
                <h3>Gọn hơn cho khách cần mua, dùng và quản lý lâu dài</h3>
                <ul>
                    <li><i class="ri-check-line" aria-hidden="true"></i> Console quản lý VPS, đơn hàng và số dư</li>
                    <li><i class="ri-check-line" aria-hidden="true"></i> Gia hạn, nâng cấp và theo dõi trạng thái rõ ràng</li>
                    <li><i class="ri-check-line" aria-hidden="true"></i> Ticket/chat kỹ thuật trong cùng hệ thống</li>
                    <li><i class="ri-check-line" aria-hidden="true"></i> AI hỗ trợ tư vấn gói và hướng dẫn thao tác cơ bản</li>
                </ul>
            </article>
        </div>
    </div>
</section>

<section class="landing-section landing-faq" id="faq" aria-labelledby="faq-title">
    <div class="landing-container landing-faq-layout">
        <div class="landing-section-heading landing-faq-heading">
            <span class="landing-section-kicker">FAQ</span>
            <h2 id="faq-title">Những câu hỏi trước khi bắt đầu</h2>
            <p>Nếu chưa chắc nên chọn cấu hình nào, hãy gửi ticket để đội ngũ Vynx tư vấn theo workload.</p>
            <a class="landing-text-link" href="<?= htmlspecialchars($landingUrl('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>">Liên hệ hỗ trợ <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
        </div>

        <div class="landing-faq-list">
            <details>
                <summary>Cloud VPS được triển khai trong bao lâu?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>Sau khi đơn hàng và thanh toán được xác nhận, dịch vụ sẽ được hệ thống xử lý để bạn có thể bắt đầu sớm nhất.</p>
            </details>
            <details>
                <summary>Tôi nên chọn bao nhiêu CPU và RAM?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>Website nhỏ hoặc môi trường học tập có thể bắt đầu từ cấu hình thấp. Bot, database và game server nên chọn thêm RAM/CPU theo số người dùng và mức tải dự kiến.</p>
            </details>
            <details>
                <summary>Có thể nâng cấp khi workload tăng không?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>Các tùy chọn nâng cấp phụ thuộc gói và hạ tầng hiện tại. Bạn có thể kiểm tra trong Console hoặc gửi ticket để được hỗ trợ.</p>
            </details>
            <details>
                <summary>Vynx có hỗ trợ cài đặt phần mềm không?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>Đội ngũ hỗ trợ có thể hướng dẫn các vấn đề liên quan tới dịch vụ. Phạm vi cài đặt chuyên sâu sẽ được trao đổi theo yêu cầu cụ thể.</p>
            </details>
            <details>
                <summary>VPS dùng để làm gì?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>VPS có thể dùng để chạy website, API, bot, game server nhỏ, môi trường học Linux/DevOps hoặc server thử nghiệm cho dự án cá nhân và nhóm.</p>
            </details>
            <details>
                <summary>Sau khi thanh toán tôi nhận VPS thế nào?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>Sau khi đơn hàng được xác nhận, bạn theo dõi trạng thái trong Console. Khi VPS sẵn sàng, thông tin kết nối như IP, user, port và hướng dẫn SSH/RDP sẽ hiển thị trong khu quản lý dịch vụ.</p>
            </details>
            <details>
                <summary>Hết hạn VPS thì sao?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>Bạn nên gia hạn trước ngày hết hạn để tránh gián đoạn. Nếu dịch vụ hết hạn, quyền sử dụng có thể bị tạm dừng theo chính sách hiển thị trong Console và thông báo hỗ trợ.</p>
            </details>
            <details>
                <summary>Có hỗ trợ SSH/RDP không?<i class="ri-add-line" aria-hidden="true"></i></summary>
                <p>Có. Linux thường dùng SSH, Windows thường dùng RDP. Vynx ưu tiên hiển thị hướng dẫn kết nối ngắn gọn để người mới có thể đăng nhập và bắt đầu nhanh hơn.</p>
            </details>
        </div>
    </div>
</section>

<section class="landing-section landing-location" id="vi-tri" aria-labelledby="location-title">
    <div class="landing-container">
        <div class="landing-location-card">
            <div class="landing-location-copy">
                <span class="landing-section-kicker">ĐIỂM LIÊN HỆ</span>
                <h2 id="location-title">Vị trí hỗ trợ khách hàng của Vynx</h2>
                <p>Khách hàng có thể xem vị trí liên hệ và nhắn trước qua Telegram hoặc Zalo để được hỗ trợ nhanh hơn.</p>

                <div class="landing-location-meta">
                    <span><i class="ri-map-pin-2-line" aria-hidden="true"></i> Khu vực Bình Dương, Việt Nam</span>
                    <span><i class="ri-time-line" aria-hidden="true"></i> Hỗ trợ online 24/7</span>
                    <span><i class="ri-customer-service-2-line" aria-hidden="true"></i> Ưu tiên qua Telegram/Zalo</span>
                </div>

                <a class="landing-button landing-button-outline" href="<?= htmlspecialchars($landingOfficeMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    Mở Google Maps <i class="ri-external-link-line" aria-hidden="true"></i>
                </a>
            </div>

            <div class="landing-location-map" aria-label="Bản đồ vị trí liên hệ Vynx">
                <iframe
                    title="Bản đồ vị trí liên hệ Vynx"
                    src="<?= htmlspecialchars($landingOfficeMapEmbedUrl, ENT_QUOTES, 'UTF-8') ?>"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</section>

<section class="landing-final-cta" aria-labelledby="final-cta-title">
    <div class="landing-container">
        <div class="landing-final-cta-card">
            <div>
                <span class="landing-section-kicker">SẴN SÀNG TRIỂN KHAI?</span>
                <h2 id="final-cta-title">Chọn Cloud VPS phù hợp và bắt đầu ngay hôm nay.</h2>
                <p>Cấu hình rõ ràng, quản lý tập trung và đội ngũ kỹ thuật luôn ở phía sau khi bạn cần.</p>
            </div>
            <div class="landing-final-actions">
                <a class="landing-button landing-button-primary landing-button-lg" href="<?= htmlspecialchars($landingUrl($landingProductPath), ENT_QUOTES, 'UTF-8') ?>">Khám phá sản phẩm <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
                <a class="landing-button landing-button-contrast landing-button-lg" href="<?= htmlspecialchars($landingContactUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    Liên hệ
                </a>
            </div>
        </div>
    </div>
</section>

</main>

<?php require $projectRoot . '/frontend/layouts/landing/footer.php'; ?>
