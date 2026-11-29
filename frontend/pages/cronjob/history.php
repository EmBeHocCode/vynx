<?php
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

require_once $__vynxRoot . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$clauses = ['`user_id` = ?'];
$params = [(int)$data_user['id']];
// Search the visible endpoint without URL credentials, query values or fragments.
$searchUrlColumn = "SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(`url`, '?', 1), '#', 1), '@', -1)";
vynx_search_text_filter($clauses, $params, ['CAST(`id` AS CHAR)', '`trans_id`', $searchUrlColumn, '`cron_expression`', '`method`', '`status`'], $q);
$where = implode(' AND ', $clauses);
$total = $db->num_rows_safe('SELECT id FROM `tbl_cronjobs` WHERE ' . $where, $params);
$paging = vynx_search_paging($_GET, $total, [10], 10);
$sotin1trang = $paging['limit'];
$page = $paging['page'];
$from = $paging['offset'];
$filterUrl = vynx_search_url('/customer/history/cronjob', ['q' => $q, 'limit' => $sotin1trang]);
$listCronjobs = $db->get_list_safe('SELECT * FROM `tbl_cronjobs` WHERE ' . $where . ' ORDER BY `id` DESC LIMIT ?,?', array_merge($params, [$from, $sotin1trang]));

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
                        <form method="get" action="<?= htmlspecialchars(vynx_url('/customer/history/cronjob'), ENT_QUOTES, 'UTF-8') ?>" class="d-flex flex-wrap gap-2 mb-3" role="search">
                            <input type="hidden" name="limit" value="<?= $sotin1trang ?>">
                            <div class="flex-grow-1" style="min-width:0; flex-basis:180px;">
                                <label for="cronjob-search" class="visually-hidden">Tìm cronjob</label>
                                <input id="cronjob-search" name="q" type="search" class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Mã, địa chỉ hoặc trạng thái cronjob">
                            </div>
                            <button type="submit" class="btn btn-primary flex-shrink-0" title="Tìm kiếm" aria-label="Tìm kiếm"><i class="ri-search-line" aria-hidden="true"></i></button>
                            <a href="<?= htmlspecialchars(vynx_url('/customer/history/cronjob'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary flex-shrink-0" title="Xóa bộ lọc" aria-label="Xóa bộ lọc"><i class="ri-refresh-line" aria-hidden="true"></i></a>
                        </form>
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
                                        <tr><td colspan="7" class="text-center text-muted py-4"><?= $q !== '' ? 'Không có Cronjob phù hợp.' : 'Bạn chưa có Cronjob nào.' ?></td></tr>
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
                                if ($total > $sotin1trang) {
                                    echo pagination_client($filterUrl, $from, $total, $sotin1trang);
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
