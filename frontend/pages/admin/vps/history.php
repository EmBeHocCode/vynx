<?php
require_once dirname(__DIR__, 4) . '/frontend/layouts/admin/header.php';
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/search_filters.php');
require_once dirname(__DIR__, 4) . '/backend/services/vps_health.php';
$username = vynx_search_input($_GET, 'username');
$status = vynx_search_input($_GET, 'status');
$ip = vynx_search_input($_GET, 'ip');
$q = vynx_search_input($_GET, 'q');
$clauses = ['`id` > 0'];
$params = [];
vynx_search_user_filter($clauses, $params, 'tbl_cloudvps.user_id', $username);
vynx_search_text_filter($clauses, $params, ['`ip_address`'], $ip);
$queryClauses = [];
vynx_search_text_filter($queryClauses, $params, ['CAST(`id` AS CHAR)', 'CAST(`vps_id` AS CHAR)', '`ip_address`', '`status`'], $q);
vynx_search_user_filter($queryClauses, $params, 'tbl_cloudvps.user_id', $q);
if ($queryClauses) $clauses[] = '(' . implode(' OR ', $queryClauses) . ')';
if ($status !== '') {
    if (in_array($status, ['pending', 'active', 'suspended', 'expired'], true)) {
        $clauses[] = '`status` = ?';
        $params[] = $status;
    } else {
        $clauses[] = '0=1';
    }
}
$healthValue = $_GET['health'] ?? '';
$health = is_string($healthValue) ? $healthValue : '';
$healthFilter = vynx_vps_health_filter($healthValue, time());
$healthInvalid = $healthValue !== '' && !$healthFilter;
if ($healthFilter) {
    $clauses[] = '(' . $healthFilter['sql'] . ')';
    array_push($params, ...$healthFilter['params']);
} elseif ($healthInvalid) {
    $clauses[] = '0=1';
    $health = '';
}
$where = implode(' AND ', $clauses);
$total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM `tbl_cloudvps` WHERE $where", $params)['total'] ?? 0);
$paging = vynx_search_paging($_GET, $total, [20], 20);
$limit = $paging['limit'];
$page = $paging['page'];
$from = $paging['offset'];
$searchUrl = htmlspecialchars(vynx_search_url('/cpanel/vps/history', compact('username', 'status', 'ip', 'q', 'health')), ENT_QUOTES, 'UTF-8');
$listOrder = $db->get_list_safe("SELECT * FROM `tbl_cloudvps` WHERE $where ORDER BY id DESC LIMIT $from,$limit", $params);
$historyHealth = vynx_vps_health_report($db, $data_user);
$total_vps_active = $historyHealth['counts']['active'] ?? null;
$total_vps_expired = $historyHealth['counts']['expired'] ?? null;
$total_vps_suspended = $historyHealth['counts']['attention'] ?? null;

