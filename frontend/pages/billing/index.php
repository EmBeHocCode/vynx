<?php
/*
 * VYNX-FEATURE: WALLET_TOPUP | Nạp ví ngân hàng và kiểm tra ghi nhận
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if (!@$user) {
    new Redirect('/login');
    exit;
}

$title = "Chuyển tiền vào ví - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

require_once $__vynxRoot . '/backend/services/recharge_history.php';
$history = recharge_history_load($db, (int)$data_user['id'], 'bank', $_GET);
$sotin1trang = $history['limit'];
$page = $history['page'];
$from = $history['offset'];
$listLogs = $history['rows'];
$total = $history['total'];
$createdate = $history['filters']['purchase_date'];
$tid = $history['filters']['tid'];
$content = $history['filters']['content'];
$historyEscape = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$bankFormConfig = vynx_bank_form_config($db);
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

<div class="pc-container">
    <div class="pc-content vynx-page billing-page deposit-page">
        <?php if ((string)$db->site('bank_notice') !== ''): ?>
        <div class="vynx-admin-content mb-4" data-admin-content="bank_notice"><?= $db->site('bank_notice') ?></div>
        <?php endif; ?>

        <!-- Phần tiêu đề trang -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="fw-bold mb-1 text-dark">Chuyển tiền vào ví</h3>
                    <ul class="breadcrumb mb-0" style="background: transparent; padding: 0;">
                        <li class="breadcrumb-item"><a href="/" class="text-muted text-decoration-none">Trang Chủ</a></li>
                        <li class="breadcrumb-item"><a href="/customer/payments">Thanh toán</a></li>
                        <li class="breadcrumb-item text-primary" aria-current="page">Chuyển tiền vào ví</li>
                    </ul>
                </div>
                <a href="/customer/payments" class="btn btn-outline-primary btn-wave d-inline-flex align-items-center gap-2">
                    <i class="ri-wallet-3-line fs-18"></i>
                    <span>Thanh toán</span>
                </a>
            </div>
        </div>

        <section class="py-2">
            <div class="row mb-5">

                <!-- Cột trái: thông tin thanh toán -->
                <div class="col-lg-5 col-md-12 mb-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-header d-flex align-items-center gap-2 py-3">
                            <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                            <i class="ri-wallet-3-line text-primary fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Ngân hàng nhận tiền</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-4">
                                <label class="form-label fw-bold text-secondary">Chọn ngân hàng</label>
                                <select class="form-select border shadow-none" id="bankSelect" data-vynx-native-select <?= !$bankFormConfig['enabled'] ? 'disabled' : '' ?> style="height: 48px; border-radius: 12px; font-weight: 500;">
                                    <option value="">-- Chọn ngân hàng nhận tiền --</option>
                                    <?php foreach ($db->get_list("SELECT * FROM `bank` WHERE `status` = 1") as $bank) : ?>
                                        <option
                                            value="<?= $bank['id'] ?>"
                                            data-qr="<?= htmlspecialchars(qr_bank($bank['short_name'], $bank['accountNumber'], $bank['accountName'], 0, $db->site('prefix_autobank') . $data_user['id']), ENT_QUOTES, 'UTF-8') ?>"
                                            data-bank-name="<?= $bank['short_name'] ?>"
                                            data-account-number="<?= $bank['accountNumber'] ?>"
                                            data-account-name="<?= $bank['accountName'] ?>"
                                            data-transfer="<?= $db->site('prefix_autobank') . $data_user['id'] ?>">
                                            NGÂN HÀNG <?= $bank['short_name'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!$bankFormConfig['enabled']): ?>
                                <p class="text-warning mt-2 mb-0" role="status">Chuyển tiền vào ví qua ngân hàng đang tạm ngưng.</p>
                                <?php endif; ?>
                            </div>

                            <!-- Vùng hiển thị tạm khi chưa có nội dung -->
                            <div id="paymentPlaceholder" class="text-center py-5 px-4 rounded-4 bg-light border border-dashed" style="border-radius: 16px;">
                                <div class="avatar-circle-lg bg-primary-light text-primary mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border-radius: 50%;">
                                    <i class="ri-information-line fs-32"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Chưa chọn ngân hàng</h6>
                                <p class="text-muted small mb-0">Chọn ngân hàng để xem thông tin chuyển khoản vào ví của bạn.</p>
                            </div>

                            <!-- Biểu mẫu và thông tin thanh toán -->
                            <div id="bankForm" class="d-none" data-deposit-endpoint="<?= htmlspecialchars(vynx_url('/api/deposit/status'), ENT_QUOTES, 'UTF-8') ?>">
                                <div class="mb-4">
                                    <label class="form-label fw-bold text-secondary">Số tiền chuyển vào ví (VNĐ)</label>
                                    <div class="input-group">
                                        <input type="number" id="amountInput" class="form-control border shadow-none" placeholder="Nhập số tiền tối thiểu <?= format_cash($bankFormConfig['min']) ?>đ" min="<?= $bankFormConfig['min'] ?>" <?= $bankFormConfig['max'] > 0 ? 'max="' . $bankFormConfig['max'] . '"' : '' ?> style="height: 48px; border-radius: 12px 0 0 12px;">
                                        <span class="input-group-text bg-light text-muted fw-bold border-start-0" style="border-radius: 0 12px 12px 0; border: 1px solid rgba(226, 232, 240, 1);">VNĐ</span>
                                    </div>
                                </div>

                                <button class="btn btn-primary w-100 py-3 mb-4 shadow-primary" id="generateQrBtn" style="border-radius: 12px; font-weight: 700; height: 48px;">
                                <i class="ri-qr-code-line me-2"></i> Tạo mã QR chuyển khoản
                                </button>

                                <div id="paymentSuccess" class="d-none alert alert-success" role="status" aria-live="polite">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="ri-checkbox-circle-line fs-24" aria-hidden="true"></i>
                                        <div class="flex-grow-1">
                                            <h6 class="fw-bold mb-2">Đã ghi nhận chuyển khoản</h6>
                                            <p id="paymentSuccessMessage" class="mb-2"></p>
                                            <p class="small mb-2">Ghi nhận lúc: <strong id="paymentSuccessTime"></strong> (giờ Việt Nam)</p>
                                            <p class="mb-3">Số dư hiện tại: <strong id="paymentSuccessBalance"></strong></p>
                                            <button type="button" id="depositAgainBtn" class="btn btn-outline-success btn-sm">Chuyển thêm tiền</button>
                                        </div>
                                    </div>
                                </div>

                                <div id="paymentInfo" class="d-none">
                                    <hr class="my-4 opacity-50">
                                    <h6 class="fw-bold text-dark text-center mb-3">Quét mã QR để chuyển tiền vào ví</h6>
                                    
                                    <!-- Vùng chứa mã QR kèm hiệu ứng quét -->
                                    <p id="qrStatus" class="small text-center text-muted" role="status" aria-live="polite"></p>
                                    <p id="qrLoadProgress" class="d-none small text-center text-muted" aria-live="off"><span id="qrLoadElapsed">0</span> giây</p>
                                    <div id="qrContainer" class="d-none qr-container position-relative overflow-hidden mb-3 mx-auto" style="max-width: 250px; border-radius: 16px; border: 2px dashed rgba(4, 169, 245, 0.4); padding: 12px; background: #ffffff;">
                                        <img id="qrImage" class="img-fluid w-100" width="222" height="222" alt="Mã QR chuyển khoản với số tiền và nội dung đã điền sẵn" style="border-radius: 8px;">
                                        <div class="qr-scanner"></div>
                                    </div>

                                    <div id="qrTiming" class="d-none small mb-3">
                                        <div class="d-flex justify-content-between gap-2 mb-2">
                                            <span class="text-muted">Thời gian còn lại</span>
                                            <strong id="qrCountdown" class="text-primary" aria-live="off">15:00</strong>
                                        </div>
                                    </div>

                                    <p id="paymentWaiting" class="text-muted small text-center" role="status" aria-live="polite">Đang chờ ghi nhận chuyển khoản…</p>

                                    <!-- Thông tin chi tiết hóa đơn -->
                                    <div class="payment-details-card bg-light rounded-4 p-3 mb-4 border" style="border-radius: 16px;">
                                        <div class="d-flex justify-content-between align-items-center py-2.5 border-bottom">
                                            <span class="text-muted small">Ngân hàng</span>
                                            <strong id="infoBank" class="text-dark"></strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center py-2.5 border-bottom">
                                            <span class="text-muted small">Số tài khoản</span>
                                            <span class="fw-bold text-dark d-flex align-items-center">
                                                <span id="infoAccount" class="me-1.5"></span>
                                                <i class="ri-file-copy-line text-primary cursor-pointer hover-scale" onclick="copyText('infoAccount', this)" style="font-size: 1.1rem; transition: transform 0.2s;"></i>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center py-2.5 border-bottom">
                                            <span class="text-muted small">Chủ tài khoản</span>
                                            <strong id="infoName" class="text-dark text-uppercase"></strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center py-2.5 border-bottom">
                                            <span class="text-muted small">Số tiền</span>
                                            <span class="fw-bold text-danger d-flex align-items-center">
                                                <span id="infoAmount" class="me-1.5"></span> VNĐ
                                                <span id="infoAmountRaw" style="display:none;"></span>
                                                <i class="ri-file-copy-line text-primary cursor-pointer hover-scale" onclick="copyText('infoAmountRaw', this)" style="font-size: 1.1rem; transition: transform 0.2s;"></i>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center py-2.5">
                                            <span class="text-muted small">Nội dung CK</span>
                                            <span class="fw-bold text-primary d-flex align-items-center">
                                                <span id="infoTransfer" class="badge bg-primary-light text-primary fs-13 py-1.5 px-3 rounded-pill me-1.5"></span>
                                                <i class="ri-file-copy-line text-primary cursor-pointer hover-scale" onclick="copyText('infoTransfer', this)" style="font-size: 1.1rem; transition: transform 0.2s;"></i>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="alert alert-warning border-0 p-3 mb-0 text-dark-50" style="border-radius: 12px; background-color: rgba(255, 193, 7, 0.1);">
                                        <div class="d-flex gap-2">
                                    <i class="ri-error-warning-line text-warning fs-18 mt-0.5"></i>
                                            <div class="small" data-transfer-wait-notice>
                                                <strong class="text-warning">Lưu ý quan trọng:</strong><br>
                                                <p class="mb-2">QR đã điền sẵn số tiền và nội dung. Kiểm tra thông tin trong app ngân hàng trước khi xác nhận chuyển khoản.</p>
                                                <p class="mb-2">Sau khi chuyển khoản thành công, việc tự động ghi nhận có thể mất khoảng <strong>5–10 phút</strong>. Vui lòng chờ và không chuyển khoản lại.</p>
                                                <p class="mb-0">Nếu quá <strong>15 phút</strong> kể từ khi chuyển khoản thành công mà số dư ví chưa được cộng, vui lòng <a href="<?= htmlspecialchars(vynx_url('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>">gửi ticket hỗ trợ</a> để được kiểm tra.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cột phải: lịch sử -->
                <div class="col-lg-7 col-md-12">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-header d-flex align-items-center gap-2 py-3">
                            <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                            <i class="ri-history-line text-primary fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Lịch sử chuyển tiền</h5>
                        </div>
                        <div class="card-body p-4">
                            <!-- Các bộ lọc -->
                            <form method="GET" action="" class="row g-3 mb-4">
                                <div class="col-md-5 col-12">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0" style="border-radius: 10px 0 0 10px; border-color: rgba(226, 232, 240, 1);"><i class="bx bx-search text-muted"></i></span>
                                        <input class="form-control border-start-0 shadow-none ps-0" name="tid" type="text" value="<?= $historyEscape($tid) ?>" aria-label="Mã giao dịch" placeholder="Tìm mã giao dịch..." style="border-radius: 0 10px 10px 0; height: 42px;">
                                    </div>
                                </div>
                                <div class="col-md-4 col-12">
                                    <input class="form-control shadow-none" name="payment_method" value="<?= $historyEscape($history['filters']['payment_method']) ?>" type="text" aria-label="Phương thức chuyển tiền" placeholder="Phương thức chuyển tiền..." style="border-radius: 10px; height: 42px;">
                                </div>
                                <div class="col-md-3 col-12 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary px-3 w-100" style="border-radius: 10px; height: 42px;">
                                <i class="ri-filter-3-line"></i> Lọc
                                    </button>
                                    <a href="/deposit" class="btn btn-outline-secondary px-3 w-100" style="border-radius: 10px; height: 42px;">
                                <i class="ri-refresh-line"></i> Reset
                                    </a>
                                </div>
                            </form>

                            <!-- Bảng dữ liệu -->
                            <div class="table-responsive rounded-4 border">
                                <table class="table align-middle text-center mb-0">
                                    <thead class="table-light text-uppercase fs-12 fw-bold text-secondary">
                                        <tr>
                                            <th class="py-3">Mã GD</th>
                                            <th class="py-3">Phương thức</th>
                                            <th class="py-3">Mô tả</th>
                                            <th class="py-3">Số tiền</th>
                                            <th class="py-3">Ghi nhận (giờ VN)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fs-14" id="depositHistory">
                                        <?php if (empty($listLogs)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-5">
                                                    <div class="empty-state py-4">
                                    <i class="ri-inbox-archive-line fs-48 text-muted opacity-30 mb-2"></i>
                                                        <p class="mb-0">Không tìm thấy giao dịch chuyển tiền nào.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($listLogs as $bank) : ?>
                                                <tr class="hover-bg-light">
                                                    <td class="fw-bold"><span class="badge bg-secondary-light text-secondary rounded-pill font-monospace py-1 px-2.5">#<?= $historyEscape($bank["trans_id"]) ?></span></td>
                                                    <td><span class="badge bg-primary-light text-primary rounded-pill py-1 px-2.5"><?= $historyEscape($bank["payment_method"]) ?></span></td>
                                                    <td class="text-start max-width-200 text-truncate"><?= $historyEscape($bank["description"]) ?></td>
                                                    <td class="fw-bold text-success">+<?= format_cash($bank["amount"]) ?>đ</td>
                                                    <td class="text-muted"><?= recharge_history_time($bank["create_time"], true) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?= pagination_client('/deposit?' . http_build_query($history['filters']), $from, $total, $sotin1trang) ?>
                        </div>
                    </div>
                </div>

            </div>
        </section>

    </div>
</div>

<script data-console-script>
function copyText(id, btnEl) {
    const el = document.getElementById(id);
    const textToCopy = el.innerText || el.textContent;
    navigator.clipboard.writeText(textToCopy).then(() => {
        if (btnEl) {
            const originalClass = btnEl.className;
    btnEl.className = 'ri-check-line text-success hover-scale';
            btnEl.style.transform = 'scale(1.2)';
            setTimeout(() => {
                btnEl.className = originalClass;
                btnEl.style.transform = '';
            }, 1500);
        }
    });
}

function closeBillingSelectMenus() {
    document.querySelectorAll('.vynx-select__menu').forEach(function(menu) {
        menu.hidden = true;
    });
    document.querySelectorAll('.vynx-select__trigger[aria-expanded="true"]').forEach(function(trigger) {
        trigger.setAttribute('aria-expanded', 'false');
    });
}

function cleanBillingAlertText(message) {
    const lines = String(message || '')
        .split(/\r?\n/)
        .map(function(line) {
            return line.trim();
        })
        .filter(Boolean)
        .filter(function(line) {
            const normalized = line.toLowerCase().replace(/[.!?]+$/g, '').trim();
            return normalized !== 'chọn một giá trị' && normalized !== 'chon mot gia tri';
        });

    return lines.join('\n') || 'Vui lòng kiểm tra lại thông tin.';
}

function showBillingPopup(options) {
    closeBillingSelectMenus();
    document.body.classList.add('vynx-alert-open');

    return Swal.fire({
        title: options.title,
        text: cleanBillingAlertText(options.text),
        icon: options.icon,
        confirmButtonText: options.confirmButtonText || 'OK',
        buttonsStyling: false,
        customClass: {
            popup: 'vynx-billing-alert-popup',
            title: 'vynx-billing-alert-title',
            htmlContainer: 'vynx-billing-alert-message',
            confirmButton: 'vynx-billing-alert-confirm'
        },
        didOpen: function() {
            closeBillingSelectMenus();
            document.body.classList.add('vynx-alert-open');
        },
        willClose: function() {
            document.body.classList.remove('vynx-alert-open');
        }
    });
}

function formatMoney(amount) {
    return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}
</script>
<script data-console-script src="<?= htmlspecialchars(vynx_url('/assets/js/deposit-status.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime(__DIR__ . '/../../public/assets/js/deposit-status.js') ?>"></script>

<style data-account-view-style>
/* Hiệu ứng đường quét được tạo bằng CSS */
.qr-container {
    position: relative;
    box-shadow: 0 8px 30px rgba(4, 169, 245, 0.08);
    transition: all 0.3s ease;
}
.qr-container:hover {
    border-color: #04a9f5 !important;
    box-shadow: 0 12px 40px rgba(4, 169, 245, 0.15);
}
.qr-scanner {
    position: absolute;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, transparent, #04a9f5, transparent);
    box-shadow: 0 0 8px #04a9f5;
    animation: scan 2s linear infinite;
}
@keyframes scan {
    0% { top: 0%; }
    50% { top: 100%; }
    100% { top: 0%; }
}

.hover-scale:hover {
    transform: scale(1.15);
    color: #04a9f5 !important;
}

.hover-bg-light:hover {
    background-color: rgba(4, 169, 245, 0.02) !important;
}

.max-width-200 {
    max-width: 200px;
}
</style>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
