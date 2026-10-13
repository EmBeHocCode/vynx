<?php
$root = dirname(__DIR__,3);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) { http_response_code(413); exit; }
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/ai_finance.php';
ini_set('display_errors','0');
while (ob_get_level()>0) ob_end_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
$access = vynx_ai_access($method,$data_user ?? [],$_POST,(string)($_SESSION['csrf_token'] ?? ''));
if ($access !== 200) {
    http_response_code($access);
    if ($access===405) header('Allow: GET, POST');
    echo json_encode(['status'=>'error','message'=>'Không có quyền hoặc CSRF không hợp lệ.'],JSON_UNESCAPED_UNICODE); exit;
}
$actor = $data_user;
if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
try {
    $action = $method==='GET' ? ($_GET['action'] ?? 'state') : ($_POST['action'] ?? null);
    if (!is_string($action)) throw new InvalidArgumentException('Thao tác không hợp lệ.');
    if (!vynx_ai_finance_ready($db)) throw new VynxAiFinanceDenied('Chưa cài migration tài chính AI. Chưa có tiền nào được thay đổi.');
    if ($method==='GET' && $action==='state') $result = ['status'=>'success','data'=>vynx_ai_finance_view($db,$actor)];
    elseif ($method==='POST' && $action==='propose') $result = ['status'=>'success','data'=>vynx_ai_finance_propose($db,$actor,$_POST['evidence_id'] ?? null,$_POST['nonce'] ?? null)];
    elseif ($method==='POST' && in_array($action,['approve','reject'],true)) $result = vynx_ai_finance_decide($db,$actor,$_POST['id'] ?? null,$action,$_POST['confirmed'] ?? null);
    elseif ($method==='POST' && $action==='policy') {
        vynx_ai_finance_configure($db,$actor,$_POST);
        $result = ['status'=>'success'];
    } else throw new InvalidArgumentException('Thao tác không được hỗ trợ.');
    echo json_encode($result,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $safe = $error instanceof VynxAiFinanceDenied || $error instanceof InvalidArgumentException;
    http_response_code($error instanceof InvalidArgumentException ? 400 : ($safe ? 409 : 500));
    error_log('Vynx AI finance rejected (' . get_class($error) . ')');
    echo json_encode(['status'=>'error','message'=>$safe ? $error->getMessage() : 'Không thể hoàn tất tài chính. Không duyệt lại trước khi kiểm tra nhật ký.'],JSON_UNESCAPED_UNICODE);
}
