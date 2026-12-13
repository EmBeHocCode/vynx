<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// Danh mục dùng chung hai tab; giữ URL Hosting cũ để các link đã lưu không bị hỏng.
header('Location: '.vynx_url('/home?tab=hosting'),true,302);
exit;
$demoHosting = vynx_hosting_demo_enabled($db);
$title = 'Hosting Giá Rẻ - ' . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php'); 
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

<div class="pc-container">
    <div class="pc-content vynx-page service-catalog-page hosting-catalog-page">
        <?php require $__vynxRoot . '/frontend/components/hosting-demo-notice.php'; ?>

        <!-- Phần giới thiệu đầu trang Hosting -->
        <div class="card welcome-banner mb-4 overflow-hidden">
            <div class="card-body p-4 p-md-5 position-relative z-1">
                <div class="d-flex flex-column align-items-start">
                    <span class="badge bg-light-primary text-primary mb-3 fw-bold">PREMIUM CLOUD HOSTING</span>
                    <h1 class="fw-extrabold text-white mb-2" style="font-size: 2.2rem; letter-spacing: -0.5px; font-weight: 800;">Cloud Hosting Siêu Tốc</h1>
                    <p class="text-white-50 mb-0" style="font-size: 0.95rem; max-width: 650px; line-height: 1.6;">
                        <?= htmlspecialchars(vynx_presentation_label($db,'hosting_description','Các gói lưu trữ cho website WordPress và PHP. Xem cấu hình, hạn mức, giá và khả năng kết nối của từng gói trước khi đăng ký.'),ENT_QUOTES,'UTF-8') ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Vùng danh sách thẻ theo dạng lưới -->
        <div class="row g-3">
            <?php
            $whm = $db->get_row("SELECT * FROM `whm_info` WHERE `status` = 1");
            $whm_id = $whm ? $whm['id'] : 0;

            $packages = $demoHosting ? $db->get_list_safe('SELECT * FROM hosting_packages WHERE status=1 ORDER BY price,id', [])
                : $db->get_list("SELECT * FROM `hosting_packages` WHERE `status` = 1 AND `whm_id` = '$whm_id' ORDER BY `id` ASC");
            if (empty($packages)):
            ?>
                <div class="col-12 text-center py-5">
                    <div class="card border-0 shadow-sm p-5" style="border-radius: 16px;">
                        <i class="ri-server-line fs-48 text-muted opacity-30 mb-3"></i>
                        <h5 class="fw-bold text-dark">Chưa có gói Hosting nào</h5>
                        <p class="text-muted mb-0">Hệ thống đang cập nhật các gói Hosting. Vui lòng quay lại sau.</p>
                    </div>
                </div>
            <?php
            else:
                foreach ($packages as $host) :
                    $showcasePackage=vynx_hosting_package_is_showcase($host);
                    $ck = !$demoHosting && @$user ? $data_user['chietkhau'] : 0;
                    $price_final = $host['price'] - ($host['price'] * $ck / 100);
                    
                    // Chọn nhãn phân hạng gói theo mức giá hoặc tên gói
                    $badge_class = 'bg-light-primary text-primary';
                    $badge_text = 'Giá rẻ';
                    if ($host['price'] >= 50000 && $host['price'] < 150000) {
                        $badge_class = 'bg-light-success text-success';
                        $badge_text = 'Bán chạy';
                    } elseif ($host['price'] >= 150000) {
                        $badge_class = 'bg-light-danger text-danger';
                        $badge_text = 'Doanh nghiệp';
                    }
            ?>
            <div class="col-12 col-md-6 col-lg-4 col-xl-3">
                <div class="card hosting-card h-100 border-0 shadow-sm">
                    <div class="card-body p-4 d-flex flex-column">
                        
                        <!-- Phần đầu thẻ: biểu tượng và thông tin gói -->
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <div class="plan-icon-wrapper">
                                <i class="ri-server-line" aria-hidden="true"></i>
                            </div>
                            <span class="plan-badge <?= $badge_class ?>"><?= $showcasePackage?htmlspecialchars(vynx_presentation_label($db,'package_badge','Gói dịch vụ'),ENT_QUOTES,'UTF-8'):$badge_text ?></span>
                        </div>

                        <!-- Tên gói và giá bán -->
                        <h4 class="fw-bold text-dark mb-1" style="font-size: 1.2rem;"><?= htmlspecialchars(strtoupper($host['name'])) ?></h4>
                        <?php if($showcasePackage&&!vynx_presentation_storefront_enabled($db)): ?><p class="small text-muted">Thông tin gói trong danh mục; chưa cấp tài nguyên qua nhà cung cấp.</p><?php endif; ?>
                        <div class="mb-3">
                            <span class="fs-18 fw-extrabold text-primary" style="font-size: 1.25rem; font-weight: 800;"><?= format_cash($price_final) ?></span>
                            <span class="text-muted fs-12"> đ / tháng</span>
                        </div>

                        <div class="card-divider my-3" style="height: 1px; background-color: rgba(226, 232, 240, 0.8);"></div>

                        <!-- Thông số cấu hình -->
                        <ul class="hosting-spec-list list-unstyled flex-grow-1 mb-4 p-0">
                            <li>
                                <div class="spec-left">
                                    <i class="ri-hard-drive-3-line"></i> Dung lượng
                                </div>
                                <span class="spec-right-value"><?= format_cash($host['disk_quota']) ?> MB</span>
                            </li>
                            <li>
                                <div class="spec-left">
                                    <i class="ri-speed-up-line"></i> Băng thông
                                </div>
                                <span class="spec-right-value"><?= $showcasePackage?format_cash($host['bandwidth_limit']).' MB':'Không giới hạn' ?></span>
                            </li>
                            <li>
                                <div class="spec-left">
                                    <i class="ri-lock-2-line"></i> SSL bảo mật
                                </div>
                                <span class="spec-right-value"><?= $showcasePackage?'Chưa cấu hình':'Miễn phí' ?></span>
                            </li>
                            <li>
                                <div class="spec-left">
                                    <i class="ri-global-line"></i> Tên miền con
                                </div>
                                <span class="spec-right-value"><?= $showcasePackage?(int)$host['max_subdomains']:'Không giới hạn' ?></span>
                            </li>
                            <li>
                                <div class="spec-left">
                                    <i class="ri-map-pin-2-line"></i> Vị trí máy chủ
                                </div>
                                <span class="spec-right-value"><?= $showcasePackage?htmlspecialchars(vynx_presentation_label($db,'server_location','Chưa xác định'),ENT_QUOTES,'UTF-8'):'Việt Nam' ?></span>
                            </li>
                            <li>
                                <div class="spec-left">
                                    <i class="ri-refresh-line"></i> Sao lưu tự động
                                </div>
                                <span class="spec-right-value">Không có</span>
                            </li>
                            
                            <!-- Các dòng thông số lấy từ thông tin gói WHM -->
                            <?php 
                            $raw_desc = base64_decode($host['description'] ?? '');
                            if (!empty($raw_desc)) {
                                echo $raw_desc;
                            }
                            ?>
                        </ul>

                        <!-- Nút thực hiện thao tác chính -->
                        <a href="/hosting/<?= $host['id'] ?>" class="btn btn-primary w-100 py-3 mt-auto d-flex align-items-center justify-content-center gap-2" style="border-radius: 12px !important; height: 48px; font-weight: 700; font-size: 0.92rem;">
                            <i class="<?= $showcasePackage?'ri-eye-line':'ri-shopping-bag-3-line' ?>"></i> <?= $showcasePackage?'Xem cấu hình':'Mua ngay' ?>
                        </a>
                    </div>
                </div>
            </div>
            <?php 
                endforeach;
            endif;
            ?>
        </div>

    </div>
