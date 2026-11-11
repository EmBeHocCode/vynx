<?php
// VYNX-FEATURE: ADMIN_LEGACY | Cấu hình giá gói API BANK cũ từ option JSON, không phải bảng giá VPS hoặc xác nhận nạp tiền.
$title = "Cấu hình gói API BANK";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
$price = json_decode($db->site('list_price_bank'), true)['pricing'];
$prices = json_decode($db->site('list_price_bank'), true);
if (isset($_POST['btnSaveOption']) && vynx_admin_can($data_user, 'system.write')) {
    // VYNX-FEATURE: ADMIN_SETTINGS | Nhánh lưu legacy ghi option trực tiếp; không có kiểm CSRF cục bộ như settings_save mới.
    $prices['limit'] = Anti_xss($_POST['limit']);
    $prices['pricing']['monthly']['amount'] = Anti_xss($_POST['monthly']);
    $prices['pricing']['twomonthly']['amount'] = Anti_xss($_POST['twomonthly']);
    $prices['pricing']['quarterly']['amount'] = Anti_xss($_POST['quarterly']);
    $prices['pricing']['semi_annually']['amount'] = Anti_xss($_POST['semi_annually']);
    $prices['pricing']['annually']['amount'] = Anti_xss($_POST['annually']);
    $prices['pricing']['biennially']['amount'] = Anti_xss($_POST['biennially']);

    $isUpdate = $db->update("options", array(
        'value'         => json_encode($prices)
    ), " `key` = 'list_price_bank' ");
    if ($isUpdate) {
        vynx_admin_feedback_redirect('Lưu thành công !', 'success');
    } else {
        vynx_admin_feedback_redirect('Lưu thất bại!', 'error');
    }
}
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0">Cấu hình gói API BANK</h1>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Cổng thanh toán</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Cấu hình gói API BANK</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            CẤU HÌNH GÓI API BANK
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-sm-3 mb-2">
                                    <label class="col-form-label">Giới hạn tài khoản</label>
                                    <div class="form-group">
                                        <div class="form-line">
                                            <input type="text" class="form-control" name="limit" value="<?= $prices['limit'] ?>">
                                        </div>
                                    </div>
                                </div>
                                <?php foreach ($price as $key => $dataprice) : ?>
                                    <div class="col-sm-3 mb-2">
                                        <label class="col-form-label"><?= $dataprice['billing_cycle'] ?></label>
                                        <div class="form-group">
                                            <div class="form-line">
                                                <input type="text" class="form-control" name="<?= $key ?>" value="<?= $dataprice['amount'] ?>">
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach ?>

                            </div>
                            <a type="button" class="btn btn-outline-secondary vynx-secondary-action" href=""><i class="fa fa-fw fa-undo me-1"></i>
                                Reload</a>
                            <button type="submit" name="btnSaveOption" class="btn btn-primary">
                                <i class="fa fa-fw fa-save me-1"></i> Lưu Ngay </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');

?>
