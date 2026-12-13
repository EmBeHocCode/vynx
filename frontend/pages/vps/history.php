<?php
/* VYNX-FEATURE: VPS_MANAGEMENT
 * Danh sách VPS của tài khoản; mở dashboard để xem và quản lý từng dịch vụ.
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

$title = "Lịch sử Cloud VPS - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

// Giữ tìm kiếm/lọc và phân trang trên server khi chuyển sang khung quản lý dịch vụ mới.
require_once $__vynxRoot . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$status = vynx_search_input($_GET, 'status');
if (!in_array($status, ['active', 'expired'], true)) $status = '';
$ip = vynx_search_input($_GET, 'ip');
$clauses = ['`user_id` = ?'];
$params = [(int)$data_user['id']];
vynx_search_text_filter($clauses, $params, ['CAST(`id` AS CHAR)', 'CAST(`vps_id` AS CHAR)', '`ip_address`', '`status`', 'CAST(`cpu` AS CHAR)', 'CAST(`ram` AS CHAR)', 'CAST(`disk` AS CHAR)'], $q);
if ($status !== '') {
    $clauses[] = '`status` = ?';
    $params[] = $status;
}
vynx_search_text_filter($clauses, $params, ['`ip_address`'], $ip);
$where = implode(' AND ', $clauses);
$total = $db->num_rows_safe('SELECT id FROM `tbl_cloudvps` WHERE ' . $where, $params);
$paging = vynx_search_paging($_GET, $total, [10, 15, 20, 25, 50, 100], 15);
$limit = $paging['limit'];
$page = $paging['page'];
$from = $paging['offset'];
$filterUrl = vynx_search_url('/customer/history/vps', ['q' => $q, 'limit' => $limit, 'status' => $status, 'ip' => $ip]);
$list = $db->get_list_safe('SELECT * FROM `tbl_cloudvps` WHERE ' . $where . ' ORDER BY `id` DESC LIMIT ?,?', array_merge($params, [$from, $limit]));
$queuedOrders=[];
if ($db->get_row_safe("SHOW TABLES LIKE 'vps_order_queue'")) {
    $queuedOrders=$db->get_list_safe("SELECT c.invoice_id,c.amount,q.status,q.created_at FROM vps_order_queue q
        JOIN vps_checkout c ON c.operation_key=q.operation_key WHERE c.user_id=? AND q.status IN ('pending','dispatching','review')
        AND c.status NOT IN ('paid','refunded') ORDER BY q.created_at DESC LIMIT 20",[(int)$data_user['id']]);
}

// Lấy danh sách tên OS và Package để hiển thị cho đẹp
$vpsApi = new TdhostAPI();
$os_data = $vpsApi->getOsList();
$pkg_data = $vpsApi->getProducts('vps');

$os_map = [];
if (isset($os_data['error']) && $os_data['error'] == 0 && isset($os_data['data']['os-vps'])) {
    foreach ($os_data['data']['os-vps'] as $os) {
        $os_map[$os['os-id']] = $os['os-name'];
    }
}

$pkg_map = [];
if (isset($pkg_data['error']) && $pkg_data['error'] == 0 && isset($pkg_data['data'])) {
    foreach ($pkg_data['data'] as $pkg) {
        $pkg_map[$pkg['id']] = $pkg['name'];
    }
}
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page service-history-page vps-history-page">
        <?php if ($queuedOrders): ?>
        <section class="mb-4" aria-labelledby="pending-vps-title">
            <h2 id="pending-vps-title" class="fs-18">Đơn đang chờ cấp phát</h2>
            <div class="table-responsive"><table class="table"><thead><tr><th>Hóa đơn</th><th>Tiền đang giữ</th><th>Ngày tạo</th><th>Trạng thái</th></tr></thead><tbody>
            <?php foreach ($queuedOrders as $queued): ?>
                <tr><td>#<?= (int)$queued['invoice_id'] ?></td><td><?= number_format((float)$queued['amount'],0,',','.') ?>đ</td><td><?= htmlspecialchars($queued['created_at'],ENT_QUOTES,'UTF-8') ?></td>
                    <td><?= $queued['status']==='pending'?'Chờ duyệt cấp phát':($queued['status']==='dispatching'?'Đang cấp phát':'Cần đối soát; không thanh toán lại') ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </section>
        <?php endif; ?>

        <style data-account-view-style>
            .history-card {
                border-radius: 16px;
                border: 1px solid rgba(0, 0, 0, 0.05);
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
                background: #fff;
                overflow: hidden;
            }
            .history-header {
                background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
                padding: 30px 25px 40px 25px;
                color: white;
                position: relative;
                border-radius: 16px 16px 0 0;
            }
            .history-header::after {
                content: '';
                position: absolute;
                bottom: 0; left: 0; right: 0;
                height: 30px;
                background: linear-gradient(to top, #f8fafc, transparent);
            }
            .premium-table {
                margin-bottom: 0;
            }
            .premium-table thead th {
                background: #f8fafc;
                color: #475569;
                font-weight: 600;
                text-transform: uppercase;
                font-size: 0.75rem;
                letter-spacing: 0.5px;
                padding: 15px 20px;
                border-bottom: 1px solid #e2e8f0;
                white-space: nowrap;
            }
            .premium-table tbody td {
                padding: 15px 20px;
                vertical-align: middle;
                color: #334155;
                border-bottom: 1px dashed #e2e8f0;
                font-size: 0.9rem;
            }
            .premium-table tbody tr:last-child td {
                border-bottom: none;
            }
            .premium-table tbody tr:hover {
                background-color: #f1f5f9;
            }
            .action-btn {
                border-radius: 8px;
                padding: 6px 12px;
                font-weight: 600;
                font-size: 0.8rem;
                transition: all 0.2s ease;
                background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
                border: none;
            }
            .action-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(4, 169, 245, 0.3);
                color: #fff;
            }
            .toolbar-container {
                background: #fff;
                border-radius: 12px;
                padding: 15px;
                border: 1px solid rgba(0,0,0,0.05);
                box-shadow: 0 2px 10px rgba(0,0,0,0.02);
                margin: -25px 25px 25px 25px;
                position: relative;
                z-index: 10;
            }
            .service-icon-box {
                width: 40px;
                height: 40px;
                border-radius: 10px;
                background: rgba(4, 169, 245, 0.1);
                color: #04a9f5;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.25rem;
                margin-right: 12px;
            }
            .modern-badge {
                padding: 6px 12px;
                border-radius: 6px;
                font-weight: 600;
                font-size: 0.75rem;
            }
        </style>

        <main>
            <div class="history-card mb-4">
                <div class="history-header d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="fw-bold mb-1 text-white"><i class="bx bx-cloud me-2"></i>Cloud VPS đã mua</h1>
                        <p class="text-white-50 mb-0">Quản lý và theo dõi các dịch vụ VPS của bạn</p>
                    </div>
                </div>

                <form method="GET" class="toolbar-container">
                    <div class="input-group mb-3">
                        <input type="search" name="q" class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Mã VPS, IP, cấu hình hoặc trạng thái" aria-label="Tìm VPS">
                        <button type="submit" class="btn btn-primary" title="Tìm kiếm" aria-label="Tìm kiếm"><i class="ri-search-line" aria-hidden="true"></i></button>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center">
                        <div class="d-flex gap-2 align-items-center">
                            <span class="text-muted fw-semibold small">Hiển thị:</span>
                            <select name="limit" class="form-select form-select-sm w-auto" style="border-radius:8px;" onchange="this.form.submit()">
                                <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                                <option value="15" <?= $limit == 15 ? 'selected' : '' ?>>15</option>
                                <option value="20" <?= $limit == 20 ? 'selected' : '' ?>>20</option>
                                <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
                                <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
                            </select>

                            <select name="status" class="form-select form-select-sm w-auto" style="border-radius:8px;" onchange="this.form.submit()">
                                <option value="">Tất cả trạng thái</option>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Đã hết hạn</option>
                            </select>
                        </div>

                        <div class="input-group input-group-sm" style="max-width:300px;">
                            <span class="input-group-text bg-light border-end-0" style="border-radius:8px 0 0 8px;"><i class="bx bx-search"></i></span>
                            <input type="text" name="ip" value="<?= htmlspecialchars($ip) ?>" class="form-control border-start-0" style="border-radius:0 8px 8px 0;" placeholder="Nhập IP cần tìm...">
                            <button class="btn btn-primary ms-2" type="submit" style="border-radius:8px; display:none;">Tìm</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table premium-table">
                        <thead>
                            <tr>
                                <th>Gói VPS</th>
                                <th>Hệ Điều Hành</th>
                                <th>Địa chỉ IP</th>
                                <th>Đăng nhập</th>
                                <th>Ngày đăng ký</th>
                                <th>Ngày hết hạn</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="bx bx-cloud text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
                                            <h6 class="text-muted mt-3">Không có dịch vụ Cloud VPS nào</h6>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($list as $vps):
                                    $status_class = $vps['status'] == 'active' ? 'bg-light-success text-success border border-success-subtle' : ($vps['status'] == 'pending' ? 'bg-light-warning text-warning border border-warning-subtle' : 'bg-light-danger text-danger border border-danger-subtle');
                                    $status_text = strtoupper($vps['status']);
                                    $pkg_name = isset($pkg_map[$vps['package_id']]) ? $pkg_map[$vps['package_id']] : 'Unknown Package';
                                    $os_name = isset($os_map[$vps['os_id']]) ? $os_map[$vps['os_id']] : 'Unknown OS';
                                    $decrypted_pwd = decryptAES($vps['password']);
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="service-icon-box"><i class="bx bx-cloud"></i></div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($pkg_name) ?></div>
                                                <?php if (($vps['provider'] ?? 'live') === 'demo'): ?><small class="text-warning ms-2">Chưa có kết nối SSH/RDP</small><?php endif; ?>
                                            </div>
                                        </td>
                                        <td><div class="badge bg-light text-dark border"><i class="bx bx-layer me-1"></i><?= htmlspecialchars($os_name) ?></div></td>
                                        <td class="fw-semibold text-primary"><?= htmlspecialchars($vps['ip_address'] ? $vps['ip_address'] : 'Đang cấp phát...') ?></td>
                                        <td>
                                            <div class="small">
                                                <span class="text-muted">User:</span> <span class="fw-semibold">root</span><br>
                                                <span class="text-muted">Pass:</span> <span class="password-hidden text-dark">********</span>
                                                <button class="btn btn-sm btn-link p-0 ms-1 copy-password text-muted" data-clipboard-text="<?= htmlspecialchars($decrypted_pwd) ?>"><i class="bx bx-copy"></i></button>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= date('d/m/Y', $vps['start_date']) ?></div>
                                            <div class="small text-muted"><?= date('H:i', $vps['start_date']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= date('d/m/Y', $vps['end_date']) ?></div>
                                            <div class="small text-muted"><?= date('H:i', $vps['end_date']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge modern-badge <?= $status_class ?>"><?= $status_text ?></span>
                                        </td>
                                        <td class="text-end">
                                            <button onclick="location.href='/customer/history/vps/dashboard/<?= $vps['id'] ?>';" class="btn btn-primary text-white action-btn">
                                                <i class="bx bx-cog me-1"></i> Quản lý
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($total > $limit): ?>
                <div class="d-flex justify-content-end mt-3 mb-4">
                    <?= pagination_client($filterUrl, $from, $total, $limit) ?>
                </div>
            <?php endif; ?>

        </main>

    </div>
</div>

<script data-console-script>
window.VynxAccount.ready(function () {
    document.querySelectorAll(".copy-password").forEach(btn => {
        btn.addEventListener("click", function () {
            const text = this.getAttribute("data-clipboard-text");
            if (text) {
                navigator.clipboard.writeText(text).then(() => {
                    showMessage("Đã copy mật khẩu!", "success");
                });
            }
        });
    });
});
</script>

<?php
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php');
?>
