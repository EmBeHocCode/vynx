<?php
$title = "Cấu hình API VPS";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_POST['SaveSettings']) && $data_user['level'] == 'admin') {
    foreach ($_POST as $key => $value) {
        $db->update("options", array(
            'value' => Anti_xss($value)
        ), " `key` = '$key' ");
    }
    die('<script type="text/javascript">if(!alert("Lưu thành công !")){window.history.back().location.reload();}</script>');
}
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="fa-solid fa-gear"></i> Cấu hình Cloud VPS</h1>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="row push mb-3">
                                <div class="col-md-12">
                                    <table class="table table-bordered table-striped table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th colspan="2" class="text-center">Kết nối API Sunihost</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td width="30%">API URL</td>
                                                <td>
                                                    <input type="text" name="vps_api_url" value="<?=$db->site('vps_api_url')?>" class="form-control" placeholder="https://sunihost.com/api/v1/cloudvps/">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>API Token</td>
                                                <td>
                                                    <input type="text" name="vps_api_token" value="<?=$db->site('vps_api_token')?>" class="form-control" placeholder="Nhập API Token lấy từ Sunihost">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Phần trăm lợi nhuận (%)</td>
                                                <td>
                                                    <input type="number" step="0.01" name="vps_profit_margin_percent" value="<?=$db->site('vps_profit_margin_percent')?>" class="form-control" placeholder="0">
                                                    <small class="text-muted">Nhập phần trăm cộng thêm vào giá gốc từ API. Ví dụ: 10 nghĩa là cộng thêm 10% vào giá bán.</small>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <button type="submit" name="SaveSettings" class="btn btn-primary w-100 mb-3">
                                <i class="fa fa-fw fa-save me-1"></i> Lưu Cài Đặt 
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
