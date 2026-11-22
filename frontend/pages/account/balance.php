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

$title = "Biến động số dư";
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

require_once $__vynxRoot . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$action = vynx_search_input($_GET, 'action');
$createdate = vynx_search_input($_GET, 'purchase_date');
$clauses = ['`user_id` = ?'];
$params = [(int)$data_user['id']];
vynx_search_text_filter($clauses, $params, ['CAST(`id` AS CHAR)', '`content`', '`money_before`', '`money_change`', '`money_after`', 'CAST(`time` AS CHAR)'], $q);
vynx_search_text_filter($clauses, $params, ['`content`'], $action);
vynx_search_date_filter($clauses, $params, '`time`', $createdate);
$where = implode(' AND ', $clauses);
$total = $db->num_rows_safe('SELECT id FROM `log_balance` WHERE ' . $where, $params);
$paging = vynx_search_paging($_GET, $total, [10, 20, 50], 10);
$limit = $paging['limit'];
$page = $paging['page'];
$offset = $paging['offset'];
$filterUrl = vynx_search_url('/customer/balance', ['q' => $q, 'action' => $action, 'purchase_date' => $createdate, 'limit' => $limit]);
$listLogs = $db->get_list_safe('SELECT * FROM `log_balance` WHERE ' . $where . ' ORDER BY `id` DESC LIMIT ?,?', array_merge($params, [$offset, $limit]));
?>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page account-page balance-page">
        <div class="container-fluid">
            <div class="row g-4">
                      <?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/account/menu.php');?>

                <div class="col-lg-8 col-md-8">
                    <div class="card shadow-sm border-0 dashboard-card">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4">Biến động số dư</h5>

                            <form method="GET" class="row g-2 mb-4">
                                <div class="col-12">
                                    <input type="search" name="q" class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Nội dung, số tiền hoặc thời gian" aria-label="Tìm biến động số dư">
                                </div>
                                <input type="hidden" name="limit" value="<?= $limit ?>">
                                <div class="col-md-4 col-sm-6">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="bx bx-filter"></i></span>
                                        <input name="action" type="text" class="form-control" value="<?= htmlspecialchars($action) ?>" placeholder="Tìm theo hành động...">
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="bx bx-calendar"></i></span>
                                        <input name="purchase_date" id="purchase_date" type="text" class="form-control" value="<?= htmlspecialchars($createdate) ?>" placeholder="Chọn khoảng thời gian">
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-12 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary flex-fill d-flex align-items-center justify-content-center">
                                        <i class="bx bx-search me-2"></i> Tìm kiếm
                                    </button>
                                    <a href="/customer/balance" class="btn btn-outline-secondary flex-fill d-flex align-items-center justify-content-center">
                                        <i class="bx bx-trash me-2"></i> Bỏ lọc
                                    </a>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table align-middle mb-0 hosting-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>STT</th>
                                            <th>Số dư trước</th>
                                            <th>Thay đổi</th>
                                            <th>Số dư sau</th>
                                            <th>Hành động</th>
                                            <th>Vào lúc</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($listLogs)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5">
                                                <div class="empty-state">
                                                    <svg width="184" height="152" viewBox="0 0 184 152" xmlns="http://www.w3.org/2000/svg">
                                                        <g fill="none" fill-rule="evenodd">
                                                            <g transform="translate(24 31.67)">
                                                                <ellipse fill-opacity=".8" fill="#F5F5F7" cx="67.797" cy="106.89" rx="67.797" ry="12.668"></ellipse>
                                                                <path d="M122.034 69.674L98.109 40.229c-1.148-1.386-2.826-2.225-4.593-2.225h-51.44c-1.766 0-3.444.839-4.592 2.225L13.56 69.674v15.383h108.475V69.674z" fill="#AEB8C2"></path>
                                                                <path d="M101.537 86.214L80.63 61.102c-1.001-1.207-2.507-1.867-4.048-1.867H31.724c-1.54 0-3.047.66-4.048 1.867L6.769 86.214v13.792h94.768V86.214z" fill="url(#linearGradient-1)" transform="translate(13.56)"></path>
                                                                <path d="M33.83 0h67.933a4 4 0 0 1 4 4v93.344a4 4 0 0 1-4 4H33.83a4 4 0 0 1-4-4V4a4 4 0 0 1 4-4z" fill="#F5F5F7"></path>
                                                                <path d="M42.678 9.953h50.237a2 2 0 0 1 2 2V36.91a2 2 0 0 1-2 2H42.678a2 2 0 0 1-2-2V11.953a2 2 0 0 1 2-2zM42.94 49.767h49.713a2.262 2.262 0 1 1 0 4.524H42.94a2.262 2.262 0 0 1 0-4.524zM42.94 61.53h49.713a2.262 2.262 0 1 1 0 4.525H42.94a2.262 2.262 0 0 1 0-4.525zM121.813 105.032c-.775 3.071-3.497 5.36-6.735 5.36H20.515c-3.238 0-5.96-2.29-6.734-5.36a7.309 7.309 0 0 1-.222-1.79V69.675h26.318c2.907 0 5.25 2.448 5.25 5.42v.04c0 2.971 2.37 5.37 5.277 5.37h34.785c2.907 0 5.277-2.421 5.277-5.393V75.1c0-2.972 2.343-5.426 5.25-5.426h26.318v33.569c0 .617-.077 1.216-.221 1.789z" fill="#DCE0E6"></path>
                                                            </g>
                                                            <path d="M149.121 33.292l-6.83 2.65a1 1 0 0 1-1.317-1.23l1.937-6.207c-2.589-2.944-4.109-6.534-4.109-10.408C138.802 8.102 148.92 0 161.402 0 173.881 0 184 8.102 184 18.097c0 9.995-10.118 18.097-22.599 18.097-4.528 0-8.744-1.066-12.28-2.902z" fill="#DCE0E6"></path>
                                                            <g transform="translate(149.65 15.383)" fill="#FFF">
                                                                <ellipse cx="20.654" cy="3.167" rx="2.849" ry="2.815"></ellipse>
                                                                <path d="M5.698 5.63H0L2.898.704zM9.259.704h4.985V5.63H9.259z"></path>
                                                            </g>
                                                        </g>
                                                    </svg>
                                                    <p class="mt-3 text-muted">Không có dữ liệu biến động số dư nào.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php
                                        $stt = $offset + 1;
                                        foreach ($listLogs as $log):
                                            $change_class = $log['money_change'] >= 0 ? 'text-success' : 'text-danger';
                                        ?>
                                            <tr>
                                                <td><?= $stt++ ?></td>
                                                <td><?= format_cash($log['money_before']) ?>đ</td>
                                                <td class="<?= $change_class ?> fw-bold">
                                                    <?= ($log['money_change'] >= 0 ? '+' : '') . format_cash($log['money_change']) ?>đ
                                                </td>
                                                <td><?= format_cash($log['money_after']) ?>đ</td>
                                                <td><?= htmlspecialchars($log['content']) ?></td>
                                                <td><?= htmlspecialchars($log['time']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex justify-content-end mt-4">
                                <?php
                                if ($total > $limit) {
                                    echo pagination_client($filterUrl, $offset, $total, $limit);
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

<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/back-end/js/plugins/flatpickr/flatpickr.min.css'),ENT_QUOTES,'UTF-8') ?>">
<script data-account-script src="<?= htmlspecialchars(vynx_url('/assets/back-end/js/plugins/flatpickr/flatpickr.min.js'),ENT_QUOTES,'UTF-8') ?>" defer></script>
<script data-account-script>
window.VynxAccount.ready(function() {
    if(typeof window.flatpickr!=='function')return;
    const picker=window.flatpickr("#purchase_date", {
        mode: "range",
        dateFormat: "Y-m-d"
    });
    window.VynxAccount.onLeave(()=>picker.destroy?.());
});
</script>

<?php
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php');
?>
