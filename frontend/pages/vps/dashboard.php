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

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $row = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$id}' AND `user_id` = '{$data_user['id']}' ");
    if (!$row) {
        new Redirect('/customer/history/vps');
        exit;
    }

    $vpsApi = new TdhostAPI($row['provider'] ?? 'live');
    
    // Lấy tên gói & tên HDH
    $pkg_data = $vpsApi->getProducts('vps');
    $pkg_name = 'Gói VPS';
    if (isset($pkg_data['error']) && $pkg_data['error'] == 0 && isset($pkg_data['data'])) {
        foreach ($pkg_data['data'] as $pkg) {
            if ($pkg['id'] == $row['package_id']) {
                $pkg_name = $pkg['name'];
                break;
            }
        }
    }

    // Tình trạng VPS từ API
    $api_vps_info = $vpsApi->getInfoVps($row['vps_id']);
    $vps_status_label = 'Đang kiểm tra...';
    $vps_status_color = 'text-secondary';
    if (isset($api_vps_info['error']) && $api_vps_info['error'] == 0 && isset($api_vps_info['data'])) {
        $api_status = $api_vps_info['data']['status'] ?? 'unknown';
        if ($api_status === 'running') {
            $vps_status_label = 'Đang chạy';
            $vps_status_color = 'text-success';
        } elseif ($api_status === 'stopped') {
            $vps_status_label = 'Đã dừng';
            $vps_status_color = 'text-danger';
        } else {
            $vps_status_label = strtoupper($api_status);
            $vps_status_color = 'text-warning';
        }
    }
    
    $is_expired = ($row['end_date'] < time());
} else {
    new Redirect('/customer/history/vps');
    exit;
}

