<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

$limit = 20;
if (isset($_GET['page'])) {
    $page = Anti_xss(intval($_GET['page']));
} else {
    $page = 1;
}
$from = ($page - 1) * $limit;
$where = ' `id` > 0 ';
$username = '';
$status = '';
$domain = '';
$email = '';
$shortByDate = "";
$create_gettime = "";
if (!empty($_GET['username'])) {
    $username = Anti_xss($_GET['username']);
    $dataUser = $db->get_row("SELECT * FROM `users` WHERE `username` = '$username'");
    $where .= ' AND `user_id` LIKE "' . $dataUser['id'] . '" ';
}
if (!empty($_GET['domain'])) {
    $domain = Anti_xss($_GET['domain']);
    $where .= ' AND `domain_name` LIKE "%' . $domain . '%" ';
}
if (!empty($_GET['email'])) {
    $email = Anti_xss($_GET['email']);
    $where .= ' AND `email` LIKE "%' . $email . '%" ';
}
if (!empty($_GET['status'])) {
    $status = Anti_xss($_GET['status']);
    if ($status == 'active') {
        $where .= ' AND `status` = "active" ';
    } else if ($status == 'suspended') {
        $where .= ' AND `status` = "suspended" ';
    } else if ($status == 'expired') {
        $where .= ' AND `status` = "expired" ';
    }
}
if (!empty($_GET["create_gettime"])) {
    $create_date = Anti_xss($_GET["create_gettime"]);
    $create_gettime = $create_date;
    $create_date_1 = str_replace("-", "/", $create_date);
    $create_date_1 = explode(" to ", $create_date_1);
    if ($create_date_1[0] != $create_date_1[1]) {
        $create_date_1 = [$create_date_1[0] . " 00:00:01", $create_date_1[1] . " 23:59:59"];
        $where .= " AND `created_at` >= '" . $create_date_1[0] . "' AND `created_at` <= '" . $create_date_1[1] . "' ";
    }
}
if (isset($_GET["shortByDate"])) {
    $shortByDate = Anti_xss($_GET["shortByDate"]);
    $yesterday = date("Y-m-d", strtotime("-1 day"));
    $currentWeek = date("W");
    $currentMonth = date("m");
    $currentYear = date("Y");
    $currentDate = date("Y-m-d");
    if ($shortByDate == 1) {
        $where .= " AND `created_at` LIKE '%" . $currentDate . "%' ";
    }
    if ($shortByDate == 2) {
        $where .= " AND YEAR(created_at) = " . $currentYear . " AND WEEK(created_at, 1) = " . $currentWeek . " ";
    }
    if ($shortByDate == 3) {
        $where .= " AND MONTH(created_at) = '" . $currentMonth . "' AND YEAR(created_at) = '" . $currentYear . "' ";
    }
}