$vpsApi = new TdhostAPI();
$pkg_data = $vpsApi->getProducts('vps');
$pkg_map = [];
if (isset($pkg_data['error']) && $pkg_data['error'] == 0 && isset($pkg_data['data'])) {
    foreach ($pkg_data['data'] as $pkg) {
        $pkg_map[$pkg['id']] = $pkg['name'];
    }
}
?>
<main id="main-container">
    <div class="content">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-name fw-semibold fs-18 mb-0"><i class="fa fa-server text-primary me-2"></i>Lịch sử mua Cloud VPS</h1>
        </div>
        
        <!-- Các thẻ thống kê -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="block block-rounded block-link-pop border-start border-success border-4 mb-0 shadow-sm">
                    <div class="block-content block-content-full d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="fs-sm fw-semibold text-uppercase text-muted">Đang hoạt động · VPS thật</div>
                            <div class="fs-1 fw-bold text-dark mt-1"><?= $total_vps_active ?? '--' ?></div>
                        </div>
                        <div class="vps-stat-icon bg-success-light text-success">
                            <i class="fa fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="block block-rounded block-link-pop border-start border-danger border-4 mb-0 shadow-sm">
                    <div class="block-content block-content-full d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="fs-sm fw-semibold text-uppercase text-muted">Hết hạn · VPS thật</div>
                            <div class="fs-1 fw-bold text-dark mt-1"><?= $total_vps_expired ?? '--' ?></div>
                        </div>
                        <div class="vps-stat-icon bg-danger-light text-danger">
                            <i class="fa fa-times-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="block block-rounded block-link-pop border-start border-warning border-4 mb-0 shadow-sm">
                    <div class="block-content block-content-full d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="fs-sm fw-semibold text-uppercase text-muted">Cần chú ý · VPS thật</div>
                            <div class="fs-1 fw-bold text-dark mt-1"><?= $total_vps_suspended ?? '--' ?></div>
                        </div>
                        <div class="vps-stat-icon bg-warning-light text-warning">
                            <i class="fa fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vùng tìm kiếm và bộ lọc -->
        <div class="block block-rounded mb-4 shadow-sm border">
            <div class="block-content block-content-full bg-body-light">
                <form action="" method="GET">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <input class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" name="q" placeholder="ID, mã VPS, IP, khách hàng, trạng thái">
                        </div>
                    </div>
                    <div class="row g-3 align-items-center">
                        <div class="col-12">
                            <label class="form-label" for="vps-health-filter">Theo dõi dịch vụ</label>
                            <select class="form-select" id="vps-health-filter" name="health">
                                <option value="">Tất cả dịch vụ</option>
                                <?php foreach (vynx_vps_health_filters(time()) as $healthKey => $option): ?>
                                    <option value="<?= $healthKey ?>" <?= $health === $healthKey ? 'selected' : '' ?>><?= htmlspecialchars($option['label'], ENT_QUOTES, 'UTF-8') ?> · VPS thật</option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($healthInvalid): ?><p class="text-danger mt-2" role="alert">Bộ lọc dịch vụ không hợp lệ. Vui lòng chọn lại.</p><?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-user"></i></span>
                                <input class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" name="username" placeholder="Tên khách hàng...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-network-wired"></i></span>
                                <input class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($ip, ENT_QUOTES, 'UTF-8') ?>" name="ip" placeholder="IP Address...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-filter"></i></span>
                                <select name="status" class="form-select border-start-0 ps-0">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="pending" <?= $status == 'pending' ? 'selected' : '' ?>>Khởi tạo</option>
                                    <option value="active" <?= $status == 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                    <option value="suspended" <?= $status == 'suspended' ? 'selected' : '' ?>>Tạm dừng</option>
                                    <option value="expired" <?= $status == 'expired' ? 'selected' : '' ?>>Hết hạn</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100"><i class="fa fa-search me-1"></i> Tìm kiếm</button>
                            <a class="btn btn-alt-secondary w-100 vynx-filter-reset" href="/cpanel/vps/history"><i class="ri-filter-off-line me-1"></i> Bỏ lọc</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Khối danh sách dữ liệu -->
        <div class="block block-rounded shadow-sm border">
            <div class="block-header block-header-default border-bottom p-3">
                <h3 class="block-title fw-bold text-dark"><i class="fa fa-list me-2 text-primary"></i>DANH SÁCH CLOUD VPS</h3>
            </div>
            <div class="block-content p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-vcenter mb-0">
                        <thead class="bg-body-dark">
                            <tr>
                                <th class="text-center" style="width: 50px;">#</th>
                                <th>Khách hàng</th>
                                <th>Dịch vụ</th>
                                <th>Cấu hình</th>
                                <th>Trạng thái</th>
                                <th>Mật khẩu</th>
                                <th class="text-center" style="width: 150px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($listOrder)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fa fa-server fa-3x opacity-25 mb-2 d-block"></i>
                                        Không tìm thấy lịch sử Cloud VPS nào.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php
                                $index = $from + 1;
                                foreach ($listOrder as $row) :
                                    $pkg_name = isset($pkg_map[$row['package_id']]) ? $pkg_map[$row['package_id']] : 'Gói VPS';
                                ?>
                                    <tr>
                                        <td class="text-center fw-semibold text-muted"><?= $index++ ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle-sm bg-primary-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; border-radius: 50%;">
                                                    <i class="fa fa-user"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark"><?= htmlspecialchars(getRowRealtime('users', $row['user_id'], 'username')) ?></span>
                                                    <div class="text-muted fs-xs">ID Khách: #<?= $row['user_id'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div><span class="badge bg-primary-light text-primary fw-bold"><?= htmlspecialchars($pkg_name) ?></span></div>
                                                <?php if (($row['provider'] ?? 'live') === 'demo'): ?><span class="text-warning">Khởi tạo nội bộ</span><?php endif; ?>
                                                <div class="text-dark fw-bold"><i class="fa fa-network-wired text-muted me-1"></i><?= htmlspecialchars($row['ip_address']) ?></div>
                                                <div class="fs-xs text-muted mt-1">
                                                    <div><span class="text-success"><i class="fa fa-calendar-plus me-1"></i>Đăng ký:</span> <?= date('H:i d-m-Y', $row['start_date']) ?></div>
                                                    <div><span class="text-danger"><i class="fa fa-calendar-times me-1"></i>Hết hạn:</span> <?= date('H:i d-m-Y', $row['end_date']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div><span class="badge bg-light text-dark border"><i class="fa fa-microchip text-info me-1"></i><?= $row['cpu'] ?> vCPU</span></div>
                                                <div><span class="badge bg-light text-dark border"><i class="fa fa-memory text-warning me-1"></i><?= $row['ram'] ?> GB RAM</span></div>
                                                <div><span class="badge bg-light text-dark border"><i class="fa fa-hdd text-primary me-1"></i><?= $row['disk'] ?> GB SSD</span></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] == 'active'): ?>
                                                <span class="badge bg-success-light text-success px-2.5 py-1.5"><i class="fa fa-check-circle me-1"></i>Hoạt động</span>
                                            <?php elseif ($row['status'] == 'expired'): ?>
                                                <span class="badge bg-danger-light text-danger px-2.5 py-1.5"><i class="fa fa-times-circle me-1"></i>Hết hạn</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-light text-warning px-2.5 py-1.5"><i class="fa fa-exclamation-triangle me-1"></i><?= strtoupper($row['status']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm" style="max-width: 155px; border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;">
                                                <input type="password" class="form-control border-0 bg-white text-center px-1 fw-bold vps-pw-input" value="<?= htmlspecialchars(decryptAES($row['password'])) ?>" readonly style="font-size: 0.85rem; letter-spacing: 0.5px;">
                                                <button class="btn btn-link text-muted border-0 btn-toggle-pw px-2" type="button" style="text-decoration: none; background: var(--surface-hover); border-left: 1px solid var(--border) !important;"><i class="fa fa-eye"></i></button>
                                                <button class="btn btn-link text-muted border-0 btn-copy-pw px-2" data-pw="<?= htmlspecialchars(decryptAES($row['password'])) ?>" type="button" style="text-decoration: none; background: var(--surface-hover); border-left: 1px solid var(--border) !important;"><i class="fa fa-copy"></i></button>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <a href="<?= htmlspecialchars(vynx_url('/cpanel/vps/history/edit/'.(int)$row['id']),ENT_QUOTES,'UTF-8') ?>" class="btn btn-primary btn-sm" title="Sửa thông tin VPS" aria-label="Sửa thông tin VPS"><i class="ri-edit-line" aria-hidden="true"></i></a>
                                                <?php if ($row['status'] == 'active'): ?>
                                                    <button type="button" class="btn btn-warning btn-sm d-inline-flex align-items-center justify-content-center" onclick="adminVpsAction('suspend', <?= $row['id'] ?>)" title="Khóa (Suspend)" style="width: 32px; height: 32px; padding: 0;">
                                                        <i class="fa fa-pause-circle"></i>
                                                    </button>
                                                <?php elseif ($row['status'] == 'suspended'): ?>
                                                    <button type="button" class="btn btn-success btn-sm d-inline-flex align-items-center justify-content-center" onclick="adminVpsAction('unsuspend', <?= $row['id'] ?>)" title="Mở khóa (Unsuspend)" style="width: 32px; height: 32px; padding: 0;">
                                                        <i class="fa fa-play-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center" onclick="adminVpsAction('delete', <?= $row['id'] ?>)" title="Xóa (Terminate)" style="width: 32px; height: 32px; padding: 0;">
                                                    <i class="fa fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Điều khiển phân trang -->
                <div class="p-3 d-flex justify-content-center border-top">
                    <?php
                    if ($total > $limit) {
                        echo pagination($searchUrl, $from, $total, $limit);
                    } ?>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
