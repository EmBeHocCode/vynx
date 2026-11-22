<?php
/*
 * VYNX-FEATURE: AFFILIATE | Giới thiệu, hoa hồng và chuyển về ví chính
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if (!$user) {
    new Redirect('/login');
    exit;
}

$title = 'Tiếp thị liên kết | ' . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

// Thống kê
$total_refs = $db->num_rows("SELECT id FROM users WHERE ref_id = '{$data_user['id']}'");
$ref_link = DOMAIN . '/reffer/' . $data_user['id'];
?>

<div class="pc-container">
    <div class="pc-content vynx-page account-page affiliate-page"><div class="container-fluid"><div class="row g-4">
        <?php require $__vynxRoot.'/frontend/layouts/account/menu.php'; ?>
        <main class="col-lg-8 col-md-8" style="min-width:0">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h2 class="mb-0">Tiếp thị liên kết (Affiliate)</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%) !important; color: white !important;">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold" style="color: rgba(255,255,255,0.8);">Lượt nhấp Link</h6>
                            <div class="avatar avatar-sm bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center">
                                <i class="bx bx-pointer fs-4 text-white"></i>
                            </div>
                        </div>
                        <h3 class="mb-0 fw-bold text-white"><?= format_cash($data_user['ref_click']) ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%) !important; color: white !important;">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold" style="color: rgba(255,255,255,0.8);">Đăng ký mới</h6>
                            <div class="avatar avatar-sm bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center">
                                <i class="bx bx-group fs-4 text-white"></i>
                            </div>
                        </div>
                        <h3 class="mb-0 fw-bold text-white"><?= format_cash($total_refs) ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #f2994a 0%, #f2c94c 100%) !important; color: white !important;">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold" style="color: rgba(255,255,255,0.8);">Hoa hồng khả dụng</h6>
                            <div class="avatar avatar-sm bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center">
                                <i class="bx bx-wallet fs-4 text-white"></i>
                            </div>
                        </div>
                        <h3 class="mb-0 fw-bold text-white"><?= format_cash($data_user['ref_money']) ?> đ</h3>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #8e2de2 0%, #4a00e0 100%) !important; color: white !important;">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold" style="color: rgba(255,255,255,0.8);">Tổng hoa hồng nhận</h6>
                            <div class="avatar avatar-sm bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center">
                                <i class="bx bx-bar-chart-alt-2 fs-4 text-white"></i>
                            </div>
                        </div>
                        <h3 class="mb-0 fw-bold text-white"><?= format_cash($data_user['ref_total_money']) ?> đ</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3"><i class="bx bx-link-alt text-primary me-2"></i>Link giới thiệu của bạn</h5>
                        <p class="text-muted small mb-3">Chia sẻ liên kết này với bạn bè. Khi họ đăng ký và thanh toán dịch vụ, bạn sẽ nhận được phần trăm hoa hồng cộng thẳng vào Số dư khả dụng.</p>
                        
                        <div class="input-group mb-4">
                            <input type="text" class="form-control" id="refLinkInput" value="<?= $ref_link ?>" readonly style="background-color: #f8f9fa;">
                            <button class="btn btn-primary" type="button" onclick="copyRefLink()">
                                <i class="bx bx-copy"></i> Sao chép
                            </button>
                        </div>
                        
                        <div class="alert alert-info border-0 bg-info bg-opacity-10 mb-0" style="border-radius: 8px;">
                            <h6 class="fw-bold text-info"><i class="bx bx-info-circle me-1"></i>Chính sách hoa hồng</h6>
                            <ul class="mb-0 ps-3 small text-muted">
                                <li>Hoa hồng mặc định: <b class="text-dark"><?= $db->site('ck_ref') ?: 0 ?>%</b> cho mỗi giao dịch nạp tiền.</li>
                                <li>Người được giới thiệu phải truy cập qua link của bạn và đăng ký.</li>
                                <li>Hoa hồng có thể rút thành số dư tài khoản để mua bất kỳ dịch vụ nào trên hệ thống.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3"><i class="bx bx-transfer-alt text-success me-2"></i>Rút hoa hồng</h5>
                        <p class="text-muted small mb-3">Chuyển toàn bộ hoa hồng khả dụng sang Số dư chính của tài khoản để thanh toán dịch vụ.</p>
                        
                        <div class="d-flex align-items-center justify-content-between p-3 rounded" style="background-color: #f8f9fa;">
                            <div>
                                <h6 class="mb-1 text-muted">Có thể rút:</h6>
                                <h4 class="mb-0 fw-bold text-success"><?= format_cash($data_user['ref_money']) ?> đ</h4>
                            </div>
                            <button class="btn btn-success" onclick="withdrawAffiliate()" <?= $data_user['ref_money'] <= 0 ? 'disabled' : '' ?>>
                                <i class="bx bx-download"></i> Rút ngay
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-header border-bottom-0 bg-transparent pt-4 pb-0">
                        <h5 class="fw-bold mb-0"><i class="bx bx-history text-warning me-2"></i>Lịch sử nhận hoa hồng</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Thời gian</th>
                                        <th>Nội dung</th>
                                        <th class="text-end">Số tiền</th>
                                        <th class="text-end">Số dư HH mới</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $logs = $db->get_list("SELECT * FROM `log_ref` WHERE `user_id` = '{$data_user['id']}' ORDER BY `id` DESC LIMIT 50");
                                    if (count($logs) > 0) {
                                        foreach ($logs as $log) {
                                            $money_change = $log['sotienthaydoi'];
                                            $is_plus = $money_change >= 0;
                                            $sign = $is_plus ? '+' : '';
                                            $text_color = $is_plus ? 'text-success' : 'text-danger';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="text-muted small"><i class="bx bx-time-five me-1"></i><?= $log['created_at'] ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark"><?= htmlspecialchars($log['reason']) ?></div>
                                        </td>
                                        <td class="text-end">
                                            <span class="fw-bold <?= $text_color ?>"><?= $sign . format_cash($money_change) ?>đ</span>
                                        </td>
                                        <td class="text-end">
                                            <span class="fw-bold text-dark"><?= format_cash($log['sotienhientai']) ?>đ</span>
                                        </td>
                                    </tr>
                                    <?php
                                        }
                                    } else {
                                    ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <img src="/assets/images/empty-folder.png" alt="No data" style="width: 60px; opacity: 0.5; margin-bottom: 10px; filter: grayscale(100%);">
                                            <div>Chưa có dữ liệu hoa hồng nào.</div>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </main>
    </div></div></div>
</div>

<script data-account-script>
function copyRefLink() {
    var copyText = document.getElementById("refLinkInput");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    
    Swal.fire({
        icon: 'success',
        title: 'Đã sao chép!',
        text: 'Liên kết giới thiệu đã được lưu vào bộ nhớ tạm.',
        timer: 1500,
        showConfirmButton: false
    });
}

function withdrawAffiliate() {
    Swal.fire({
        title: 'Xác nhận rút tiền?',
        text: "Hệ thống sẽ chuyển toàn bộ số dư hoa hồng khả dụng vào số dư tài khoản chính của bạn.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Đồng ý rút',
        cancelButtonText: 'Hủy bỏ'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Đang xử lý...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            $.ajax({
                url: '/model/affiliate/withdraw',
                type: 'POST',
                data: {
                    csrf_token: '<?= $_SESSION['csrf_token'] ?>'
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Thành công!',
                            text: res.msg
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi',
                            text: res.msg
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: 'Có lỗi xảy ra trong quá trình kết nối với máy chủ.'
                    });
                }
            });
        }
    });
}
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
