<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($user) {
        if (!vynx_admin_can($data_user, 'admin.access')) {
            die(JsonMsg('error', 'Bạn không có quyền truy cập vào trang này'));
        }
        $id = is_scalar($_POST['id'] ?? null) ? (string)$_POST['id'] : '';
        $action = Anti_xss($_POST['action']);
        if ($id === '' || !ctype_digit($id) || strlen($id) > 10 || (int)$id < 1 || empty($action)) {
            die(JsonMsg('error', 'Vui lòng chọn dữ liệu'));
        }
        $id = (string)(int)$id;
        switch ($action) {
            case 'updateTableWhm':
                vynx_admin_require($data_user, 'services.write', true);
                if (Anti_xss((int)$_POST['status']) > 0) {
                    if ($db->num_rows("SELECT * FROM `whm_info` WHERE `status` = 1 AND `id` != '" . Anti_xss($_POST["id"]) . "'") > 0) {
                        die(JsonMsg('error', 'Bạn đang có một máy chủ đang hoạt động, vui lòng tắt máy chủ đó trước khi chỉnh sửa máy chủ mới!'));
                    }
                }
                $isUpdate = $db->update("whm_info", ["status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật trạng thái whm (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTablePackage':
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("hosting_packages", ["status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật trạng thái gói hosting (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTablePost':
                vynx_admin_require($data_user, 'content.write', true);
                $isUpdate = $db->update("posts", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật trạng thái bài viết (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTablePlan':
                require_once $__vynxRoot . '/backend/services/admin_vps_catalog.php';
                try {
                    vynx_admin_vps_set_plan_status($db, $data_user, $_POST, (string)($_SESSION['csrf_token'] ?? ''));
                    insert_log($data_user['id'], "Cập nhật trạng thái gói VPS (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                } catch (InvalidArgumentException $error) {
                    die(JsonMsg('error', $error->getMessage()));
                } catch (Throwable $error) {
                    die(JsonMsg('error', 'Không thể cập nhật. Vui lòng kiểm tra quyền, phiên đăng nhập và thử lại.'));
                }
                break;
            case 'updateTableCategoryBlog':
                vynx_admin_require($data_user, 'content.write', true);
                $isUpdate = $db->update("post_category", ["status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật trạng thái chuyên mục bài viết (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableCategory':
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("categories", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table Category (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableCategoryBoosting':
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("boostings", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table Category (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableSubCategory':
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("subcategory", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table SubCategory (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableSubboosting':
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("subboostings", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table SubCategory (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableBanner':
                vynx_admin_require($data_user, 'system.write', true);
                $isUpdate = $db->update("banner", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table banner (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateOrderBoosting':
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("orders", ["status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0, "admin_note" => !empty($_POST["admin_note"]) ? Anti_xss($_POST["admin_note"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật đơn hàng cày thuê (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'removeBank':
                vynx_admin_require($data_user, 'system.write', true);
                $check_bank = $db->get_row("SELECT * FROM `bank` WHERE `id` = {$id}");
                if (!$check_bank) {
                    die(JsonMsg('error', 'Ngân hàng không tồn tại'));
                }
                $isRemove = $db->remove("bank", " `id` = '$id' ");
                if ($isRemove) {
                    insert_log($data_user['id'], 'Thực hiện xóa ngân hàng [' . $check_bank['short_name'] . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa ngân hàng thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa ngân hàng'));
                break;
            case 'removeCategoryCaptcha':
                vynx_admin_require($data_user, 'services.write', true);
                $check_bank = $db->get_row("SELECT * FROM `category_captcha` WHERE `id` = {$id}");
                if (!$check_bank) {
                    die(JsonMsg('error', 'Dịch vụ không tồn tại'));
                }
                $isRemove = $db->remove("category_captcha", " `id` = '$id' ");
                if ($isRemove) {
                    insert_log($data_user['id'], 'Thực hiện xóa dịch vụ [' . $check_bank['name'] . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa dịch vụ thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa dịch vụ'));
                break;
            case 'removePromotion':
                vynx_admin_require($data_user, 'coupon.write', true);
                $check_promotions = $db->get_row("SELECT * FROM `promotions` WHERE `id` = {$id}");
                if (!$check_promotions) {
                    die(JsonMsg('error', 'Mốc khuyến mãi không tồn tại'));
                }
                $isRemove = $db->remove("promotions", " `id` = '$id' ");
                if ($isRemove) {
                    insert_log($data_user['id'], 'Thực hiện xóa mốc khuyến mãi [' . format_cash($check_promotions['amount']) . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa mốc khuyến mãi thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa mốc khuyến mãi'));
                break;
            case 'removeCoupon':
                vynx_admin_require($data_user, 'coupon.write', true);
                $check_coupon = $db->get_row("SELECT * FROM `tbl_coupons` WHERE `id` = {$id}");
                if (!$check_coupon) {
                    die(JsonMsg('error', 'Mã giảm giá không tồn tại'));
                }
                $isRemove = $db->remove("tbl_coupons", " `id` = '$id' ");
                if ($isRemove) {
                    insert_log($data_user['id'], 'Thực hiện mã giảm giá [' . $check_coupon['code'] . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa mã giảm giá thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa mã giảm giá'));
                break;
            default:
                // code...
                break;
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
