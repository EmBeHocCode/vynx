<?php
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

$package_id = isset($_GET["package"]) ? (int)$_GET["package"] : 0;
if (!$package_id) {
    new Redirect('/home?tab=vps');
    exit;
}

$vpsApi = new TdhostAPI();
$products = $vpsApi->getProducts('vps');
$billing_cycles = $vpsApi->getBillingCycles();

$current_product = null;
if (isset($products['error']) && $products['error'] == 0 && !empty($products['data'])) {
    foreach ($products['data'] as $p) {
        if ($p['id'] == $package_id) {
            $current_product = $p;
            break;
        }
    }
}

if (!$current_product) {
    new Redirect('/home?tab=vps');
    exit;
}

$os_list = $vpsApi->getOsList($current_product['server_id'] ?? 1);

function getOsImage($os_name) {
    $os_name = strtolower($os_name);
    if (str_contains($os_name, 'windows')) {
        return '/assets/images/windows.png';
    } elseif (str_contains($os_name, 'ubuntu')) {
        return '/assets/images/ubuntu.png';
    } elseif (str_contains($os_name, 'centos')) {
        return '/assets/images/centos.png';
    } elseif (str_contains($os_name, 'debian')) {
        return '/assets/images/debian.png';
    } elseif (str_contains($os_name, 'alma')) {
        return '/assets/images/almalinux.png';
    }
    return '/assets/images/centos.png';
}

$title = "Đăng ký Cloud VPS - " . htmlspecialchars($current_product['name']) . " - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>

<!-- Bộ CSS tiện ích tĩnh cho trang đặt hàng; không biên dịch Tailwind bằng CDN lúc chạy. -->
<link rel="stylesheet" href="/assets/css/vps-order-utilities.css?v=<?= time() ?>">

