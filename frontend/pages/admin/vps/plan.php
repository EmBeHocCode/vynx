<?php
$title = "Quản lý Gói VPS";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_POST['SyncAPI']) && $data_user['level'] == 'admin') {
    $vpsApi = new TdhostAPI();
    $pkg_data = $vpsApi->getProducts('vps');
    if (isset($pkg_data['error']) && $pkg_data['error'] == 0 && isset($pkg_data['data'])) {
        foreach ($pkg_data['data'] as $pkg) {
            $product_id = Anti_xss($pkg['id']);
            $name = Anti_xss($pkg['name']);
            // parse specs if available in description or just dummy empty strings
            // for sunihost api, usually we have specs in description but we don't strictly need them
            $cpu = 0; $ram = 0; $disk = 0;
            if (isset($pkg['pricing']['monthly']['amount'])) {
                $price_1_month = Anti_xss($pkg['pricing']['monthly']['amount']);
            } else {
                $price_1_month = 0;
            }

            $check = $db->get_row("SELECT * FROM `tbl_cloudvps_packages` WHERE `product_id` = '$product_id'");
            if ($check) {
                // update
                $db->update("tbl_cloudvps_packages", [
                    'name' => $name,
                    'price_1_month' => $price_1_month
                ], " `product_id` = '$product_id' ");
            } else {
                // insert
                $db->insert("tbl_cloudvps_packages", [
                    'product_id' => $product_id,
                    'name' => $name,
                    'cpu' => $cpu,
                    'ram' => $ram,
                    'disk' => $disk,
                    'price_1_month' => $price_1_month,
                    'status' => 1
                ]);
            }
        }
        die('<script type="text/javascript">if(!alert("Đồng bộ dữ liệu từ API thành công!")){window.history.back().location.reload();}</script>');
    } else {
        die('<script type="text/javascript">if(!alert("Lỗi khi kết nối API! Vui lòng kiểm tra lại cấu hình API.")){window.history.back().location.reload();}</script>');
    }
}

$list_packages = $db->get_list("SELECT * FROM `tbl_cloudvps_packages` ORDER BY `id` ASC");
$margin = $db->site('vps_profit_margin_percent');
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="fa-solid fa-box"></i> Quản lý Gói Cloud VPS</h1>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-body">
                        <form action="" method="POST" class="mb-3">
                            <button type="submit" name="SyncAPI" class="btn btn-success">
                                <i class="fa fa-fw fa-sync me-1"></i> Đồng bộ Gói từ API Sunihost
                            </button>
                        </form>
                        <div class="alert alert-info">
                            Phần trăm lợi nhuận hiện tại đang cấu hình là: <strong><?=$margin?>%</strong>. (Vào menu Cấu hình để thay đổi).<br>
                            Hệ thống sẽ hiển thị cho khách hàng mức giá gốc + <?=$margin?>%.
                        </div>
                        <div class="table-responsive">
                            <table class="table text-nowrap table-striped table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Product ID (API)</th>
                                        <th>Tên gói</th>
                                        <th>Giá gốc (1 tháng)</th>
                                        <th>Giá bán ra (1 tháng)</th>
                                        <th>Trạng thái</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($list_packages as $row) : 
                                        $sale_price = $row['price_1_month'] + ($row['price_1_month'] * $margin / 100);
                                    ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><b class="text-danger"><?= $row['product_id'] ?></b></td>
                                            <td><b class="text-primary"><?= $row['name'] ?></b></td>
                                            <td><?= format_cash($row['price_1_month']) ?>đ</td>
                                            <td><b class="text-success"><?= format_cash($sale_price) ?>đ</b></td>
                                            <td>
                                                <select class="form-control" onchange="updateStatus(<?= $row['id'] ?>, this.value)">
                                                    <option value="1" <?= $row['status'] == 1 ? 'selected' : '' ?>>Hiển thị</option>
                                                    <option value="0" <?= $row['status'] == 0 ? 'selected' : '' ?>>Ẩn</option>
                                                </select>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="alert('Tính năng chỉnh sửa thủ công chưa hỗ trợ!')"><i class="fa fa-edit"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if(count($list_packages) == 0): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Chưa có gói nào. Vui lòng bấm Đồng bộ.</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function updateStatus(id, status) {
    $.post('/model/admin/update', {
        action: 'updateTablePlan',
        id: id,
        status: status
    }, function(data) {
        // window.location.reload();
    });
}
</script>
<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
