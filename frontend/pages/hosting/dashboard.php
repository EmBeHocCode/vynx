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
$title = "Quản Lý Hosting - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

if (isset($_GET['id'])) {
    $id = Anti_xss($_GET['id']);
    $row = $db->get_row("SELECT * FROM `purchased_hosting` WHERE `id` = '{$id}' AND `user_id` = '{$data_user['id']}' ");
    if (!$row) {
        new Redirect('/customer/history/hosting');
    }
    $whm_info = json_decode($row['server_whm'], true);
    $whm = $db->get_row("SELECT * FROM `whm_info` WHERE `username` = '{$whm_info['username']}'");
    $info_package = json_decode($row['info_package'], true);
    $url_cpanel = "";
    $result = loginCpanelHostingViaAPI($whm['ip'], $whm['username'], $whm['password'], $row['username'], "cpaneld");
    if (isset($result['metadata']['result']) && $result['metadata']['result'] == 1) {
        $url_cpanel = $result['data']['url'];
    }
} else {
    new Redirect('/customer/history/hosting');
}
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/progressbar.js/1.0.1/progressbar.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

        
<div class="pc-container">
    <div class="pc-content vynx-page service-dashboard-page hosting-dashboard-page">
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Quản lý Hosting #<?= $row['id'] ?></h4>
                    <ul class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/customer">Trang chủ</a></li>
                        <li class="breadcrumb-item"><a href="/customer/history/hosting">Hosting</a></li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($row['domain_name']) ?></li>
                    </ul>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="<?= htmlspecialchars($url_cpanel) ?>" target="_blank" class="btn btn-primary btn-sm <?= $is_expired ? 'disabled' : '' ?>">
                        <i class="bx bx-log-in"></i> Vào cPanel
                    </a>
                    <a href="https://<?= htmlspecialchars($row['domain_name']) ?>" target="_blank" class="btn btn-outline-success btn-sm">
                        <i class="bx bx-link-external"></i> Xem website
                    </a>
                </div>
            </div>
        </div>

        <?php if ($is_expired): ?>
        <div class="alert alert-danger mb-4">
            <strong>Gói hosting đã hết hạn!</strong> Vui lòng gia hạn để tiếp tục sử dụng đầy đủ chức năng.
        </div>
        <?php endif; ?>

        <section class="py-4">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="bg-white rounded border shadow-sm">
                        <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom bg-light">
                            <i class="bx bx-server fs-4 text-primary"></i>
                            <span class="fw-semibold text-dark">Thông tin Hosting</span>
                        </div>
                        <div class="p-3">
                            <h5 class="fw-bold mb-2"><?= htmlspecialchars($info_package['name']) ?></h5>
                            <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                                <?= status_hosting($row['status']) ?>
                                <a href="https://<?= htmlspecialchars($row['domain_name']) ?>" target="_blank" class="text-primary small">
                                    <?= htmlspecialchars($row['domain_name']) ?>
                                </a>
                            </div>

                            <div class="row g-3 mb-4 small">
                                <div class="col-6">
                                    <div class="text-muted">Thanh toán lần đầu</div>
                                    <strong><?= format_cash($row['price']) ?> ₫</strong>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Chu kỳ</div>
                                    <strong><?= $row['month'] ?> Tháng</strong>
                                </div>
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

                            <div class="border rounded p-3 bg-light mb-4">
                                <div class="d-flex justify-content-between mb-2 small">
                                    <span>Link cPanel:</span>
                                    <div>
                                        <strong>https://<?= htmlspecialchars($whm['ip']) ?>:2083</strong>
                                        <i class="bx bx-copy ms-1 text-primary cursor-pointer" onclick="copyToClipboard('https://<?= htmlspecialchars($whm['ip']) ?>:2083')"></i>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between mb-2 small">
                                    <span>IP Server:</span>
                                    <div>
                                        <strong><?= htmlspecialchars($row['ip']) ?></strong>
                                        <i class="bx bx-copy ms-1 text-primary cursor-pointer" onclick="copyToClipboard('<?= htmlspecialchars($row['ip']) ?>')"></i>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between mb-2 small">
                                    <span>Tài khoản:</span>
                                    <div>
                                        <strong><?= htmlspecialchars($row['username']) ?></strong>
                                        <i class="bx bx-copy ms-1 text-primary cursor-pointer" onclick="copyToClipboard('<?= htmlspecialchars($row['username']) ?>')"></i>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span>Mật khẩu:</span>
                                    <div>
                                        <strong>••••••••••••</strong>
                                        <i class="bx bx-copy ms-1 text-primary cursor-pointer" onclick="copyToClipboard('<?= addslashes($row['password']) ?>')"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Dung lượng đĩa</label>
                                <div class="progress" style="height:10px;">
                                    <div id="progress-disk" class="progress-bar bg-primary" style="width:0%"></div>
                                </div>
                                <small id="text-disk" class="text-muted mt-1 d-block">Đang tải...</small>
                            </div>
                            <div>
                                <label class="form-label fw-semibold small">Băng thông</label>
                                <div class="progress" style="height:10px;">
                                    <div id="progress-bandwidth" class="progress-bar bg-info" style="width:0%"></div>
                                </div>
                                <small id="text-bandwidth" class="text-muted mt-1 d-block">Đang tải...</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="bg-white rounded border shadow-sm">
                        <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom bg-light">
                            <i class="bx bx-wrench fs-4 text-primary"></i>
                            <span class="fw-semibold text-dark">Công cụ quản lý</span>
                        </div>
                        <div class="p-3">
                            <div class="alert alert-warning small mb-4">
                                <strong>Quan trọng:</strong> Backup dữ liệu trước khi thực hiện cài lại, đổi miền hoặc nâng cấp.
                            </div>

                            <div class="row g-3">
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" <?= !$is_expired ? 'onclick="confirmAction('.$row['id'].',3)"' : '' ?>>
                                        <i class="bx bx-refresh fs-2 text-danger mb-2"></i>
                                        <div class="small fw-semibold">Cài lại Hosting</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" <?= !$is_expired ? 'onclick="confirmAction('.$row['id'].',2)"' : '' ?>>
                                        <i class="bx bx-key fs-2 text-warning mb-2"></i>
                                        <div class="small fw-semibold">Đổi mật khẩu</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" <?= !$is_expired ? 'onclick="confirmAction('.$row['id'].',4)"' : '' ?>>
                                        <i class="bx bx-time-five fs-2 text-success mb-2"></i>
                                        <div class="small fw-semibold">Gia hạn</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" data-bs-toggle="modal" data-bs-target="#upgradeModal" <?= $is_expired ? '' : '' ?>>
                                        <i class="bx bx-up-arrow-alt fs-2 text-primary mb-2"></i>
                                        <div class="small fw-semibold">Nâng cấp gói</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" data-bs-toggle="modal" data-bs-target="#changeDomainModal" <?= $is_expired ? '' : '' ?>>
                                        <i class="bx bx-globe fs-2 text-info mb-2"></i>
                                        <div class="small fw-semibold">Đổi miền chính</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" data-bs-toggle="modal" data-bs-target="#addonModal" <?= $is_expired ? '' : '' ?>>
                                        <i class="bx bx-plus-medical fs-2 text-success mb-2"></i>
                                        <div class="small fw-semibold">Addon Domains</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" data-bs-toggle="modal" data-bs-target="#subdomainModal" <?= $is_expired ? '' : '' ?>>
                                        <i class="bx bx-git-branch fs-2 text-purple mb-2"></i>
                                        <div class="small fw-semibold">Subdomains</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" data-bs-toggle="modal" data-bs-target="#cronModal" <?= $is_expired ? '' : '' ?>>
                                        <i class="bx bx-time fs-2 text-secondary mb-2"></i>
                                        <div class="small fw-semibold">Cron Jobs</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $is_expired ? 'opacity-50' : 'cursor-pointer hover-bg-light' ?>" data-bs-toggle="modal" data-bs-target="#blockIPModal" <?= $is_expired ? '' : '' ?>>
                                        <i class="bx bx-block fs-2 text-danger mb-2"></i>
                                        <div class="small fw-semibold">Chặn IP</div>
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

