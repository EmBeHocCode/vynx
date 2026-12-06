<?php
$title = "Lịch sử rút tiền";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

require_once dirname(__DIR__, 4) . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$userid = vynx_search_input($_GET, 'user_id');
$username = vynx_search_input($_GET, 'username');
$createdate = vynx_search_input($_GET, 'createdate');
$clauses = ['l.`id` > 0', 'l.`sotienthaydoi` < 0'];
$params = [];
$qClauses = [];
$qParams = [];
vynx_search_text_filter($qClauses, $qParams, ['CAST(l.`id` AS CHAR)', 'CAST(l.`user_id` AS CHAR)', 'l.`reason`', 'CAST(l.`sotienthaydoi` AS CHAR)', 'CAST(l.`created_at` AS CHAR)'], $q);
vynx_search_user_filter($qClauses, $qParams, 'l.`user_id`', $q);
if ($qClauses) {
    $clauses[] = '(' . implode(' OR ', $qClauses) . ')';
    array_push($params, ...$qParams);
}
vynx_search_text_filter($clauses, $params, ['CAST(l.`user_id` AS CHAR)'], $userid);
vynx_search_user_filter($clauses, $params, 'l.`user_id`', $username);
vynx_search_date_filter($clauses, $params, 'l.`created_at`', $createdate);
$where = implode(' AND ', $clauses);
$total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM `log_ref` l WHERE $where", $params)['total'] ?? 0);
$paging = vynx_search_paging($_GET, $total, [5, 10, 20, 50, 100, 500]);
$sotin1trang = $limit = $paging['limit'];
$page = $paging['page'];
$from = $paging['offset'];
$listLogs = $db->get_list_safe("SELECT l.* FROM `log_ref` l WHERE $where ORDER BY l.id DESC LIMIT $from,$limit", $params);
$filterUrl = htmlspecialchars(vynx_search_url('/cpanel/affiliate/withdraw', compact('q', 'username', 'createdate', 'limit') + ['user_id' => $userid]), ENT_QUOTES, 'UTF-8');
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0">Lịch sử rút tiền hoa hồng</h1>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Affiliate</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Lịch sử rút tiền</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            Lịch sử rút tiền Tiếp thị liên kết
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info border-0 alert-dismissible fade show">
                            <strong><i class="fa fa-info-circle"></i> Thông báo:</strong> Hiện tại hệ thống được cấu hình tự động duyệt và chuyển số dư hoa hồng sang số dư chính ngay lập tức khi thành viên thực hiện lệnh rút.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <form action="" class="align-items-center mb-3" name="formSearch" method="GET">
                            <input type="hidden" name="limit" value="<?= htmlspecialchars((string)$limit, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="row row-cols-lg-auto g-3 mb-3">
                                <div class="col-lg col-md-4 col-6">
                                    <input class="form-control form-control-sm" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" name="q" placeholder="Tìm kiếm...">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input class="form-control form-control-sm" value="<?= htmlspecialchars($userid, ENT_QUOTES, 'UTF-8') ?>" name="user_id" placeholder="ID User">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input class="form-control form-control-sm" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" name="username" placeholder="Username">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input type="text" name="createdate" class="form-control form-control-sm" id="daterange" value="<?= htmlspecialchars($createdate, ENT_QUOTES, 'UTF-8') ?>" placeholder="Chọn thời gian">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-hero btn-sm btn-primary"><i class="fa fa-search"></i> Search</button>
                                    <a class="btn btn-hero btn-sm btn-outline-secondary vynx-filter-reset" href="/cpanel/affiliate/withdraw"><i class="ri-filter-off-line"></i> Xóa lọc</a>
                                </div>
                            </div>
                        </form>
                        <div class="table-responsive table-wrapper mb-3">
                            <table class="table text-nowrap table-striped table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>Thời gian</th>
                                        <th>Username</th>
                                        <th>Số tiền rút</th>
                                        <th>Nội dung</th>
                                        <th>Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!$listLogs): ?>
                                        <tr><td colspan="5" class="text-center text-muted">Không tìm thấy kết quả phù hợp.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($listLogs as $row) : ?>
                                        <tr>
                                            <td><span class="badge bg-light text-dark"><?= $row['created_at'] ?></span></td>
                                            <td><a class="text-primary" href="/cpanel/user/edit/<?= $row['user_id'] ?>"><?= getRowUser($row['user_id'], 'username') ?> [ID <?= $row['user_id'] ?>]</a></td>
                                            <td><b class="text-danger"><?= format_currency(abs($row['sotienthaydoi'])) ?></b></td>
                                            <td><?= $row['reason'] ?></td>
                                            <td><span class="badge bg-success">Thành công</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="row">
                            <div class="col-sm-12 col-md-12 mb-3">
                                <div class="pagination-style-1">
                                    <div class="d-flex justify-content-center">
                                        <?php
                                        if ($total > $sotin1trang) {
                                            echo '<center>' . pagination($filterUrl, $from, $total, $sotin1trang) . '</center>';
                                        } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
