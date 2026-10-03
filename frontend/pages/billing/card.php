<?php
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

$title = card_topup_label() . ' - ' . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

$sotin1trang = 10;
if (isset($_GET['page'])) {
    $page = Anti_xss(intval($_GET['page']));
} else {
    $page = 1;
}
$from = ($page - 1) * $sotin1trang;

$where = ' `id` > 0 AND `user_id` = "' . $data_user['id'] . '"';
$order_by = 'ORDER BY id DESC';

$serial = '';
$pin = '';
$createdate = '';

if (!empty($_GET['serial'])) {
    $serial = Anti_xss($_GET['serial']);
    $where .= ' AND `serial` LIKE "%' . $serial . '%" ';
}
if (!empty($_GET['pin'])) {
    $pin = Anti_xss($_GET['pin']);
    $where .= ' AND `pin` LIKE "%' . $pin . '%" ';
}
if (!empty($_GET['purchase_date'])) {
    $createdate = Anti_xss($_GET['purchase_date']);
    $create_date_1 = explode(' to ', $createdate);
    if ($create_date_1[0] != $create_date_1[1]) {
        $start_date = strtotime($create_date_1[0] . ' 00:00:00');
        $end_date = strtotime($create_date_1[1] . ' 23:59:59');
        $where .= " AND `create_date` >= " . $start_date . " AND `create_date` <= " . $end_date;
    }
}

$listLogs = $db->get_list("SELECT * FROM `cards` WHERE $where ORDER BY `id` DESC LIMIT $from,$sotin1trang ");
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

