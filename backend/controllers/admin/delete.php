<?php
// VYNX-FEATURE: ADMIN_DELETE | Dispatcher xóa dữ liệu legacy theo action; không có kiểm CSRF chung trong file này.
// admin.access chỉ mở cổng, từng case còn yêu cầu permission riêng; chú thích không thay việc bổ sung bảo vệ còn thiếu.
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
        // VYNX-FEATURE: ADMIN_DELETE | ID được ép về số nguyên dương trước truy vấn; tên bảng cố định theo case, không lấy từ form.
        /* CHỨC NĂNG: XÓA DỮ LIỆU TRONG QUẢN TRỊ
         * action chọn loại dữ liệu, id chọn bản ghi; tên bảng cố định trong case, không do khách đặt.
         * Kiểm quyền theo loại: xóa người dùng khác xóa bài viết, ngân hàng hay gói Hosting.
         * Có case xóa thêm ảnh local, có case chỉ xóa hàng DB; không tự hủy VPS/Hosting bên nhà cung cấp.
         * Lệnh xóa thành công mới ghi log và báo JSON, không phải tất cả case có transaction hoặc CSRF chung.
         * Đây là mô tả để trình bày source hiện tại, không coi chú thích là đã sửa giới hạn của code cũ.
         */
        switch ($action) {
            case 'removeUser':
                // VYNX-FEATURE: ADMIN_PERMISSIONS | Cần users.delete và quyền quản lý target; chặn tự xóa qua can_manage_user.
                // Đây là xóa hàng users, không tự cấp lệnh hủy VPS/Hosting tại nhà cung cấp.
                vynx_admin_require($data_user, 'users.delete', true);
                $check_user = $db->get_row("SELECT * FROM `users` WHERE `id` = {$id}");
                if (!$check_user) {
                    die(JsonMsg('error', 'Người dùng không tồn tại'));
                }
                // [Quyền xóa tài khoản cụ thể] users.delete chỉ là quyền chức năng; còn phải xét target là ai và chặn tự xóa.
                // Xóa hàng users không tự xóa VPS/Hosting ở provider; không diễn giải thao tác này là thu hồi toàn bộ dịch vụ.
                if (!vynx_admin_can_manage_user($data_user, $check_user, ['delete' => true])) {
                    die(JsonMsg('error', 'Bạn không có quyền xóa tài khoản này'));
                }
                $isRemove = $db->remove("users", " `id` = '$id' ");
                if ($isRemove) {
                    insert_log($data_user['id'], 'Thực hiện xóa thành viên [' . $check_user['username'] . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa người dùng thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa người dùng'));
                break;
            case 'removeBank':
                // VYNX-FEATURE: ADMIN_SETTINGS | Xóa cấu hình tài khoản ngân hàng local, không xóa lịch sử giao dịch tại ngân hàng.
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
            case 'removePost':
                // VYNX-FEATURE: ADMIN_CONTENT | Xóa bài blog trong posts rồi unlink ảnh theo đường dẫn đang lưu; khác forum_posts.
                // Xóa DB/ảnh/log là các bước riêng, chưa có rollback chung hoặc kiểm containment đường dẫn ảnh tại đây.
                vynx_admin_require($data_user, 'content.write', true);
                $post = $db->get_row("SELECT * FROM `posts` WHERE `id` = {$id}");
                if (!$post) {
                    die(JsonMsg('error', 'Bài viết không tồn tại'));
                }
                $isRemove = $db->remove("posts", " `id` = '$id' ");
                if ($isRemove) {
                    unlink('../..' . $post['image']);
                    insert_log($data_user['id'], 'Thực hiện xóa bài viết [' . $post['title'] . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa bài viết thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa bài viết'));
                break;
            case 'removeCategoryBlog':
                // VYNX-FEATURE: ADMIN_CONTENT | Xóa chuyên mục blog và icon local; không có bước chuyển bài sang chuyên mục khác trong case này.
                vynx_admin_require($data_user, 'content.write', true);
                $check_category = $db->get_row("SELECT * FROM `post_category` WHERE `id` = {$id}");
                if (!$check_category) {
                    die(JsonMsg('error', 'Chuyên mục không tồn tại'));
                }
                $isRemove = $db->remove("post_category", " `id` = '$id' ");
                if ($isRemove) {
                    unlink('../..' . $check_category['icon']);
                    insert_log($data_user['id'], 'Thực hiện xóa chuyên mục bài viết [' . $check_category['name'] . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa chuyên mục bài viết thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa chuyên mục bài viết'));
                break;
            case 'removePromotion':
                // VYNX-FEATURE: COUPONS | Xóa mốc khuyến mãi, không tính lại các giao dịch đã hưởng khuyến mãi trước đó.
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
                // VYNX-FEATURE: COUPONS | Kiểm mã tồn tại rồi xóa cấu hình coupon; không hoàn tiền hay điều chỉnh hóa đơn cũ.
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
            case 'removeWHM':
                // VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Chỉ xóa cấu hình WHM local; không gọi API hủy server/tài khoản Hosting.
                vynx_admin_require($data_user, 'services.write', true);
                $check_server = $db->get_row("SELECT * FROM `whm_info` WHERE `id` = {$id}");
                if (!$check_server) {
                    die(JsonMsg('error', 'Máy chủ không tồn tại'));
                }
                $isRemove = $db->remove("whm_info", " `id` = '$id' ");
                if ($isRemove) {
                    insert_log($data_user['id'], 'Thực hiện xóa máy chủ [' . $check_server['ip'] . ' - ' . $check_server['username'] . '] ra khỏi hệ thống');
                    die(JsonMsg('success', 'Xóa máy chủ thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa máy chủ'));
                break;
            case 'removePackage':
                // VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Từ chối xóa gói còn bản ghi purchased_hosting, tránh mất liên kết gói của khách.
                vynx_admin_require($data_user, 'services.write', true);
                $package = $db->get_row("SELECT * FROM hosting_packages WHERE id = {$id}");
                if (!$package) {
                    die(JsonMsg('error', 'Gói không tồn tại'));
                }
                if ($db->num_rows("SELECT * FROM `purchased_hosting` WHERE `package_id` = '{$package['id']}' ") > 0) {
                    die(JsonMsg('error', 'Không thể xóa gói hosting khi đang có khách hàng sử dụng'));
                }

                $isRemove = $db->remove("hosting_packages", " `id` = '$id' ");
                if ($isRemove) {
                    insert_log($data_user['id'], "Thực hiện xóa gói hosting " . $package['name']);
                    die(JsonMsg('success', 'Xóa gói thành công'));
                }
                die(JsonMsg('error', 'Đã xảy ra lỗi khi xóa gói'));
                break;
            default:
                // VYNX-FEATURE: ADMIN_DELETE | Action ngoài switch không được thực thi; nhánh legacy chưa trả JSON lỗi tường minh.
                break;
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
