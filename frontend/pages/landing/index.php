<?php
$projectRoot = realpath(dirname(__DIR__, 3));
if ($projectRoot === false) {
    http_response_code(500);
    exit('Không thể xác định thư mục dự án.');
}
// Apache subfolder rewrites retain the global document root.
$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
require_once $projectRoot . '/backend/bootstrap/init.php';
$landingIsAuthenticated = !empty($user) && !empty($data_user);
$landingAccountLabel = $landingIsAuthenticated
    ? (string)(($data_user['provider'] ?? '') === 'google'
        ? ($data_user['name'] ?? $data_user['username'] ?? 'Tài khoản')
        : ($data_user['username'] ?? 'Tài khoản')) : '';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$landingBasePath = rtrim(str_replace('/index.php', '', $scriptName), '/');
if ($landingBasePath === '/') $landingBasePath = '';
$landingUrl = static function (string $path) use ($landingBasePath): string {
    if ($path === '' || preg_match('~^(?:https?:)?//|^#~i', $path)) return $path;
    return $landingBasePath . '/' . ltrim($path, '/');
};
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$landingProductPath = '/home?tab=vps';
$landingContactUrl = trim((string)$db->site('telegram')) ?: $landingUrl('/customer/ticket');
$landingOfficeMapUrl = 'https://maps.app.goo.gl/rsovxwU89SuX1MKKA';
$landingOfficeMapEmbedUrl = 'https://www.google.com/maps?q=10.9575655,106.7118247&z=16&output=embed';
$landingLogoUrl = trim((string)($db->site('logo') ?? ''));
if ($landingLogoUrl !== '' && !preg_match('~^(?:https?:)?//~i', $landingLogoUrl)) $landingLogoUrl = $landingUrl($landingLogoUrl);
$landingAvatarUrl = $landingIsAuthenticated ? $landingUrl(user_avatar_url($data_user)) : '';
$landingAvatarFrameUrl = $landingIsAuthenticated ? user_avatar_frame_url($data_user) : '';
$landingAvatarHasFrame = $landingAvatarFrameUrl !== '';
if ($landingAvatarHasFrame) $landingAvatarFrameUrl = $landingUrl($landingAvatarFrameUrl);
$landingTitle = (string)$db->site('title');
$landingDescription = (string)$db->site('description');
$landingFavicon = (string)($db->site('favicon') ?? '');
if ($landingFavicon !== '' && !preg_match('~^(?:https?:)?//~i', $landingFavicon)) $landingFavicon = $landingUrl($landingFavicon);
$landingCssVersion = (string)filemtime($projectRoot . '/frontend/public/assets/css/landing.css');
$landingJsVersion = (string)filemtime($projectRoot . '/frontend/public/assets/js/landing.js');
$landingExtraStylesheets = [['href' => $landingUrl('/assets/css/landing-v2.css'), 'version' => filemtime($projectRoot . '/frontend/public/assets/css/landing-v2.css')]];
$buildPlans = require __DIR__ . '/plan-data.php';
try {
    $vpsApi = new TdhostAPI();
    $landingPlans = $buildPlans($vpsApi->getProducts('vps'), (float)($db->site('vps_profit_margin_percent') ?: 0));
} catch (Throwable $error) {
    $landingPlans = [];
}
$landingHasDemo = count(array_filter($landingPlans, static fn($plan) => $plan['demo'])) > 0;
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

