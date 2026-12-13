<?php
// VYNX-FEATURE: HOSTING_MANAGEMENT | Lịch sử chỉ lấy purchased_hosting có user_id của phiên; tách nhãn hết hạn theo end_date hiện tại.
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

$title = "Lịch sử Hosting - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], [10, 15, 20, 50, 100], true) ? (int)$_GET['limit'] : 15;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$from = ($page - 1) * $limit;

$status = isset($_GET['status']) ? Anti_xss($_GET['status']) : '';
$domain = isset($_GET['domain']) ? Anti_xss($_GET['domain']) : '';

$where = " `user_id` = '" . $data_user["id"] . "' ";
// VYNX-FEATURE: HOSTING_MANAGEMENT | Filter trạng thái/tên miền và phân trang là nhánh legacy SQL ghép; không chứng minh trạng thái WHM realtime.

if ($status === 'active') {
    $where .= " AND `status` = 'active' AND end_date>UNIX_TIMESTAMP() ";
} elseif ($status === 'expired') {
    $where .= " AND (`status` = 'expired' OR (`status`='active' AND end_date<=UNIX_TIMESTAMP())) ";
}

if ($domain) {
    $where .= " AND `domain_name` LIKE '%" . $db->escape($domain) . "%' ";
}

$list = $db->get_list("SELECT * FROM `purchased_hosting` WHERE $where ORDER BY `id` DESC LIMIT $from, $limit");
$total = $db->num_rows("SELECT id FROM `purchased_hosting` WHERE $where");
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page service-history-page hosting-history-page"><div class="container-fluid"><div class="row g-4">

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

        <main class="col-12" style="min-width:0">
            <?php require $__vynxRoot . '/frontend/components/hosting-demo-notice.php'; ?>
            <div class="history-card mb-4">
                <div class="history-header d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="fw-bold mb-1 text-white"><i class="bx bx-server me-2"></i>Hosting đã mua</h1>
                        <p class="text-white-50 mb-0">Quản lý và theo dõi các dịch vụ Hosting của bạn</p>
                    </div>
                </div>

                <form method="GET" class="toolbar-container">
                    <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center">
                        <div class="d-flex gap-2 align-items-center">
                            <span class="text-muted fw-semibold small">Hiển thị:</span>
                            <select name="limit" class="form-select form-select-sm w-auto" style="border-radius:8px;" onchange="this.form.submit()">
                                <option value="15" <?= $limit == 15 ? 'selected' : '' ?>>15</option>
                                <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
                                <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                            </select>

                            <select name="status" class="form-select form-select-sm w-auto" style="border-radius:8px;" onchange="this.form.submit()">
                                <option value="">Tất cả trạng thái</option>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Đã hết hạn</option>
                            </select>
                        </div>

                        <div class="input-group input-group-sm" style="max-width:300px;">
                            <span class="input-group-text bg-light border-end-0" style="border-radius:8px 0 0 8px;"><i class="bx bx-search"></i></span>
                            <input type="text" name="domain" value="<?= htmlspecialchars($domain) ?>" class="form-control border-start-0" style="border-radius:0 8px 8px 0;" placeholder="Nhập tên miền cần tìm...">
                            <button class="btn btn-primary ms-2" type="submit" style="border-radius:8px; display:none;">Tìm</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table premium-table">
                        <thead>
                            <tr>
                                <th>Dịch vụ</th>
                                <th>Mã đơn</th>
                                <th>Giá Tiền</th>
                                <th>Tên miền</th>
                                <th>IP</th>
                                <th>Đăng nhập</th>
                                <th>Chu kỳ</th>
                                <th>Ngày hết hạn</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="bx bx-server text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
                                            <h6 class="text-muted mt-3">Không có dịch vụ Hosting nào</h6>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($list as $order):
                                    $info_package = json_decode($order['info_package'], true);
                                    $active = $order['status'] === 'active' && (int)$order['end_date'] > time();
                                    $status_class = $active ? 'bg-light-success text-success border border-success-subtle' : 'bg-light-danger text-danger border border-danger-subtle';
                                    $status_text = $active ? 'Hoạt động' : ($order['status'] === 'suspended' ? 'Đã khóa' : 'Hết hạn');
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="service-icon-box"><i class="bx bx-server"></i></div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($info_package['name'] ?? 'Gói Hosting') ?></div>
                                                <?php if (vynx_hosting_is_demo($order)): ?><span class="badge bg-info text-dark ms-2"><?= htmlspecialchars(vynx_presentation_label($db,'internal_service','Khởi tạo nội bộ'),ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border">#<?= $order['order_id'] ?? $order['id'] ?></span></td>
                                        <td class="fw-semibold text-primary"><?= format_cash($order['price']) ?>đ</td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($order['domain_name']) ?></td>
                                        <td><?= htmlspecialchars($order['ip']) ?></td>
                                        <td>
                                            <div class="small">
                                                <span class="text-muted">User:</span> <span class="fw-semibold"><?= htmlspecialchars($order['username'] ?? 'N/A') ?></span><br>
                                                <span class="text-muted">Pass:</span> <span class="password-hidden text-dark">********</span>
                                                <button class="btn btn-sm btn-link p-0 ms-1 copy-password text-muted" data-clipboard-text="<?= htmlspecialchars($order['password'] ?? '') ?>"><i class="bx bx-copy"></i></button>
                                            </div>
                                        </td>
                                        <td><?= $order['month'] ?> Tháng</td>
                                        <td>
                                            <div class="small fw-semibold"><?= date('d/m/Y', $order['end_date']) ?></div>
                                            <div class="small text-muted"><?= date('H:i', $order['end_date']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge modern-badge <?= $status_class ?>"><?= $status_text ?></span>
                                        </td>
                                        <td class="text-end">
                                            <button onclick="location.href='/customer/history/hosting/dashboard/<?= $order['id'] ?>';" class="btn btn-primary text-white action-btn">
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
                    <?= pagination_client("/customer/history/hosting?limit=$limit&status=$status&domain=" . urlencode($domain) . "&", $from, $total, $limit) ?>
                </div>
            <?php endif; ?>

        </main>

    </div></div></div>
</div>

<script data-account-script>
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
