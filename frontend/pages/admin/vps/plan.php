<?php
/*
 * VYNX-FEATURE: ADMIN_VPS_CATALOG | Quản trị danh mục VPS và cấu hình kinh doanh
 */
$title = "Quản lý Gói VPS";
require_once dirname(__DIR__, 4) . '/frontend/layouts/admin/header.php';
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/admin_vps_catalog.php');

if (isset($_POST['SyncAPI'])) {
    require_once $_SERVER['DOCUMENT_ROOT'].'/backend/services/sales_mode.php';
    try {
        vynx_admin_vps_authorize($data_user, $_POST, (string)($_SESSION['csrf_token'] ?? ''));
    } catch (Throwable $error) {
        vynx_admin_feedback_redirect('Không thể đồng bộ. Vui lòng kiểm tra quyền và tải lại trang.', 'error');
        exit;
    }
    if(vynx_sales_mode($db)==='project')vynx_admin_feedback_redirect('Chế độ đồ án dùng danh mục nội bộ, không đồng bộ API.','info');
    $vpsApi = new TdhostAPI();
    $pkg_data = $vpsApi->getProducts('vps',true);
    if (isset($pkg_data['error']) && $pkg_data['error'] == 0 && isset($pkg_data['data'])) {
        foreach ($pkg_data['data'] as $pkg) {
            $product_id = Anti_xss($pkg['id']);
            $name = Anti_xss($pkg['name']);
            // Tách thông số từ mô tả nếu có; không đọc được thì để chuỗi rỗng
            // API Sunihost thường đưa thông số vào mô tả, nhưng đoạn này không bắt buộc phải có các thông số đó
            $cpu = 0; $ram = 0; $disk = 0;
            if (isset($pkg['pricing']['monthly']['amount'])) {
                $price_1_month = Anti_xss($pkg['pricing']['monthly']['amount']);
            } else {
                $price_1_month = 0;
            }

            $check = $db->get_row("SELECT * FROM `tbl_cloudvps_packages` WHERE `product_id` = '$product_id'");
            if ($check) {
                if((int)($check['local_catalog']??0)===1)continue;
                // Cập nhật bản ghi đã có
                $db->update("tbl_cloudvps_packages", [
                    'name' => $name,
                    'price_1_month' => $price_1_month
                ], " `product_id` = '$product_id' ");
            } else {
                // Thêm bản ghi mới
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
        vynx_admin_feedback_redirect('Đồng bộ dữ liệu từ API thành công!', 'success');
    } else {
        vynx_admin_feedback_redirect('Lỗi khi kết nối API! Vui lòng kiểm tra lại cấu hình API.', 'error');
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
        <details class="mb-3">
            <summary class="py-2">Gói NAT dự kiến, chưa mở bán</summary>
            <?php $upcomingVpsSurface = 'admin'; require dirname(__DIR__, 4) . '/frontend/components/upcoming-vps.php'; ?>
        </details>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-body">
                        <a href="<?= htmlspecialchars(vynx_url('/cpanel/vps/plan/add'),ENT_QUOTES,'UTF-8') ?>" class="btn btn-primary mb-3"><i class="ri-add-line" aria-hidden="true"></i> Thêm gói VPS nội bộ</a>
                        <form action="" method="POST" class="mb-3">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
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
                                            <td><b class="text-primary"><?= htmlspecialchars($row['name'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></b></td>
                                            <td><?= format_cash($row['price_1_month']) ?>đ</td>
                                            <td><b class="text-success"><?= format_cash($sale_price) ?>đ</b></td>
                                            <td>
                                                <select class="form-control" data-status="<?= (int)$row['status'] ?>" onchange="updateStatus(<?= (int)$row['id'] ?>, this)">
                                                    <option value="1" <?= $row['status'] == 1 ? 'selected' : '' ?>>Hiển thị</option>
                                                    <option value="0" <?= $row['status'] == 0 ? 'selected' : '' ?>>Ẩn</option>
                                                </select>
                                            </td>
                                            <td>
                                                <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars(vynx_url('/cpanel/vps/plan/edit/'.(int)$row['id']),ENT_QUOTES,'UTF-8') ?>" title="Sửa gói VPS" aria-label="Sửa gói VPS"><i class="ri-edit-line" aria-hidden="true"></i></a>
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
function updateStatus(id, select) {
    const previous = select.dataset.status;
    select.disabled = true;
    $.ajax({
        url: '/model/admin/update',
        method: 'POST',
        dataType: 'json',
        data: { action: 'updateTablePlan', id: id, status: select.value, csrf_token: csrf_token }
    }).done(function(data) {
        if (data.status === 'success') {
            select.dataset.status = select.value;
        } else {
            select.value = previous;
            VynxAdminFeedback.show(data.msg || 'Không thể cập nhật gói VPS.', 'error');
        }
    }).fail(function() {
        select.value = previous;
        VynxAdminFeedback.show('Không thể xác nhận cập nhật. Vui lòng tải lại trang để kiểm tra.', 'error');
    }).always(function() {
        select.disabled = false;
    });
}
</script>
<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