<style>
    /* Giữ trạng thái thẻ ổn định khi JavaScript thay lựa chọn. */
    .item,
    .os {
        border: 2px solid #e2e8f0 !important;
        background-color: #ffffff !important;
        transition: all 0.2s ease-in-out;
        box-sizing: border-box;
    }

    .item:hover,
    .os:hover {
        border-color: #93c5fd !important;
        background-color: #f8fafc !important;
    }

    @keyframes modal-progress {
        0% {
            left: -50%;
            width: 50%;
        }

        100% {
            left: 100%;
            width: 50%;
        }
    }

    .animate-modal-progress {
        animation: modal-progress 1.5s ease-in-out infinite;
    }

    /* Làm nổi bật cấu hình đang được chọn. */
    .item.active-select,
    .os.active-select {
        border-color: #2563eb !important;
        background-color: #eff6ff !important;
    }

    .item.active-select h6,
    .os.active-select h6 {
        color: #1d4ed8 !important;
    }

    .item .check-icon,
    .os .check-icon {
        opacity: 0;
        transition: opacity 0.2s ease-in-out;
    }

    .item.active-select .check-icon,
    .os.active-select .check-icon {
        opacity: 1;
    }

    .os img {
        transition: transform 0.2s ease-in-out;
    }

    .os.active-select img {
        transform: scale(1.12);
    }

    /* Giới hạn chiều cao khi danh sách hệ điều hành dài. */
    .os-grid {
        max-height: 400px;
        overflow-y: auto;
        padding-right: 5px;
    }

    .os-grid::-webkit-scrollbar {
        width: 6px;
    }

    .os-grid::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 10px;
    }
    
    .summary-wrapper {
        position: sticky;
        top: 90px;
    }
    .vps-summary-divider {
        height: 0;
        margin: 12px 0;
        border: 0;
        border-top: 1px solid var(--border, #cbd5e1);
        opacity: 1;
    }
    html:is(:not([data-theme]), [data-theme="dark"], .dark) .vps-order-page [class*="text-slate-"] {
        color: #d8dce5 !important;
    }
    html:is(:not([data-theme]), [data-theme="dark"], .dark) .vps-order-page .bg-slate-50,
    html:is(:not([data-theme]), [data-theme="dark"], .dark) .vps-order-page .bg-slate-100 {
        background-color: #202329 !important;
    }
    html:is(:not([data-theme]), [data-theme="dark"], .dark) .vps-order-page .item.active-select,
    html:is(:not([data-theme]), [data-theme="dark"], .dark) .vps-order-page .os.active-select {
        background-color: #252027 !important;
    }
    .vps-order-page .vps-addon-panel {
        padding: 16px;
        border: 1px solid var(--border, #e5e5e5);
        border-radius: 8px;
        background: var(--surface, #f7f7f8);
        color: var(--foreground, #171717);
    }
    .vps-order-page .vps-addon-toggle {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        padding: 0;
        border: 0;
        border-radius: 4px;
        background: transparent;
        color: inherit;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }
    .vps-order-page .vps-addon-toggle:focus-visible {
        outline: 2px solid var(--primary, #e11d48);
        outline-offset: 6px;
    }
    .vps-addon-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 600;
    }
    .vps-addon-title .bx {
        flex-shrink: 0;
        font-size: 20px;
        color: var(--primary, #e11d48);
    }
    .vps-addon-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        color: var(--foreground, #171717);
        font-size: 12px;
    }
    .vps-addon-actions #toggleConfigIcon {
        font-size: 20px;
        transition: transform 150ms ease;
    }
    .vps-addon-toggle[aria-expanded="true"] #toggleConfigIcon {
        transform: rotate(180deg);
    }
    .vps-addon-panel #configSummaryBadge {
        padding: 4px 8px;
        border-radius: 4px;
        background: var(--accent, #fff1f2);
        color: var(--accent-foreground, #9f1239);
        overflow-wrap: anywhere;
    }
    .vps-order-page .vps-addon-stepper {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 48px) minmax(0, 1fr);
        width: 138px;
        max-width: 100%;
        height: 42px;
        margin: 0 auto;
        border: 1px solid var(--input, #d4d4d4);
        border-radius: 6px;
        overflow: hidden;
        background: var(--card, #fff);
    }
    .vps-order-page .vps-addon-stepper button,
    .vps-order-page .vps-addon-stepper .input-touchspin {
        width: 100%;
        min-width: 0;
        height: 40px;
        margin: 0;
        padding: 0;
        border: 0 !important;
        border-radius: 0 !important;
        background: transparent !important;
        color: var(--foreground, #171717) !important;
        font: inherit;
        font-size: 14px;
        box-shadow: none !important;
    }
    .vps-order-page .vps-addon-stepper button {
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .vps-order-page .vps-addon-stepper button .bx { font-size: 18px; }
    .vps-order-page .vps-addon-stepper button:hover {
        background: var(--accent, #fff1f2) !important;
        color: var(--accent-foreground, #9f1239) !important;
    }
    .vps-order-page .vps-addon-stepper button:focus-visible {
        outline: 2px solid var(--primary, #e11d48);
        outline-offset: -3px;
    }
    .vps-order-page .vps-addon-stepper .input-touchspin {
        border-inline: 1px solid var(--border, #e5e5e5) !important;
        text-align: center;
        font-weight: 600;
        opacity: 1 !important;
        -webkit-text-fill-color: currentColor;
        appearance: textfield;
        -moz-appearance: textfield;
    }
    .vps-addon-stepper input::-webkit-inner-spin-button,
    .vps-addon-stepper input::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    @media (prefers-reduced-motion: reduce) {
        .vps-addon-actions #toggleConfigIcon { transition: none; }
    }
</style>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

<div class="pc-container">
    <div class="pc-content vynx-page service-form-page vps-order-page">

        <!-- Đường dẫn quay về danh sách gói -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="fw-bold mb-1">Đăng ký dịch vụ VPS: <?= htmlspecialchars($current_product['name']) ?></h4>
                    <ul class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/home">Trang Chủ</a></li>
                        <li class="breadcrumb-item"><a href="/home?tab=vps">Cloud VPS</a></li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($current_product['name']) ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="container mx-auto py-4" id="order">
            <div class="grid grid-cols-12 gap-6">

                <!-- Cột chọn cấu hình bên trái -->
                <div class="col-span-12 lg:col-span-8">
                    <div class="bg-white shadow-sm border border-slate-100 rounded-2xl p-5 md:p-6 mb-4">
                        <div class="mb-6 border-b border-slate-100 pb-4">
                            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Cấu hình gói <span class="text-blue-500"><?= htmlspecialchars($current_product['name']) ?></span></h2>
                            <p class="text-slate-500 text-sm mt-1">Tùy chỉnh thông số máy chủ phù hợp với nhu cầu của bạn</p>
                        </div>

                        <div class="space-y-8">
                            <!-- Mua thêm -->
                            <div class="vps-addon-panel">
                                <button type="button" class="vps-addon-toggle" id="toggleConfigHeader" aria-expanded="false" aria-controls="configSection">
                                    <span class="vps-addon-title">
                                        <i class="bx bx-chip" aria-hidden="true"></i> Mua thêm cấu hình nếu cần
                                    </span>
                                    <span class="vps-addon-actions">
                                        <span class="hidden" id="configSummaryBadge"></span>
                                        <span id="toggleConfigText">Mở rộng</span>
                                        <i class="bx bx-chevron-down" id="toggleConfigIcon" aria-hidden="true"></i>
                                    </span>
                                </button>
                                <div id="configSection" class="mt-4" style="display: none;">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <!-- CPU -->
                                        <div
                                            class="bg-white rounded-xl p-4 border border-slate-200 transition-all hover:border-blue-300 hover:shadow-md text-center">
                                            <label for="cpu" class="block text-sm font-bold text-slate-700 mb-3">CPU <br><span
                                                    class="text-xs text-slate-500 font-normal">(1ĐV = 1Core)</span></label>
                                            <div class="vps-addon-stepper" role="group" aria-label="Cấu hình CPU mua thêm">
                                                <button
                                                    class="decrement-touchspin" type="button" data-target="cpu" aria-label="Giảm CPU" title="Giảm CPU"><i aria-hidden="true"
                                                        class='bx bx-minus'></i></button>
                                                <input
                                                    class="input-touchspin"
                                                    id="cpu" type="number" value="0" disabled>
                                                <button
                                                    class="increment-touchspin" type="button" data-target="cpu" aria-label="Tăng CPU" title="Tăng CPU"><i aria-hidden="true"
                                                        class='bx bx-plus'></i></button>
                                            </div>
                                        </div>
                                        <!-- RAM -->
                                        <div
                                            class="bg-white rounded-xl p-4 border border-slate-200 transition-all hover:border-blue-300 hover:shadow-md text-center">
                                            <label for="ram" class="block text-sm font-bold text-slate-700 mb-3">RAM <br><span
                                                    class="text-xs text-slate-500 font-normal">(1ĐV = 1GB)</span></label>
                                            <div class="vps-addon-stepper" role="group" aria-label="Cấu hình RAM mua thêm">
                                                <button
                                                    class="decrement-touchspin" type="button" data-target="ram" aria-label="Giảm RAM" title="Giảm RAM"><i aria-hidden="true"
                                                        class='bx bx-minus'></i></button>
                                                <input
                                                    class="input-touchspin"
                                                    id="ram" type="number" value="0" disabled>
                                                <button
                                                    class="increment-touchspin" type="button" data-target="ram" aria-label="Tăng RAM" title="Tăng RAM"><i aria-hidden="true"
                                                        class='bx bx-plus'></i></button>
                                            </div>
                                        </div>
                                        <!-- DISK -->
                                        <div
                                            class="bg-white rounded-xl p-4 border border-slate-200 transition-all hover:border-blue-300 hover:shadow-md text-center">
                                            <label for="disk" class="block text-sm font-bold text-slate-700 mb-3">DISK <br><span
                                                    class="text-xs text-slate-500 font-normal">(1ĐV = 10GB)</span></label>
                                            <div class="vps-addon-stepper" role="group" aria-label="Cấu hình ổ đĩa mua thêm">
                                                <button
                                                    class="decrement-touchspin" type="button" data-target="disk" aria-label="Giảm ổ đĩa" title="Giảm ổ đĩa"><i aria-hidden="true"
                                                        class='bx bx-minus'></i></button>
                                                <input
                                                    class="input-touchspin"
                                                    id="disk" type="number" value="0" disabled>
                                                <button
                                                    class="increment-touchspin" type="button" data-target="disk" aria-label="Tăng ổ đĩa" title="Tăng ổ đĩa"><i aria-hidden="true"
                                                        class='bx bx-plus'></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Chọn chu kỳ thanh toán -->
                            <div>
                                <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center">
                                    <i class="bx bx-calendar mr-2 text-blue-500 fs-4"></i> Chu kỳ thanh toán
                                </h3>
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                                    <?php
                                    $default_price = 0;
                                    if (isset($billing_cycles['error']) && $billing_cycles['error'] == 0 && !empty($billing_cycles['data'])) :
                                        $first_cycle = true;
                                        foreach ($billing_cycles['data'] as $bc) :
                                            $key = $bc['key'] ?? '';
                                            $months = 1;
                                            if ($key == 'twomonthly') $months = 2;
                                            if ($key == 'quarterly') $months = 3;
                                            if ($key == 'semi_annually') $months = 6;
                                            if ($key == 'annually') $months = 12;
                                            if ($key == 'biennially') $months = 24;
                                            if ($key == 'triennially') $months = 36;
                                            
                                            $price_total = 0;
                                            if ($months == 1) $price_total = $current_product['pricing']['monthly']['amount'] ?? 0;
                                            if ($months == 2) $price_total = $current_product['pricing']['twomonthly']['amount'] ?? 0;
                                            if ($months == 3) $price_total = $current_product['pricing']['quarterly']['amount'] ?? 0;
                                            if ($months == 6) $price_total = $current_product['pricing']['semi_annually']['amount'] ?? 0;
                                            if ($months == 12) $price_total = $current_product['pricing']['annually']['amount'] ?? 0;
                                            if ($months == 24) $price_total = $current_product['pricing']['biennially']['amount'] ?? 0;
                                            if ($months == 36) $price_total = $current_product['pricing']['triennially']['amount'] ?? 0;
                                            
                                            if ($price_total > 0):
                                                if ($first_cycle) {
                                                    $default_price = $price_total;
                                                }
                                    ?>
                                        <div role="button" 
                                             class="item payment-cycle relative rounded-xl p-4 text-center cursor-pointer <?= $first_cycle ? 'active-select' : '' ?>" 
                                             data-month="<?= $months ?>" 
                                             data-price="<?= $price_total ?>"
                                             data-cycle="<?= htmlspecialchars($bc['label']) ?>">
                                            <div class="check-icon absolute top-2 right-2 text-blue-600">
                                                <i class="bx bxs-check-circle fs-5"></i>
                                            </div>
                                            <h6 class="text-sm md:text-base font-bold text-slate-700 transition-colors mb-1">
                                                <?= htmlspecialchars($bc['label']) ?>
                                            </h6>
                                            <p class="text-blue-600 font-extrabold mt-1 mb-0">
                                                <?= format_cash($price_total) ?>đ
                                            </p>
                                        </div>
                                    <?php 
                                                $first_cycle = false;
                                            endif;
                                        endforeach; 
                                    else:
                                        if (isset($current_product['pricing']) && is_array($current_product['pricing'])):
                                            $first_cycle = true;
                                            $margin = $db->site('vps_profit_margin_percent') ?: 0;
                                            foreach ($current_product['pricing'] as $key => $price_data):
                                                $months = 1;
                                                if ($key == 'twomonthly') $months = 2;
                                                if ($key == 'quarterly') $months = 3;
                                                if ($key == 'semi_annually') $months = 6;
                                                if ($key == 'annually') $months = 12;
                                                if ($key == 'biennially') $months = 24;
                                                if ($key == 'triennially') $months = 36;
                                                $price_total = $price_data['amount'];
                                                $price_total = $price_total + ($price_total * $margin / 100);
                                                if ($first_cycle) {
                                                    $default_price = $price_total;
                                                }
                                    ?>
                                        <div role="button" 
                                             class="item payment-cycle relative rounded-xl p-4 text-center cursor-pointer <?= $first_cycle ? 'active-select' : '' ?>" 
                                             data-month="<?= $months ?>" 
                                             data-price="<?= $price_total ?>"
                                             data-cycle="<?= htmlspecialchars($price_data['billing_cycle']) ?>">
                                            <div class="check-icon absolute top-2 right-2 text-blue-600">
                                                <i class="bx bxs-check-circle fs-5"></i>
                                            </div>
                                            <h6 class="text-sm md:text-base font-bold text-slate-700 transition-colors mb-1">
                                                <?= htmlspecialchars($price_data['billing_cycle']) ?>
                                            </h6>
                                            <p class="text-blue-600 font-extrabold mt-1 mb-0">
                                                <?= format_cash($price_total) ?>đ
                                            </p>
                                        </div>
                                    <?php
                                                $first_cycle = false;
                                            endforeach;
                                        else:
                                            echo "<div class='col-span-3 text-center text-danger'>Lỗi tải chu kỳ thanh toán!</div>";
                                        endif;
                                    endif; 
                                    ?>
                                </div>
                            </div>

                            <!-- Chọn hệ điều hành phù hợp gói VPS -->
                            <div>
                                <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center">
                                    <i class="bx bx-disc mr-2 text-blue-500 fs-4"></i> Hệ điều hành
                                </h3>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 os-grid">
                                    <?php
                                    $default_os_id = '';
                                    if (isset($os_list['error']) && $os_list['error'] == 0 && isset($os_list['data']['os-vps'])) {
                                        $first_os = true;
                                        foreach ($os_list['data']['os-vps'] as $os) {
                                            $os_img = getOsImage($os['os-name']);
                                            $active_class = $first_os ? 'active-select' : '';
                                            if ($first_os) {
                                                $default_os_id = $os['os-id'];
                                            }
                                    ?>
                                        <div role="button"
                                             class="os os-item relative rounded-xl p-3 text-center cursor-pointer flex flex-col items-center justify-center gap-2 <?= $active_class ?>"
                                             data-osid="<?= $os['os-id'] ?>">
                                            <div class="check-icon absolute top-2 right-2 text-blue-600">
                                                <i class="bx bxs-check-circle fs-5"></i>
                                            </div>
                                            <img src="<?= $os_img ?>" alt="<?= htmlspecialchars($os['os-name']) ?>"
                                                 class="w-10 h-10 object-contain drop-shadow-sm">
                                            <h6 class="text-[13px] font-semibold text-slate-700 leading-tight transition-colors mb-0">
                                                <?= htmlspecialchars($os['os-name']) ?>
                                            </h6>
                                        </div>
                                    <?php
                                            $first_os = false;
                                        }
                                    } else {
                                        echo "<div class='col-span-4 text-center text-danger'>Lỗi tải hệ điều hành!</div>";
                                    }
                                    ?>
                                </div>
                                <input type="hidden" id="os_id" value="<?= $default_os_id ?>">
                            </div>

                            <!-- Thông tin máy chủ; Commerce không lưu mật khẩu do khách nhập -->
                            <div>
                                <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center">
                                    <i class="bx bx-server mr-2 text-blue-500 fs-4"></i> Thông tin máy chủ
                                </h3>
                                <div class="space-y-4">
                                    <div <?= $db->site('commerce_phase1_enabled')==='1'?'hidden':'' ?>>
                                        <label class="block text-sm font-bold text-slate-700 mb-1">Mật khẩu (Root Password)</label>
                                        <input type="text" id="password" class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all font-semibold" placeholder="Để trống nếu muốn hệ thống tự tạo">
                                        <small class="text-slate-500 block mt-1">Mật khẩu để đăng nhập vào VPS của bạn.</small>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-slate-700 mb-1">Tên máy chủ (Tùy chọn)</label>
                                        <input type="text" id="server_name" class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all font-semibold" placeholder="Ví dụ: my-vps-server">
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Cột tổng hợp đơn bên phải -->
                <div class="col-span-12 lg:col-span-4">
                    <div class="summary-wrapper">
                        <div class="bg-white shadow-md border border-slate-100 rounded-2xl p-5 md:p-6">
                            <div class="border-b border-slate-100 pb-4 mb-4">
                                <h3 class="text-lg font-bold text-slate-800 flex items-center mb-0">
                                    <i class="bx bx-receipt mr-2 text-blue-500 fs-4"></i> Đơn hàng của bạn
                                </h3>
                            </div>
                            
                            <!-- Chi tiết cấu hình và giá tạm tính -->
                            <div class="space-y-3 mb-6">
                                <div class="flex justify-between text-sm">
                                    <span class="text-slate-500">Gói dịch vụ:</span>
                                    <span class="font-semibold text-slate-800 text-right"><?= htmlspecialchars($current_product['name']) ?></span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-slate-500">Chu kỳ:</span>
                                    <span id="summaryCycle" class="font-semibold text-blue-600 text-right">1 Tháng</span>
                                </div>
                                
                                <hr class="vps-summary-divider">
                                
                                <div class="flex justify-between text-sm">
                                    <span class="text-slate-500">Cấu hình gốc:</span>
                                    <span class="text-slate-700 text-right">
                                        <?= htmlspecialchars($current_product['cpu']) ?> Cores / 
                                        <?= htmlspecialchars($current_product['ram']) ?> GB RAM / 
                                        <?= htmlspecialchars($current_product['disk']) ?> GB NVMe
                                    </span>
                                </div>
                                <div id="summaryAddonRow" class="flex justify-between text-sm hidden">
                                    <span class="text-slate-500">Cấu hình mua thêm:</span>
                                    <span id="summaryAddonDetails" class="font-semibold text-slate-800 text-right text-xs"></span>
                                </div>
                            </div>
                            
                            <div class="border-t border-slate-100 pt-4 mb-4">
                                <label for="vpsCoupon" class="block text-sm font-semibold text-slate-700 mb-2">Mã giảm giá</label>
                                <div class="flex gap-2 mb-2">
                                    <input id="vpsCoupon" type="text" maxlength="64" class="form-control" autocomplete="off">
                                    <button id="applyVpsCouponButton" type="button" class="btn btn-outline-primary" style="flex-shrink:0" onclick="applyVpsCoupon()"><i class="ri-price-tag-3-line" aria-hidden="true"></i> Áp dụng</button>
                                </div>
                                <p id="vpsCouponStatus" class="text-sm mb-3" role="status" aria-live="polite"></p>
                                <div id="vpsDiscountRow" class="flex justify-between text-sm mb-2 hidden"><span>Giảm giá:</span><span id="vpsDiscountAmount"></span></div>
                                <div class="flex justify-between align-items-center mb-3">
                                    <span class="text-base font-bold text-slate-800">Tổng cộng:</span>
                                    <span class="text-xl font-extrabold text-red-600" id="summarySubtotal">
                                        <?= format_cash($default_price) ?> VNĐ
                                    </span>
                                </div>
                            </div>

                            <label for="acceptPolicies" class="flex items-start gap-2.5 mb-4 text-xs leading-5 text-slate-500 cursor-pointer">
                                <input type="checkbox" id="acceptPolicies" class="mt-0.5 h-4 w-4 shrink-0 accent-rose-600">
                                <span>Tôi đồng ý với <a href="/policies/service" target="_blank" rel="noopener" class="font-semibold text-slate-700 underline">Chính sách dịch vụ</a> và <a href="/policies/payment-refund" target="_blank" rel="noopener" class="font-semibold text-slate-700 underline">Thanh toán & hoàn tiền</a>.</span>
                            </label>
                            <?php if ($vpsApi->isDemo()&&$db->site('commerce_phase1_enabled')!=='1'): ?>
                            <label for="acceptDemo" class="flex items-start gap-2.5 mb-4 text-sm leading-5 cursor-pointer">
                                <input type="checkbox" id="acceptDemo" class="mt-0.5 shrink-0">
                                <span>Dịch vụ hiện được khởi tạo trong hệ thống, chưa cấp kết nối SSH/RDP. Tôi đồng ý thanh toán bằng số dư ví.</span>
                            </label>
                            <?php endif; ?>
                             
                            <?php $commerceKind='vps';$commerceProductId=$package_id;require $__vynxRoot.'/frontend/components/commerce-product.php'; ?>
                            <?php if(!empty($user) && !empty($data_user['id']) && $db->site('commerce_phase1_enabled')!=='1'): ?>
                            <button onclick="confirmAction(<?= $package_id ?>)" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-xl shadow-md transition-all duration-200 flex items-center justify-center gap-2 border-0 cursor-pointer">
                                <i class="bx bx-credit-card fs-5"></i> <?= $db->site('commerce_phase1_enabled')==='1'?'Thanh toán bằng ví (mua trực tiếp)':'Thanh toán' ?>
                            </button>
                            <?php endif; ?>
                            
                            <div class="text-center mt-4">
                                <a href="/home?tab=vps" class="text-sm font-semibold text-slate-500 hover:text-blue-600 transition-colors no-underline">
                                    ← Chọn gói cấu hình khác
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<script>
let selectedMonths = 1;
let currentPrice = <?= $default_price ?>;
let addonCpuPrice = <?= $db->site('vps_addon_cpu_price') ?: 30000 ?>;
let addonRamPrice = <?= $db->site('vps_addon_ram_price') ?: 20000 ?>;
let addonDiskPrice = <?= $db->site('vps_addon_disk_price') ?: 10000 ?>;
let pendingVpsOrderKey = null;
let appliedVpsCoupon = null;
let vpsCouponRevision = 0;

function resetVpsCoupon() {
    vpsCouponRevision++;
    appliedVpsCoupon = null;
    $('#vpsDiscountRow').addClass('hidden');
    $('#vpsCouponStatus').text('');
}

async function applyVpsCoupon() {
    resetVpsCoupon();
    totalPayment();
    const revision = vpsCouponRevision;
    const button = document.getElementById('applyVpsCouponButton');
    const code = $('#vpsCoupon').val().trim();
    if (!code) return;
    button.disabled = true;
    $('#vpsCouponStatus').text('Đang kiểm tra mã…');
    try {
        const result = await $.ajax({url:'/model/order/vps',method:'POST',dataType:'JSON',timeout:15000,data:{
            action:'quote',csrf_token:csrf_token,package_id:<?= $package_id ?>,
            os_id:$('#os_id').val(),billing_cycle:selectedMonths,accept_policies:1,
            cpu:$('#cpu').val(),ram:$('#ram').val(),disk:$('#disk').val(),coupon:code
        }});
        if (revision !== vpsCouponRevision) return;
        if (result.status !== 'success') throw new Error(result.msg || 'Không áp dụng được mã.');
        appliedVpsCoupon = result.quote;
        $('#vpsCouponStatus').text('Đã áp dụng mã ' + result.quote.code);
        totalPayment();
    } catch (error) {
        if (revision === vpsCouponRevision) $('#vpsCouponStatus').text(error.message || 'Chưa kiểm tra được mã. Vui lòng thử lại.');
    } finally { button.disabled = false; }
}

function makeOperationKey(prefix) {
    const randomPart = window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : String(Date.now()) + '-' + Math.random().toString(16).slice(2);
    return prefix + '-' + randomPart;
}

$(document).ready(function () {
    // Chọn kỳ hạn để cập nhật tổng giá trên giao diện.
    $(document).on('click', '.payment-cycle', function () {
        $('.payment-cycle').removeClass('active-select');
        $(this).addClass('active-select');
        selectedMonths = parseInt($(this).data('month'));
        currentPrice = parseFloat($(this).data('price'));
        resetVpsCoupon();
        const cycleText = $(this).data('cycle');
        updateSummary(cycleText);
    });

    // Chỉ một hệ điều hành được chọn tại mỗi thời điểm.
    $(document).on('click', '.os-item', function () {
        $('.os-item').removeClass('active-select');
        $(this).addClass('active-select');
        $('#os_id').val($(this).data('osid'));
    });

    // Mở hoặc thu gọn cấu hình mua thêm, giữ aria-expanded khớp trạng thái.
    $(document).on('click', '#toggleConfigHeader', function () {
        const section = $('#configSection');
        const text = $('#toggleConfigText');
        const expanded = $(this).attr('aria-expanded') === 'true';
        const duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 200;
        $(this).attr('aria-expanded', String(!expanded));
        section.stop(true, true);

        if (expanded) {
            section.slideUp(duration);
            text.text('Mở rộng');
        } else {
            section.slideDown(duration);
            text.text('Thu gọn');
        }
    });

    // Nút cộng/trừ thay đổi từng đơn vị tài nguyên mua thêm.
    $(document).on('click', '.increment-touchspin', function () {
        const targetId = $(this).data('target');
        const input = $('#' + targetId);
        let val = parseInt(input.val()) || 0;
        input.val(val + 1);
        resetVpsCoupon();
        totalPayment();
    });

    $(document).on('click', '.decrement-touchspin', function () {
        const targetId = $(this).data('target');
        const input = $('#' + targetId);
        let val = parseInt(input.val()) || 0;
        if (val > 0) {
            input.val(val - 1);
            resetVpsCoupon();
            totalPayment();
        }
    });

    $('#vpsCoupon').on('input', function () { resetVpsCoupon(); totalPayment(); });
    $('#cpu,#ram,#disk').on('input change', function () { resetVpsCoupon(); totalPayment(); });

    // Chọn sẵn kỳ hạn đầu tiên khi trang vừa được mở.
    const firstCycle = $('.payment-cycle').first();
    if (firstCycle.length) {
        firstCycle.click();
    }
});

function totalPayment() {
    const formatter = new Intl.NumberFormat('vi-VN');
    
    // Lấy số đơn vị CPU, RAM và đĩa mua thêm từ form.
    const cpuVal = parseInt($('#cpu').val()) || 0;
    const ramVal = parseInt($('#ram').val()) || 0;
    const diskVal = parseInt($('#disk').val()) || 0;
    const diskGB = diskVal * 10;
    
    // Hệ số giá mua thêm theo từng chu kỳ.
    const rates = {
        1: 1.0,
        2: 0.98,
        3: 0.97,
        6: 0.94,
        12: 0.88,
        24: 0.76,
        36: 0.64
    };
    
    const rate = rates[selectedMonths] || 1.0;
    
    // Cộng giá gói với giá tài nguyên bổ sung của cả kỳ.
    const addonMonthly = (cpuVal * addonCpuPrice) + (ramVal * addonRamPrice) + (diskVal * addonDiskPrice);
    const addonTotal = addonMonthly * selectedMonths * rate;
    const totalCost = currentPrice + addonTotal;
    
    // Đây chỉ là giá hiển thị; backend vẫn kiểm lại trước khi tạo đơn.
    $('#summarySubtotal').text(formatter.format(appliedVpsCoupon ? appliedVpsCoupon.total : Math.ceil(totalCost)) + ' VNĐ');
    if (appliedVpsCoupon) {
        $('#vpsDiscountRow').removeClass('hidden');
        $('#vpsDiscountAmount').text('-' + formatter.format(appliedVpsCoupon.discount) + ' VNĐ');
    }
    
    // Tóm tắt cấu hình ngay cả khi phần mua thêm đang thu gọn.
    if (cpuVal > 0 || ramVal > 0 || diskVal > 0) {
        let badgeParts = [];
        if (cpuVal > 0) badgeParts.push(`+${cpuVal} CPU`);
        if (ramVal > 0) badgeParts.push(`+${ramVal} GB RAM`);
        if (diskVal > 0) badgeParts.push(`+${diskGB} GB Disk`);
        
        $('#configSummaryBadge').text(badgeParts.join(', ')).removeClass('hidden');
        $('#summaryAddonDetails').text(badgeParts.join(', '));
        $('#summaryAddonRow').removeClass('hidden');
    } else {
        $('#configSummaryBadge').addClass('hidden');
        $('#summaryAddonRow').addClass('hidden');
    }
}

function updateSummary(cycleText = '1 Tháng') {
    $('#summaryCycle').text(cycleText);
    totalPayment();
}

function confirmAction(id) {
    if ($('#vpsCoupon').val().trim() && !appliedVpsCoupon) {
        showMessage('Vui lòng áp dụng mã giảm giá hoặc xóa mã trước khi thanh toán.', 'warning');
        return;
    }
    const os_id = document.getElementById('os_id').value;
    if (!os_id) {
        showMessage('Vui lòng chọn hệ điều hành!', 'error');
        return;
    }
    const policyCheckbox = document.getElementById('acceptPolicies');
    if (!policyCheckbox.checked) {
        showMessage('Vui lòng đồng ý chính sách dịch vụ và thanh toán trước khi tiếp tục.', 'warning');
        policyCheckbox.focus();
        return;
    }
    const demoCheckbox = document.getElementById('acceptDemo');
    if (demoCheckbox && !demoCheckbox.checked) {
        showMessage('Vui lòng xác nhận dịch vụ chưa có kết nối SSH/RDP trước khi thanh toán.', 'warning');
        demoCheckbox.focus();
        return;
    }

    Swal.fire({
        title: 'Xác Nhận Mua VPS!',
        text: "Bạn đồng ý thanh toán mua gói VPS này chứ?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then(async (confirm) => {
        if (confirm.isConfirmed) {
            await createOrder(id, os_id);
        }
    });
}

const createOrder = async (package_id, os_id) => {
    if (!pendingVpsOrderKey) {
        pendingVpsOrderKey = makeOperationKey('buy-vps');
    }

    Swal.fire({
        icon: "info",
        title: <?= json_encode($db->site('vps_order_manual_approval')==='1'?'Đang gửi đơn VPS':'Đang khởi tạo dịch vụ',JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) ?>,
        text: "Đang xử lý yêu cầu. Vui lòng không gửi lại thanh toán.",
        timerProgressBar: true,
        allowOutsideClick: false,
        allowEscapeKey: false,
        allowEnterKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    $.ajax({
        url: '/model/order/vps',
        method: 'POST',
        dataType: 'JSON',
        data: {
            csrf_token: csrf_token,
            package_id: package_id,
            os_id: os_id,
            billing_cycle: selectedMonths,
            password: $('#password').val(),
            server_name: $('#server_name').val(),
            cpu: parseInt($('#cpu').val()) || 0,
            ram: parseInt($('#ram').val()) || 0,
            disk: parseInt($('#disk').val()) || 0,
            accept_policies: $('#acceptPolicies').is(':checked') ? 1 : 0,
            accept_demo: $('#acceptDemo').is(':checked') ? 1 : 0,
            coupon: appliedVpsCoupon ? appliedVpsCoupon.code : '',
            expected_total: appliedVpsCoupon ? String(appliedVpsCoupon.total) : '',
            idempotency_key: pendingVpsOrderKey
        },
        success: function(result) {
            Swal.close();
            if (result.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: result.fulfillment_status === 'pending' ? 'Đơn đang chờ duyệt' : 'Đăng ký VPS thành công!',
                    text: result.msg,
                    allowOutsideClick: true,
                    confirmButtonText: 'Xem lịch sử'
                }).then((confirm) => {
                    if (confirm.isConfirmed) {
                        window.location.href = '/customer/history/vps';
                    }
                });
            } else {
                pendingVpsOrderKey = null;
                Swal.fire('Thất bại', result.msg, 'error');
            }
        },
        error: function(xhr) {
            pendingVpsOrderKey = null;
            Swal.fire('Lỗi hệ thống', xhr.responseText, 'error');
        }
    });
};
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
