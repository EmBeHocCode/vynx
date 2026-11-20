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

$title = "Hóa đơn dịch vụ";
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], [10, 20, 50]) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$where = "`user_id` = '" . $data_user['id'] . "'";

$listInvoices = $db->get_list("SELECT * FROM `tbl_invoices` WHERE $where ORDER BY `id` DESC LIMIT $offset, $limit");

$total = $db->num_rows("SELECT id FROM `tbl_invoices` WHERE $where");
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page account-page invoice-page">
        <div class="container-fluid">
            <div class="row g-4">
                <?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/account/menu.php');?>

                <div class="col-lg-8 col-md-8">
                    <!-- Các thẻ thống kê hóa đơn -->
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
                    <div class="card shadow-sm border-0 dashboard-card" style="border-radius: 16px;">
                        <div class="card-header bg-white p-4" style="border-bottom: 1px solid #f1f5f9;">
                            <h5 class="fw-bold mb-0 text-dark">Hóa đơn dịch vụ</h5>
                        </div>
                        <div class="card-body p-0">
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
                                                Bạn chưa có hóa đơn dịch vụ nào.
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
                                    <?= pagination_client("/customer/invoice?", $offset, $total, $limit); ?>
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
