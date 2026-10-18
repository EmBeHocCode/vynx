<?php
$title = "Dashboard";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

require_once dirname(__DIR__, 4) . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$userid = vynx_search_input($_GET, 'user_id');
$username = vynx_search_input($_GET, 'username');
$content = vynx_search_input($_GET, 'content');
$ip = vynx_search_input($_GET, 'ip');
$device = vynx_search_input($_GET, 'device');
$createdate = vynx_search_input($_GET, 'createdate');
$shortByDate = vynx_search_input($_GET, 'shortByDate');
$clauses = ['l.`id` > 0'];
$params = [];
$qClauses = [];
$qParams = [];
vynx_search_text_filter($qClauses, $qParams, ['CAST(l.`id` AS CHAR)', 'CAST(l.`user_id` AS CHAR)', 'l.`action`', 'l.`ip`', 'l.`device`', 'CAST(l.`create_date` AS CHAR)'], $q);
vynx_search_user_filter($qClauses, $qParams, 'l.`user_id`', $q);
if ($qClauses) {
    $clauses[] = '(' . implode(' OR ', $qClauses) . ')';
    array_push($params, ...$qParams);
}
vynx_search_text_filter($clauses, $params, ['CAST(l.`user_id` AS CHAR)'], $userid);
vynx_search_user_filter($clauses, $params, 'l.`user_id`', $username);
vynx_search_text_filter($clauses, $params, ['l.`action`'], $content);
vynx_search_text_filter($clauses, $params, ['l.`ip`'], $ip);
vynx_search_text_filter($clauses, $params, ['l.`device`'], $device);
vynx_search_date_filter($clauses, $params, 'l.`create_date`', $createdate, $shortByDate);
$where = implode(' AND ', $clauses);
$total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM `logs` l WHERE $where", $params)['total'] ?? 0);
$paging = vynx_search_paging($_GET, $total, [5, 10, 20, 50, 100, 500, 1000, 5000, 10000]);
$sotin1trang = $limit = $paging['limit'];
$page = $paging['page'];
$from = $paging['offset'];
$listLogs = $db->get_list_safe("SELECT l.* FROM `logs` l WHERE $where ORDER BY l.id DESC LIMIT $from,$limit", $params);
$filterUrl = htmlspecialchars(vynx_search_url('/cpanel/logs', compact('q', 'username', 'content', 'ip', 'device', 'createdate', 'limit', 'shortByDate') + ['user_id' => $userid]), ENT_QUOTES, 'UTF-8');
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0">Nhật ký hoạt động</h1>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Lịch sử</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Nhật ký hoạt động</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            Nhật ký hoạt động
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="" class="align-items-center mb-3" name="formSearch" method="GET">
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
                                    <input class="form-control form-control-sm" value="<?= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') ?>" name="content" placeholder="Hành động">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input class="form-control form-control-sm" value="<?= htmlspecialchars($ip, ENT_QUOTES, 'UTF-8') ?>" name="ip" placeholder="Địa chỉ IP">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input class="form-control form-control-sm" value="<?= htmlspecialchars($device, ENT_QUOTES, 'UTF-8') ?>" name="device" placeholder="Thiết bị">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input type="text" name="createdate" class="form-control form-control-sm" id="daterange" value="<?= htmlspecialchars($createdate, ENT_QUOTES, 'UTF-8') ?>" placeholder="Chọn thời gian">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-hero btn-sm btn-primary"><i class="fa fa-search"></i>
                                        Search </button>
                                    <a class="btn btn-hero btn-sm btn-outline-secondary vynx-filter-reset" href="/cpanel/logs"><i class="ri-filter-off-line"></i>
                                        Xóa lọc </a>
                                </div>
                            </div>
                            <div class="top-filter">
                                <div class="filter-show">
                                    <label class="filter-label">Show :</label>
                                    <select name="limit" onchange="this.form.submit()" class="form-select filter-select">
                                        <option <?= $limit === 5 ? "selected" : "" ?> value="5">5</option>
                                        <option <?= $limit === 10 ? "selected" : "" ?> value="10">10</option>
                                        <option <?= $limit === 20 ? "selected" : "" ?> value="20">20</option>
                                        <option <?= $limit === 50 ? "selected" : "" ?> value="50">50</option>
                                        <option <?= $limit === 100 ? "selected" : "" ?> value="100">100</option>
                                        <option <?= $limit === 500 ? "selected" : "" ?> value="500">500</option>
                                        <option <?= $limit === 1000 ? "selected" : "" ?> value="1000">1.000</option>
                                        <option <?= $limit === 5000 ? "selected" : "" ?> value="5000">5.000</option>
                                        <option <?= $limit === 10000 ? "selected" : "" ?> value="10000">10.000</option>
                                    </select>
                                </div>
                                <div class="filter-short">
                                    <label class="filter-label">Short by Date:</label>
                                    <select name="shortByDate" onchange="this.form.submit()" class="form-select filter-select">
                                        <option value="">Tất cả</option>
                                        <option <?= $shortByDate === '1' ? "selected" : "" ?> value="1">Hôm nay </option>
                                        <option <?= $shortByDate === '2' ? "selected" : "" ?> value="2">Tuần này </option>
                                        <option <?= $shortByDate === '3' ? "selected" : "" ?> value="3">
                                            Tháng này </option>
                                    </select>
                                </div>
                            </div>
                        </form>
                        <div class="table-responsive table-wrapper mb-3">
                            <table class="table text-nowrap table-striped table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Hành động</th>
                                        <th>Thời gian</th>
                                        <th>Địa chỉ IP</th>
                                        <th>Thiết bị</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!$listLogs): ?>
                                        <tr><td colspan="5" class="text-center text-muted">Không tìm thấy kết quả phù hợp.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($listLogs as $row) : ?>
                                        <tr>
                                            <td><a class="text-primary" href="/cpanel/user/edit/<?= $row['user_id'] ?>"><?= getRowUser($row['user_id'], 'username') ?> [ID <?= $row['user_id'] ?>]</a>
                                            </td>
                                            <td><?= $row['action'] ?></td>
                                            <td><span class="badge bg-light text-dark"><?= $row['create_date'] ?></span></td>
                                            <td><span class="badge bg-danger-transparent"><?= $row['ip'] ?></span></td>
                                            <td><small><?= $row['device'] ?></small></td>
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
