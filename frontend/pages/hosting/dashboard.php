<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/hosting_management.php';
if (!@$user) {
    new Redirect('/login');
    exit;
}
$title = "Quản Lý Hosting - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $row = $db->get_row("SELECT * FROM `purchased_hosting` WHERE `id` = '{$id}' AND `user_id` = '{$data_user['id']}' ");
    if (!$row) {
        new Redirect('/customer/history/hosting');
        exit;
    }
    $hostingError = '';
    $isDemoHosting = vynx_hosting_is_demo($row);
    try { $whm = $isDemoHosting ? ['id'=>0, 'ip'=>'demo.invalid'] : vynx_hosting_whm($db, $row); }
    catch (Throwable $error) { $whm = ['id' => 0, 'ip' => '']; $hostingError = 'Không xác định được máy chủ Hosting. Vui lòng liên hệ hỗ trợ.'; }
    if (!$isDemoHosting && vynx_hosting_demo_enabled($db)) $hostingError = 'Dịch vụ cũ được giữ nguyên. Kết nối nhà cung cấp hiện đã tắt.';
    $info_package = json_decode((string)$row['info_package'], true) ?: [];
    $is_expired = (int)$row['end_date'] <= time() || $row['status'] === 'expired';
    $canManage = !$is_expired && $row['status'] === 'active' && $hostingError === '';
    $canRenew = $row['status'] !== 'suspended' && $hostingError === '';
} else {
    new Redirect('/customer/history/hosting');
    exit;
}
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/progressbar.js/1.0.1/progressbar.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">

        
<div class="pc-container">
    <div class="pc-content vynx-page service-dashboard-page hosting-dashboard-page">
        <?php require $__vynxRoot . '/frontend/components/hosting-demo-notice.php'; ?>
        <?php if ($isDemoHosting && !vynx_hosting_demo_enabled($db)): ?><div class="alert alert-info">Dịch vụ được quản lý trong hệ thống; chưa cấp tài nguyên Hosting qua nhà cung cấp.</div><?php endif; ?>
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
                    <button type="button" onclick="openHostingPanel()" class="btn btn-primary btn-sm" <?= $canManage ? '' : 'disabled' ?>>
                        <i class="bx bx-log-in" aria-hidden="true"></i> <?= $isDemoHosting ? 'Thông tin quản lý dịch vụ' : 'Vào cPanel' ?>
                    </button>
                    <?php if (!$isDemoHosting): ?>
                    <a href="https://<?= htmlspecialchars($row['domain_name']) ?>" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm">
                        <i class="bx bx-link-external"></i> Xem website
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($hostingError !== ''): ?>
        <div class="alert alert-warning" role="alert"><?= htmlspecialchars($hostingError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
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
                            <h5 class="fw-bold mb-2"><?= htmlspecialchars(getRowRealtime('hosting_packages', (int)$row['package_id'], 'name') ?: ($info_package['name'] ?? $info_package['package_name'] ?? 'Hosting'),ENT_QUOTES,'UTF-8') ?></h5>
                            <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                                <?= status_hosting($row['status']) ?>
                                <span class="text-primary small">
                                    <?= htmlspecialchars($row['domain_name']) ?>
                                </span>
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
                                    <span><?= $isDemoHosting ? 'Quản lý:' : 'Link cPanel:' ?></span>
                                    <div>
                                        <?php if ($isDemoHosting): ?><strong><?= htmlspecialchars(vynx_presentation_label($db,'internal_service','Khởi tạo nội bộ'),ENT_QUOTES,'UTF-8') ?></strong><?php else: ?>
                                        <strong>https://<?= htmlspecialchars($whm['ip']) ?>:2083</strong>
                                        <i class="bx bx-copy ms-1 text-primary cursor-pointer" onclick="copyToClipboard('https://<?= htmlspecialchars($whm['ip']) ?>:2083')"></i>
                                        <?php endif; ?>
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
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'onclick="confirmAction('.$row['id'].',3)"' : '' ?>>
                                        <i class="bx bx-refresh fs-2 text-danger mb-2"></i>
                                        <div class="small fw-semibold">Cài lại Hosting</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'onclick="confirmAction('.$row['id'].',2)"' : '' ?>>
                                        <i class="bx bx-key fs-2 text-warning mb-2"></i>
                                        <div class="small fw-semibold">Đổi mật khẩu</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canRenew ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canRenew ? 'onclick="confirmAction('.$row['id'].',4)" role="button" tabindex="0"' : '' ?>>
                                        <i class="bx bx-time-five fs-2 text-success mb-2"></i>
                                        <div class="small fw-semibold">Gia hạn</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'data-bs-toggle="modal" data-bs-target="#upgradeModal"' : '' ?>>
                                        <i class="bx bx-up-arrow-alt fs-2 text-primary mb-2"></i>
                                        <div class="small fw-semibold">Nâng cấp gói</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'data-bs-toggle="modal" data-bs-target="#changeDomainModal"' : '' ?>>
                                        <i class="bx bx-globe fs-2 text-info mb-2"></i>
                                        <div class="small fw-semibold">Đổi miền chính</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'data-bs-toggle="modal" data-bs-target="#addonModal"' : '' ?>>
                                        <i class="bx bx-plus-medical fs-2 text-success mb-2"></i>
                                        <div class="small fw-semibold">Addon Domains</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'data-bs-toggle="modal" data-bs-target="#subdomainModal"' : '' ?>>
                                        <i class="bx bx-git-branch fs-2 text-purple mb-2"></i>
                                        <div class="small fw-semibold">Subdomains</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'data-bs-toggle="modal" data-bs-target="#cronModal"' : '' ?>>
                                        <i class="bx bx-time fs-2 text-secondary mb-2"></i>
                                        <div class="small fw-semibold">Cron Jobs</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <div class="text-center border rounded p-3 <?= $canManage ? 'cursor-pointer hover-bg-light' : 'opacity-50' ?>" <?= $canManage ? 'data-bs-toggle="modal" data-bs-target="#blockIPModal"' : '' ?>>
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
                    <?php foreach (($isDemoHosting
                        ? $db->get_list_safe('SELECT * FROM hosting_packages WHERE id<>? AND status=1 AND price*?>? ORDER BY price ASC', [(int)$row['package_id'], (int)$row['month'], (int)$row['price']])
                        : $db->get_list_safe('SELECT * FROM hosting_packages WHERE whm_id=? AND id<>? AND status=1 AND price*?>? ORDER BY price ASC', [(int)$whm['id'], (int)$row['package_id'], (int)$row['month'], (int)$row['price']])) as $pkg): ?>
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

<script src="<?= vynx_url('/assets/js/service-intents.js') ?>"></script>
<script>
const hostingIntents = VynxServiceIntents({
    scope: 'hosting-<?= (int)$data_user['id'] ?>-<?= (int)$row['id'] ?>', csrf: csrf_token,
    statusUrl: <?= json_encode(vynx_url('/model/action/hosting')) ?>,
    statusData: { csrf_token: csrf_token, action: 'operation_status', param: <?= (int)$row['id'] ?> }
});
document.addEventListener('DOMContentLoaded', () => hostingIntents.recover());

function openHostingPanel() {
    <?php if ($isDemoHosting): ?>
    $.ajax({ url: <?= json_encode(vynx_url('/model/action/hosting')) ?>, type: 'POST', dataType: 'json',
        data: { csrf_token: csrf_token, param: <?= (int)$row['id'] ?>, action: 'cpanel' },
        success: response => {
            const fields = { addon: 'Tên miền bổ sung', subdomain: 'Tên miền con', cron: 'Cron', block: 'IP bị chặn' };
            const lines = Object.entries(response.settings || {}).map(([kind, entries]) =>
                (fields[kind] || kind) + ': ' + entries.map(entry => { try { return JSON.parse(entry).join(' · '); } catch (_) { return entry; } }).join('; '));
            Swal.fire({ title: <?= json_encode(vynx_presentation_label($db,'hosting_panel','Thông tin quản lý dịch vụ'),JSON_HEX_TAG|JSON_HEX_AMP) ?>, text: response.status === 'success'
                ? ((lines.join('\n') || 'Chưa có cấu hình bổ sung.') + '\nChưa có phiên kết nối cPanel; các thiết lập này chưa triển khai lên website qua nhà cung cấp.') : response.msg, icon: 'info' });
        },
        error: () => Swal.fire('Chưa tải được', <?= json_encode(vynx_presentation_label($db,'hosting_panel_error','Không đọc được thông tin dịch vụ.'),JSON_HEX_TAG|JSON_HEX_AMP) ?>, 'warning')
    });
    return;
    <?php endif; ?>
    const tab = window.open('about:blank', '_blank');
    if (tab) tab.opener = null;
    $.ajax({ url: <?= json_encode(vynx_url('/model/action/hosting')) ?>, type: 'POST', dataType: 'json',
        data: { csrf_token: csrf_token, param: <?= (int)$row['id'] ?>, action: 'cpanel' },
        success: function(response) {
            if (response.status === 'success' && response.url) {
                if (tab) tab.location.href = response.url;
                else location.href = response.url;
            } else { if (tab) tab.close(); Swal.fire('Chưa mở được cPanel', response.msg || 'Vui lòng thử lại sau.', 'warning'); }
        },
        error: function() { if (tab) tab.close(); Swal.fire('Chưa mở được cPanel', 'Không kết nối được nhà cung cấp.', 'warning'); }
    });
}

function renderHostingUsage(kind, data, usedField, limitField, divisor) {
    const label = $('#text-' + kind);
    const bar = $('#progress-' + kind);
    bar.css('width', '0%');
    if (!data || !Number.isFinite(Number(data[usedField])) || data[usedField] === null) {
        label.text('Chưa có dữ liệu từ nhà cung cấp'); return;
    }
    const used = Math.max(0, Number(data[usedField]) / divisor);
    const limit = Number(data[limitField]);
    if (data[limitField] === 'unlimited' || limit === 0) {
        label.text(used.toFixed(2) + ' MB / Không giới hạn'); return;
    }
    if (!Number.isFinite(limit) || limit < 0 || data[limitField] === null) {
        label.text(used.toFixed(2) + ' MB / Chưa rõ giới hạn'); return;
    }
    const max = limit / divisor;
    const percent = Math.max(0, Math.min(100, used / max * 100));
    bar.css('width', percent.toFixed(0) + '%');
    label.text(used.toFixed(2) + ' MB / ' + max.toFixed(2) + ' MB (' + percent.toFixed(0) + '%)');
}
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
            renderHostingUsage('disk', r.disk, 'megabytes_used', 'megabyte_limit', 1);
            renderHostingUsage('bandwidth', r.bandwidth, 'bytes_used', 'byte_limit', 1024 * 1024);
        } else {
            $('#text-disk, #text-bandwidth').text('Không tải được dữ liệu');
        }
    },
    error: function() {
        $('#text-disk, #text-bandwidth').text('Lỗi kết nối');
    }
});

