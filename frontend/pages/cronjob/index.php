<?php
/* VYNX-FEATURE: CRONJOB_ORDER
 * Giao diện đặt lịch gọi URL; backend xác minh dữ liệu/giá và gọi AgencyAPI.
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

$agencyApi = new AgencyAPI();
$serversRes = $agencyApi->getCronServers();

$servers = [];
if (isset($serversRes['error']) && $serversRes['error'] == 0 && !empty($serversRes['data'])) {
    $markup_percent = (float)($db->site('cronjob_markup_percent') ?? 0);
    $discount_status = $db->site('cronjob_discount_status');
    $user_discount = isset($data_user['chietkhau']) ? (float)$data_user['chietkhau'] : 0;
    
    foreach ($serversRes['data'] as $key => $sv) {
        $cost_price = (float)$sv['price'];
        $sell_price = $cost_price + ($cost_price * $markup_percent / 100);
        $final_price = $sell_price;
        
        if ($discount_status == '1' && $user_discount > 0) {
            $final_price = $sell_price - ($sell_price * $user_discount / 100);
        }
        
        $serversRes['data'][$key]['price'] = $final_price;
    }
    $servers = $serversRes['data'];
}

$title = "Đăng ký thuê Cronjob tự động - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>

<div class="pc-container">
    <div class="pc-content vynx-page service-form-page cronjob-order-page">
        <!-- Đường dẫn điều hướng -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="fw-bold mb-1">Đăng ký dịch vụ Cronjob</h4>
                    <ul class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/home">Trang Chủ</a></li>
                        <li class="breadcrumb-item active">Thuê Cronjob</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                        <h5 class="fw-bold text-primary mb-0"><i class="ri-settings-3-line me-2"></i> Thiết lập Cronjob</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Đường dẫn URL cần chạy <span class="text-danger">*</span></label>
                            <input type="url" id="url" class="form-control" placeholder="https://example.com/cron.php">
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Cron Expression hoặc Số giây <span class="text-danger">*</span></label>
                                <input type="text" id="cron_expression" class="form-control" placeholder="Ví dụ: */5 * * * * hoặc 10" value="*/5 * * * *">
                                <small class="text-muted">Nhập chuẩn Cron hoặc số giây (VD: 10 là 10 giây). <a href="https://crontab.guru/" target="_blank">Hướng dẫn</a></small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Phương thức (Method)</label>
                                <select id="method" class="form-select">
                                    <option value="GET">GET</option>
                                    <option value="POST">POST</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Headers (Tuỳ chọn)</label>
                            <textarea id="headers" class="form-control" rows="2" placeholder="Authorization: Bearer XXX"></textarea>
                            <small class="text-muted">Mỗi header 1 dòng.</small>
                        </div>

                        <div class="mb-4" id="body-container" style="display: none;">
                            <label class="form-label fw-bold">Body data (Dành cho POST)</label>
                            <textarea id="body_data" class="form-control" rows="3" placeholder='{"key":"value"}'></textarea>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Chọn máy chủ (Server) <span class="text-danger">*</span></label>
                            <div class="row g-3">
                                <?php if (!empty($servers)): ?>
                                    <?php foreach ($servers as $index => $sv): ?>
                                    <div class="col-md-6">
                                        <div class="card border server-item cursor-pointer h-100 <?= $index == 0 ? 'border-primary bg-primary-transparent' : '' ?>" 
                                             data-id="<?= $sv['id'] ?>" 
                                             data-price="<?= $sv['price'] ?>"
                                             onclick="selectServer(this)">
                                            <div class="card-body p-3 text-center">
                                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($sv['name']) ?></h6>
                                                <p class="text-primary fw-bold mb-1"><?= format_cash($sv['price']) ?>đ/tháng</p>
                                                <small class="text-muted">Limit: <?= htmlspecialchars($sv['limit_minute']) ?> phút</small>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12"><div class="alert alert-danger">Không có máy chủ nào khả dụng.</div></div>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" id="server_id" value="<?= !empty($servers) ? $servers[0]['id'] : '' ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                        <h5 class="fw-bold mb-0"><i class="ri-shopping-bag-3-line me-2"></i> Thông tin thanh toán</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Thời gian thuê</label>
                            <select id="months" class="form-select" onchange="calculatePrice()">
                                <option value="1">1 Tháng</option>
                                <option value="2">2 Tháng</option>
                                <option value="3">3 Tháng</option>
                                <option value="6">6 Tháng</option>
                                <option value="12">12 Tháng</option>
                            </select>
                        </div>
                        
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Đơn giá:</span>
                            <span id="txt-price" class="fw-bold"><?= !empty($servers) ? format_cash($servers[0]['price']) : 0 ?>đ</span>
                        </div>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold fs-5">Tổng tiền:</span>
                            <span id="txt-total" class="fw-bold fs-4 text-danger"><?= !empty($servers) ? format_cash($servers[0]['price']) : 0 ?>đ</span>
                        </div>

                        <label for="acceptPolicies" class="d-flex align-items-start gap-2 mb-3 small text-muted" style="line-height: 1.55; cursor: pointer;">
                            <input type="checkbox" id="acceptPolicies" class="form-check-input mt-1 flex-shrink-0">
                            <span>Tôi đồng ý với <a href="/policies/service" target="_blank" rel="noopener" class="fw-semibold">Chính sách dịch vụ</a> và <a href="/policies/payment-refund" target="_blank" rel="noopener" class="fw-semibold">Thanh toán & hoàn tiền</a>.</span>
                        </label>
                        
                        <button type="button" class="btn btn-primary w-100 py-3 fw-bold fs-6" onclick="confirmOrder()">
                            <i class="ri-check-line me-1"></i> Thanh toán ngay
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script data-console-script>
(() => {
let currentPrice = <?= !empty($servers) ? $servers[0]['price'] : 0 ?>;

$('#method').on('change', function() {
    if($(this).val() == 'POST') {
        $('#body-container').show();
    } else {
        $('#body-container').hide();
    }
});

function selectServer(element) {
    $('.server-item').removeClass('border-primary bg-primary-transparent');
    $(element).addClass('border-primary bg-primary-transparent');
    
    $('#server_id').val($(element).data('id'));
    currentPrice = parseFloat($(element).data('price'));
    calculatePrice();
}

function calculatePrice() {
    let months = parseInt($('#months').val()) || 1;
    let total = currentPrice * months;
    
    $('#txt-price').text(new Intl.NumberFormat('vi-VN').format(currentPrice) + 'đ');
    $('#txt-total').text(new Intl.NumberFormat('vi-VN').format(total) + 'đ');
}

function confirmOrder() {
    const url = $('#url').val();
    const cron_expression = $('#cron_expression').val();
    const server_id = $('#server_id').val();
    
    if(!url) {
        Swal.fire('Lỗi', 'Vui lòng nhập URL cần chạy', 'error');
        return;
    }
    if(!cron_expression) {
        Swal.fire('Lỗi', 'Vui lòng nhập Cron Expression', 'error');
        return;
    }
    if(!server_id) {
        Swal.fire('Lỗi', 'Vui lòng chọn máy chủ', 'error');
        return;
    }
    const policyCheckbox = document.getElementById('acceptPolicies');
    if (!policyCheckbox.checked) {
        Swal.fire('Chưa xác nhận', 'Vui lòng đồng ý chính sách dịch vụ và thanh toán trước khi tiếp tục.', 'warning');
        policyCheckbox.focus();
        return;
    }
    
    Swal.fire({
        title: 'Xác nhận thuê',
        text: "Bạn có chắc chắn muốn thuê Cronjob này?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            submitOrder();
        }
    });
}

function submitOrder() {
    Swal.fire({
        title: 'Đang xử lý...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: '/model/order/cronjob',
        type: 'POST',
        data: {
            csrf_token: csrf_token,
            url: $('#url').val(),
            cron_expression: $('#cron_expression').val(),
            method: $('#method').val(),
            headers: $('#headers').val(),
            body: $('#body_data').val(),
            server_id: $('#server_id').val(),
            months: $('#months').val(),
            accept_policies: $('#acceptPolicies').is(':checked') ? 1 : 0
        },
        dataType: 'json',
        success: function(res) {
            Swal.close();
            if(res.status == 'success') {
                Swal.fire('Thành công', res.msg, 'success').then(() => {
                    window.location.href = '/customer/history/cronjob';
                });
            } else {
                Swal.fire('Lỗi', res.msg, 'error');
            }
        },
        error: function() {
            Swal.close();
            Swal.fire('Lỗi', 'Lỗi kết nối máy chủ', 'error');
        }
    });
}
const commands={selectServer,calculatePrice,confirmOrder,submitOrder};
Object.assign(window,commands);
window.VynxAccount.onLeave(()=>{for(const [key,value] of Object.entries(commands))if(window[key]===value)delete window[key];});
})();
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