<div class="landing-v2">
    <div class="v2-proof" aria-label="Trải nghiệm VynxCloud"><div class="landing-container v2-proof-grid">
        <div><i class="ri-cpu-line" aria-hidden="true"></i><span><strong>Chọn đúng tài nguyên</strong><small>CPU · RAM · Lưu trữ</small></span></div>
        <div><i class="ri-wallet-3-line" aria-hidden="true"></i><span><strong>Kiểm soát chi phí</strong><small>Giá và chu kỳ trước khi mua</small></span></div>
        <div><i class="ri-dashboard-3-line" aria-hidden="true"></i><span><strong>Quản lý tập trung</strong><small>Dịch vụ và lịch sử trong Console</small></span></div>
        <div><i class="ri-customer-service-2-line" aria-hidden="true"></i><span><strong>Kết nối hỗ trợ</strong><small>Chat và hệ thống ticket</small></span></div>
    </div></div>

    <section class="v2-section" id="loi-ich" aria-labelledby="benefits-title"><div class="landing-container">
        <div class="v2-heading v2-heading-split"><div><span class="v2-kicker">TỪ LỰA CHỌN ĐẾN QUẢN LÝ</span><h2 id="benefits-title">Tài nguyên rõ ràng.<br>Trải nghiệm liền mạch.</h2></div><p>Những thông tin cần thiết ở đúng nơi, để bạn chủ động hơn với mỗi dịch vụ.</p></div>
        <div class="v2-feature-grid" id="ha-tang">
            <?php foreach ([
                ['ri-cpu-line', 'Cấu hình dễ so sánh', 'CPU, RAM và dung lượng được lấy từ danh mục gói, không thêm thông số chưa công bố.'],
                ['ri-hard-drive-3-line', 'Lưu trữ theo nhu cầu', 'Kiểm tra dung lượng của từng gói và các tùy chọn tại trang đặt dịch vụ.'],
                ['ri-terminal-box-line', 'Chọn hệ điều hành', 'Các lựa chọn tương thích được hiển thị khi đặt VPS, tùy theo gói và nhà cung cấp.'],
                ['ri-dashboard-3-line', 'Console dịch vụ', 'Xem trạng thái, thời hạn và các thao tác được hỗ trợ của VPS đã mua.'],
                ['ri-file-list-3-line', 'Lịch sử dễ tra cứu', 'Theo dõi đơn hàng, nạp tiền và biến động số dư ngay trong tài khoản.'],
                ['ri-customer-service-2-line', 'Hỗ trợ có ngữ cảnh', 'Gửi ticket từ tài khoản hoặc mở chat khi cần trao đổi về dịch vụ.'],
            ] as [$icon, $title, $copy]): ?>
            <article class="v2-card v2-feature"><i class="<?= $icon ?>" aria-hidden="true"></i><h3><?= $title ?></h3><p><?= $copy ?></p></article>
            <?php endforeach; ?>
        </div>
    </div></section>

    <section class="v2-section v2-band" aria-labelledby="services-title"><div class="landing-container">
        <div class="v2-heading v2-heading-split"><div><span class="v2-kicker">DANH MỤC DỊCH VỤ</span><h2 id="services-title">Chọn điểm bắt đầu của bạn.</h2></div><a class="v2-link" href="<?= $escape($landingUrl('/home')) ?>">Vào danh mục <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div>
        <div class="v2-service-grid">
            <article class="v2-card v2-service"><div class="v2-service-media v2-service-cloud"><img src="<?= $escape($landingUrl('/assets/images/landing/vynx-infrastructure-v2-768.webp')) ?>" srcset="<?= $escape($landingUrl('/assets/images/landing/vynx-infrastructure-v2-768.webp')) ?> 768w, <?= $escape($landingUrl('/assets/images/landing/vynx-infrastructure-v2.webp')) ?> 1536w" sizes="(max-width: 640px) 100vw, 450px" width="768" height="512" alt="Minh họa cloud và máy chủ" loading="lazy"></div><div class="v2-service-copy"><span class="v2-kicker">COMPUTE</span><h3>Cloud VPS</h3><p>Xem cấu hình tài nguyên, chọn chu kỳ và quản lý dịch vụ trên Console.</p><a class="v2-link" href="#san-pham">Xem gói VPS <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div></article>
            <article class="v2-card v2-service"><div class="v2-service-media"><img src="<?= $escape($landingUrl('/assets/images/landing/vynx-hosting-v2-450.webp')) ?>" srcset="<?= $escape($landingUrl('/assets/images/landing/vynx-hosting-v2-450.webp')) ?> 450w, <?= $escape($landingUrl('/assets/images/landing/vynx-hosting-v2.webp')) ?> 900w" sizes="(max-width: 640px) 100vw, 450px" width="450" height="300" alt="Minh họa website và máy chủ hosting" loading="lazy"></div><div class="v2-service-copy"><span class="v2-kicker">WEB</span><h3>Web Hosting</h3><p>Khám phá danh mục hosting và xem thông tin gói trước khi lựa chọn.</p><a class="v2-link" href="<?= $escape($landingUrl('/hosting')) ?>">Xem hosting <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div></article>
            <article class="v2-card v2-service"><div class="v2-service-media"><img src="<?= $escape($landingUrl('/assets/images/landing/vynx-automation-v2-450.webp')) ?>" srcset="<?= $escape($landingUrl('/assets/images/landing/vynx-automation-v2-450.webp')) ?> 450w, <?= $escape($landingUrl('/assets/images/landing/vynx-automation-v2.webp')) ?> 900w" sizes="(max-width: 640px) 100vw, 450px" width="450" height="300" alt="Minh họa lập lịch và tác vụ tự động" loading="lazy"></div><div class="v2-service-copy"><span class="v2-kicker">AUTOMATION</span><h3>Cronjob</h3><p>Xem dịch vụ lập lịch tác vụ và các tùy chọn đang có trong danh mục.</p><a class="v2-link" href="<?= $escape($landingUrl('/cronjob')) ?>">Xem cronjob <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div></article>
        </div><p class="v2-caption">Hình minh họa dịch vụ, không phải ảnh cơ sở hạ tầng của VynxCloud.</p>
    </div></section>

    <section class="v2-section" id="san-pham" aria-labelledby="products-title"><div class="landing-container">
        <div class="v2-heading v2-heading-split"><div><span class="v2-kicker">BẢNG GIÁ CLOUD VPS</span><h2 id="products-title">Bắt đầu vừa đủ.<br>Mở rộng theo nhu cầu.</h2><p>Giá theo tháng từ danh mục hiện tại. Xem chu kỳ và tùy chọn tại trang đặt dịch vụ.</p></div><a class="v2-link" href="<?= $escape($landingUrl($landingProductPath)) ?>">Tất cả cấu hình <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div>
        <?php if ($landingHasDemo): ?><aside class="v2-demo-warning"><i class="ri-information-line" aria-hidden="true"></i><div><strong>Lưu ý về gói DEMO</strong><p>Chỉ mô phỏng quy trình mua và quản lý, không cấp máy chủ thật, không có SSH/RDP thật. Thanh toán vẫn sử dụng số dư ví.</p></div></aside><?php endif; ?>
        <?php if ($landingPlans !== []): ?><div class="v2-plan-grid">
            <?php foreach ($landingPlans as $plan): ?>
            <article class="v2-card v2-plan" data-plan-provider="<?= $plan['demo'] ? 'demo' : 'live' ?>">
                <div class="v2-plan-top"><i class="ri-server-line" aria-hidden="true"></i><span class="v2-badge<?= $plan['demo'] ? '' : ' v2-badge-neutral' ?>"><?= $plan['demo'] ? 'DEMO' : 'CLOUD VPS' ?></span></div>
                <h3><?= $escape($plan['name']) ?></h3>
                <div class="v2-plan-price"><strong><?= $plan['price'] !== null ? $escape(format_cash($plan['price'])) . '<small>đ</small>' : 'Xem giá' ?></strong><span><?= $plan['price'] !== null ? '/ tháng' : 'tại trang sản phẩm' ?></span></div>
                <ul class="v2-plan-specs"><?php foreach ($plan['specs'] as $spec): ?><li><span><i class="<?= $spec['icon'] ?>" aria-hidden="true"></i><?= $escape($spec['label']) ?></span><strong><?= $escape($spec['value'] . ($spec['unit'] !== '' ? ' ' . $spec['unit'] : '')) ?></strong></li><?php endforeach; ?></ul>
                <?php if ($plan['demo']): ?><p class="v2-plan-note">Mô phỏng · Không cấp máy chủ thật.<br>Thanh toán bằng số dư ví.</p><?php else: ?><p class="v2-plan-note">Kiểm tra tùy chọn của gói trước khi thanh toán.</p><?php endif; ?>
                <?php $planHref = $plan['id'] !== '' ? '/vps?package=' . rawurlencode($plan['id']) : $landingProductPath; ?>
                <a class="landing-button landing-button-primary" href="<?= $escape($landingUrl($planHref)) ?>"><?= $plan['demo'] ? 'Xem gói demo' : 'Chọn cấu hình' ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
            </article>
            <?php endforeach; ?>
        </div><?php else: ?><div class="v2-empty"><i class="ri-server-line" aria-hidden="true"></i><h3>Chưa tải được bảng giá VPS</h3><p>Vui lòng kiểm tra danh mục hoặc liên hệ hỗ trợ để xem các gói đang có.</p><a class="landing-button landing-button-outline" href="<?= $escape($landingUrl($landingProductPath)) ?>">Mở danh mục <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div><?php endif; ?>
    </div></section>

    <section class="v2-section v2-band" id="console" aria-labelledby="console-title"><div class="landing-container v2-console-layout">
        <div class="v2-heading"><span class="v2-kicker">VYNXCLOUD CONSOLE</span><h2 id="console-title">Một nơi cho<br>mọi dịch vụ của bạn.</h2><p>Từ đơn hàng đến thời hạn VPS, những thông tin cần theo dõi nằm ngay trong tài khoản.</p><ul class="v2-checklist"><li><i class="ri-check-line" aria-hidden="true"></i> Xem VPS đã mua và trạng thái</li><li><i class="ri-check-line" aria-hidden="true"></i> Kiểm tra thời hạn, gia hạn dịch vụ</li><li><i class="ri-check-line" aria-hidden="true"></i> Tra cứu thanh toán, gửi ticket hỗ trợ</li></ul><a class="landing-button landing-button-primary" href="<?= $escape($landingUrl('/home')) ?>">Truy cập Console <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div>
        <figure class="v2-console-art"><img src="<?= $escape($landingUrl('/assets/images/landing/vynx-management-v2.webp')) ?>" srcset="<?= $escape($landingUrl('/assets/images/landing/vynx-management-v2-450.webp')) ?> 450w, <?= $escape($landingUrl('/assets/images/landing/vynx-management-v2.webp')) ?> 900w" sizes="(max-width: 640px) 100vw, 760px" width="900" height="600" alt="Minh họa quản lý cloud và máy chủ tập trung" loading="lazy"></figure>
    </div></section>

    <section class="v2-section" id="use-case" aria-labelledby="use-case-title"><div class="landing-container">
        <div class="v2-heading v2-heading-split"><div><span class="v2-kicker">Ý TƯỞNG TRIỂN KHAI</span><h2 id="use-case-title">Dành không gian<br>cho dự án tiếp theo.</h2></div><p>Các ứng dụng dưới đây cần VPS thật với tài nguyên phù hợp. Gói DEMO chỉ dùng để trải nghiệm quy trình, không chạy ứng dụng.</p></div>
        <div class="v2-use-layout"><figure><img src="<?= $escape($landingUrl('/assets/images/landing/vynx-development-v2.webp')) ?>" srcset="<?= $escape($landingUrl('/assets/images/landing/vynx-development-v2-450.webp')) ?> 450w, <?= $escape($landingUrl('/assets/images/landing/vynx-development-v2.webp')) ?> 900w" sizes="(max-width: 640px) 100vw, 580px" width="900" height="600" alt="Minh họa môi trường phát triển website, API và ứng dụng" loading="lazy"></figure><div class="v2-use-grid">
            <?php foreach ([['ri-window-line', 'Website & API', 'Tách môi trường ứng dụng và backend theo nhu cầu dự án.'], ['ri-robot-2-line', 'Bot & automation', 'Chạy worker, webhook và tác vụ nền trên máy chủ riêng.'], ['ri-code-s-slash-line', 'Phát triển & thử nghiệm', 'Tạo staging, thử bản mới trước khi đưa vào vận hành.'], ['ri-terminal-window-line', 'Linux & DevOps', 'Thực hành hệ điều hành, Docker và triển khai dịch vụ.']] as [$icon, $title, $copy]): ?><article><i class="<?= $icon ?>" aria-hidden="true"></i><h3><?= $title ?></h3><p><?= $copy ?></p></article><?php endforeach; ?>
        </div></div>
    </div></section>

    <section class="v2-section v2-band" aria-labelledby="process-title"><div class="landing-container">
        <div class="v2-heading"><span class="v2-kicker">BẮT ĐẦU VỚI VYNX</span><h2 id="process-title">Ba bước, một luồng rõ ràng.</h2></div>
        <ol class="v2-process"><li><span>01</span><i class="ri-layout-grid-line" aria-hidden="true"></i><h3>Chọn gói</h3><p>Xem tài nguyên, hệ điều hành và chu kỳ. Kiểm tra nhãn DEMO trước khi chọn.</p></li><li><span>02</span><i class="ri-secure-payment-line" aria-hidden="true"></i><h3>Xác nhận thanh toán</h3><p>Đăng nhập, kiểm tra giá và điều khoản rồi thanh toán theo luồng hiện có.</p></li><li><span>03</span><i class="ri-dashboard-3-line" aria-hidden="true"></i><h3>Theo dõi dịch vụ</h3><p>Kiểm tra kết quả xử lý trong Console. Gói demo chỉ tạo dịch vụ mô phỏng.</p></li></ol>
    </div></section>

    <section class="v2-section" id="so-sanh" aria-labelledby="trust-title"><div class="landing-container">
        <div class="v2-heading v2-heading-split"><div><span class="v2-kicker">THÔNG TIN TRƯỚC KHI MUA</span><h2 id="trust-title">Quyết định với đủ thông tin.</h2></div><p>Kiểm tra chính sách và trao đổi với Vynx khi có điều chưa rõ.</p></div>
        <div class="v2-trust-grid"><a href="<?= $escape($landingUrl('/policies/service')) ?>"><i class="ri-file-shield-2-line" aria-hidden="true"></i><div><h3>Chính sách dịch vụ</h3><p>Phạm vi và điều kiện sử dụng.</p></div><i class="ri-arrow-right-up-line" aria-hidden="true"></i></a><a href="<?= $escape($landingUrl('/policies/payment-refund')) ?>"><i class="ri-bank-card-line" aria-hidden="true"></i><div><h3>Thanh toán & hoàn tiền</h3><p>Thông tin xử lý giao dịch.</p></div><i class="ri-arrow-right-up-line" aria-hidden="true"></i></a><a href="<?= $escape($landingUrl('/policies/privacy')) ?>"><i class="ri-lock-2-line" aria-hidden="true"></i><div><h3>Quyền riêng tư</h3><p>Cách sử dụng và bảo vệ dữ liệu.</p></div><i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
    </div></section>

    <section class="v2-section v2-band" id="faq" aria-labelledby="faq-title"><div class="landing-container v2-faq-layout">
        <div class="v2-heading"><span class="v2-kicker">CÂU HỎI THƯỜNG GẶP</span><h2 id="faq-title">Bạn hỏi.<br>Vynx giải đáp.</h2><p>Cần trao đổi về gói hoặc dịch vụ?</p><button type="button" class="landing-button landing-button-outline" data-support-chat-open aria-haspopup="dialog" aria-controls="landing-support-chat"><i class="ri-customer-service-2-line" aria-hidden="true"></i> Chat hỗ trợ</button></div>
        <div class="v2-faq-list">
            <?php foreach ([
                ['Gói DEMO có máy chủ thật không?', 'Không. Gói DEMO mô phỏng mua, gia hạn và quản lý VPS, không có máy chủ hay kết nối SSH/RDP thật. Nếu mua gói demo, hệ thống vẫn sử dụng số dư ví như hiển thị tại bước thanh toán.'],
                ['Giá hiển thị tính theo chu kỳ nào?', 'Bảng giá trên trang này tính theo tháng. Trang đặt dịch vụ hiển thị các chu kỳ và tùy chọn của từng gói để bạn kiểm tra trước khi thanh toán.'],
                ['Tôi nên chọn bao nhiêu CPU và RAM?', 'Cấu hình phụ thuộc ứng dụng, lượng truy cập và nhu cầu lưu trữ. Bạn có thể gửi thông tin dự án qua chat hoặc ticket để trao đổi trước khi chọn gói.'],
                ['Thanh toán xong, tôi theo dõi ở đâu?', 'Mở Console và xem lịch sử Cloud VPS để kiểm tra trạng thái xử lý, thời hạn và thông tin dịch vụ. Gói demo được đánh dấu mô phỏng; không dùng thông tin mẫu để kết nối máy chủ thật.'],
                ['Có thể gia hạn hoặc nâng cấp không?', 'Các thao tác khả dụng được hiển thị tại trang quản lý VPS, tùy theo gói và nhà cung cấp. Kiểm tra số tiền và tài nguyên trước khi xác nhận.'],
                ['Có những hệ điều hành nào?', 'Danh sách được hiển thị tại trang đặt VPS. Demo hiện hỗ trợ mô phỏng Ubuntu, Debian và AlmaLinux; lựa chọn của VPS thật phụ thuộc nhà cung cấp.'],
            ] as [$question, $answer]): ?><details><summary><?= $question ?><i class="ri-add-line" aria-hidden="true"></i></summary><p><?= $answer ?></p></details><?php endforeach; ?>
        </div>
    </div></section>

    <section class="v2-section" id="vi-tri" aria-labelledby="location-title"><div class="landing-container v2-location-layout"><div class="v2-heading"><span class="v2-kicker">LIÊN HỆ</span><h2 id="location-title">Trao đổi trước khi lựa chọn.</h2><p>Gửi yêu cầu qua ticket hoặc kênh liên hệ của Vynx. Hãy xác nhận với hỗ trợ trước khi đến địa điểm trên bản đồ.</p><div class="v2-actions"><a class="landing-button landing-button-outline" href="<?= $escape($landingContactUrl) ?>" target="_blank" rel="noopener noreferrer">Liên hệ Vynx <i class="ri-external-link-line" aria-hidden="true"></i></a><a class="v2-link" href="<?= $escape($landingOfficeMapUrl) ?>" target="_blank" rel="noopener noreferrer">Mở bản đồ <i class="ri-map-pin-line" aria-hidden="true"></i></a></div></div><div class="v2-map"><iframe title="Bản đồ địa điểm liên hệ tham khảo" src="<?= $escape($landingOfficeMapEmbedUrl) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div></div></section>
    <section class="v2-final" aria-labelledby="final-cta-title"><div class="landing-container v2-final-inner"><div><span class="v2-kicker">BƯỚC TIẾP THEO</span><h2 id="final-cta-title">Tìm gói phù hợp với dự án.</h2><p>Xem cấu hình và điều kiện trước khi bắt đầu.</p></div><div class="v2-actions"><a class="landing-button landing-button-primary landing-button-lg" href="#san-pham">Xem bảng giá <i class="ri-arrow-right-line" aria-hidden="true"></i></a><a class="landing-button landing-button-outline landing-button-lg" href="<?= $escape($landingUrl($landingIsAuthenticated ? '/home' : '/register')) ?>"><?= $landingIsAuthenticated ? 'Mở Console' : 'Tạo tài khoản' ?></a></div></div></section>
</div>
</main>
<?php require $projectRoot . '/frontend/layouts/landing/footer.php'; ?>