</div>

<style>
/* Kiểu hiển thị thẻ Hosting và các dòng thông số */
.hosting-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    border: 1px solid rgba(226, 232, 240, 0.8) !important;
    border-radius: 16px !important;
}
.hosting-card:hover {
    transform: translateY(-5px) !important;
    border-color: #04a9f5 !important;
    box-shadow: 0 12px 30px rgba(4, 169, 245, 0.08) !important;
}

.plan-icon-wrapper {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background-color: rgba(4, 169, 245, 0.06);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}
.hosting-card:hover .plan-icon-wrapper {
    background-color: #04a9f5;
}
.hosting-card:hover .plan-icon-wrapper img {
    filter: brightness(0) invert(1);
}

.plan-badge {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 4px 10px;
    border-radius: 30px;
}

.hosting-spec-list li {
    padding: 8px 12px !important;
    border-radius: 8px !important;
    background-color: rgba(248, 250, 252, 0.6) !important;
    margin-bottom: 8px !important;
    border: 1px solid rgba(226, 232, 240, 0.5) !important;
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    font-size: 0.88rem !important;
    transition: all 0.2s ease !important;
    color: #475569 !important;
}
.hosting-spec-list li:hover {
    background-color: #ffffff !important;
    border-color: rgba(4, 169, 245, 0.15) !important;
    transform: translateX(2px);
}

.spec-left {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #475569;
}
.spec-left i {
    font-size: 1.1rem;
    color: #04a9f5;
}

.spec-right-value {
    font-weight: 700;
    color: #1e293b;
}
</style>

<?php
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php');
?>
