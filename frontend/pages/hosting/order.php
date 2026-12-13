<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
$demoHosting = vynx_hosting_demo_enabled($db);
$showcaseOnly=false;

if (isset($_GET["id"])) {
    $id = (int)$_GET['id'];
    if (!($row = $db->get_row_safe('SELECT * FROM hosting_packages WHERE id=? AND status=1', [$id]))) {
        new Redirect('/');
        exit;
    }
    $showcaseOnly=vynx_hosting_package_is_showcase($row)&&!$demoHosting;
    
    // Lấy mã máy chủ whm_id
    $whm = $demoHosting ? null : $db->get_row_safe('SELECT * FROM whm_info WHERE id=? AND status=1', [(int)$row['whm_id']]);
    $whm_id = $whm ? $whm['id'] : 0;
} else {
    new Redirect('/');
}

$title = "Đặt đơn Hosting - " . $row['name'] . " - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

<div class="pc-container">
    <div class="pc-content vynx-page service-form-page hosting-order-page">
        <?php require $__vynxRoot . '/frontend/components/hosting-demo-notice.php'; ?>
        <?php if($showcaseOnly): ?><div class="alert alert-info" role="status">Gói hiện chỉ có thông tin trong danh mục; chưa thể thanh toán hoặc cấp phát trên môi trường này.</div><?php endif; ?>

        <!-- Đường dẫn điều hướng của trang -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="fw-bold mb-1 text-dark">Đăng ký dịch vụ</h3>
                    <ul class="breadcrumb mb-0" style="background: transparent; padding: 0;">
                        <li class="breadcrumb-item"><a href="/" class="text-muted text-decoration-none">Trang Chủ</a></li>
                        <li class="breadcrumb-item"><a href="/hosting" class="text-muted text-decoration-none">Hosting</a></li>
                        <li class="breadcrumb-item text-primary" aria-current="page"><?= htmlspecialchars($row['name']) ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="py-2" id="order">
            <div class="row g-4">

                <!-- Các cột cấu hình bên trái -->
                <div class="col-lg-8">

                    <!-- Thẻ chọn chu kỳ thanh toán -->
                    <div class="card order-card mb-4 border-0 shadow-sm">
                        <div class="card-header py-3 d-flex align-items-center gap-2">
                            <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                <i class="ri-calendar-line text-primary fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Chu kỳ thanh toán</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <?php
                                $months = [1, 3, 6, 9, 12];
                                foreach ($months as $m) :
                                    $price_total = $row['price'] * $m;
                                ?>
                                    <div class="col-6 col-md-4">
                                        <button class="payment-cycle w-100 <?= $m == 1 ? 'active' : '' ?>" data-month="<?= $m ?>" data-price="<?= $price_total ?>">
                                            <div class="cycle-title"><?= $m ?> Tháng</div>
                                            <div class="cycle-price"><?= format_cash($price_total) ?> đ</div>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Thông số chi tiết gói Hosting -->
                    <div class="card order-card mb-4 border-0 shadow-sm">
                        <div class="card-header py-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                    <i class="ri-box-3-line text-primary fs-18"></i>
                                </div>
                                <h5 class="card-title mb-0 fw-bold">Thông tin gói Hosting</h5>
                            </div>
                            <button class="btn btn-outline-primary btn-sm py-1.5 px-3" onclick="openPlanModal()" style="border-radius: 8px !important; font-size: 0.8rem;">
                                <i class="ri-refresh-line"></i> Đổi gói
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div>
                                    <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($row['name']) ?></h4>
                                    <div class="text-primary" style="font-size: 1.15rem; font-weight: 800;">
                                        <?= format_cash($row['price']) ?> đ <span class="text-muted fs-12" style="font-weight: 500;">/ tháng</span>
                                    </div>
                                </div>
                            </div>
                            
                            <ul class="hosting-spec-list list-unstyled p-0 mb-0">
                                <li>
                                    <div class="spec-left">
                                        <i class="ri-hard-drive-3-line"></i> Dung lượng ổ đĩa
                                    </div>
                                    <span class="spec-right-value"><?= format_cash($row['disk_quota']) ?> MB</span>
                                </li>
                                <li>
                                    <div class="spec-left">
                                        <i class="ri-speed-up-line"></i> Băng thông
                                    </div>
                                    <span class="spec-right-value"><?= vynx_hosting_package_is_showcase($row)?format_cash($row['bandwidth_limit']).' MB':'Không giới hạn' ?></span>
                                </li>
                                <li>
                                    <div class="spec-left">
                                        <i class="ri-lock-2-line"></i> SSL Bảo mật
                                    </div>
                                    <span class="spec-right-value"><?= vynx_hosting_package_is_showcase($row)?'Chưa cấu hình':'Miễn phí' ?></span>
                                </li>
                                
                                <?php 
                                $raw_desc = base64_decode($row['description']);
                                if (!empty($raw_desc)):
                                    foreach (explode(PHP_EOL, $raw_desc) as $desc) :
                                        if (empty(trim($desc))) continue;
                                ?>
                                    <li>
                                        <div class="spec-left">
                                            <i class="ri-check-double-line text-success"></i> <?= htmlspecialchars(trim($desc)) ?>
                                        </div>
                                        <span class="spec-right-value">Có</span>
                                    </li>
                                <?php 
                                    endforeach;
                                endif;
                                ?>
                            </ul>
                        </div>
                    </div>

                    <!-- Ô nhập tên miền -->
                    <div class="card order-card mb-4 border-0 shadow-sm">
                        <div class="card-header py-3 d-flex align-items-center gap-2">
                            <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                <i class="ri-global-line text-primary fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Tên miền hoạt động</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-2">
                                <label class="form-label fw-bold text-secondary">Tên miền riêng của bạn</label>
                                <input type="text" id="domain" class="form-control border shadow-none" placeholder="Nhập tên miền của bạn (ví dụ: mydomain.com)" style="height: 48px; border-radius: 12px;">
                            </div>
                            <small class="text-muted"><i class="ri-information-line me-1"></i><?= $demoHosting ? 'Tên miền mẫu: doan.example. Không cần đổi DNS.' : 'Vui lòng trỏ tên miền về Nameserver hoặc IP của hệ thống trước khi mua.' ?></small>
                        </div>
                    </div>

                    <!-- Vùng nhập mã giảm giá -->
                    <div class="card order-card border-0 shadow-sm">
                        <div class="card-header py-3 d-flex align-items-center gap-2">
                            <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                <i class="ri-gift-line text-primary fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Mã giảm giá</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="input-group mb-2">
                                <input type="text" id="coupon" class="form-control border shadow-none" placeholder="Nhập mã giảm giá (nếu có)" style="height: 46px; border-radius: 10px 0 0 10px;">
                                <button class="btn btn-primary" type="button" onclick="checkCoupon()" <?= $demoHosting ? 'disabled' : '' ?> style="border-radius: 0 10px 10px 0; font-weight: 700; height: 46px;">
                                    <i class="ri-price-tag-3-line me-1"></i> Áp dụng
                                </button>
                            </div>
                            <span class="small text-muted" id="couponMsg">Mã giảm giá sẽ được tự động áp dụng trực tiếp vào tổng thanh toán.</span>
                        </div>
                    </div>
                </div>

                <!-- Cột thông tin hóa đơn bên phải -->
                <div class="col-lg-4">
                    <div class="summary-wrapper position-sticky" style="top: 96px;">
                        <div class="card order-card border-0 shadow-sm">
                            <div class="card-header py-3 d-flex align-items-center gap-2">
                                <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                    <i class="ri-file-list-3-line text-primary fs-18"></i>
                                </div>
                                <h5 class="card-title mb-0 fw-bold">Đơn hàng của bạn</h5>
                            </div>
                            <div class="card-body p-4">
                                <div class="payment-details-card bg-light rounded-4 p-3 mb-4 border" style="border-radius: 16px;">
                                    <div class="d-flex justify-content-between align-items-center py-2.5 border-bottom">
                                        <span class="text-muted small">Sản phẩm</span>
                                        <strong class="text-dark"><?= htmlspecialchars($row['name']) ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center py-2.5 border-bottom">
                                        <span class="text-muted small">Thời hạn</span>
                                        <strong id="summaryCycle" class="text-dark">1 Tháng</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center py-2.5">
                                        <span class="text-muted small">Tổng tiền</span>
                                        <span class="fw-bold text-danger fs-16">
                                            <span id="summarySubtotal"><?= format_cash($row['price']) ?></span> đ
                                        </span>
                                    </div>
                                </div>

                                <label for="acceptPolicies" class="d-flex align-items-start gap-2 mb-3 small text-muted" style="line-height: 1.55; cursor: pointer;">
                                    <input type="checkbox" id="acceptPolicies" class="form-check-input mt-1 flex-shrink-0">
                                    <span>Tôi đồng ý với <a href="/policies/service" target="_blank" rel="noopener" class="fw-semibold">Chính sách dịch vụ</a> và <a href="/policies/payment-refund" target="_blank" rel="noopener" class="fw-semibold">Thanh toán & hoàn tiền</a>.</span>
                                </label>

                                <?php $commerceKind='hosting';$commerceProductId=$id;require $__vynxRoot.'/frontend/components/commerce-product.php'; ?>
                                <?php if(!empty($user) && !empty($data_user['id']) && $db->site('commerce_phase1_enabled')!=='1'): ?>
                                <button onclick="confirmAction(<?= $id ?>)" <?= $showcaseOnly?'disabled':'' ?> class="btn btn-primary w-100 py-3 mb-3 shadow-primary" style="border-radius: 12px; font-weight: 700; height: 48px;">
                                    <i class="ri-bank-card-line fs-18 me-2" aria-hidden="true"></i> <?= $demoHosting&&!vynx_presentation_storefront_enabled($db) ? 'Đăng ký Hosting' : 'Xác nhận thanh toán' ?>
                                </button>
                                <?php endif; ?>
                                <a href="/hosting" class="btn btn-outline-secondary w-100 py-2.5" style="border-radius: 12px; height: 44px;">
                                    ← Chọn gói khác
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Lớp hộp thoại chọn gói khác -->
        <div id="planModal" class="plan-modal">
            <div class="plan-backdrop" onclick="closePlanModal()"></div>
            <div class="plan-box">
                <div class="plan-header">
                    <h5 class="fw-bold m-0 text-dark">Thay đổi gói Hosting</h5>
                    <button type="button" onclick="closePlanModal()" style="font-size: 1.5rem; outline: none;">&times;</button>
                </div>
                <div class="plan-grid">
                    <?php 
                    $other_packages = $demoHosting ? $db->get_list_safe('SELECT * FROM hosting_packages WHERE id<>? AND status=1 ORDER BY price,id', [$id])
                        : $db->get_list("SELECT * FROM `hosting_packages` WHERE `id` != '{$id}' AND `status` = 1 AND `whm_id` = '$whm_id' ORDER BY `id` ASC");
                    if (empty($other_packages)):
                    ?>
                        <p class="text-muted text-center py-4 mb-0">Không có gói dịch vụ nào khác có sẵn.</p>
                    <?php
                    else:
                        foreach ($other_packages as $host) : 
                    ?>
                        <div class="plan-card" onclick="window.location.href='/hosting/<?= $host['id'] ?>';">
                            <div>
                                <div class="plan-name fw-bold text-dark"><?= htmlspecialchars($host['name']) ?></div>
                                <div class="text-muted small mt-0.5">Thời hạn 1 tháng</div>
                            </div>
                            <div class="plan-price font-monospace text-primary fw-bold"><?= format_cash($host['price']) ?> đ</div>
                        </div>
                    <?php 
                        endforeach;
                    endif;
                    ?>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