<div class="pc-container">
    <div class="pc-content vynx-page billing-page card-deposit-page">

        <!-- Page Header -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="fw-bold mb-1 text-dark"><?= card_topup_label() ?></h3>
                    <ul class="breadcrumb mb-0" style="background: transparent; padding: 0;">
                        <li class="breadcrumb-item"><a href="/" class="text-muted text-decoration-none">Trang Chủ</a></li>
                        <li class="breadcrumb-item text-primary" aria-current="page">Nạp thẻ cào</li>
                    </ul>
                </div>
                <a href="/deposit" class="btn btn-outline-primary btn-wave d-inline-flex align-items-center gap-2">
                    <i class="ti ti-building-bank fs-18"></i>
                    <span>Nạp ngân hàng</span>
                </a>
            </div>
        </div>

        <section class="py-2">
            <div class="row g-4 mb-5">

                <!-- Left Column: Form Section -->
                <?php if (VYNX_CARD_TOPUP_ENABLED): ?>
                <div class="col-lg-7 col-md-12">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header d-flex align-items-center gap-2 py-3">
                            <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                <i class="ri-bank-card-line text-primary fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Thông tin nạp thẻ cào</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6 col-12 mb-2">
                                    <label class="form-label fw-bold text-secondary">Nhà mạng</label>
                                    <select id="telco" class="form-select border shadow-none" data-vynx-native-select style="height: 46px; border-radius: 10px; font-weight: 500;">
                                        <option value="">-- Chọn nhà mạng --</option>
                                        <option value="VIETTEL">Viettel</option>
                                        <option value="VINAPHONE">Vinaphone</option>
                                        <option value="MOBIFONE">Mobifone</option>
                                        <option value="ZING">Zing</option>
                                    </select>
                                </div>
                                <div class="col-md-6 col-12 mb-2">
                                    <label class="form-label fw-bold text-secondary">Mệnh giá</label>
                                    <select id="amount" class="form-select border shadow-none" data-vynx-native-select onchange="totalPrice()" style="height: 46px; border-radius: 10px; font-weight: 500;">
                                        <option value="">-- Chọn mệnh giá --</option>
                                        <option value="10000">10.000đ</option>
                                        <option value="20000">20.000đ</option>
                                        <option value="50000">50.000đ</option>
                                        <option value="100000">100.000đ</option>
                                        <option value="200000">200.000đ</option>
                                        <option value="500000">500.000đ</option>
                                        <option value="1000000">1.000.000đ</option>
                                    </select>
                                </div>
                                <div class="col-md-6 col-12 mb-2">
                                    <label class="form-label fw-bold text-secondary">Số Serial thẻ</label>
                                    <input type="text" id="serial" class="form-control border shadow-none" placeholder="Nhập số serial in trên thẻ" style="height: 46px; border-radius: 10px;">
                                </div>
                                <div class="col-md-6 col-12 mb-2">
                                    <label class="form-label fw-bold text-secondary">Mã nạp thẻ (PIN)</label>
                                    <input type="text" id="pin" class="form-control border shadow-none" placeholder="Nhập mã thẻ cào dưới lớp phủ bạc" style="height: 46px; border-radius: 10px;">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center bg-success-light text-success p-3 rounded-4 my-4 border border-success-subtle" style="border-radius: 12px; background-color: rgba(40, 199, 111, 0.08);">
                                <span class="fw-semibold">Số tiền thực nhận (đã trừ chiết khấu):</span>
                                <b class="fs-18 fw-bold" id="ketqua_wrap"><span id="ketqua">0</span> VNĐ</b>
                            </div>

                            <button type="button" class="btn btn-primary w-100 py-3 shadow-primary" id="submit" style="border-radius: 12px; font-weight: 700; height: 48px;">
                                <i class="ri-send-plane-2-line me-2"></i> Gửi thẻ cào
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Warnings Section -->
                <div class="col-lg-5 col-md-12">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header d-flex align-items-center gap-2 py-3">
                            <div class="avatar-circle-sm text-bg-warning-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                <i class="ri-error-warning-line text-warning fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Lưu ý khi nạp thẻ</h5>
                        </div>
                        <div class="card-body p-4 bg-light-50">
                            <div class="alert alert-warning border-0 p-3 mb-4 text-dark-50" style="border-radius: 12px; background-color: rgba(255, 193, 7, 0.1);">
                                <div class="d-flex gap-2">
                                    <i class="ri-information-line text-warning fs-20 mt-0.5"></i>
                                    <div class="small">
                                        <strong class="text-warning">Quy định từ nhà mạng:</strong><br>
                                        Nạp sai mệnh giá thẻ cào sẽ bị hệ thống nhà mạng **thu hồi/mất thẻ**. Vui lòng kiểm tra kỹ mệnh giá thẻ trước khi nạp.
                                    </div>
                                </div>
                            </div>

                            <ul class="list-group list-group-flush bg-transparent" style="padding-left: 0;">
                                <li class="list-group-item bg-transparent px-0 py-3 border-bottom d-flex align-items-start gap-2">
                                    <i class="ri-check-line text-success fs-18 mt-0.5"></i>
                                    <div>
                                        <strong class="text-dark">Chiết khấu nạp thẻ:</strong>
                                        <span class="text-danger fw-bold">15%</span> (Ví dụ: nạp thẻ mệnh giá 100k, tài khoản thực nhận được 85k).
                                    </div>
                                </li>
                                <li class="list-group-item bg-transparent px-0 py-3 border-bottom d-flex align-items-start gap-2">
                                    <i class="ri-check-line text-success fs-18 mt-0.5"></i>
                                    <div>
                                        <strong class="text-dark">Tự động xử lý:</strong>
                                        Giao dịch được kiểm tra tự động qua cổng API nhà mạng và phản hồi kết quả sau 1-3 phút.
                                    </div>
                                </li>
                                <li class="list-group-item bg-transparent px-0 py-3 border-0 d-flex align-items-start gap-2">
                                    <i class="ri-check-line text-success fs-18 mt-0.5"></i>
                                    <div>
                                        <strong class="text-dark">Hỗ trợ kỹ thuật:</strong>
                                        Mọi thắc mắc vui lòng gửi Ticket hỗ trợ hoặc liên hệ Fanpage chăm sóc khách hàng.
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <?php else: ?>
                <div class="col-12" data-card-topup-paused-page>
                    <div class="alert alert-warning mb-0" role="status">
                        <i class="ri-information-line me-2" aria-hidden="true"></i>
                        <?= VYNX_CARD_TOPUP_PAUSED_MESSAGE ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Bottom Column: History Section -->
                <div class="col-12">
                    <div class="card shadow-sm border-0 mt-2">
                        <div class="card-header d-flex align-items-center gap-2 py-3">
                            <div class="avatar-circle-sm text-bg-primary-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                <i class="ri-history-line text-primary fs-18"></i>
                            </div>
                            <h5 class="card-title mb-0 fw-bold">Lịch sử nạp thẻ</h5>
                        </div>
                        <div class="card-body p-4">
                            <!-- Filter Forms -->
                            <form method="GET" action="" class="row g-3 mb-4">
                                <div class="col-md-4 col-12">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0" style="border-radius: 10px 0 0 10px; border-color: rgba(226, 232, 240, 1);"><i class="bx bx-search text-muted"></i></span>
                                        <input class="form-control border-start-0 shadow-none ps-0" name="serial" value="<?= $serial ?>" type="text" placeholder="Tìm số Serial thẻ..." style="border-radius: 0 10px 10px 0; height: 42px;">
                                    </div>
                                </div>
                                <div class="col-md-4 col-12">
                                    <input class="form-control shadow-none" name="pin" value="<?= $pin ?>" type="text" placeholder="Tìm mã nạp thẻ (PIN)..." style="border-radius: 10px; height: 42px;">
                                </div>
                                <div class="col-md-4 col-12 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary px-3 w-100" style="border-radius: 10px; height: 42px;">
                                        <i class="ri-filter-3-line"></i> Lọc lịch sử
                                    </button>
                                    <a href="/card" class="btn btn-outline-secondary px-3 w-100" style="border-radius: 10px; height: 42px;">
                                        <i class="ri-refresh-line"></i> Reset
                                    </a>
                                </div>
                            </form>

                            <!-- Table -->
                            <div class="table-responsive rounded-4 border overflow-hidden">
                                <table class="table align-middle text-center mb-0">
                                    <thead class="table-light text-uppercase fs-12 fw-bold text-secondary">
                                        <tr>
                                            <th class="py-3">Nhà mạng</th>
                                            <th class="py-3">Số Serial</th>
                                            <th class="py-3">Mã thẻ (PIN)</th>
                                            <th class="py-3">Mệnh giá</th>
                                            <th class="py-3">Thực nhận</th>
                                            <th class="py-3">Trạng thái</th>
                                            <th class="py-3">Thời gian</th>
                                            <th class="py-3">Ghi chú/Lý do</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fs-14">
                                        <?php if (empty($listLogs)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-5">
                                                    <div class="empty-state py-4">
                                                        <i class="ri-inbox-archive-line fs-48 text-muted opacity-30 mb-2"></i>
                                                        <p class="mb-0">Chưa có lịch sử nạp thẻ cào nào.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($listLogs as $order) : ?>
                                                <tr class="hover-bg-light">
                                                    <td><span class="badge bg-primary-light text-primary rounded-pill py-1 px-2.5 fw-bold"><?= $order['telco'] ?></span></td>
                                                    <td class="font-monospace text-muted"><?= $order['serial'] ?></td>
                                                    <td class="font-monospace text-muted"><?= $order['pin'] ?></td>
                                                    <td class="fw-bold text-dark"><?= format_cash($order['amount']) ?>đ</td>
                                                    <td class="fw-bold text-success"><?= format_cash($order['price']) ?>đ</td>
                                                    <td class="td-status-card"><?= status_card($order['status']) ?></td>
                                                    <td class="text-muted"><?= $order['create_date'] ?></td>
                                                    <td class="text-danger small"><?= $order['reason'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

    </div>
</div>

<script>
function totalPrice() {
    var total = 0;
    var amount = $("#amount").val();
    if (amount) {
        total = amount - amount * 15 / 100;
    }
    $('#ketqua').html(formatMoney(total));
}

function formatMoney(amount) {
    return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

let pendingCardTopupKey = null;

function makeOperationKey(prefix) {
    const randomPart = window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : String(Date.now()) + '-' + Math.random().toString(16).slice(2);
    return prefix + '-' + randomPart;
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

$("#submit").on("click", function(event) {
    event.preventDefault();
    closeBillingSelectMenus();

    if (!pendingCardTopupKey) {
        pendingCardTopupKey = makeOperationKey('topup-card');
    }
    $('#submit').html('<i class="ri-loader-4-line ri-spin me-2"></i> Đang xử lý...').prop('disabled', true);
    $.ajax({
        type: 'POST',
        url: '/model/card',
        dataType: "JSON",
        data: {
            csrf_token: csrf_token,
            telco: $('#telco').val(),
            amount: $('#amount').val(),
            serial: $('#serial').val(),
            pin: $('#pin').val(),
            idempotency_key: pendingCardTopupKey
        },
        success: function(respone) {
            if (respone.status == 'success') {
                showBillingPopup({
                    title: 'Thành công!',
                    text: respone.msg,
                    icon: 'success',
                    confirmButtonText: 'Đồng ý'
                }).then((result) => {
                    if (result.isConfirmed) {
                        location.reload();
                    }
                });
            } else {
                pendingCardTopupKey = null;
                showBillingPopup({
                    icon: 'error',
                    title: 'Lỗi',
                    text: respone.msg
                });
            }
            $('#submit').html('<i class="ri-send-plane-2-line me-2"></i> Gửi thẻ cào').prop('disabled', false);
        },
        error: function() {
            pendingCardTopupKey = null;
            showBillingPopup({
                icon: 'error',
                title: 'Lỗi',
                text: 'Không thể xử lý giao dịch. Vui lòng thử lại sau.'
            });
            $('#submit').html('<i class="ri-send-plane-2-line me-2"></i> Gửi thẻ cào').prop('disabled', false);
        }
    });
});
</script>

<style>
/* CSS overrides to turn raw default status buttons into premium soft badges */
.td-status-card button, .td-status-card span {
    border: none !important;
    border-radius: 30px !important;
    font-size: 0.76rem !important;
    font-weight: 700 !important;
    padding: 6px 14px !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    cursor: default !important;
    pointer-events: none !important;
    display: inline-block !important;
    box-shadow: none !important;
    margin: 0 !important;
    line-height: 1.2 !important;
}
.td-status-card button.bg-green-600 {
    background-color: rgba(40, 199, 111, 0.12) !important;
    color: #28c76f !important;
    border: 1px solid rgba(40, 199, 111, 0.2) !important;
}
.td-status-card button.bg-red-600 {
    background-color: rgba(234, 84, 85, 0.12) !important;
    color: #ea5455 !important;
    border: 1px solid rgba(234, 84, 85, 0.2) !important;
}
.td-status-card button.bg-yellow-500 {
    background-color: rgba(255, 159, 67, 0.12) !important;
    color: #ff9f43 !important;
    border: 1px solid rgba(255, 159, 67, 0.2) !important;
}

.hover-bg-light:hover {
    background-color: rgba(4, 169, 245, 0.02) !important;
}
</style>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