$title = "Quản Lý VPS - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page service-dashboard-page vps-dashboard-page">
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Quản lý VPS #<?= $row['id'] ?></h4>
                    <ul class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/customer">Trang chủ</a></li>
                        <li class="breadcrumb-item"><a href="/customer/history/vps">VPS</a></li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($row['ip_address'] ?? 'Đang khởi tạo') ?></li>
                    </ul>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-primary btn-sm" onclick="location.reload()">
                        <i class="bx bx-refresh"></i> Làm mới
                    </button>
                </div>
            </div>
        </div>

        <?php if (($row['provider'] ?? 'live') === 'demo'): ?>
        <div class="alert alert-warning mb-4" role="status">Dịch vụ đã khởi tạo trong hệ thống; chưa có máy chủ hoặc kết nối SSH/RDP thật.</div>
        <?php endif; ?>

        <?php if ($is_expired): ?>
        <div class="alert alert-danger mb-4">
            <strong>Gói VPS đã hết hạn!</strong> Vui lòng liên hệ Admin để gia hạn.
        </div>
        <?php endif; ?>

        <section class="py-4">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="bg-white rounded border shadow-sm">
                        <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom bg-light">
                            <i class="bx bx-server fs-4 text-primary"></i>
                            <span class="fw-semibold text-dark">Thông tin Máy Chủ</span>
                        </div>
                        <div class="p-3">
                            <h5 class="fw-bold mb-2"><?= htmlspecialchars($pkg_name) ?></h5>
                            <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                                <span class="badge bg-primary">Trạng thái API: <span class="<?= $vps_status_color ?> fw-bold bg-white px-1 rounded"><?= $vps_status_label ?></span></span>
                            </div>

                            <div class="row g-3 mb-4 small">
                                <div class="col-6">
                                    <div class="text-muted">Ngày kích hoạt</div>
                                    <strong><?= date('d/m/Y H:i', $row['start_date']) ?></strong>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Ngày hết hạn</div>
                                    <strong class="<?= $is_expired ? 'text-danger' : '' ?>">
                                        <?= date('d/m/Y H:i', $row['end_date']) ?>
                                    </strong>
                                </div>
                            </div>
                            
                            <?php if (!empty($row['cpu']) || !empty($row['ram']) || !empty($row['disk'])): ?>
                            <div class="row g-3 mb-4 small border-top pt-3">
                                <div class="col-12">
                                    <div class="text-muted mb-1">Cấu hình mua thêm</div>
                                    <strong>
                                        <?= !empty($row['cpu']) ? "+{$row['cpu']} Core CPU&nbsp;&nbsp;&nbsp;" : "" ?>
                                        <?= !empty($row['ram']) ? "+{$row['ram']}GB RAM&nbsp;&nbsp;&nbsp;" : "" ?>
                                        <?= !empty($row['disk']) ? "+{$row['disk']}GB NVMe" : "" ?>
                                    </strong>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="border rounded p-3 bg-light mb-4">
                                <div class="d-flex justify-content-between mb-2 small">
                                    <span>IP Address:</span>
                                    <div>
                                        <strong><?= htmlspecialchars($row['ip_address'] ?? 'Đang cấp phát...') ?></strong>
                                        <i class="bx bx-copy ms-1 text-primary cursor-pointer copy-btn" data-clipboard-text="<?= htmlspecialchars($row['ip_address']) ?>"></i>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span>Mật khẩu root:</span>
                                    <div>
                                        <strong id="pwd-display">••••••••••••</strong>
                                        <i class="bx bx-show ms-1 text-primary cursor-pointer" onclick="togglePwd()"></i>
                                        <i class="bx bx-copy ms-1 text-primary cursor-pointer copy-btn" data-clipboard-text="<?= htmlspecialchars(decryptAES($row['password'])) ?>"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="bg-white rounded border shadow-sm">
                        <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom bg-light">
                            <i class="bx bx-wrench fs-4 text-primary"></i>
                            <span class="fw-semibold text-dark">Bảng điều khiển</span>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" <?= !$is_expired ? 'onclick="performAction(\'start\')"' : '' ?>>
                                        <i class="bx bx-play-circle fs-2 text-success mb-2"></i>
                                        <div class="small fw-semibold">Bật VPS</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" <?= !$is_expired ? 'onclick="performAction(\'stop\')"' : '' ?>>
                                        <i class="bx bx-stop-circle fs-2 text-danger mb-2"></i>
                                        <div class="small fw-semibold">Tắt VPS</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" <?= !$is_expired ? 'onclick="performAction(\'restart\')"' : '' ?>>
                                        <i class="bx bx-refresh fs-2 text-warning mb-2"></i>
                                        <div class="small fw-semibold">Khởi động lại</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" data-bs-toggle="modal" data-bs-target="#reinstallModal" <?= $is_expired ? '' : '' ?>>
                                        <i class="bx bx-reset fs-2 text-primary mb-2"></i>
                                        <div class="small fw-semibold">Cài lại HĐH</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 cursor-pointer hover-bg-light" data-bs-toggle="modal" data-bs-target="#renewModal">
                                        <i class="bx bx-calendar-plus fs-2 text-info mb-2"></i>
                                        <div class="small fw-semibold">Gia hạn VPS</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 cursor-pointer hover-bg-light" data-bs-toggle="modal" data-bs-target="#upgradeModal">
                                        <i class="bx bx-upvote fs-2 text-primary mb-2"></i>
                                        <div class="small fw-semibold">Nâng cấp</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<div class="modal fade" id="reinstallModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cài lại Hệ điều hành</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger small mb-3">
                    <strong>Cảnh báo:</strong> Việc này sẽ xóa toàn bộ dữ liệu trên VPS của bạn!
                </div>
                <label class="form-label fw-semibold">Chọn hệ điều hành mới</label>
                <select class="form-select mb-3" id="reinstall_os_id">
                    <option value="">-- Đang tải... --</option>
                </select>
                <label class="form-label fw-semibold">Mật khẩu mới (Root Password)</label>
                <input type="text" id="reinstall_password" class="form-control" placeholder="Để trống nếu muốn tự tạo">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-danger" onclick="performAction('reinstall')">Xác nhận xóa & Cài lại</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="renewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Gia hạn VPS</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info small mb-3">
                    <strong>Lưu ý:</strong> Vui lòng chọn chu kỳ muốn gia hạn. Tiền sẽ được trừ vào số dư tài khoản của bạn.
                </div>
                <label class="form-label fw-semibold">Chọn chu kỳ</label>
                <select class="form-select mb-3" id="renew_cycle">
                    <option value="1">1 Tháng</option>
                    <option value="2">2 Tháng</option>
                    <option value="3">3 Tháng</option>
                    <option value="6">6 Tháng</option>
                    <option value="12">1 Năm</option>
                    <option value="24">2 Năm</option>
                    <option value="36">3 Năm</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-info" onclick="performRenew()">Gia hạn ngay</button>
            </div>
        </div>
    </div>
</div>

<?php
$remaining_days = max(0, ceil(($row['end_date'] - time()) / (24*3600)));
$margin = $db->site('vps_profit_margin_percent') ?: 0;
$cpu_price_raw = $db->site('vps_addon_cpu_price') ?: 30000;
$ram_price_raw = $db->site('vps_addon_ram_price') ?: 20000;
$disk_price_raw = $db->site('vps_addon_disk_price') ?: 10000;

$cpu_price = $cpu_price_raw + ($cpu_price_raw * $margin / 100);
$ram_price = $ram_price_raw + ($ram_price_raw * $margin / 100);
$disk_price = $disk_price_raw + ($disk_price_raw * $margin / 100);
?>

<div class="modal fade" id="upgradeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nâng cấp tài nguyên VPS</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info small mb-3">
                    <strong>Lưu ý:</strong> VPS của bạn còn <b><?= $remaining_days ?> ngày</b> sử dụng. Hệ thống sẽ tính phí tài nguyên nâng cấp theo số ngày còn lại (Prorated).
                </div>
                
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Thêm CPU Core (Cũ: <?= $row['cpu'] ?>)</label>
                        <input type="number" id="up_cpu" class="form-control" value="0" min="0" oninput="calcUpgradePrice()">
                        <small class="text-muted"><?= format_cash($cpu_price) ?>đ / Core / Tháng</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Thêm RAM GB (Cũ: <?= $row['ram'] ?>)</label>
                        <input type="number" id="up_ram" class="form-control" value="0" min="0" oninput="calcUpgradePrice()">
                        <small class="text-muted"><?= format_cash($ram_price) ?>đ / GB / Tháng</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Thêm Disk GB (Cũ: <?= $row['disk'] ?>)</label>
                        <input type="number" id="up_disk" class="form-control" value="0" min="0" step="10" oninput="calcUpgradePrice()">
                        <small class="text-muted"><?= format_cash($disk_price) ?>đ / 10GB / Tháng</small>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold text-danger">
                    <span>Tổng tiền (<?= $remaining_days ?> ngày):</span>
                    <span id="upgrade_total">0đ</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="performUpgrade()">Thanh toán & Nâng cấp</button>
            </div>
        </div>
    </div>
</div>

<script>
let pwdShown = false;
function togglePwd() {
    pwdShown = !pwdShown;
    document.getElementById('pwd-display').innerText = pwdShown ? "<?= htmlspecialchars(decryptAES($row['password'])) ?>" : "••••••••••••";
}

document.addEventListener("DOMContentLoaded", function () {
    // Load OS list for Reinstall
    $.ajax({
        url: '/model/action/vps',
        type: 'POST',
        data: { csrf_token: csrf_token, action: 'get_os_list' },
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success' && res.data) {
                let html = '<option value="">-- Chọn HĐH --</option>';
                res.data.forEach(os => {
                    html += `<option value="${os.id}">${os.name}</option>`;
                });
                $('#reinstall_os_id').html(html);
            }
        }
    });

    document.querySelectorAll(".copy-btn").forEach(btn => {
        btn.addEventListener("click", function () {
            const text = this.getAttribute("data-clipboard-text");
            if (text) {
                navigator.clipboard.writeText(text).then(() => {
                    Swal.fire({toast: true, position: 'top-end', icon: 'success', title: 'Đã copy!', showConfirmButton: false, timer: 1500});
                });
            }
        });
    });
});

function performAction(action_type) {
    if (action_type === 'reinstall') {
        const os_id = $('#reinstall_os_id').val();
        if(!os_id) return Swal.fire('Lỗi', 'Vui lòng chọn HĐH', 'warning');
    }

    Swal.fire({
        title: 'Xác nhận lệnh',
        text: "Hệ thống sẽ gửi yêu cầu này đến máy chủ của bạn.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Thực hiện',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({title: 'Đang xử lý...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
            
            $.ajax({
                url: '/model/action/vps',
                type: 'POST',
                dataType: 'json',
                data: {
                    csrf_token: csrf_token,
                    vps_id: <?= $row['id'] ?>,
                    action: action_type,
                    os_id: $('#reinstall_os_id').val(),
                    password: $('#reinstall_password').val()
                },
                success: function(res) {
                    Swal.close();
                    if (res.status === 'success') {
                        Swal.fire('Thành công', res.msg, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Thất bại', res.msg || 'Có lỗi xảy ra', 'error');
                    }
                },
                error: function() {
                    Swal.close();
                    Swal.fire('Lỗi', 'Không kết nối được server', 'error');
                }
            });
        }
    });
}

let pendingRenewVpsKey = null;
let pendingUpgradeVpsKey = null;

function makeOperationKey(prefix) {
    const randomPart = window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : String(Date.now()) + '-' + Math.random().toString(16).slice(2);
    return prefix + '-' + randomPart;
}

function performRenew() {
    const cycle = $('#renew_cycle').val();
    
    Swal.fire({
        title: 'Xác nhận gia hạn',
        text: `Bạn chắc chắn muốn gia hạn VPS thêm ${cycle} tháng chứ?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            if (!pendingRenewVpsKey) {
                pendingRenewVpsKey = makeOperationKey('renew-vps');
            }
            Swal.fire({title: 'Đang xử lý...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
            
            $.ajax({
                url: '/model/renew/vps',
                type: 'POST',
                dataType: 'json',
                data: {
                    csrf_token: csrf_token,
                    vps_id: <?= $row['id'] ?>,
                    billing_cycle: cycle,
                    idempotency_key: pendingRenewVpsKey
                },
                success: function(res) {
                    Swal.close();
                    if (res.status === 'success') {
                        Swal.fire('Thành công', res.msg, 'success').then(() => location.reload());
                    } else {
                        pendingRenewVpsKey = null;
                        Swal.fire('Thất bại', res.msg || 'Có lỗi xảy ra', 'error');
                    }
                },
                error: function() {
                    pendingRenewVpsKey = null;
                    Swal.close();
                    Swal.fire('Lỗi', 'Không kết nối được server', 'error');
                }
            });
        }
    });
}

function calcUpgradePrice() {
    const remainingDays = <?= $remaining_days ?>;
    const cpuPrice = <?= $cpu_price ?>;
    const ramPrice = <?= $ram_price ?>;
    const diskPrice = <?= $disk_price ?>;

    const upCpu = parseInt($('#up_cpu').val()) || 0;
    const upRam = parseInt($('#up_ram').val()) || 0;
    const upDisk = parseInt($('#up_disk').val()) || 0;

    const monthlyTotal = (upCpu * cpuPrice) + (upRam * ramPrice) + ((upDisk / 10) * diskPrice);
    const proratedTotal = Math.ceil(monthlyTotal * (remainingDays / 30));

    $('#upgrade_total').text(new Intl.NumberFormat('vi-VN').format(proratedTotal) + 'đ');
}

function performUpgrade() {
    const upCpu = parseInt($('#up_cpu').val()) || 0;
    const upRam = parseInt($('#up_ram').val()) || 0;
    const upDisk = parseInt($('#up_disk').val()) || 0;

    if (upCpu === 0 && upRam === 0 && upDisk === 0) {
        Swal.fire('Lỗi', 'Vui lòng nhập ít nhất một tài nguyên cần nâng cấp', 'error');
        return;
    }

    Swal.fire({
        title: 'Xác nhận nâng cấp',
        text: 'Tiền sẽ được trừ vào tài khoản và cập nhật ngay lên máy chủ. VPS có thể sẽ tự khởi động lại!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Thanh toán'
    }).then((result) => {
        if (result.isConfirmed) {
            if (!pendingUpgradeVpsKey) {
                pendingUpgradeVpsKey = makeOperationKey('upgrade-vps');
            }
            Swal.fire({title: 'Đang xử lý nâng cấp...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
            $.ajax({
                url: '/model/upgrade/vps',
                type: 'POST',
                dataType: 'json',
                data: {
                    csrf_token: csrf_token,
                    vps_id: <?= $row['id'] ?>,
                    cpu: upCpu,
                    ram: upRam,
                    disk: upDisk,
                    idempotency_key: pendingUpgradeVpsKey
                },
                success: function(res) {
                    Swal.close();
                    if (res.status === 'success') {
                        Swal.fire('Thành công', res.msg, 'success').then(() => location.reload());
                    } else {
                        pendingUpgradeVpsKey = null;
                        Swal.fire('Thất bại', res.msg || 'Có lỗi xảy ra', 'error');
                    }
                },
                error: function() {
                    pendingUpgradeVpsKey = null;
                    Swal.close();
                    Swal.fire('Lỗi', 'Không kết nối được server', 'error');
                }
            });
        }
    });
}
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
