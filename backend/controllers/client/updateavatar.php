<?php
/*
 * VYNX-FEATURE: ACCOUNT_AVATAR | Avatar và khung avatar
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function avatar_response($status, $message, $extra = [], $httpStatus = 200)
{
    http_response_code($httpStatus);
    echo json_encode(array_merge([
        'status' => $status,
        'msg' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// VYNX-FEATURE: ACCOUNT_AVATAR | Kiểm tra POST, user và CSRF trước khi chấp nhận tệp upload.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    avatar_response('error', 'Phương thức không hợp lệ', [], 405);
}

if (!$user || empty($data_user['id'])) {
    avatar_response('error', 'Vui lòng đăng nhập để thực hiện', [], 401);
}

$submittedToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($submittedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    avatar_response('error', 'Phiên làm việc đã hết hạn, vui lòng tải lại trang', [], 419);
}

if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar'])) {
    avatar_response('error', 'Vui lòng chọn một ảnh đại diện');
}

// VYNX-FEATURE: ACCOUNT_AVATAR | Phân loại lỗi upload PHP, xác nhận HTTP upload và giới hạn dung lượng 1 MB.
$upload = $_FILES['avatar'];
$uploadError = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
if ($uploadError !== UPLOAD_ERR_OK) {
    $uploadMessages = [
        UPLOAD_ERR_INI_SIZE => 'Ảnh vượt quá giới hạn tải lên của máy chủ',
        UPLOAD_ERR_FORM_SIZE => 'Ảnh có dung lượng quá lớn',
        UPLOAD_ERR_PARTIAL => 'Ảnh tải lên chưa hoàn tất',
        UPLOAD_ERR_NO_FILE => 'Vui lòng chọn một ảnh đại diện',
    ];
    avatar_response('error', $uploadMessages[$uploadError] ?? 'Không thể tải ảnh lên');
}

$tmpFile = (string)($upload['tmp_name'] ?? '');
$fileSize = (int)($upload['size'] ?? 0);
$maxFileSize = 1024 * 1024;

if (!is_uploaded_file($tmpFile)) {
    avatar_response('error', 'Tệp tải lên không hợp lệ');
}

if ($fileSize < 1 || $fileSize > $maxFileSize) {
    avatar_response('error', 'Ảnh sau khi nén phải nhỏ hơn 1 MB');
}

// VYNX-FEATURE: ACCOUNT_AVATAR | Dò MIME từ nội dung thay vì tin đuôi tên; chỉ nhận JPG/PNG/WebP.
$finfo = new finfo(FILEINFO_MIME_TYPE);
// [Kiểm loại ảnh] MIME được đọc từ tệp tạm, không dùng tên kiểu anh.png để kết luận đó là ảnh PNG.
// Map bên dưới quyết định cả loại được nhận lẫn đuôi file mới do server tạo.
$mimeType = (string)$finfo->file($tmpFile);
$allowedTypes = [
    'image/webp' => 'webp',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
];

if (!isset($allowedTypes[$mimeType])) {
    avatar_response('error', 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP');
}

// VYNX-FEATURE: ACCOUNT_AVATAR | Kiểm tra nội dung ảnh và giới hạn mỗi chiều 64–4096 pixel, từ chối tệp không giải mã được.
$imageInfo = @getimagesize($tmpFile);
if (!$imageInfo || empty($imageInfo[0]) || empty($imageInfo[1])) {
    avatar_response('error', 'Nội dung ảnh không hợp lệ');
}

$imageWidth = (int)$imageInfo[0];
$imageHeight = (int)$imageInfo[1];
if ($imageWidth < 64 || $imageHeight < 64 || $imageWidth > 4096 || $imageHeight > 4096) {
    avatar_response('error', 'Kích thước ảnh phải từ 64×64 đến 4096×4096 pixel');
}

// VYNX-FEATURE: ACCOUNT_AVATAR | Khung phải đúng mẫu ID và có PNG trong thư mục khung, không nhận đường dẫn tùy ý.
$frameId = strtolower(trim((string)($_POST['avatar_frame'] ?? '')));
if ($frameId !== '') {
    $frameRoot = realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/images/frame');
    if (!$frameRoot) {
        $frameRoot = realpath($_SERVER['DOCUMENT_ROOT'] . '/assets/images/frame');
    }
    if (!$frameRoot || !preg_match('/^a[1-9][0-9]{0,2}$/', $frameId) || !is_file($frameRoot . DIRECTORY_SEPARATOR . $frameId . '.png')) {
        avatar_response('error', 'Khung ảnh đã chọn không hợp lệ');
    }
}

$uploadRoot = realpath($_SERVER['DOCUMENT_ROOT']) . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . 'avatars';
if (!is_dir($uploadRoot) && !mkdir($uploadRoot, 0755, true) && !is_dir($uploadRoot)) {
    avatar_response('error', 'Không thể tạo thư mục lưu avatar', [], 500);
}

// VYNX-FEATURE: ACCOUNT_AVATAR | Tự sinh tên ngẫu nhiên theo user; đuôi tệp lấy từ MIME đã kiểm tra.
$extension = $allowedTypes[$mimeType];
$frameSegment = $frameId !== '' ? '-layer-' . $frameId : '';
$filename = 'avatar-' . (int)$data_user['id'] . $frameSegment . '-' . bin2hex(random_bytes(16)) . '.' . $extension;
$targetFile = $uploadRoot . DIRECTORY_SEPARATOR . $filename;
$avatarUrl = '/upload/avatars/' . $filename;

if (!move_uploaded_file($tmpFile, $targetFile)) {
    avatar_response('error', 'Không thể lưu ảnh đại diện', [], 500);
}

$oldAvatar = (string)($data_user['avatar'] ?? '');
// [Hai nơi cần đồng bộ] File ảnh đã được lưu, giờ mới đổi đường dẫn trong users của chính tài khoản đăng nhập.
// Nếu DB lỗi thì xóa ảnh mới; nếu DB thành công mới xét xóa ảnh cũ để tránh avatar trỏ vào file không còn.
$updated = $db->update_safe('users', [
    'avatar' => $avatarUrl,
], '`id` = ?', [(int)$data_user['id']]);

// VYNX-FEATURE: ACCOUNT_AVATAR | Ghi database lỗi thì xóa ảnh vừa upload; chỉ dọn ảnh cũ sau khi cập nhật thành công.
if (!$updated) {
    @unlink($targetFile);
    avatar_response('error', 'Không thể cập nhật avatar trong cơ sở dữ liệu', [], 500);
}

if (preg_match('#^/upload/avatars/avatar-[0-9]+(?:-(?:frame|layer)-a[1-9][0-9]{0,2})?-[a-f0-9]{32}\.(webp|jpg|png)$#i', $oldAvatar)) {
    // VYNX-FEATURE: ACCOUNT_AVATAR | Chỉ xóa ảnh cũ đúng mẫu và realpath nằm trong upload/avatars, không xóa tệp bên ngoài.
    $oldFile = realpath($_SERVER['DOCUMENT_ROOT'] . $oldAvatar);
    $avatarRoot = realpath($uploadRoot);
    if ($oldFile && $avatarRoot) {
        $avatarPrefix = rtrim($avatarRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        // [Chỉ dọn ảnh cũ đúng thư mục] So prefix có dấu phân cách cuối để không nhầm thư mục có tên gần giống.
        // Đồng thời không xóa targetFile vừa lưu dù dữ liệu cũ vô tình trỏ trùng nó.
        if (strncmp($oldFile, $avatarPrefix, strlen($avatarPrefix)) === 0 && $oldFile !== realpath($targetFile)) {
            @unlink($oldFile);
        }
    }
}

insert_log((int)$data_user['id'], 'Cập nhật ảnh đại diện');
avatar_response('success', 'Đã cập nhật ảnh đại diện', [
    'avatar_url' => $avatarUrl,
    'avatar_frame' => $frameId,
]);