/* Kiểu hiển thị các thành phần cấu hình */
.payment-cycle {
    background: var(--card, #ffffff) !important;
    border: 1px solid var(--border, #dce1e9) !important;
    border-radius: 8px !important;
    padding: 16px 8px !important;
    text-align: center;
    transition: all 0.25s ease !important;
    cursor: pointer;
}
.payment-cycle:focus-visible { outline: 2px solid var(--primary, #e11d48) !important; outline-offset: 3px; }
.payment-cycle:hover {
    border-color: var(--primary, #e11d48) !important;
    background-color: var(--accent, #fff1f2) !important;
}
.payment-cycle.active {
    border-color: var(--primary, #e11d48) !important;
    background-color: var(--accent, #fff1f2) !important;
    box-shadow: inset 0 0 0 1px var(--primary, #e11d48) !important;
}
.payment-cycle .cycle-title {
    color: var(--foreground, #171717) !important;
    font-weight: 700;
    font-size: 0.95rem;
    margin-bottom: 4px;
}
.payment-cycle .cycle-price {
    color: var(--primary, #e11d48) !important;
    font-weight: 700;
    font-size: 0.88rem;
}

.hosting-spec-list li {
    padding: 10px 14px !important;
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

/* Hộp thoại đổi gói */
.plan-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    z-index: 1050;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s ease;
}
.plan-modal.active {
    opacity: 1;
    pointer-events: auto;
}
.plan-backdrop {
    position: absolute;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
}
.plan-box {
    position: relative;
    background: #ffffff;
    width: 90%;
    max-width: 500px;
    border-radius: 16px;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
    transform: translateY(20px);
    transition: all 0.3s ease;
    overflow: hidden;
    border: 1px solid rgba(226, 232, 240, 0.8);
}
.plan-modal.active .plan-box {
    transform: translateY(0);
}
.plan-header {
    padding: 18px 24px;
    border-bottom: 1px solid rgba(226, 232, 240, 0.8);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f8fafc;
}
.plan-header button {
    background: transparent;
    border: none;
    font-size: 1.5rem;
    color: #64748b;
    cursor: pointer;
}
.plan-grid {
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 380px;
    overflow-y: auto;
}
.plan-card {
    padding: 14px 18px;
    border: 1px solid rgba(226, 232, 240, 1);
    border-radius: 12px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.2s ease;
}
.plan-card:hover {
    border-color: #04a9f5;
    background-color: rgba(4, 169, 245, 0.04);
    transform: translateX(4px);
}
.plan-card .plan-price {
    font-weight: 700;
    color: #04a9f5;
}
</style>

<script>
function openPlanModal() {
    document.getElementById('planModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closePlanModal() {
    document.getElementById('planModal').classList.remove('active');
    document.body.style.overflow = '';
}
</script>

<script>
let selectedMonths = 1;
let pricePerMonth = <?= $row['price'] ?>;
let currentPrice = pricePerMonth; 
let originalPrice = pricePerMonth; 

document.addEventListener('DOMContentLoaded', function () {
    const buttons = document.querySelectorAll('.payment-cycle');
    buttons.forEach(btn => {
        btn.addEventListener('click', function () {
            buttons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            selectedMonths = parseInt(this.dataset.month);
            currentPrice = pricePerMonth * selectedMonths;
            originalPrice = currentPrice;
            $('#coupon').val('');
            $('#couponMsg').text(<?= json_encode($demoHosting ? vynx_presentation_label($db,'hosting_coupon','Mã giảm giá không áp dụng cho luồng đăng ký Hosting này.') : 'Mã giảm giá sẽ được tự động áp dụng trực tiếp vào tổng thanh toán.',JSON_HEX_TAG|JSON_HEX_AMP) ?>).removeClass('text-success text-danger');
            updateSummary();
        });
    });

    if (buttons.length > 0) {
        buttons[0].click();
    }
});

function updateSummary() {
    const formatter = new Intl.NumberFormat('vi-VN');
    document.getElementById('summaryCycle').innerText = selectedMonths + ' Tháng';
    document.getElementById('summarySubtotal').innerText = formatter.format(currentPrice);
}
</script>

<script>
function checkCoupon() {
    const coupon = $('#coupon').val().trim();
    if (!coupon) {
        showMessage('Vui lòng nhập mã giảm giá', 'warning');
        $('#couponMsg').text('Mã giảm giá sẽ được tự động áp dụng trực tiếp vào tổng thanh toán.').removeClass('text-success text-danger');
        currentPrice = originalPrice;
        updateSummary();
        return;
    }

    $.ajax({
        url: '/model/total/cash',
        method: 'POST',
        dataType: 'JSON',
        data: {
            csrf_token: csrf_token,
            action: 'hosting',
            id: <?= $id ?>,
            selectedMonths: selectedMonths,
            coupon: coupon
        },
        beforeSend: function() {
            $('#couponMsg').text('Đang kiểm tra...').removeClass('text-success text-danger');
        },
        success: function(resp) {
            const formatter = new Intl.NumberFormat('vi-VN');
            
            if (resp.status === 'success') {
                let pay = parseFloat(resp.pay.replace(/[^\d]/g, '')) || 0;
                if (pay < 1000 && pay > 0) pay *= 1000; 

                currentPrice = pay;
                $('#summarySubtotal').text(formatter.format(currentPrice));

                let discountNum = parseFloat(resp.discount_number) || 0;
                if (discountNum > 0) {
                    $('#couponMsg').text('Đã áp dụng: Giảm ' + discountNum + '%').addClass('text-success').removeClass('text-danger');
                    showMessage('Áp dụng mã giảm giá thành công!', 'success');
                } else {
                    $('#couponMsg').text('Mã giảm giá không có hiệu lực').addClass('text-danger').removeClass('text-success');
                    showMessage('Mã giảm giá không hợp lệ hoặc không áp dụng được', 'error');
                }
            } else {
                currentPrice = originalPrice;
                $('#summarySubtotal').text(formatter.format(currentPrice));
                $('#couponMsg').text(resp.msg || 'Mã giảm giá không hợp lệ').addClass('text-danger').removeClass('text-success');
                showMessage(resp.msg || 'Mã giảm giá không hợp lệ', 'error');
            }
            updateSummary();
        },
        error: function() {
            currentPrice = originalPrice;
            updateSummary();
            $('#couponMsg').text('Không thể kiểm tra mã giảm giá').addClass('text-danger');
            showMessage('Không thể kiểm tra mã giảm giá', 'error');
        }
    });
}
</script>

<script src="<?= vynx_url('/assets/js/service-intents.js') ?>"></script>
<script>
let pendingHostingOrderKey = null;
<?php if ($demoHosting): ?>
const hostingOrderIntent = VynxServiceIntents({
    scope: 'hosting-demo-order-<?= (int)($data_user['id'] ?? 0) ?>', csrf: csrf_token,
    statusUrl: <?= json_encode(vynx_url('/model/order/hosting')) ?>,
    statusData: { csrf_token: csrf_token, action: 'operation_status' }
});
document.addEventListener('DOMContentLoaded', () => {
    $('#coupon').prop('disabled', true);
    $('#couponMsg').text(<?= json_encode(vynx_presentation_label($db,'hosting_coupon','Mã giảm giá không áp dụng cho luồng đăng ký Hosting này.'),JSON_HEX_TAG|JSON_HEX_AMP) ?>);
    hostingOrderIntent.recover();
});
<?php endif; ?>

function makeOperationKey(prefix) {
    const randomPart = window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : String(Date.now()) + '-' + Math.random().toString(16).slice(2);
    return prefix + '-' + randomPart;
}

function confirmAction(id) {
    const domain = document.getElementById('domain').value.trim();
    if (!domain) {
        showMessage('Vui lòng nhập tên miền!', 'error');
        return;
    }
    const policyCheckbox = document.getElementById('acceptPolicies');
    if (!policyCheckbox.checked) {
        showMessage('Vui lòng đồng ý chính sách dịch vụ và thanh toán trước khi tiếp tục.', 'warning');
        policyCheckbox.focus();
        return;
    }

    Swal.fire({
        title: 'Xác Nhận!',
        text: <?= json_encode($demoHosting ? (vynx_is_public_project_environment() ? 'Đăng ký Hosting bằng số dư ví tài khoản?' : vynx_presentation_label($db,'hosting_confirmation','Đăng ký Hosting bằng Ví Hosting riêng? Số dư ví tài khoản giữ nguyên.')) : 'Bạn đồng ý thực hiện thanh toán hosting?',JSON_HEX_TAG|JSON_HEX_AMP) ?>,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then(async (confirm) => {
        if (confirm.isConfirmed) {
            await Item(id);
        }
    });
}

const Item = async (id) => {
    <?php if ($demoHosting): ?>
    hostingOrderIntent.submit('buy', <?= json_encode(vynx_url('/model/order/hosting')) ?>, {
        id: id, domain: $('#domain').val().trim(), selectedMonths: selectedMonths,
        coupon: '', accept_policies: $('#acceptPolicies').is(':checked') ? 1 : 0
    }, () => { location.href = <?= json_encode(vynx_url('/customer/history/hosting')) ?>; });
    return;
    <?php endif; ?>
    if (!pendingHostingOrderKey) {
        pendingHostingOrderKey = makeOperationKey('buy-hosting');
    }

    Swal.fire({
        icon: "info",
        title: "Đang khởi tạo hosting!",
        html: "Không được tắt trang này, vui lòng đợi trong giây lát!",
        timerProgressBar: true,
        allowOutsideClick: false,
        allowEscapeKey: false,
        allowEnterKey: false,
        didOpen: () => {
            Swal.showLoading();
        },
        willClose: () => {},
    });

    $.ajax({
        url: '/model/order/hosting',
        method: 'POST',
        dataType: 'JSON',
        data: {
            id: id,
            csrf_token: csrf_token,
            domain: $('#domain').val(),
            selectedMonths: selectedMonths,
            coupon: $('#coupon').val().trim(),
            accept_policies: $('#acceptPolicies').is(':checked') ? 1 : 0,
            idempotency_key: pendingHostingOrderKey
        },
        success: function(result) {
            Swal.close();
            if (result.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Tạo hosting thành công!',
                    html: `${result.msg}`,
                    allowOutsideClick: true,
                    allowEscapeKey: true,
                    allowEnterKey: true,
                    showConfirmButton: true,
                    confirmButtonText: 'Xem lịch sử'
                }).then((confirm) => {
                    if (confirm.isConfirmed) {
                        window.location.href = '/customer/history/hosting';
                    }
                });
            } else {
                pendingHostingOrderKey = null;
                Swal.fire('Thất bại', result.msg, 'error');
            }
        },
        error: function(xhr, status, error) {
            pendingHostingOrderKey = null;
            Swal.fire('Thất bại', xhr.responseText, 'error');
        }
    });
};
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