<div class="modal fade" id="upgradeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nâng cấp Hosting</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label fw-semibold">Chọn gói mới</label>
                <select class="form-select mb-3" id="selectedPackage">
                    <option value="">-- Chọn gói --</option>
                    <?php foreach ($db->get_list("SELECT * FROM `hosting_packages` WHERE `whm_id` = '" . $whm['id'] . "' AND `id` != '" . $row['package_id'] . "' AND `status` = '1' AND `disk_quota` > " . $info_package['disk_quota'] . " ORDER BY `disk_quota` ASC") as $pkg): ?>
                        <option value="<?= $pkg['id'] ?>"><?= $pkg['name'] ?> - <?= $pkg['disk_quota'] ?>MB</option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Phí = (Giá gói mới - Giá gói cũ) × thời gian còn lại</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="performAction(<?= $row['id'] ?>, 5)">Xác nhận</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="changeDomainModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Đổi miền chính</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label fw-semibold">Tên miền mới</label>
                <input type="text" class="form-control" id="changedomain" placeholder="Ví dụ: tenmiencuaban.com">
                <small class="text-danger mt-2 d-block">Miền phải trỏ về IP server trước!</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="performAction(<?= $row['id'] ?>, 11)">Xác nhận</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addonModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Thêm Addon Domain</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label fw-semibold">Tên miền addon</label>
                <input type="text" class="form-control" id="addonDomain" placeholder="Ví dụ: addon.com">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="performAction(<?= $row['id'] ?>, 8)">Thêm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="subdomainModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tạo Subdomain</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tên subdomain</label>
                    <input type="text" class="form-control" id="subdomainName" placeholder="Ví dụ: shop">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Domain gốc</label>
                    <input type="text" class="form-control" id="rootDomain" value="<?= htmlspecialchars($row['domain_name']) ?>" readonly>
                </div>
                <small>Kết quả: shop.<?= htmlspecialchars($row['domain_name']) ?></small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="performAction(<?= $row['id'] ?>, 9)">Tạo</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="cronModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Thêm Cron Job</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Link/URL chạy</label>
                    <input type="text" class="form-control" id="cronUrl" placeholder="https://domain.com/cron.php">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Thời gian chạy (phút)</label>
                    <input type="number" class="form-control" id="cronMinute" min="1" value="5">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="performAction(<?= $row['id'] ?>, 10)">Thêm Cron</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="blockIPModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Chặn / Bỏ chặn IP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Địa chỉ IP</label>
                    <input type="text" class="form-control" id="blockIP" placeholder="Ví dụ: 192.168.1.1">
                </div>
                <small class="text-muted">Nhập IP để chặn hoặc bỏ chặn (hệ thống sẽ tự nhận diện hành động).</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-danger" onclick="performAction(<?= $row['id'] ?>, 13)">Chặn IP</button>
                <button type="button" class="btn btn-success" onclick="performAction(<?= $row['id'] ?>, 14)">Bỏ chặn IP</button>
            </div>
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Đã sao chép!',
            showConfirmButton: false,
            timer: 1800
        });
    }).catch(() => {
        Swal.fire('Lỗi', 'Không thể sao chép', 'error');
    });
}

