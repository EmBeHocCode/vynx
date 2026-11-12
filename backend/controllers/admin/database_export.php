<?php
/*
 * VYNX-FEATURE: DATABASE_EXPORT | Xuất database quản trị
 */
$root = dirname(__DIR__, 3);
$_SERVER['DOCUMENT_ROOT'] = $root;
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/database_export.php';
ini_set('display_errors', '0');
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');

// VYNX-FEATURE: DATABASE_EXPORT | Chỉ admin tối cao, POST, CSRF đúng và xác nhận export mới được đi tiếp tới dump DB.
$access = vynx_database_export_access((string)($_SERVER['REQUEST_METHOD'] ?? ''), $data_user ?? [], $_POST, (string)($_SESSION['csrf_token'] ?? ''));
if ($access !== 200) {
    http_response_code($access);
    if ($access === 405) header('Allow: POST');
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Không thể xuất SQL: yêu cầu không hợp lệ hoặc bạn không có quyền.');
}
if (time() - (int)($_SESSION['database_export_at'] ?? 0) < 60) {
    // VYNX-FEATURE: DATABASE_EXPORT | Hạn 60 giây theo session; khóa MySQL bên dưới mới ngăn hai bản export chạy đồng thời.
    http_response_code(429);
    header('Retry-After: 60');
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Vui lòng chờ 60 giây trước khi xuất SQL lần tiếp theo.');
}
$lockName = 'vynx:database-export';
// VYNX-FEATURE: DATABASE_EXPORT | GET_LOCK không chờ: đang có lượt khác thì trả 409 thay vì tạo thêm tiến trình dump.
$lock = $db->get_row_safe('SELECT GET_LOCK(?, 0) AS acquired', [$lockName]);
if ((int)($lock['acquired'] ?? 0) !== 1) {
    http_response_code(409);
    exit('Một bản SQL đang được xuất. Vui lòng thử lại sau.');
}
/* CHỨC NĂNG: XUẤT BẢN SAO DATABASE ĐỂ QUẢN TRỊ TẢI VỀ
 * Đến đây đã kiểm admin tối cao, POST/CSRF/xác nhận, khoảng nghỉ và khóa chống xuất đồng thời.
 * Service tạo file SQL tạm ngoài webroot; đợi xuất xong mới đặt header tải xuống và gửi nội dung.
 * finally đóng file, xóa bản tạm và nhả khóa dù thành công hay lỗi, không để link SQL công khai.
 * Xuất dữ liệu không phải khôi phục dữ liệu; endpoint này không import hoặc thay database hiện tại.
 */
$export = null;
$stream = null;
try {
    set_time_limit(180);
    $export = vynx_database_export_prepare($root, (string)database, (string)username, (string)password);
    // VYNX-FEATURE: DATABASE_EXPORT | Chỉ bắt đầu tải sau khi dump hoàn tất; export chứa dữ liệu nhạy cảm nên không lưu vào webroot.
    $stream = fopen($export['path'], 'rb');
    if ($stream === false) throw new RuntimeException('Cannot read completed database dump');
    // [Chuẩn bị tải SQL] Offset có thể bỏ đúng dòng prologue MariaDB không tương thích client cũ, không lọc dữ liệu nghiệp vụ.
    // Content-Length phía dưới tính phần còn lại từ offset để trình duyệt không chờ thêm byte không được gửi.
    $offset = vynx_database_export_offset($stream);
    $_SESSION['database_export_at'] = time();
    session_write_close();
    // VYNX-FEATURE: DATABASE_EXPORT | Nhả session và bỏ mọi buffer HTML để SQL không bị rewrite URL hoặc lẫn markup.
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $export['filename'] . '"');
    header('Content-Length: ' . (filesize($export['path']) - $offset));
    fpassthru($stream);
} catch (Throwable $error) {
    error_log('Database export failed: ' . get_class($error) . ' code ' . $error->getCode());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Không thể xuất SQL. Vui lòng thử lại hoặc liên hệ quản trị hệ thống.';
} finally {
    // VYNX-FEATURE: DATABASE_EXPORT | Dọn stream/file tạm và nhả khóa cả khi lỗi; không có thao tác restore/import trong endpoint này.
    if (is_resource($stream)) fclose($stream);
    if ($export !== null) vynx_database_export_cleanup($export['directory']);
    $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
}