$listOrder = $db->get_list(" SELECT * FROM `purchased_hosting` WHERE $where ORDER BY id DESC LIMIT $from,$limit ");
$total_hosting_active = $db->get_row("SELECT COUNT(id) as total FROM purchased_hosting WHERE `status` = 'active'")['total'] ?? 0;
$total_hosting_expired = $db->get_row("SELECT COUNT(id) as total FROM purchased_hosting WHERE `status` = 'expired'")['total'] ?? 0;
$total_hosting_suspended = $db->get_row("SELECT COUNT(id) as total FROM purchased_hosting WHERE `status`='suspended'")['total'] ?? 0;
$total_amount = $db->get_row("SELECT SUM(total) as total FROM purchased_hosting")['total'] ?? 0;
?>
<main id="main-container">
    <div class="content">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-name fw-semibold fs-18 mb-0"><i class="fa fa-shopping-cart text-primary me-2"></i>Lịch sử mua hosting</h1>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="block block-rounded block-link-pop border-start border-success border-4 mb-0 shadow-sm">
                    <div class="block-content block-content-full d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="fs-sm fw-semibold text-uppercase text-muted">Đang hoạt động</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?= $total_hosting_active ?></div>
                        </div>
                        <div class="avatar text-bg-success">
                            <i class="fa fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="block block-rounded block-link-pop border-start border-danger border-4 mb-0 shadow-sm">
                    <div class="block-content block-content-full d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="fs-sm fw-semibold text-uppercase text-muted">Hết hạn</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?= $total_hosting_expired ?></div>
                        </div>
                        <div class="avatar text-bg-danger">
                            <i class="fa fa-times-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="block block-rounded block-link-pop border-start border-warning border-4 mb-0 shadow-sm">
                    <div class="block-content block-content-full d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="fs-sm fw-semibold text-uppercase text-muted">Tạm khóa</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?= $total_hosting_suspended ?></div>
                        </div>
                        <div class="avatar text-bg-warning">
                            <i class="fa fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="block block-rounded block-link-pop border-start border-primary border-4 mb-0 shadow-sm">
                    <div class="block-content block-content-full d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="fs-sm fw-semibold text-uppercase text-muted">Doanh thu</div>
                            <div class="fs-2 fw-bold text-dark mt-1"><?= format_cash($total_amount) ?>đ</div>
                        </div>
                        <div class="avatar text-bg-primary">
                            <i class="fa fa-wallet"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search / Filter Card -->
        <div class="block block-rounded mb-4 shadow-sm border">
            <div class="block-content block-content-full bg-body-light">
                <form action="" method="GET">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-user"></i></span>
                                <input class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($username) ?>" name="username" placeholder="Khách hàng...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-globe"></i></span>
                                <input class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($domain) ?>" name="domain" placeholder="Tên miền...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-envelope"></i></span>
                                <input class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($email) ?>" name="email" placeholder="Email...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-filter"></i></span>
                                <select name="status" class="form-select border-start-0 ps-0">
                                    <option value="">Trạng thái</option>
                                    <option value="active" <?= $status == 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                    <option value="suspended" <?= $status == 'suspended' ? 'selected' : '' ?>>Tạm dừng</option>
                                    <option value="expired" <?= $status == 'expired' ? 'selected' : '' ?>>Hết hạn</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-3 align-items-center">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa fa-calendar"></i></span>
                                <input type="text" name="create_gettime" class="form-control border-start-0 ps-0" id="daterange" value="<?= htmlspecialchars($create_gettime) ?>" placeholder="Chọn thời gian đăng ký...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="fa fa-search me-1"></i> Lọc dữ liệu</button>
                                <a class="btn btn-alt-secondary w-100 vynx-filter-reset" href="/cpanel/hosting/history"><i class="ri-filter-off-line me-1"></i> Bỏ lọc</a>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center justify-content-end gap-2">
                                <span class="fs-sm text-muted">Xem:</span>
                                <select name="limit" onchange="this.form.submit()" class="form-select w-auto py-1">
                                    <option <?php echo $limit == 5 ? "selected" : ""; ?> value="5">5</option>
                                    <option <?php echo $limit == 10 ? "selected" : ""; ?> value="10">10</option>
                                    <option <?php echo $limit == 20 ? "selected" : ""; ?> value="20">20</option>
                                    <option <?php echo $limit == 50 ? "selected" : ""; ?> value="50">50</option>
                                    <option <?php echo $limit == 100 ? "selected" : ""; ?> value="100">100</option>
                                </select>
                                <select name="shortByDate" onchange="this.form.submit()" class="form-select w-auto py-1">
                                    <option value="">Tất cả ngày</option>
                                    <option <?php echo $shortByDate == 1 ? "selected" : ""; ?> value="1">Hôm nay</option>
                                    <option <?php echo $shortByDate == 2 ? "selected" : ""; ?> value="2">Tuần này</option>
                                    <option <?php echo $shortByDate == 3 ? "selected" : ""; ?> value="3">Tháng này</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Data List Block -->
        <div class="block block-rounded shadow-sm border">
            <div class="block-header block-header-default border-bottom p-3">
                <h3 class="block-title fw-bold text-dark"><i class="fa fa-list me-2 text-primary"></i>DANH SÁCH ĐƠN HÀNG HOSTING</h3>
                <div class="block-options">
                    <button data-bs-toggle="modal" data-bs-target="#exampleModalScrollable2" class="btn btn-sm btn-primary me-2"><i class="fa fa-plus me-1"></i> Thêm tự động</button>
                    <button data-bs-toggle="modal" data-bs-target="#thucong" class="btn btn-sm btn-success"><i class="fa fa-plus-circle me-1"></i> Thêm thủ công</button>
                </div>
            </div>
            <div class="block-content p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-vcenter mb-0">
                        <thead class="bg-body-dark">
                            <tr>
                                <th>Khách hàng & Gói</th>
                                <th>Thông tin Domain & Server</th>
                                <th>Thông tin Tài khoản cPanel</th>
                                <th>Thanh toán & Hạn dùng</th>
                                <th class="text-center" style="width: 100px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($listOrder)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="fa fa-server fa-3x opacity-25 mb-2 d-block"></i>
                                        Không tìm thấy đơn hàng hosting nào.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php
                                foreach ($listOrder as $row) :
                                    $server_whm = json_decode(($row['server_whm']), true);
                                    $info_package = json_decode($row['info_package'], true);
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle-sm bg-primary-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; border-radius: 50%;">
                                                    <i class="fa fa-user"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark"><?= htmlspecialchars(getRowRealtime('users', $row['user_id'], 'username')) ?></span>
                                                    <div class="text-muted fs-xs">ID Khách: #<?= $row['user_id'] ?></div>
                                                    <div class="mt-1"><span class="badge bg-primary-light text-primary fw-bold"><?= htmlspecialchars($info_package['package_name']) ?></span></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div class="text-dark fw-bold"><i class="fa fa-globe text-muted me-1"></i><?= htmlspecialchars($row['domain_name']) ?></div>
                                                <div class="fs-xs text-muted"><i class="fa fa-envelope me-1"></i>Email: <?= htmlspecialchars($row['email']) ?></div>
                                                <div class="fs-xs mt-1">
                                                    <span class="badge bg-light text-dark border">
                                                        <i class="fa fa-server text-info me-1"></i>IP: <a target="_blank" href="http://<?= $server_whm['ip'] ?>:2082" class="fw-semibold text-primary"><?= $server_whm['ip'] ?></a>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-2" style="max-width: 180px;">
                                                <div class="input-group input-group-sm" style="border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;">
                                                    <span class="input-group-text border-0 bg-light text-muted" style="font-size: 0.75rem; min-width: 46px;">User</span>
                                                    <input type="text" class="form-control border-0 bg-white fw-semibold" value="<?= htmlspecialchars($row['username']) ?>" readonly style="font-size: 0.82rem;">
                                                    <button class="btn btn-link text-muted border-0 btn-copy-txt px-2" data-txt="<?= htmlspecialchars($row['username']) ?>" type="button" style="text-decoration: none; background: var(--surface-hover); border-left: 1px solid var(--border) !important;"><i class="fa fa-copy"></i></button>
                                                </div>
                                                <div class="input-group input-group-sm" style="border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;">
                                                    <span class="input-group-text border-0 bg-light text-muted" style="font-size: 0.75rem; min-width: 46px;">Pass</span>
                                                    <input type="password" class="form-control border-0 bg-white fw-bold vps-pw-input" value="<?= htmlspecialchars($row['password']) ?>" readonly style="font-size: 0.82rem;">
                                                    <button class="btn btn-link text-muted border-0 btn-toggle-pw px-2" type="button" style="text-decoration: none; background: var(--surface-hover); border-left: 1px solid var(--border) !important;"><i class="fa fa-eye"></i></button>
                                                    <button class="btn btn-link text-muted border-0 btn-copy-pw px-2" data-pw="<?= htmlspecialchars($row['password']) ?>" type="button" style="text-decoration: none; background: var(--surface-hover); border-left: 1px solid var(--border) !important;"><i class="fa fa-copy"></i></button>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div>
                                                    Đơn giá: <span class="text-danger fw-semibold"><?= format_cash($row['price']); ?>đ</span>
                                                    - Tổng: <span class="text-danger fw-bold"><?= format_cash($row['total']); ?>đ</span>
                                                </div>
                                                <div class="fs-xs text-muted mt-1">
                                                    <div><span class="text-success"><i class="fa fa-calendar-plus me-1"></i>Mua:</span> <?= date('H:i d-m-Y', $row['start_date']) ?></div>
                                                    <div><span class="text-danger"><i class="fa fa-calendar-times me-1"></i>Hết hạn:</span> <?= date('H:i d-m-Y', $row['end_date']) ?></div>
                                                </div>
                                                <div class="mt-1">
                                                    <?php if ($row['status'] == 'active'): ?>
                                                        <span class="badge bg-success-light text-success px-2.5 py-1.5"><i class="fa fa-check-circle me-1"></i>Hoạt động</span>
                                                    <?php elseif ($row['status'] == 'expired'): ?>
                                                        <span class="badge bg-danger-light text-danger px-2.5 py-1.5"><i class="fa fa-times-circle me-1"></i>Hết hạn</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning-light text-warning px-2.5 py-1.5"><i class="fa fa-exclamation-triangle me-1"></i><?= strtoupper($row['status']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <a href="/cpanel/hosting/history/edit/<?= $row['id'] ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center" title="Chỉnh sửa" style="width: 32px; height: 32px; padding: 0;">
                                                    <i class="fa fa-pencil-alt"></i>
                                                </a>
                                                <button type="button" class="btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center" title="Xóa" onclick="confirmAction(<?= $row['id'] ?>,'remove')" style="width: 32px; height: 32px; padding: 0;">
                                                    <i class="fa fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="p-3 d-flex justify-content-center border-top">
                    <?php
                    $total = $db->num_rows("SELECT * FROM `purchased_hosting` WHERE $where ORDER BY `id` DESC ");
                    if ($total > $limit) {
                        echo pagination("/cpanel/hosting/history?limit=" . $limit . "&shortByDate=" . $shortByDate . "&domain=" . $domain . "&username=" . $username . "&create_gettime=" . $create_gettime . "&email=" . $email . "&", $from, $total, $limit);
                    } ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Toggle Password Visibility
