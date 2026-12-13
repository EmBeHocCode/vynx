<?php
/* VYNX-FEATURE: VPS_CATALOG
 * Console chọn dịch vụ; giá và thao tác đặt mua được kiểm tra lại ở backend.
 */
$projectRoot = realpath(dirname(__DIR__, 3));
if ($projectRoot !== false) {
    $_SERVER['DOCUMENT_ROOT'] = $projectRoot;
}

$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
$title = $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php'); 
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

<div class="pc-container">
    <div class="pc-content">
        <main class="vynx-home">
        <?php if(!empty($user)&&!vynx_is_ai_account($data_user)&&vynx_marketing_ready($db)&&!vynx_marketing_eligible($data_user,vynx_marketing_preferences($db,(int)$data_user['id']))): ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-3 mb-3 border-bottom">
            <span><i class="ri-mail-star-line me-2" aria-hidden="true"></i>Nhận mã giảm giá và ưu đãi mới từ Vynx.</span>
            <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars(vynx_url('/customer/notifications#email-preferences'),ENT_QUOTES,'UTF-8') ?>">Bật nhận ưu đãi <i class="ri-arrow-right-line ms-1" aria-hidden="true"></i></a>
        </div>
        <?php endif; ?>

        <?php $homeNotice = vynx_home_notice((string)$db->site('notice_home')); ?>
        <?php if (trim($homeNotice) !== ''): ?>
        <div class="vynx-admin-content mb-4" data-admin-content="notice_home"><?= $homeNotice ?></div>
        <?php endif; ?>

        <section class="card welcome-banner vynx-hero" aria-labelledby="vynx-hero-title">
            <div class="card-body">
                <div class="row align-items-center g-0">
                    <div class="col-lg-7">
                        <div class="vynx-hero-content">
                            <span class="badge badge-soft vynx-hero-eyebrow mb-3">
                                <i class="ri-cloud-line" aria-hidden="true"></i> CLOUD HOSTING & VPS
                            </span>
                            <h1 id="vynx-hero-title">Hạ tầng cloud mạnh mẽ, vận hành thật gọn.</h1>
                            <p class="banner-desc">
                                Hệ thống cung cấp <b>Hosting & Cloud VPS</b> tốc độ cao, sử dụng <b>NVMe</b>,
                                cam kết <b>Uptime 99.9%</b>, bảo mật nhiều lớp và hỗ trợ kỹ thuật <b>24/7</b>.
                            </p>
                            <ul class="banner-list grid-feature">
                                <li><i class="ri-rocket-2-line" aria-hidden="true"></i><span>NVMe hiệu năng cao</span></li>
                                <li><i class="ri-expand-diagonal-line" aria-hidden="true"></i><span>Mở rộng linh hoạt</span></li>
                                <li><i class="ri-shield-check-line" aria-hidden="true"></i><span>Anti-DDoS & Firewall</span></li>
                                <li><i class="ri-customer-service-2-line" aria-hidden="true"></i><span>Hỗ trợ kỹ thuật 24/7</span></li>
                            </ul>
                            <div class="vynx-hero-actions">
                                <a href="#service-packages" class="btn btn-primary">
                                    Xem bảng giá <i class="ri-arrow-down-line" aria-hidden="true"></i>
                                </a>
                                <a href="<?= htmlspecialchars(trim((string)$db->site('telegram')) ?: vynx_url('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-light" target="_blank" rel="noopener noreferrer">
                                    <i class="ri-customer-service-line" aria-hidden="true"></i> Tư vấn ngay
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="vynx-hero-visual" aria-hidden="true">
                            <img src="https://hostiko.com/layout92/wp-content/uploads/2024/06/hostiko-hosting-img.png" alt="" class="img-fluid">
                            <div class="vynx-hero-metrics">
                                <div><strong>99.9%</strong><span>Uptime</span></div>
                                <div><strong>NVMe</strong><span>Storage</span></div>
                                <div><strong>24/7</strong><span>Hỗ trợ</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="home-services" id="service-packages" aria-labelledby="service-packages-title">
            <div class="home-section-heading">
                <div>
                    <span class="home-section-kicker">DỊCH VỤ VYNX</span>
                    <h2 id="service-packages-title">Chọn cấu hình phù hợp với nhu cầu</h2>
                    <p>Thông số rõ ràng, chi phí minh bạch và có thể nâng cấp khi cần.</p>
                </div>
                <div class="service-switch-wrap" role="tablist" aria-label="Loại dịch vụ">
                    <a href="javascript:void(0)" class="service-switch-sm active" data-target="hosting" role="tab" aria-controls="hosting" aria-selected="true">
                        <i class="ri-server-line" aria-hidden="true"></i> <span>Hosting</span>
                    </a>
                    <a href="javascript:void(0)" class="service-switch-sm" data-target="vps" role="tab" aria-controls="vps" aria-selected="false">
                        <i class="ri-cloud-line" aria-hidden="true"></i> <span>Cloud VPS</span>
                    </a>
                </div>
            </div>

        <!-- Vùng nội dung Hosting -->
        <div class="service-panel active" id="hosting" role="tabpanel">
            <div class="row g-3">
                <?php
                require_once $__vynxRoot.'/backend/services/sales_mode.php';
                foreach (vynx_sales_hosting_packages($db) as $host) :
                    $showcasePackage=vynx_hosting_package_is_showcase($host);
                    $ck = @$user ? $data_user['chietkhau'] : 0;
                    $price_final = $host['price'] - ($host['price'] * $ck / 100);
                ?>
                <div class="col-12 col-md-6 col-lg-4 col-xl-3">
                    <div class="card hosting-card service-plan-card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="plan-header-horizontal">
                                <div class="plan-icon-big">
                                    <i class="ri-server-line" aria-hidden="true"></i>
                                </div>
                                <div class="plan-info">
                                    <div class="plan-name"><?= htmlspecialchars(strtoupper($host['name'])) ?></div>
                                    <?php if($showcasePackage): ?><span class="badge bg-light text-muted"><?= htmlspecialchars(vynx_presentation_label($db,'package_badge','Gói dịch vụ'),ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                                    <div class="hosting-price"><?= format_cash($price_final) ?> <span>VNĐ/tháng</span></div>
                                </div>
                            </div>
                            <div class="card-divider"></div>
                            <ul class="hosting-spec list-unstyled text-start flex-grow-1">
                                <li>
                                    <div class="spec-left"><i class="ri-hard-drive-3-line"></i> Dung lượng: <?= format_cash($host['disk_quota']) ?> MB</div>
                                    <i class="ri-check-line spec-check"></i>
                                </li>
                                <li>
                                    <div class="spec-left"><i class="ri-speed-up-line"></i> Băng thông: <?= $showcasePackage?format_cash($host['bandwidth_limit']).' MB':'Không giới hạn' ?></div>
                                    <i class="ri-check-line spec-check"></i>
                                </li>
                                <li>
                                    <div class="spec-left"><i class="ri-lock-2-line"></i> SSL: <?= $showcasePackage?'Chưa cấu hình':'Miễn phí' ?></div>
                                    <i class="ri-check-line spec-check"></i>
                                </li>
                                <li>
                                    <div class="spec-left"><i class="ri-global-line"></i> Miền con: <?= $showcasePackage?(int)$host['max_subdomains']:'Không giới hạn' ?></div>
                                    <i class="ri-check-line spec-check"></i>
                                </li>
                                <li>
                                    <div class="spec-left"><i class="ri-map-pin-2-line"></i> Máy chủ: <?= $showcasePackage?htmlspecialchars(vynx_presentation_label($db,'server_location','Chưa xác định'),ENT_QUOTES,'UTF-8'):'Việt Nam' ?></div>
                                    <i class="ri-check-line spec-check"></i>
                                </li>
                                <li>
                                    <div class="spec-left"><i class="ri-refresh-line"></i> Backup: Không có</div>
                                    <i class="ri-check-line spec-check"></i>
                                </li>
                                <?= base64_decode($host['description']) ?>
                            </ul>
                            <?php if (!vynx_is_ai_account($data_user ?? [])): ?>
                            <a href="/hosting/<?= $host['id'] ?>" class="btn btn-primary w-100 mt-auto">
                                <i class="<?= empty($user)||$showcasePackage?'ri-eye-line':'ri-shopping-bag-3-line' ?>" aria-hidden="true"></i> <?= empty($user)||$showcasePackage?'Xem cấu hình':'Mua ngay' ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Vùng nội dung VPS -->
        <div class="service-panel" id="vps" role="tabpanel">
            <div class="row g-3">
                <?php
                $vpsApi = new TdhostAPI();
                $vps_res = $vpsApi->getProducts('vps');
                if (isset($vps_res['error']) && $vps_res['error'] == 0 && !empty($vps_res['data'])) {
                    foreach ($vps_res['data'] as $vps) :
                        $margin = $db->site('vps_profit_margin_percent') ?: 0;
                        $price_sell = $vps['pricing']['monthly']['amount']; // Lấy giá tháng 1
                        $price_sell = $price_sell + ($price_sell * $margin / 100);
                ?>
                <div class="col-12 col-md-6 col-lg-4 col-xl-3">
                    <div class="card vps-card service-plan-card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="plan-header-horizontal">
                                <div class="vps-icon-wrapper">
                                    <i class="ri-cloud-line" aria-hidden="true"></i>
                                </div>
                                <div class="plan-info">
                                    <div class="vps-name"><?= htmlspecialchars(strtoupper($vps['name'])) ?></div>
                                    <?php if(($vps['provider'] ?? '')==='demo'): ?><span class="badge bg-light text-muted"><?= htmlspecialchars(vynx_presentation_label($db,'internal_service','Khởi tạo nội bộ'),ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                                    <div class="vps-price"><?= format_cash($price_sell) ?> <span class="vps-price-period">VNĐ/tháng</span></div>
                                </div>
                            </div>
                            <div class="card-divider"></div>
                            <ul class="vps-spec list-unstyled text-start flex-grow-1">
                                <li>
                                    <span class="spec-label"><i class="ri-cpu-line"></i> CPU</span>
                                    <span class="spec-value"><?= htmlspecialchars($vps['cpu']) ?> Cores</span>
                                </li>
                                <li>
                                    <span class="spec-label"><i class="ri-ram-2-line"></i> RAM</span>
                                    <span class="spec-value"><?= htmlspecialchars($vps['ram']) ?> GB</span>
                                </li>
                                <li>
                                    <span class="spec-label"><i class="ri-hard-drive-3-line"></i> Disk (SSD NVMe)</span>
                                    <span class="spec-value"><?= htmlspecialchars($vps['disk']) ?> GB NVMe</span>
                                </li>
                                <li>
                                    <span class="spec-label"><i class="ri-global-line"></i> IPv4 riêng</span>
                                    <span class="spec-value">1 IP</span>
                                </li>
                            </ul>
                            <?php if (!vynx_is_ai_account($data_user ?? [])): ?>
                            <a href="/vps?package=<?= $vps['id'] ?>" class="btn-vps-buy mt-auto">
                                <i class="<?= empty($user)?'ri-eye-line':'ri-shopping-bag-3-line' ?>" aria-hidden="true"></i> <?= empty($user)?'Xem cấu hình':'Đăng ký ngay' ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach;
                } else {
                    echo "<div class='col-12 text-center text-muted'>Hiện tại chưa có gói Cloud VPS nào.</div>";
                }
                ?>
            </div>
            <?php $upcomingVpsSurface = 'console'; require $__vynxRoot . '/frontend/components/upcoming-vps.php'; ?>
        </div>
        </section>
        </main>

    </div>
</div>


<?php
$homePopupContent = (string)$db->site('popup_home');
$homePopupVersion = substr(hash('sha256', $homePopupContent), 0, 16);
if ($homePopupContent !== ''):
?>
<div class="modal fade" id="homePopupModal" data-console-modal tabindex="-1" aria-labelledby="homePopupLabel" aria-hidden="true" data-bs-backdrop="static" data-vynx-feedback="info">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="homePopupLabel">
                    <i class="ri-notification-3-line me-2"></i>Thông báo
                </h5>
                <button type="button" class="btn btn-icon btn-outline-secondary" data-bs-dismiss="modal" aria-label="Đóng thông báo"><i class="ri-close-line" aria-hidden="true"></i></button>
            </div>
            <div class="modal-body">
                <div class="popup-content vynx-admin-content" data-admin-content="popup_home">
                    <?= $homePopupContent ?>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="ri-close-line me-1"></i>Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<script data-console-script>
window.VynxAccount.ready(function () {
    const popupStorageKey = <?= json_encode('homePopupShown:' . $homePopupVersion, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    if (!sessionStorage.getItem(popupStorageKey)) {
        const popupModal = new bootstrap.Modal(document.getElementById('homePopupModal'));
        popupModal.show();
        
        document.getElementById('homePopupModal').addEventListener('hidden.bs.modal', function () {
            sessionStorage.setItem(popupStorageKey, 'true');
        });
    }
});
</script>

<?php endif; ?>

<!-- JavaScript xử lý chuyển tab -->
<script data-console-script>
window.VynxAccount.ready(function () {
    const switches = document.querySelectorAll('.service-switch-sm');
    const panels = document.querySelectorAll('.service-panel');

    switches.forEach(sw => {
        sw.addEventListener('click', function () {
            // Bỏ trạng thái đang chọn khỏi mọi nút chuyển và vùng nội dung
            switches.forEach(s => {
                s.classList.remove('active');
                s.setAttribute('aria-selected', 'false');
            });
            panels.forEach(p => p.classList.remove('active'));

            // Đánh dấu mục vừa bấm là đang chọn
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            const target = this.getAttribute('data-target');
            document.getElementById(target).classList.add('active');
        });
    });

    // Tự động chuyển tab nếu URL có tham số ?tab=vps hoặc hash #vps
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab') || window.location.hash.substring(1);
    if (tabParam === 'vps') {
        const vpsSwitch = document.querySelector('.service-switch-sm[data-target="vps"]');
        if (vpsSwitch) {
            vpsSwitch.click();
        }
    }
});
</script>

<?php
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php');
?>
