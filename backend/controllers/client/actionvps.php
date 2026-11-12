<?php
/*
 * VYNX-FEATURE: VPS_POWER | Bật, dừng và khởi động lại VPS
 * VYNX-FEATURE: VPS_REINSTALL | Cài lại hệ điều hành VPS
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/service_management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

// VYNX-FEATURE: VPS_MANAGEMENT | CSRF và đăng nhập được kiểm tra trước các nhánh điều khiển hoặc tra trạng thái giao dịch.
if (!vynx_management_csrf($_POST, $_SESSION)) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập!'));
}

/* CHỨC NĂNG: QUẢN LÝ VPS ĐÃ MUA - CHỌN THAO TÁC
 * Trang quản lý gửi $action theo nút khách vừa bấm: start, stop, restart, get_os_list hoặc reinstall.
 * File này nhận và xử lý yêu cầu, không vẽ nút. checkout_status là nhánh hỏi lại kết quả gia hạn/nâng cấp,
 * đi riêng ở dưới, không phải lệnh điều khiển máy. Các lệnh máy phải kiểm VPS thuộc tài khoản trước khi gọi API.
 */
$action = isset($_POST['action']) ? Anti_xss($_POST['action']) : '';

/* VYNX-FEATURE: VPS_MANAGEMENT
 * Giao diện hỏi kết quả của một giao dịch đã gửi bằng mã cũ, không mua/gia hạn lại ngay trong nhánh này.
 * Chỉ nhận loại renew/upgrade; truyền ID tài khoản từ phiên cho service để không tra giao dịch của người khác.
 * Chưa tìm thấy kết quả thì báo not_found và terminal=false, không kết luận đã thu tiền hay đã hoàn tiền.
 */
if ($action === 'checkout_status') {
    $operation = $_POST['operation'] ?? '';
    if (!in_array($operation, ['renew', 'upgrade'], true)) vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Loại giao dịch không hợp lệ.']);
    $response = vynx_vps_request_status($db, (int)$data_user['id'], $operation, (int)($_POST['vps_id'] ?? 0), $_POST);
    vynx_management_reply($response ?? ['status' => 'not_found', 'terminal' => false, 'msg' => 'Chưa có kết quả. Chỉ gửi lại đúng yêu cầu với mã giao dịch đã lưu, không tạo mã mới.']);
}

$local_vps_id = isset($_POST['vps_id']) ? (int)$_POST['vps_id'] : 0;
if (!$local_vps_id) {
    die(JsonMsg('error', 'Thiếu ID VPS'));
}

/* VYNX-FEATURE: VPS_MANAGEMENT
 * ID dịch vụ phải gắn với user_id đang đăng nhập, sau đó mới kiểm tra hạn và trạng thái.
 */
// $local_vps_id là ID hàng tbl_cloudvps trên webshop. Cùng một truy vấn phải khớp cả ID máy và user_id
// của người đang đăng nhập. Nếu khách sửa ID trên form sang máy người khác, truy vấn không tìm thấy hàng đó.
$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$local_vps_id}' AND `user_id` = '{$data_user['id']}'");
if (!$vps) {
    die(JsonMsg('error', 'VPS không tồn tại hoặc bạn không có quyền!'));
}

// VYNX-FEATURE: VPS_MANAGEMENT | Đúng chủ sở hữu rồi vẫn chưa gửi lệnh ngay: phải còn hạn và status=active.
// end_date là mốc hết hạn; nhỏ hơn time() thì đã qua hạn. status ở đây là trạng thái dịch vụ trên webshop,
// không phải số đo máy ảo đang bật hay tắt. Khách không dùng nút Start để tự mở dịch vụ đã suspended.
if ($vps['end_date'] < time()) {
    die(JsonMsg('error', 'VPS đã hết hạn!'));
}
if ($vps['status'] !== 'active') die(JsonMsg('error', 'Dịch vụ không ở trạng thái hoạt động.'));

// VYNX-FEATURE: VPS_MANAGEMENT | Một VPS có hai ID khác mục đích: id để webshop quản lý, vps_id để nơi cấp máy nhận lệnh.
// Lấy vps_id và provider từ bản ghi vừa kiểm quyền, không nhận trực tiếp hai giá trị này từ form.
// TdhostAPI chọn luồng demo/live theo provider; demo chỉ mô phỏng nên không điều khiển máy thật.
$api_vps_id = $vps['vps_id'];
$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');

