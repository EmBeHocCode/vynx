<?php
/*
 * VYNX-FEATURE: ADMIN_AFFILIATE | Cấu hình và lịch sử hoa hồng quản trị
 */
$title = "Lịch sử rút tiền";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

$sotin1trang = 10;
if (isset($_GET['page'])) {
    $page = Anti_xss(intval($_GET['page']));
} else {
    $page = 1;
}

$from = ($page - 1) * $sotin1trang;
// Chỉ lấy những giao dịch rút tiền (sotienthaydoi < 0 hoặc có chữ rút)
$where = ' `id` > 0 AND `sotienthaydoi` < 0 ';
$order_by = 'ORDER BY id DESC';
$username = '';
$limit = '';

if (!empty($_GET['user_id'])) {
    $userid = Anti_xss($_GET['user_id']);
    $where .= ' AND `user_id` = ' . $userid . ' ';
}
if (!empty($_GET['username'])) {
    $username = Anti_xss($_GET['username']);
    $dataUser = $db->get_row("SELECT * FROM `users` WHERE `username` = '$username'");
    if ($dataUser) {
        $where .= ' AND `user_id` = "' . $dataUser['id'] . '" ';
    }
}

if (!empty($_GET['limit'])) {
    $limit = Anti_xss($_GET['limit']);
    $sotin1trang =$limit; 
}

$createdate = '';
if(!empty($_GET['createdate'])){
    $createdate = Anti_xss($_GET['createdate']);
    $create_date_1 = $createdate;
    $create_date_1 = explode(' to ', $create_date_1);
    if($create_date_1[0] != $create_date_1[1]){
        $create_date_1 = [$create_date_1[0].' 00:00:00', $create_date_1[1].' 23:59:59'];
        $where .= " AND `create_date` >= '".$create_date_1[0]."' AND `create_date` <= '".$create_date_1[1]."' ";
    }
}

$listLogs = $db->get_list("SELECT * FROM `log_ref` WHERE $where $order_by LIMIT $from,$sotin1trang ");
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
                            <div class="row row-cols-lg-auto g-3 mb-3">
                                <div class="col-lg col-md-4 col-6">
                                    <input class="form-control form-control-sm" value="<?=isset($userid)?$userid:''?>" name="user_id" placeholder="ID User">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input class="form-control form-control-sm" value="<?=$username?>" name="username" placeholder="Username">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <input type="text" name="createdate" class="form-control form-control-sm" id="daterange" value="<?=$createdate?>" placeholder="Chọn thời gian">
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
                                    <?php foreach ($listLogs as $row) : ?>
                                        <tr>
                                            <td><span class="badge bg-light text-dark"><?= $row['create_date'] ?></span></td>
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
                                        $total = $db->num_rows("SELECT * FROM `log_ref` WHERE $where");
                                        if ($total > $sotin1trang) {
                                            echo '<center>' . pagination("/cpanel/affiliate/withdraw?user_id=".(isset($userid)?$userid:'')."&username=$username&createdate=$createdate&limit=$limit&", $from, $total, $sotin1trang) . '</center>';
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