$(document).on('click', '.btn-toggle-pw', function() {
    let input = $(this).siblings('.vps-pw-input');
    let icon = $(this).find('i');
    if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        icon.removeClass('fa-eye').addClass('fa-eye-slash');
    } else {
        input.attr('type', 'password');
        icon.removeClass('fa-eye-slash').addClass('fa-eye');
    }
});

// Copy Text (Username/IP)
$(document).on('click', '.btn-copy-txt', function() {
    let txt = $(this).data('txt');
    navigator.clipboard.writeText(txt).then(() => {
        showMessage('Đã sao chép tài khoản thành công!', 'success');
    });
});

// Copy Password
$(document).on('click', '.btn-copy-pw', function() {
    let pw = $(this).data('pw');
    navigator.clipboard.writeText(pw).then(() => {
        showMessage('Đã sao chép mật khẩu thành công!', 'success');
    }).catch(err => {
        let tempInput = $('<input>');
        $('body').append(tempInput);
        tempInput.val(pw).select();
        document.execCommand('copy');
        tempInput.remove();
        showMessage('Đã sao chép mật khẩu thành công!', 'success');
    });
});
</script>

<div class="modal fade" id="exampleModalScrollable2" tabindex="-1" aria-labelledby="exampleModalScrollable2" data-bs-keyboard="false" aria-hidden="true">
    <!-- Scrollable modal -->
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="staticBackdropLabel2">Thêm đơn mới</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Tài khoản</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="username" placeholder="Nhập tài khoản" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Tên miền</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="domain" placeholder="Nhập tên miền" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Gói</label>
                        <div class="col-sm-8">
                            <select id="package" class="form-control select2">
                                <option value="">Chọn gói</option>
                                <?php foreach ($db->get_list("SELECT * FROM `hosting_packages` WHERE `status` = 1 AND `whm_id` = '" . $db->get_row("SELECT * FROM `whm_info` WHERE `status` = 1")['id'] . "' ORDER BY `id` ASC") as $host) :
                                ?>
                                    <option value="<?= $host['id'] ?>"><?= $host['name'] ?> - <?= format_cash($host['price']) ?>/Tháng</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Thời gian</label>
                        <div class="col-sm-8">
                            <select id="month" class="form-control select2">
                                <?php for ($i = 1; $i <= 12; $i++) : ?>
                                    <option value="<?= $i ?>"><?= $i ?> Tháng</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="button" onclick="AddHosting()" class="btn btn-primary btn-sm"><i class="fa fa-fw fa-plus me-1"></i>
                        Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="thucong" tabindex="-1" aria-labelledby="thucong" data-bs-keyboard="false" aria-hidden="true">
    <!-- Scrollable modal -->
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="staticBackdropLabel2">Thêm đơn thủ công</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-danger alert-dismissible fade show custom-alert-icon shadow-sm" role="alert">
                        Chức năng này dành cho chuyển dữ liệu từ website cũ sang
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" fdprocessedid="ax66hm"><i class="bi bi-x"></i></button>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Khách hàng</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="username_handmade" placeholder="Nhập tài khoản khách hàng" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Tên miền</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="domain_handmade" placeholder="Nhập tên miền" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">IP</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="ip" placeholder="Nhập ip" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Tài khoản</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="account" placeholder="Nhập tài khoản" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Mật khẩu</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="password" placeholder="Nhập mật khẩu" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Tài khoản máy chủ</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="account_server" placeholder="Nhập tài khoản máy chủ VD:sieuthicode" required>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Gói</label>
                        <div class="col-sm-8">
                            <select id="package_handmade" class="form-control select2">
                                <option value="">Chọn gói</option>
                                <?php foreach ($db->get_list("SELECT * FROM `hosting_packages` WHERE `whm_id` = '" . $db->get_row("SELECT * FROM `whm_info` WHERE `status` = 1")['id'] . "' ORDER BY `id` ASC") as $host) :
                                ?>
                                    <option value="<?= $host['id'] ?>"><?= $host['name'] ?> - <?= format_cash($host['price']) ?>/Tháng</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Chu kỳ</label>
                        <div class="col-sm-8">
                            <select id="month_handmade" class="form-control select2">
                                <?php for ($i = 1; $i <= 12; $i++) : ?>
                                    <option value="<?= $i ?>"><?= $i ?> Tháng</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="button" onclick="AddhandmadeHosting()" class="btn btn-primary btn-sm"><i class="fa fa-fw fa-plus me-1"></i>
                        Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script type="text/javascript">
    const confirmAction = (param, action) => {
        Swal.fire({
            title: 'Xác Nhận!',
            text: "Bạn đồng ý thực hiện chức năng này chứ?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Đồng ý',
            cancelButtonText: 'Hủy'
        }).then(async (confirm) => {
            if (confirm.isConfirmed) {
                await Item(param, action);
            }
        });
    }

    const Item = async (param, action) => {
        Swal.fire({
            icon: "info",
            title: "Đang xử lý!",
            html: "Không được tắt trang này, vui lòng đợi trong giây lát!",
            timerProgressBar: true,
            allowOutsideClick: false,
            allowEscapeKey: false,
            allowEnterKey: false,
            didOpen: () => {
                Swal.showLoading();
            },
            willClose: () => {},
        });

        $.ajax({
            url: '/model/admin/hosting',
            method: "POST",
            dataType: "JSON",
            data: {
                param: param,
                action: action
            },
            success: function(result) {
                if (result.status == 'success') {
                    Swal.fire('Thành công',
                        `${result.msg}`,
                        'success').then(() => {
                        window.location.href = '';
                    });
                } else {
                    Swal.fire('Thất Bại', result.msg, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire('Thất Bại', xhr.responseText, 'error');
            }
        });
    }

    function AddHosting() {
        Swal.fire({
            icon: "info",
            title: "Đang xử lý!",
            html: "Không được tắt trang này, vui lòng đợi trong giây lát!",
            timerProgressBar: true,
            allowOutsideClick: false,
            allowEscapeKey: false,
            allowEnterKey: false,
            didOpen: () => {
                Swal.showLoading();
            },
            willClose: () => {},
        });

        $.ajax({
            url: '/model/admin/hosting/add',
            method: "POST",
            dataType: "JSON",
            data: {
                package: $('#package').val(),
                month: $('#month').val(),
                domain: $('#domain').val(),
                username: $('#username').val(),
            },
            success: function(result) {
                if (result.status == 'success') {
                    Swal.fire('Thành công',
                        `${result.msg}`,
                        'success').then(() => {
                        window.location.href = '';
                    });
                } else {
                    Swal.fire('Thất Bại', result.msg, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire('Thất Bại', xhr.responseText, 'error');
            }
        });
    }
    function AddhandmadeHosting() {
        Swal.fire({
            icon: "info",
            title: "Đang xử lý!",
            html: "Không được tắt trang này, vui lòng đợi trong giây lát!",
            timerProgressBar: true,
            allowOutsideClick: false,
            allowEscapeKey: false,
            allowEnterKey: false,
            didOpen: () => {
                Swal.showLoading();
            },
            willClose: () => {},
        });

        $.ajax({
            url: '/model/admin/hosting/handmade',
            method: "POST",
            dataType: "JSON",
            data: {
                package: $('#package_handmade').val(),
                month: $('#month_handmade').val(),
                domain: $('#domain_handmade').val(),
                username: $('#username_handmade').val(),
                ip: $('#ip').val(),
                account: $('#account').val(),
                password: $('#password').val(),
                account_server: $('#account_server').val(),
            },
            success: function(result) {
                if (result.status == 'success') {
                    Swal.fire('Thành công',
                        `${result.msg}`,
                        'success').then(() => {
                        window.location.href = '';
                    });
                } else {
                    Swal.fire('Thất Bại', result.msg, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire('Thất Bại', xhr.responseText, 'error');
            }
        });
    }
</script>
<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');

?>
