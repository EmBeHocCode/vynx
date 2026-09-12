<?php
$title = "Cấu hình Affiliate";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_POST['SaveSettings']) && $data_user['level'] == 'admin') {
    foreach ($_POST as $key => $value) {
        $db->update("options", array(
            'value' => $value
        ), " `key` = '$key' ");
    }
    die('<script type="text/javascript">if(!alert("Lưu thành công !")){window.history.back().location.reload();}</script>');
}
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="fa-solid fa-handshake"></i> Cấu hình Affiliate</h1>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Affiliate</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Cấu hình</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            Thiết lập Tiếp thị liên kết
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="row push mb-3">
                                <div class="col-md-6">
                                    <table class="table table-bordered table-striped table-hover">
                                        <tbody>
                                            <tr>
                                                <td width="40%">Tỷ lệ hoa hồng (%)</td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" name="ck_ref" value="<?=$db->site('ck_ref')?>" class="form-control" placeholder="Ví dụ: 10">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                    <small class="text-muted">Phần trăm hoa hồng thành viên nhận được khi người dùng được giới thiệu thanh toán đơn hàng.</small>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <button type="submit" name="SaveSettings" class="btn btn-primary mb-3">
                                <i class="fa fa-fw fa-save me-1"></i> Lưu Cấu Hình 
                            </button>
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
