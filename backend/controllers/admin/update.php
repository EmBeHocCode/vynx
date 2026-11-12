<?php
// VYNX-FEATURE: ADMIN_UPDATE | Dispatcher cập nhật legacy: kiểm POST, đăng nhập, admin.access và ID trước phân nhánh.
// Không có CSRF chung; riêng gói VPS giao service kiểm token. Không mặc định mọi case có cùng bảo đảm với service mới.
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
        /* CHỨC NĂNG: LƯU THAY ĐỔI TỪ CÁC BẢNG QUẢN TRỊ
         * action chọn đúng case, id chọn bản ghi; switch giống bộ chia đường tới nghiệp vụ tương ứng.
         * Ví dụ updateTablePackage chỉ bật/tắt gói bán, không thay cấu hình Hosting khách đã mua.
         * admin.access mới cho vào khu vực, mỗi case còn kiểm quyền riêng như services.write/content.write.
         * Cập nhật thành công ghi logs và trả JSON để giao diện cập nhật, không có nghĩa gọi API nhà cung cấp.
         * File cũ chưa có kiểm CSRF chung; comment giải thích hiện trạng, không bổ sung lớp bảo vệ đó.
         */
        switch ($action) {
            case 'updateTableWhm':
                // VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Khi bật WHM, kiểm chưa có server khác active; cập nhật local không kiểm kết nối provider.
                // Kiểm tra và ghi là hai truy vấn riêng, chưa khóa chống hai request cùng bật server.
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
                // VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Đổi trạng thái niêm yết gói Hosting, không sửa cấu hình các tài khoản đã cấp.
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("hosting_packages", ["status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật trạng thái gói hosting (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTablePost':
                // VYNX-FEATURE: ADMIN_CONTENT | Cập nhật thứ tự/trạng thái blog posts, không phải bài diễn đàn forum_posts.
                vynx_admin_require($data_user, 'content.write', true);
                $isUpdate = $db->update("posts", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật trạng thái bài viết (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTablePlan':
                // [Đổi hiển thị gói VPS] Case này chuyển tới service kiểm quyền/CSRF/ID/trạng thái trước khi UPDATE gói local.
                // Khác case Hosting cũ chạy UPDATE trực tiếp; không suy mọi case trong file đều có cùng lớp bảo vệ.
                // VYNX-FEATURE: ADMIN_VPS_CATALOG | Service riêng kiểm quyền, CSRF và trạng thái gói; lỗi hệ thống không trả chi tiết DB.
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
                // VYNX-FEATURE: ADMIN_CONTENT | Bật/tắt chuyên mục blog, không tự đổi trạng thái từng bài trong chuyên mục.
                vynx_admin_require($data_user, 'content.write', true);
                $isUpdate = $db->update("post_category", ["status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật trạng thái chuyên mục bài viết (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableCategory':
                // VYNX-FEATURE: ADMIN_UPDATE | Danh mục dịch vụ legacy: chỉ thứ tự/trạng thái, không cấp phát hay thanh toán dịch vụ.
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("categories", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table Category (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableCategoryBoosting':
                // VYNX-FEATURE: ADMIN_LEGACY | Nhánh boosting còn trong source cũ, không dùng làm bằng chứng chức năng CloudVPS đã triển khai.
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("boostings", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table Category (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableSubCategory':
                // VYNX-FEATURE: ADMIN_UPDATE | Đổi hiển thị danh mục con local, quyền services.write vẫn kiểm riêng tại case.
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("subcategory", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table SubCategory (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableSubboosting':
                // VYNX-FEATURE: ADMIN_LEGACY | Danh mục con boosting legacy; việc giữ code không chứng minh route/giao diện hiện còn sử dụng.
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("subboostings", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table SubCategory (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateTableBanner':
                // VYNX-FEATURE: ADMIN_SETTINGS | Quyền system.write mới được đổi thứ tự và trạng thái banner website.
                vynx_admin_require($data_user, 'system.write', true);
                $isUpdate = $db->update("banner", ["stt" => !empty($_POST["stt"]) ? Anti_xss($_POST["stt"]) : 0, "status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Update Table banner (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'updateOrderBoosting':
                // VYNX-FEATURE: ADMIN_LEGACY | Chỉ cập nhật status/admin_note đơn boosting local; không phải workflow checkout VPS.
                vynx_admin_require($data_user, 'services.write', true);
                $isUpdate = $db->update("orders", ["status" => !empty($_POST["status"]) ? Anti_xss($_POST["status"]) : 0, "admin_note" => !empty($_POST["admin_note"]) ? Anti_xss($_POST["admin_note"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    insert_log($data_user['id'], "Cập nhật đơn hàng cày thuê (ID " . Anti_xss($_POST["id"]) . ")");
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;
            case 'removeBank':
                // VYNX-FEATURE: ADMIN_SETTINGS | Nhánh xóa cấu hình ngân hàng còn nằm trong dispatcher update; cần system.write.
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
                // VYNX-FEATURE: ADMIN_LEGACY | Xóa danh mục dịch vụ captcha legacy, không phải tắt CAPTCHA bảo vệ đăng nhập.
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
                // VYNX-FEATURE: COUPONS | Xóa mốc promotion sau kiểm tồn tại; không sửa số tiền giao dịch lịch sử.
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
                // VYNX-FEATURE: COUPONS | Chỉ xóa hàng cấu hình coupon; thao tác có log nhưng không phải transaction chung cùng log.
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
                // VYNX-FEATURE: ADMIN_UPDATE | Không khớp action thì không ghi DB; legacy chưa trả envelope lỗi cho nhánh này.
                break;
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