/* Các kiểu hỗ trợ riêng cho giao diện */
.bg-success-light {
    background-color: rgba(40, 199, 111, 0.1) !important;
    color: #28c76f !important;
}
.bg-danger-light {
    background-color: rgba(234, 84, 85, 0.1) !important;
    color: #ea5455 !important;
}
.bg-warning-light {
    background-color: rgba(255, 159, 67, 0.1) !important;
    color: #ff9f43 !important;
}
.bg-primary-light {
    background-color: rgba(4, 169, 245, 0.1) !important;
    color: #04a9f5 !important;
}
.vps-stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.table-vcenter td, .table-vcenter th {
    vertical-align: middle !important;
}
</style>

<script>
// Bật/tắt hiển thị mật khẩu
$(document).on('click', '.btn-toggle-pw', function() {
    let input = $(this).siblings('.vps-pw-input');
    let icon = $(this).find('i');
    if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        icon.removeClass('fa-eye').addClass('fa-eye-slash');
    } else {
        input.attr('type', 'password');
        icon.removeClass('fa-eye-slash').addClass('fa-eye');
    }
});

// Sao chép mật khẩu
$(document).on('click', '.btn-copy-pw', function() {
    let pw = $(this).data('pw');
    navigator.clipboard.writeText(pw).then(() => {
        showMessage('Đã sao chép mật khẩu vps thành công!', 'success');
    }).catch(err => {
        // Cách sao chép dự phòng khi không dùng HTTPS hoặc trình duyệt không hỗ trợ API mới
        let tempInput = $('<input>');
        $('body').append(tempInput);
        tempInput.val(pw).select();
        document.execCommand('copy');
        tempInput.remove();
        showMessage('Đã sao chép mật khẩu vps thành công!', 'success');
    });
});

function adminVpsAction(action, id) {
    let title = action === 'delete' ? 'Xác nhận xóa VPS?' : (action === 'suspend' ? 'Khóa VPS này?' : 'Mở khóa VPS này?');
    let text = action === 'delete' ? 'Dữ liệu sẽ bị xóa hoàn toàn khỏi hệ thống và nhà cung cấp!' : 'Trạng thái sẽ được cập nhật lên máy chủ thật.';
    
    Swal.fire({
        title: title,
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({title: 'Đang xử lý...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
            
            $.ajax({
                url: '/model/admin/action/vps',
                type: 'POST',
                dataType: 'json',
                data: {
                    id: id,
                    csrf_token: <?= json_encode($_SESSION['csrf_token'] ?? '') ?>,
                    action: action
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
</script>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
