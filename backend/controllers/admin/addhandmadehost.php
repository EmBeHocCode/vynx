<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($user) {
        try {
            // VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Nhập Hosting có sẵn cần services.write và các thông tin dịch vụ bắt buộc.
            // Luồng legacy này không có kiểm tra CSRF trực tiếp trong file, không coi tương đương endpoint hosting.php mới.
            if (!vynx_admin_can($data_user, 'services.write')) {
                die(JsonMsg('error', 'Bạn không có quyền truy cập vào trang này'));
            }
            if (empty($_POST["username"])) {
                die(JsonMsg('error', 'Vui lòng nhập tên người dùng'));
            }
            if (empty($_POST["package"])) {
                die(JsonMsg('error', 'Vui lòng chọn gói hosting'));
            }
            if (empty($_POST["domain"])) {
                die(JsonMsg('error', 'Vui lòng nhập tên miền'));
            }
            if (empty($_POST["month"])) {
                die(JsonMsg('error', 'Vui lòng chọn thời gian đăng ký'));
            }
            if (empty($_POST["ip"])) {
                die(JsonMsg('error', 'Vui lòng nhập ip'));
            }
            if (empty($_POST["account"])) {
                die(JsonMsg('error', 'Vui lòng nhập tài khoản hosting người dùng'));
            }
            if (empty($_POST["password"])) {
                die(JsonMsg('error', 'Vui lòng nhập mật khẩu hosting người dùng'));
            }
            if (empty($_POST["account_server"])) {
                die(JsonMsg('error', 'Vui lòng nhập tài khoản của máy chủ'));
            }
            if (!($product = $db->get_row("SELECT * FROM `hosting_packages` WHERE `id` = '" . Anti_xss($_POST["package"]) . "'"))) {
                die(JsonMsg('error', 'Gói hosting không tồn tại'));
            }
            if (!$whm = $db->get_row("SELECT * FROM `whm_info` WHERE `id`='" . $product['whm_id'] . "' AND `status`=1")) {
                die(JsonMsg('error', 'Máy chủ đang bảo trì, vui lòng quay lại sau'));
            }
            // VYNX-FEATURE: HOSTING_MANAGEMENT | Đối chiếu gói/WHM đang bật rồi tìm tài khoản khách còn hoạt động để gán chủ sở hữu.
            $username = Anti_xss($_POST["username"]);

            if (!$getUser = $db->get_row("SELECT * FROM `users` WHERE `username` = '" . $username . "' AND `banned` = 0 ")) {
                die(JsonMsg('error', 'Người dùng không tồn tại'));
            }

            $month = Anti_xss($_POST["month"]);
            $domain = Anti_xss($_POST["domain"]);
            $ip = Anti_xss($_POST["ip"]);
            $username = Anti_xss($_POST["username"]);
            $account = Anti_xss($_POST["account"]);
            $password = Anti_xss($_POST["password"]);
            $account_server = Anti_xss($_POST["account_server"]);
            // VYNX-FEATURE: HOSTING_MANAGEMENT | Giá/thời hạn được ghi theo số tháng nhập; không trừ ví hoặc tạo hóa đơn checkout ở đây.
            $total = $month * $product["price"];

            // [Nhập Hosting đã có] Chỉ tạo dữ liệu quản lý trên webshop từ tài khoản/IP người quản trị cung cấp.
            // server_whm và info_package là bản chụp để các lần quản lý sau tìm đúng máy chủ/gói.
            $info_whm = array();
            $info_whm['ip'] = $ip;
            $info_whm['username'] = $account_server;
            // VYNX-FEATURE: HOSTING_MANAGEMENT | Chỉ nhập bản ghi Hosting từ thông tin quản trị cung cấp, không gọi createHostingViaAPI.
            // Lưu snapshot gói và định danh server để các thao tác quản lý sau có dữ liệu đối chiếu.
            // [Gán chủ dịch vụ] user_id là khách vừa tra từ username, khác admin trong $data_user.
            // end_date tính tháng 30 ngày; số tiền chỉ ghi nhận, không trừ ví trong chức năng nhập tay.
            $db->insert("purchased_hosting", array(
                'user_id' => $getUser['id'],
                'package_id' => $product['id'],
                'ip' => $ip,
                'start_date' => time(),
                'end_date' => time() + (2592000 * $month),
                'username' => $account,
                'password' => $password,
                'month' => $month,
                'email' => $getUser['email'],
                'domain_name' => $domain,
                'server_whm' => json_encode($info_whm),
                'info_package' => json_encode($product),
                'price' => $total,
                'total' => $total,
                'status' => 'active',
                'created_at' => gettime(),
            ));
            // VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Ghi log và trả kết quả theo luồng legacy; chưa có transaction/đối soát như checkout VPS.
            insert_log($data_user['id'], 'Thực hiện tạo thủ công hosting tên miền: ' . $domain);
            die(JsonMsg('success', 'Đã tạo hosting thành công'));
        } catch (Exception $e) {

            die(JsonMsg('error', 'Đã xảy ra lỗi ngoại lệ'));
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