// Hỏi xác nhận trước khi thực hiện thao tác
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
    if (action === 8) { // Phần bổ sung tên miền
        data.domain = $('#addonDomain').val().trim();
        if (!data.domain) return Swal.fire('Lỗi', 'Nhập tên miền addon', 'warning');
    }
    if (action === 9) { // Tên miền con
        data.subdomain = $('#subdomainName').val().trim();
        data.rootdomain = $('#rootDomain').val().trim();
        if (!data.subdomain) return Swal.fire('Lỗi', 'Nhập tên subdomain', 'warning');
    }
    if (action === 10) { // Tác vụ chạy theo lịch
        data.cronLink = $('#cronUrl').val().trim();
        data.cronTime = $('#cronMinute').val();
        if (!data.cronLink || !data.cronTime) return Swal.fire('Lỗi', 'Điền đầy đủ thông tin Cron', 'warning');
    }
    if (action === 13 || action === 14) { // Chặn hoặc bỏ chặn địa chỉ IP
        data.ip = $('#blockIP').val().trim();
        if (!data.ip) return Swal.fire('Lỗi', 'Nhập địa chỉ IP', 'warning');
    }

    delete data.csrf_token;
    hostingIntents.submit(String(action), <?= json_encode(vynx_url('/model/action/hosting')) ?>, data,
        () => { if (action === 7 || action === 6) location.href = <?= json_encode(vynx_url('/customer/history/hosting')) ?>; else location.reload(); });
}
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