$.ajax({
    url: '/model/action/hosting',
    method: "POST",
    dataType: "JSON",
    data: {
        csrf_token: csrf_token,
        param: <?= $row['id'] ?>,
        action: 12
    },
    success: function(r) {
        if (r.status === 'success') {
            // Disk
            let diskUsed = parseFloat(r.disk.megabytes_used) || 0;
            let diskLimit = parseFloat(r.disk.megabyte_limit) || 1;
            let diskPct = ((diskUsed / diskLimit) * 100).toFixed(0);
            $('#progress-disk').css('width', diskPct + '%');
            $('#text-disk').text(diskUsed.toFixed(2) + ' MB / ' + diskLimit.toFixed(2) + ' MB (' + diskPct + '%)');

            // Bandwidth (bytes → MB)
            let bwUsed = (parseFloat(r.bandwidth.bytes_used) / (1024 * 1024)).toFixed(2);
            let bwLimit = (parseFloat(r.bandwidth.byte_limit) / (1024 * 1024)).toFixed(2);
            let bwPct = ((bwUsed / bwLimit) * 100).toFixed(0);
            $('#progress-bandwidth').css('width', bwPct + '%');
            $('#text-bandwidth').text(bwUsed + ' MB / ' + bwLimit + ' MB (' + bwPct + '%)');
        } else {
            $('#text-disk, #text-bandwidth').text('Không tải được dữ liệu');
        }
    },
    error: function() {
        $('#text-disk, #text-bandwidth').text('Lỗi kết nối');
    }
});

// Confirm & Perform Action
function confirmAction(param, action) {
    Swal.fire({
        title: 'Xác nhận?',
        text: "Bạn chắc chắn muốn thực hiện?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            performAction(param, action);
        }
    });
}

function performAction(param, action) {
    let data = {
        csrf_token: csrf_token,
        param: param,
        action: action
    };

    // Thu thập dữ liệu từ modal tương ứng
    if (action === 5) { // Nâng cấp
        data.package = $('#selectedPackage').val();
        if (!data.package) return Swal.fire('Lỗi', 'Chọn gói nâng cấp', 'warning');
    }
    if (action === 11) { // Đổi miền
        data.changedomain = $('#changedomain').val().trim();
        if (!data.changedomain) return Swal.fire('Lỗi', 'Nhập tên miền mới', 'warning');
    }
    if (action === 8) { // Addon
        data.domain = $('#addonDomain').val().trim();
        if (!data.domain) return Swal.fire('Lỗi', 'Nhập tên miền addon', 'warning');
    }
    if (action === 9) { // Subdomain
        data.subdomain = $('#subdomainName').val().trim();
        data.rootdomain = $('#rootDomain').val().trim();
        if (!data.subdomain) return Swal.fire('Lỗi', 'Nhập tên subdomain', 'warning');
    }
    if (action === 10) { // Cron
        data.urlcron = $('#cronUrl').val().trim();
        data.minute = $('#cronMinute').val();
        if (!data.urlcron || !data.minute) return Swal.fire('Lỗi', 'Điền đầy đủ thông tin Cron', 'warning');
    }
    if (action === 13 || action === 14) { // Block / Unblock IP
        data.ip = $('#blockIP').val().trim();
        if (!data.ip) return Swal.fire('Lỗi', 'Nhập địa chỉ IP', 'warning');
    }

    Swal.fire({
        title: 'Đang xử lý...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    $.ajax({
        url: '/model/action/hosting',
        type: 'POST',
        dataType: 'json',
        data: data,
        success: function(res) {
            Swal.close();
            if (res.status === 'success') {
                Swal.fire('Thành công', res.msg || 'Đã thực hiện', 'success').then(() => location.reload());
            } else {
                Swal.fire('Thất bại', res.msg || 'Có lỗi xảy ra', 'error');
            }
        },
        error: function(xhr) {
            Swal.close();
            Swal.fire('Lỗi', 'Không kết nối được server', 'error');
        }
    });
}
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
