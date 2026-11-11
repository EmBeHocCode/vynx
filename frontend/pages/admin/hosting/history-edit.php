<?php
// VYNX-FEATURE: HOSTING_MANAGEMENT | Form sửa đơn Hosting local dành services.write; thao tác provider nằm ở endpoint action riêng.
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
if (isset($_GET['id']) && vynx_admin_can($data_user, 'services.write')) {
    $id = Anti_xss($_GET['id']);
    $row = $db->get_row("SELECT * FROM `purchased_hosting` WHERE `id` = '" . $id . "'");
    if (!$row) {
        new Redirect("/cpanel/hosting/history");
    }
} else {
    new Redirect("/cpanel/hosting/history");
}
if (isset($_POST['updateOrder']) && vynx_admin_can($data_user, 'services.write')) {
    // VYNX-FEATURE: HOSTING_MANAGEMENT | Kiểm CSRF rồi gọi service edit_local; phản hồi flash không tự đồng bộ các field lên WHM.
    require_once dirname(__DIR__, 4) . '/backend/services/hosting_management.php';
    if (!vynx_management_csrf($_POST, $_SESSION)) {
        http_response_code(403);
        exit('Lỗi xác thực CSRF. Vui lòng tải lại trang.');
    }
    try {
        vynx_hosting_edit_local($db, $data_user, (int)$row['id'], [
        'username'     => Anti_xss($_POST['username']),
        'password'     => Anti_xss($_POST['password']),
        'domain_name'     => Anti_xss($_POST['domain_name']),
        'end_date' => strtotime(Anti_xss($_POST['end_date'])),
        'start_date' => strtotime(Anti_xss($_POST['start_date']))
        ]);
        vynx_management_log($db, (int)$data_user['id'], 'Cập nhật thông tin đơn hàng hosting [' . $row['id'] . '].');
        vynx_admin_feedback_redirect('Cập nhật thông tin thành công', 'success');
    } catch (Throwable $error) {
        vynx_admin_feedback_redirect($error instanceof InvalidArgumentException ? $error->getMessage() : 'Chưa cập nhật được thông tin Hosting. Vui lòng kiểm tra lại.', 'error');
    }
}

?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-name fw-semibold fs-18 mb-0"><i class="fa-solid fa-shopping-cart"></i> Chỉnh sửa đơn hàng #[<?= $row['id'] ?>]</h1>
        </div>
        <div class="row">

            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            CHỈNH SỬA ĐƠN HÀNG #[<?= $row['id'] ?>]
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="row">
                                <div class="col-sm-4 mb-2">
                                    <label for="taikhoan">Tài khoản:</label>
                                    <div class="form-group">
                                        <div class="form-line">
                                            <input type="text" class="form-control" name="username" value="<?= ($row['username']) ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4 mb-2">
                                    <label for="taikhoan">Mật khẩu:</label>
                                    <div class="form-group">
                                        <div class="form-line">
                                            <input name="password" type="text" class="form-control" value="<?= ($row['password']) ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4 mb-2">
                                    <label for="taikhoan">Tên miền:</label>
                                    <div class="form-group">
                                        <div class="form-line">
                                            <input name="domain_name" type="text" class="form-control" value="<?= $row['domain_name'] ?>" required>
                                        </div>
                                    </div>
                                </div>


                                <div class="col-sm-4 mb-2">
                                    <label for="taikhoan">Ngày mua:</label>
                                    <div class="form-group">
                                        <div class="form-line">
                                            <input name="start_date" type="text" class="form-control" value="<?= date('Y-m-d h:i:s', $row['start_date']) ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4 mb-2">
                                    <label for="taikhoan">Ngày hết hạn:</label>
                                    <div class="form-group">
                                        <div class="form-line">
                                            <input name="end_date" type="text" class="form-control" value="<?= date('Y-m-d h:i:s', $row['end_date']) ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <a href="/cpanel/hosting/history" class="btn btn-outline-secondary vynx-secondary-action waves-effect">QUAY
                                    LẠI</a>
                                <button type="submit" name="updateOrder" class="btn btn-success">LƯU NGAY</button>
                                <button type="button" class="btn btn-warning" onclick="confirmAction(<?= $row['id'] ?>,`suspended`)">Khóa
                                    Hosting</button>
                                <button type="button" onclick="confirmAction(<?= $row['id'] ?>,`active`)" class="btn btn-info">Mở
                                    khóa
                                    Hosting</button>
                                <button type="button" onclick="confirmAction(<?= $row['id'] ?>,`changepassword`)" class="btn btn-dark">Đổi mật khẩu</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= vynx_url('/assets/js/service-intents.js') ?>"></script>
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
        const intent = VynxServiceIntents({
            scope: 'hosting-admin-<?= (int)$data_user['id'] ?>-' + param,
            csrf: <?= json_encode((string)$_SESSION['csrf_token']) ?>,
            statusUrl: <?= json_encode(vynx_url('/model/admin/hosting')) ?>,
            statusData: { csrf_token: <?= json_encode((string)$_SESSION['csrf_token']) ?>, action: 'operation_status', param: param }
        });
        intent.submit(String(action), <?= json_encode(vynx_url('/model/admin/hosting')) ?>, { param: param, action: action });
    }
</script>
<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');

?>