// VYNX-FEATURE: VPS_REINSTALL | Lấy danh sách OS theo server của đúng gói VPS, không tin os_id tùy ý từ trình duyệt.
if (in_array($action, ['get_os_list', 'reinstall'], true)) {
    $products = $vpsApi->getProducts('vps');
    // [OS đúng nơi cấp] Mỗi máy chủ có thể dùng mã OS khác nhau dù cùng tên hệ điều hành.
    // Từ package_id tìm server_id rồi mới tải OS, không nhận os_id bất kỳ trên form để rebuild.
    $serverId = null;
    foreach ($products['data'] ?? [] as $product) {
        if ((int)$product['id'] === (int)$vps['package_id']) $serverId = $product['server_id'] ?? null;
    }
    if (!$serverId) vynx_management_reply(['status' => 'error', 'msg' => 'Không xác định được máy chủ của VPS để tải hệ điều hành.']);
    $osList = $vpsApi->getOsList((int)$serverId);
    $options = [];
    if (($osList['error'] ?? 1) === 0) {
        foreach ($osList['data']['os-vps'] ?? [] as $os) {
            if (isset($os['os-id'], $os['os-name'])) $options[] = ['id' => (int)$os['os-id'], 'name' => (string)$os['os-name']];
        }
    }
    if ($action === 'get_os_list') vynx_management_reply(['status' => $options ? 'success' : 'error', 'data' => $options, 'msg' => $options ? '' : 'Không tải được hệ điều hành của VPS.']);
}

/* VYNX-FEATURE: VPS_POWER
 * Gửi lệnh nguồn qua adapter; phản hồi đã gửi lệnh chưa phải lần đo lại máy đang chạy.
 */
// BẬT/TẮT/KHỞI ĐỘNG LẠI: chỉ ba tên này được chuyển vào actionVps.
// error=0 thì ghi ai đã gửi lệnh cho máy nào và trả "đã gửi lệnh". Không có truy vấn đo lại máy trong nhánh này,
// nên không diễn giải JSON thành bảo đảm máy đã khởi động xong hoặc dịch vụ bên trong máy đã truy cập được.
if (in_array($action, ['start', 'stop', 'restart'])) {
    $res = $vpsApi->actionVps($api_vps_id, $action);
    if (isset($res['error']) && $res['error'] == 0) {
        vynx_management_log($db, (int)$data_user['id'], "Thực hiện lệnh $action cho VPS #" . $local_vps_id);
        die(JsonMsg('success', 'Đã gửi lệnh ' . strtoupper($action) . ' thành công!'));
    } else {
        die(JsonMsg('error', 'Lỗi từ API: ' . ($res['message'] ?? 'Không xác định')));
    }
} elseif ($action === 'reinstall') {
    /* VYNX-FEATURE: VPS_REINSTALL
     * CÀI LẠI HỆ ĐIỀU HÀNH: không giống restart; có thể thay hệ điều hành và làm mất dữ liệu trên máy.
     * $options đã được tải theo server của gói VPS ở phía trên. array_column lấy riêng các ID hệ điều hành,
     * in_array kiểm OS khách chọn có trong danh sách đó không. Không có/không khớp thì dừng trước khi gọi API.
     * Khối này chưa có bước xác nhận hai lần phía server; đừng nhầm kiểm OS với xác nhận khách đã sao lưu.
     */
    $os_id = isset($_POST['os_id']) ? (int)$_POST['os_id'] : 0;
    
    if (!$os_id || !in_array($os_id, array_column($options, 'id'), true)) {
        die(JsonMsg('error', 'Thiếu hệ điều hành'));
    }
    // VYNX-FEATURE: VPS_REINSTALL | OS phải nằm trong danh sách server đã tải; password client bị từ chối vì provider cấp lại mật khẩu.
    if (!empty($_POST['password'])) vynx_management_reply(['status' => 'error', 'msg' => 'Nhà cung cấp tự cấp mật khẩu sau khi cài lại. Không hỗ trợ đặt mật khẩu qua yêu cầu này.']);
    
    // Gọi API qua lớp TdhostAPI đã được cập nhật
    $res = $vpsApi->actionVps($api_vps_id, 'reinstall', $os_id);
    
    if (isset($res['error']) && $res['error'] == 0) {
        // VYNX-FEATURE: VPS_REINSTALL | Nơi cấp máy đã báo nhận lệnh thành công, mới cập nhật thông tin trong webshop.
        // Chỉ dùng password nếu phản hồi trả về một chuỗi; có thì encryptAES trước khi lưu, không có thì lưu chuỗi rỗng.
        // Mã hóa mật khẩu VPS khác với băm mật khẩu đăng nhập: phần này cần có thể giải mã lại khi hiển thị thông tin máy.
        $new_pass = is_string($res['data']['password'] ?? null) ? $res['data']['password'] : '';
        $db->update("tbl_cloudvps", [
            'os_id' => $os_id,
            'password' => $new_pass !== '' ? encryptAES($new_pass) : ''
        ], " `id` = '{$local_vps_id}' ");
        
        vynx_management_log($db, (int)$data_user['id'], "Cài lại HĐH cho VPS #" . $local_vps_id);
        die(JsonMsg('success', $vpsApi->isDemo() ? 'Đã cài lại hệ điều hành mô phỏng. Không có máy chủ thật.' : 'Đã gửi lệnh cài lại hệ điều hành thành công! Vui lòng chờ 3-5 phút.'));
    } else {
        die(JsonMsg('error', 'Lỗi cài lại: ' . ($res['message'] ?? 'Không xác định')));
    }
}

// VYNX-FEATURE: VPS_MANAGEMENT | Action ngoài các nhánh hỗ trợ bị từ chối, không chuyển thẳng tên action tùy ý qua API.
die(JsonMsg('error', 'Hành động không hợp lệ'));
