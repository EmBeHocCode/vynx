<?php
/* VYNX-FEATURE: CRONJOB_MANAGEMENT
 * Danh sách Cronjob đã mua của tài khoản; trạng thái và log phụ thuộc dữ liệu thực tế.
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!$user) {
    new Redirect('/');
    exit;
}

$sotin1trang = 10;
if (isset($_GET['page'])) {
    $page = max(1, (int)$_GET['page']);
} else {
    $page = 1;
}

$from = ($page - 1) * $sotin1trang;
$where = " `user_id` = '{$data_user['id']}' ";
$order_by = "ORDER BY id DESC";

$listCronjobs = $db->get_list("SELECT * FROM `tbl_cronjobs` WHERE $where $order_by LIMIT $from,$sotin1trang ");

$title = "Quản lý Cronjob - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>
<div class="pc-container">
    <div class="pc-content vynx-page service-history-page cronjob-history-page">
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="fw-bold mb-1">Quản lý Cronjob</h4>
                    <ul class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/">Trang Chủ</a></li>
                        <li class="breadcrumb-item active">Danh sách Cronjob</li>
                    </ul>
                </div>
                <div>
                    <a href="/cronjob" class="btn btn-primary"><i class="fa fa-plus-circle me-1"></i> Đăng ký mới</a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Mã Cronjob</th>
                                        <th>URL</th>
                                        <th>Expression</th>
                                        <th>Ngày tạo</th>
                                        <th>Hết hạn</th>
                                        <th>Trạng thái</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($listCronjobs)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Bạn chưa có Cronjob nào.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($listCronjobs as $row): ?>
                                            <tr>
                                                <td><span class="badge bg-light text-dark fw-bold border">#<?= $row['trans_id'] ?></span></td>
                                                <td>
                                                    <div style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($row['url']) ?>">
                                                        <span class="badge bg-secondary me-1"><?= $row['method'] ?></span>
                                                        <?= htmlspecialchars($row['url']) ?>
                                                    </div>
                                                </td>
                                                <td><code><?= $row['cron_expression'] ?></code></td>
                                                <td><?= date('d/m/Y H:i', $row['start_date']) ?></td>
                                                <td>
                                                    <?php if(time() > $row['end_date']): ?>
                                                        <span class="text-danger fw-bold"><?= date('d/m/Y H:i', $row['end_date']) ?></span>
                                                    <?php else: ?>
                                                        <span class="text-success fw-bold"><?= date('d/m/Y H:i', $row['end_date']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if(strtolower($row['status']) == 'active'): ?>
                                                        <span class="badge bg-success">Đang hoạt động</span>
                                                    <?php elseif(strtolower($row['status']) == 'stopped'): ?>
                                                        <span class="badge bg-warning">Đã dừng</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger"><?= $row['status'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="/customer/history/cronjob/dashboard/<?= $row['id'] ?>" class="btn btn-sm btn-primary">
                                                        <i class="fa fa-cog"></i> Quản lý
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            <div class="d-flex justify-content-center">
                                <?php
                                $total = $db->num_rows("SELECT * FROM `tbl_cronjobs` WHERE $where");
                                if ($total > $sotin1trang) {
                                    echo pagination_client("/customer/history/cronjob?", $from, $total, $sotin1trang);
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
