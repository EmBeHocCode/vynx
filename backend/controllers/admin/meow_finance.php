<?php
/*
 * VYNX-FEATURE: AI_FINANCE | Đề nghị tài chính AI có bằng chứng và hạn mức
 */
$root = dirname(__DIR__,3);
// VYNX-FEATURE: AI_FINANCE | Từ chối body khai báo quá 8 KB trước bootstrap; không nhận hội thoại dài như payload thao tác tiền.
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) { http_response_code(413); exit; }
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/ai_finance.php';
ini_set('display_errors','0');
while (ob_get_level()>0) ob_end_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
$isLoggedIn = !empty($data_user['id']);
// VYNX-FEATURE: AI_FINANCE | Cổng mở endpoint cần phiên đăng nhập và finance.view hoặc role bot; chưa cấp quyền duyệt tiền tại đây.
// Service đọc lại actor/policy theo từng action, POST còn cần CSRF, GET chỉ dùng đọc state.
$canOpenFinance = $isLoggedIn && (vynx_admin_can($data_user, 'finance.view') || (($data_user['level'] ?? '') === 'ai_bot'));
if (!$isLoggedIn || !$canOpenFinance || !in_array($method, ['GET', 'POST'], true)
    || ($method === 'POST' && ((string)($_SESSION['csrf_token'] ?? '') === '' || !is_string($_POST['csrf_token'] ?? null) || !hash_equals((string)$_SESSION['csrf_token'], $_POST['csrf_token'])))) {
    $status = !$isLoggedIn ? 401 : (!in_array($method, ['GET', 'POST'], true) ? 405 : 403);
    http_response_code($status);
    if ($status===405) header('Allow: GET, POST');
    echo json_encode(['status'=>'error','message'=>'Không có quyền hoặc CSRF không hợp lệ.'],JSON_UNESCAPED_UNICODE); exit;
}
$actor = $data_user;
// VYNX-FEATURE: AI_FINANCE | Nhả khóa PHP session sau kiểm tra request; quyền và dữ liệu cần thiết sẽ được xác minh lại trong transaction service.
if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
try {
    // [Đọc hay quyết định tiền?] GET chỉ đọc state; các hành động đề nghị/duyệt/chính sách phải đi POST đã kiểm CSRF.
    // Mã action chọn hàm cố định bên dưới, không chạy SQL hoặc tên công cụ do hội thoại tự đưa ra.
    $action = $method==='GET' ? ($_GET['action'] ?? 'state') : ($_POST['action'] ?? null);
    if (!is_string($action)) throw new InvalidArgumentException('Thao tác không hợp lệ.');
    if (!vynx_ai_finance_ready($db)) throw new VynxAiFinanceDenied('Chưa cài migration tài chính AI. Chưa có tiền nào được thay đổi.');
    // VYNX-FEATURE: AI_FINANCE | Allowlist state/propose/approve/reject/policy, không thực thi lệnh do model tự đặt tên.
    // Propose chỉ lập đề nghị từ evidence; approve phải qua xác nhận, quyền, hạn mức và audit ở service.
    /* CHỨC NĂNG: ĐỀ NGHỊ VÀ DUYỆT TÀI CHÍNH CÓ BẰNG CHỨNG
     * state chỉ đọc; propose tạo đề nghị từ evidence_id/nonce, không lấy số tiền tùy ý do chat bịa ra.
     * approve/reject giao service đọc lại quyền, kiểm xác nhận và chính sách trước khi quyết định.
     * policy thay cấu hình kiểm soát, không phải cùng thao tác với duyệt một đề nghị cụ thể.
     * Có quyền mở trang không tự có quyền duyệt; các hàm trong services/ai_finance.php kiểm tiếp.
     * Chat hỗ trợ công khai không đi qua luồng này chỉ vì khách nhắn yêu cầu nạp số dư.
     */
    if ($method==='GET' && $action==='state') $result = ['status'=>'success','data'=>vynx_ai_finance_view($db,$actor)];
    elseif ($method==='POST' && $action==='propose') $result = ['status'=>'success','data'=>vynx_ai_finance_propose($db,$actor,$_POST['evidence_id'] ?? null,$_POST['nonce'] ?? null)];
    elseif ($method==='POST' && in_array($action,['approve','reject'],true)) $result = vynx_ai_finance_decide($db,$actor,$_POST['id'] ?? null,$action,$_POST['confirmed'] ?? null);
    elseif ($method==='POST' && $action==='policy') {
        vynx_ai_finance_configure($db,$actor,$_POST);
        $result = ['status'=>'success'];
    } else throw new InvalidArgumentException('Thao tác không được hỗ trợ.');
    echo json_encode($result,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    // VYNX-FEATURE: AI_FINANCE | Chỉ lỗi đầu vào/nghiệp vụ được trả chi tiết; lỗi kỹ thuật dùng thông báo chung và log loại exception.
    $safe = $error instanceof VynxAiFinanceDenied || $error instanceof InvalidArgumentException;
    http_response_code($error instanceof InvalidArgumentException ? 400 : ($safe ? 409 : 500));
    error_log('Vynx AI finance rejected (' . get_class($error) . ')');
    echo json_encode(['status'=>'error','message'=>$safe ? $error->getMessage() : 'Không thể hoàn tất tài chính. Không duyệt lại trước khi kiểm tra nhật ký.'],JSON_UNESCAPED_UNICODE);
}
