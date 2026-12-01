<?php
/*
 * VYNX-FEATURE: SERVICE_INVOICES | Hóa đơn dịch vụ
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

$title = "Lịch sử thanh toán dịch vụ";
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

// Giữ bộ lọc đang chạy trên server: tìm bằng tham số, luôn giới hạn theo chủ tài khoản.
require_once $__vynxRoot . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$clauses = ['`user_id` = ?'];
$params = [(int)$data_user['id']];
$hasOrderFilter = array_key_exists('order', $_GET);
$orderFilter = is_string($_GET['order'] ?? null) ? $_GET['order'] : '';
if ($hasOrderFilter) {
    if (preg_match('/^[a-f0-9]{32}$/D', $orderFilter)
        && $db->get_row_safe("SHOW TABLES LIKE 'commerce_orders'")
        && $db->get_row_safe("SHOW TABLES LIKE 'commerce_fulfillments'")) {
        $clauses[] = '`id` IN (SELECT f.invoice_id FROM commerce_fulfillments f INNER JOIN commerce_orders o ON o.id=f.order_id WHERE o.public_id=? AND o.user_id=? AND f.invoice_id IS NOT NULL)';
        $params[] = $orderFilter;
        $params[] = (int)$data_user['id'];
    } else {
        $clauses[] = '0=1';
    }
}
vynx_search_text_filter($clauses, $params, ["CONCAT('#INV-', `id`)", '`description`', '`status`', 'CAST(`amount` AS CHAR)', 'CAST(`created_at` AS CHAR)'], $q);
$where = implode(' AND ', $clauses);
$total = $db->num_rows_safe('SELECT id FROM `tbl_invoices` WHERE ' . $where, $params);
$paging = vynx_search_paging($_GET, $total, [10, 20, 50], 10);
$limit = $paging['limit'];
$page = $paging['page'];
$offset = $paging['offset'];
$filterUrl = vynx_search_url('/customer/invoice', ['q' => $q, 'limit' => $limit, 'order' => $hasOrderFilter ? $orderFilter : null]);
$resetUrl = vynx_search_url('/customer/invoice', ['order' => $hasOrderFilter ? $orderFilter : null]);
$listInvoices = $db->get_list_safe('SELECT * FROM `tbl_invoices` WHERE ' . $where . ' ORDER BY `id` DESC LIMIT ?,?', array_merge($params, [$offset, $limit]));
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page service-history-page invoice-page">
        <div class="container-fluid">
            <div class="row g-4">
                <div class="col-12">
                    <header class="service-page-heading"><h1>Lịch sử thanh toán dịch vụ</h1><p>Các khoản ghi nhận cho việc mua, gia hạn và nâng cấp dịch vụ của bạn.</p><?php if ($hasOrderFilter): ?><a href="<?= htmlspecialchars(vynx_url('/customer/invoice'), ENT_QUOTES, 'UTF-8') ?>">Tất cả khoản thanh toán dịch vụ</a><?php endif; ?></header>
                    <!-- Các thẻ thống kê hóa đơn -->
                    <?php if (!$hasOrderFilter): ?>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4 col-sm-6">
                            <?php
                            $total_spent = $db->get_row("SELECT SUM(`amount`) as total FROM `tbl_invoices` WHERE `user_id` = '{$data_user['id']}' AND `status` = 'paid'")['total'] ?? 0;
                            ?>
                            <div class="card border-0 shadow-sm ticket-stat-card">
                                <div class="card-body d-flex align-items-center p-3">
                                    <div class="ticket-stat-icon text-danger" style="background-color: rgba(234, 84, 85, 0.08) !important;">
                                        <i class="bx bx-dollar-circle"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="text-muted mb-1" style="font-size: 0.75rem; font-weight: 600; letter-spacing: 0.5px;">TỔNG ĐÃ THANH TOÁN</h6>
                                        <h4 class="fw-bold mb-0 text-dark"><?= format_cash($total_spent) ?>đ</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <?php
                            $paid_count = $db->num_rows("SELECT id FROM `tbl_invoices` WHERE `user_id` = '{$data_user['id']}' AND `status` = 'paid'");
                            ?>
                            <div class="card border-0 shadow-sm ticket-stat-card">
                                <div class="card-body d-flex align-items-center p-3">
                                    <div class="ticket-stat-icon text-success" style="background-color: rgba(40, 199, 111, 0.08) !important;">
                                        <i class="bx bx-check-circle"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="text-muted mb-1" style="font-size: 0.75rem; font-weight: 600; letter-spacing: 0.5px;">ĐÃ THANH TOÁN</h6>
                                        <h4 class="fw-bold mb-0 text-dark"><?= $paid_count ?> HĐ</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-12">
                            <?php
                            $unpaid_count = $db->num_rows("SELECT id FROM `tbl_invoices` WHERE `user_id` = '{$data_user['id']}' AND `status` = 'unpaid'");
                            ?>
                            <div class="card border-0 shadow-sm ticket-stat-card">
                                <div class="card-body d-flex align-items-center p-3">
                                    <div class="ticket-stat-icon text-warning" style="background-color: rgba(255, 159, 67, 0.08) !important;">
                                        <i class="bx bx-time-five"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="text-muted mb-1" style="font-size: 0.75rem; font-weight: 600; letter-spacing: 0.5px;">CHỜ THANH TOÁN</h6>
                                        <h4 class="fw-bold mb-0 text-dark"><?= $unpaid_count ?> HĐ</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Thẻ danh sách hóa đơn -->
                    <?php endif; ?>
                    <div class="card shadow-sm border-0 dashboard-card" style="border-radius: 16px;">
                        <div class="card-header bg-white p-4" style="border-bottom: 1px solid #f1f5f9;">
                            <h5 class="fw-bold mb-0 text-dark">Các khoản thanh toán dịch vụ</h5>
                        </div>
                        <div class="card-body p-0">
                            <form method="get" action="<?= htmlspecialchars(vynx_url('/customer/invoice'), ENT_QUOTES, 'UTF-8') ?>" class="d-flex flex-wrap gap-2 p-3 border-bottom" role="search">
                                <input type="hidden" name="limit" value="<?= $limit ?>">
                                <?php if ($hasOrderFilter): ?><input type="hidden" name="order" value="<?= htmlspecialchars($orderFilter, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php endif; ?>
                                <div class="flex-grow-1" style="min-width:0; flex-basis:180px;">
                                    <label for="invoice-search" class="visually-hidden">Tìm khoản thanh toán dịch vụ</label>
                                    <input id="invoice-search" name="q" type="search" class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Mã, nội dung hoặc trạng thái thanh toán">
                                </div>
                                <button type="submit" class="btn btn-primary flex-shrink-0" title="Tìm kiếm" aria-label="Tìm kiếm"><i class="ri-search-line" aria-hidden="true"></i></button>
                                <a href="<?= htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary flex-shrink-0" title="Xóa từ khóa tìm kiếm" aria-label="Xóa từ khóa tìm kiếm"><i class="ri-refresh-line" aria-hidden="true"></i></a>
                            </form>
                            <div class="table-responsive">
                                <table class="table align-middle table-premium mb-0">
                                    <thead>
                                        <tr>
                                            <th>Mã hóa đơn</th>
                                            <th>Nội dung</th>
                                            <th>Số tiền</th>
                                            <th>Trạng thái</th>
                                            <th>Thời gian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($listInvoices)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="bx bx-receipt fs-1 opacity-25 mb-2 d-block"></i>
                                                <?= $hasOrderFilter ? 'Chưa có khoản thanh toán dịch vụ được ghi nhận cho đơn này.' : ($q !== '' ? 'Không có khoản thanh toán phù hợp.' : 'Bạn chưa có khoản thanh toán dịch vụ nào được ghi nhận.') ?>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($listInvoices as $inv): ?>
                                            <tr>
                                                <td class="fw-bold text-secondary">#INV-<?= $inv['id'] ?></td>
                                                <td class="text-dark fw-medium"><?= htmlspecialchars($inv['description']) ?></td>
                                                <td class="fw-bold text-danger"><?= format_cash($inv['amount']) ?>đ</td>
                                                <td>
                                                    <?php if ($inv['status'] == 'paid'): ?>
                                                        <span class="badge badge-soft-success px-2.5 py-1.5 rounded">Đã thanh toán</span>
                                                    <?php elseif ($inv['status'] == 'unpaid'): ?>
                                                        <span class="badge badge-soft-warning px-2.5 py-1.5 rounded">Chờ thanh toán</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-soft-secondary px-2.5 py-1.5 rounded">Đã hủy</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-muted"><?= htmlspecialchars($inv['created_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php if ($total > $limit): ?>
                                <div class="p-4 d-flex justify-content-end" style="border-top: 1px solid #f1f5f9;">
                                    <?= pagination_client($filterUrl, $offset, $total, $limit); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php');
?>
