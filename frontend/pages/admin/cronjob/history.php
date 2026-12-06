<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!vynx_admin_can($data_user, 'services.write')) {
    new Redirect('/');
    exit;
}

require_once $__vynxRoot . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$clauses = ['1=1'];
$params = [];
vynx_search_text_filter($clauses, $params, ['CAST(c.id AS CHAR)', 'c.trans_id', "SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(c.url,'?',1),'#',1),'@',-1)", 'u.username', 'u.name', 'u.email', 'c.status', 'CAST(c.price AS CHAR)'], $q);
$where = implode(' AND ', $clauses);
$cronjobSource = '`tbl_cronjobs` c JOIN `users` u ON c.user_id = u.id';
$total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM $cronjobSource WHERE $where", $params)['total'] ?? 0);
$paging = vynx_search_paging($_GET, $total);
$limit = $paging['limit'];
$sotin1trang = $limit;
$page = $paging['page'];
$from = $paging['offset'];
$listCronjobs = $db->get_list_safe("SELECT c.*, u.username FROM $cronjobSource WHERE $where ORDER BY c.id DESC LIMIT $from,$sotin1trang", $params);
$searchUrl = htmlspecialchars(vynx_search_url('/cpanel/cronjob/history', compact('q', 'limit')), ENT_QUOTES, 'UTF-8');

$title = "Quản lý thuê Cronjob - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/header.php');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/sidebar.php');
?>
<!-- Main Container -->
<main id="main-container">
    <!-- Hero -->
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    Danh sách thuê Cronjob
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Dịch vụ</li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="">Cronjob</a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <!-- END Hero -->

    <!-- Page Content -->
    <div class="content">
        <!-- Dynamic Table Full -->
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">Lịch sử giao dịch Thuê Cronjob <small>của khách hàng</small></h3>
            </div>
            <div class="block-content block-content-full">
                <form action="" method="GET" name="formSearch" class="mb-3">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label" for="cronjob-search">Tìm kiếm</label>
                            <input id="cronjob-search" class="form-control" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="ID, mã giao dịch, URL, khách hàng, trạng thái, giá">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="cronjob-limit">Hiển thị</label>
                            <select id="cronjob-limit" name="limit" class="form-select" onchange="this.form.submit()">
                                <?php foreach ([5, 10, 20, 50, 100, 500, 1000] as $size): ?>
                                    <option value="<?= $size ?>" <?= $limit === $size ? 'selected' : '' ?>><?= $size ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-search me-1"></i> Tìm kiếm</button>
                            <a href="/cpanel/cronjob/history" class="btn btn-outline-secondary vynx-filter-reset" title="Bỏ lọc"><i class="ri-filter-off-line"></i></a>
                        </div>
                    </div>
                </form>
                <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                <table class="table table-bordered table-striped table-vcenter">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 80px;">ID</th>
                            <th>Khách hàng</th>
                            <th>Mã Trans</th>
                            <th>Giá tiền</th>
                            <th>URL</th>
                            <th>Ngày Hết hạn</th>
                            <th style="width: 15%;">Trạng thái</th>
                            <th style="width: 15%;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listCronjobs)) { ?>
                            <tr>
                                <td colspan="8" class="text-center">Không tìm thấy giao dịch thuê Cronjob nào.</td>
                            </tr>
                        <?php } else {
                            foreach ($listCronjobs as $row) { ?>
                                <tr>
                                    <td class="text-center font-size-sm">#<?= $row['id'] ?></td>
                                    <td class="font-w600 font-size-sm">
                                        <a href="/cpanel/users/edit/<?= $row['user_id'] ?>"><?= $row['username'] ?></a>
                                    </td>
                                    <td class="font-size-sm"><?= $row['trans_id'] ?></td>
                                    <td><?= format_cash($row['price']) ?>đ</td>
                                    <td class="font-size-sm">
                                        <div style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= htmlspecialchars($row['url']) ?>
                                        </div>
                                    </td>
                                    <td><?= date('d/m/Y', $row['end_date']) ?></td>
                                    <td>
                                        <?php if (strtolower($row['status']) == 'active') { ?>
                                            <span class="badge badge-success">Đang hoạt động</span>
                                        <?php } elseif (strtolower($row['status']) == 'stopped') { ?>
                                            <span class="badge badge-warning">Tạm dừng</span>
                                        <?php } else { ?>
                                            <span class="badge badge-danger"><?= $row['status'] ?></span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="delCron(<?= $row['id'] ?>)">
                                            <i class="fa fa-fw fa-times"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php }
                        } ?>
                    </tbody>
                </table>
                <div class="mt-3">
                    <div class="d-flex justify-content-center">
                        <?php
                        if ($total > $sotin1trang) {
                            echo pagination($searchUrl, $from, $total, $sotin1trang);
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- END Dynamic Table Full -->
    </div>
    <!-- END Page Content -->
</main>
<!-- END Main Container -->
<script>
    function delCron(id) {
        Swal.fire({
            title: 'Chỉ xóa khỏi Database?',
            text: "Thao tác này chỉ xóa dữ liệu trên hệ thống của bạn, không ảnh hưởng đến Cronjob trên web mẹ TDHost. Bạn có chắc chắn muốn xóa?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Vâng, xóa nó!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Ta có thể tạo một file xử lý nhỏ cho Admin xóa cron, hoặc dùng chung file actioncronjob.php nhưng bỏ check user.
                // Để nhanh, ta viết trực tiếp ajax gọi file php ngắn gọn hoặc yêu cầu admin xóa thủ công trong phpmyadmin.
                // Ở đây mô phỏng xóa.
                $.ajax({
                    url: '/model/admin/cronjob/delete',
                    type: 'POST',
                    data: {
                        id: id
                    },
                    success: function(res) {
                        res = JSON.parse(res);
                        if (res.status == 'success') {
                            Swal.fire(
                                'Đã xóa!',
                                'Dữ liệu đã được xóa.',
                                'success'
                            ).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire(
                                'Lỗi!',
                                res.msg,
                                'error'
                            );
                        }
                    }
                });
            }
        })
    }
</script>
<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/footer.php'); ?>
