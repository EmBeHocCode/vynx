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

$title = "Nhật ký hoạt động - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

require_once $__vynxRoot . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$clauses = ['`user_id` = ?'];
$params = [(int)$data_user['id']];
vynx_search_text_filter($clauses, $params, ['CAST(`id` AS CHAR)', '`action`', '`ip`', '`device`', 'CAST(`create_date` AS CHAR)'], $q);
$action = vynx_search_input($_GET, 'action');
$ip = vynx_search_input($_GET, 'ip');
$createdate = vynx_search_input($_GET, 'purchase_date');
vynx_search_text_filter($clauses, $params, ['`action`'], $action);
vynx_search_text_filter($clauses, $params, ['`ip`'], $ip);
vynx_search_date_filter($clauses, $params, '`create_date`', $createdate);
$where = implode(' AND ', $clauses);
$totalDatatable = $db->num_rows_safe('SELECT id FROM `logs` WHERE ' . $where, $params);
$paging = vynx_search_paging($_GET, $totalDatatable, [5, 10, 20, 50, 100], 10);
$limit = $paging['limit'];
$page = $paging['page'];
$from = $paging['offset'];
$filterUrl = vynx_search_url('/customer/log', ['q' => $q, 'action' => $action, 'ip' => $ip, 'purchase_date' => $createdate, 'limit' => $limit]);
$listDatatable = $db->get_list_safe('SELECT * FROM `logs` WHERE ' . $where . ' ORDER BY `id` DESC LIMIT ?,?', array_merge($params, [$from, $limit]));
?>

<style data-account-view-style>
    .profile-card {
        border-radius: 16px;
        border: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        background: #fff;
    }
    .profile-header {
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        border-radius: 16px 16px 0 0;
        padding: 30px 20px;
        color: white;
        position: relative;
    }
    .modern-input {
        border-radius: 10px;
        padding: 12px 15px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        transition: all 0.3s ease;
    }
    .modern-input:focus {
        background: #fff;
        border-color: #04a9f5;
        box-shadow: 0 0 0 4px rgba(4, 169, 245, 0.1);
    }
    .premium-btn {
        border-radius: 10px;
        padding: 12px 20px;
        font-weight: 600;
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        border: none;
        color: #fff;
        transition: all 0.3s ease;
    }
    .premium-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(4, 169, 245, 0.4);
        color: #fff;
    }
    .hover-bg-light:hover {
        background-color: rgba(4, 169, 245, 0.02) !important;
    }
</style>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page account-page log-page">
        <section>
            <div class="container-fluid">
                <div class="row g-4">
                    <?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/account/menu.php');?>

                    <div class="col-lg-8 col-md-8">
                        <div class="profile-card mb-4">
                            <div class="profile-header d-flex align-items-center gap-3">
                                <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px;">
                                    <i class="bx bx-time fs-4"></i>
                                </div>
                                <div>
                                    <h4 class="text-white fw-bold mb-1">Nhật ký hoạt động</h4>
                                    <p class="text-white-50 mb-0">Lịch sử đăng nhập & thao tác trên hệ thống</p>
                                </div>
                            </div>
                            
                            <div class="card-body p-4">
                                <form method="GET" class="row g-3 mb-4 align-items-center">
                                    <div class="col-12">
                                        <input type="search" name="q" class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Nội dung, IP, thiết bị hoặc thời gian" aria-label="Tìm nhật ký">
                                    </div>
                                    <input type="hidden" name="limit" value="<?= $limit ?>">
                                    <input type="hidden" name="purchase_date" value="<?= htmlspecialchars($createdate) ?>">
                                    <div class="col-md-4 col-sm-6">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0" style="border-radius: 10px 0 0 10px; border-color: #e2e8f0;"><i class="bx bx-run text-muted"></i></span>
                                            <input name="action" type="text" class="form-control modern-input border-start-0 ps-0" style="border-radius: 0 10px 10px 0; height: auto;" value="<?= htmlspecialchars($action) ?>" placeholder="Tìm hành động...">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0" style="border-radius: 10px 0 0 10px; border-color: #e2e8f0;"><i class="bx bx-laptop text-muted"></i></span>
                                            <input name="ip" type="text" class="form-control modern-input border-start-0 ps-0" style="border-radius: 0 10px 10px 0; height: auto;" value="<?= htmlspecialchars($ip) ?>" placeholder="Tìm địa chỉ IP...">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-12 d-flex gap-2">
                                        <button type="submit" class="btn premium-btn flex-fill">
                                            <i class="bx bx-filter-alt me-1"></i> Lọc kết quả
                                        </button>
                                        <a href="/customer/log" class="btn btn-light border flex-fill d-inline-flex align-items-center justify-content-center" style="border-radius: 10px;">
                                            <i class="bx bx-refresh me-1"></i> Xóa
                                        </a>
                                    </div>
                                </form>

                                <div class="table-responsive rounded-4 border overflow-hidden">
                                    <table class="table align-middle text-center mb-0">
                                        <thead class="bg-light text-uppercase fs-12 fw-bold text-secondary">
                                            <tr>
                                                <th class="py-3 border-bottom-0">STT</th>
                                                <th class="py-3 text-start border-bottom-0">Hành động</th>
                                                <th class="py-3 border-bottom-0">IP</th>
                                                <th class="py-3 text-start border-bottom-0">Thiết bị</th>
                                                <th class="py-3 border-bottom-0">Thời gian</th>
                                            </tr>
                                        </thead>
                                        <tbody class="fs-14">
                                            <?php if (empty($listDatatable)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-5">
                                                        <div class="empty-state py-4">
                                                            <i class="bx bx-cabinet fs-48 text-muted opacity-25 mb-2"></i>
                                                            <p class="mb-0">Chưa có nhật ký hoạt động nào.</p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php
                                                $i = $from + 1;
                                                foreach ($listDatatable as $order) : ?>
                                                    <tr class="hover-bg-light border-bottom">
                                                        <td class="border-bottom-0"><span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill font-monospace px-2">#<?= $i++ ?></span></td>
                                                        <td class="text-start fw-semibold text-dark border-bottom-0"><?= htmlspecialchars($order["action"]) ?></td>
                                                        <td class="border-bottom-0"><span class="badge bg-primary bg-opacity-10 text-primary font-monospace px-2"><?= htmlspecialchars($order["ip"]) ?></span></td>
                                                        <td class="text-start text-muted small border-bottom-0" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($order["device"]) ?>"><?= htmlspecialchars($order["device"]) ?></td>
                                                        <td class="border-bottom-0"><span class="badge bg-light text-muted fw-normal px-2"><?= htmlspecialchars(trim((string)($order["create_date"] ?? '')) ?: 'Chưa ghi nhận', ENT_QUOTES, 'UTF-8') ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="d-flex justify-content-end mt-4">
                                    <?php
                                    if ($totalDatatable > $limit) {
                                        echo pagination_client($filterUrl, $from, $totalDatatable, $limit);
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script data-account-script>
window.VynxAccount.ready(function() {
    const currentPath = window.location.pathname.replace(/\/$/, '');
    document.querySelectorAll('.account-menu .nav-link').forEach(link => {
        const linkPath = link.getAttribute('href').replace(/\/$/, '');
        if (linkPath === currentPath) {
            link.classList.add('active');
        }
    });
});
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
