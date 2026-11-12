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

$sotin1trang = 10;
if (isset($_GET['page'])) {
    $page = Anti_xss(intval($_GET['page']));
} else {
    $page = 1;
}

$from = ($page - 1) * $sotin1trang;
$order_by = "ORDER BY id DESC";

$listCronjobs = $db->get_list("SELECT tbl_cronjobs.*, users.username FROM `tbl_cronjobs` JOIN users ON tbl_cronjobs.user_id = users.id $order_by LIMIT $from,$sotin1trang ");

$title = "Quản lý thuê Cronjob - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/header.php');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/sidebar.php');
?>
<!-- Vùng chứa nội dung chính -->
<main id="main-container">
    <!-- Phần tiêu đề đầu trang -->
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
    <!-- Kết thúc phần tiêu đề đầu trang -->

    <!-- Nội dung trang -->
    <div class="content">
        <!-- Bảng dữ liệu có tìm kiếm và phân trang -->
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">Lịch sử giao dịch Thuê Cronjob <small>của khách hàng</small></h3>
            </div>
            <div class="block-content block-content-full">
                <!-- Thêm lớp .js-dataTable-full để DataTables khởi tạo bảng; mã xử lý nằm ở js/pages/be_tables_datatables.min.js, được biên dịch từ _es6/pages/be_tables_datatables.js -->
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
                                <td colspan="8" class="text-center">Chưa có giao dịch thuê Cronjob nào.</td>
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
                        $total = $db->num_rows("SELECT * FROM `tbl_cronjobs`");
                        if ($total > $sotin1trang) {
                            echo pagination("/cpanel/cronjob/history?", $from, $total, $sotin1trang);
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- Kết thúc bảng dữ liệu có tìm kiếm và phân trang -->
    </div>
    <!-- Kết thúc nội dung trang -->
</main>
<!-- Kết thúc vùng nội dung chính -->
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
