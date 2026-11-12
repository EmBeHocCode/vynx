<?php
// VYNX-FEATURE: AI_READ_TOOLS_STAGING | Adapter HTTP cho gateway chỉ đọc; không nạp bootstrap có tác dụng phụ của webshop.
require_once __DIR__ . '/meow_read_facade.php';

/** Dùng chung cho callback riêng và nơi gửi chat đã xác thực; không nạp phần khởi tạo web. */
function vynx_meow_read_factory(): array
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Chỉ nạp factory từ cấu hình server nằm ngoài source root và đúng cặp gateway/facade.
    // Factory là code PHP tin cậy do vận hành quản lý, tuyệt đối không lấy đường dẫn từ request hoặc model.
    $path = realpath((string)getenv('MEOW_READ_FACTORY_FILE'));
    $root = realpath(dirname(__DIR__, 2));
    if (!$path || !$root || str_starts_with(strtolower($path), strtolower($root . DIRECTORY_SEPARATOR)) || !is_file($path)) throw new RuntimeException('Factory unavailable');
    $factory = require $path;
    if (!is_callable($factory)) throw new RuntimeException('Factory unavailable');
    $services = $factory();
    if (!is_array($services) || count($services) !== 2 || !($services[0] instanceof MeowReadGateway) || !($services[1] instanceof MeowReadFacade)) throw new RuntimeException('Factory unavailable');
    return $services;
}

/** Kiểm điều kiện của kết nối trước khi khởi tạo các thành phần riêng, ứng dụng hoặc DB. */
function vynx_meow_read_transport_gate(string $method, bool $tls, string $authorization, $key, $enabled, $environment): int
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Đóng bằng 404 nếu chưa bật hoặc sai môi trường; so sánh Bearer bằng hash_equals.
    if ($enabled !== '1' || !in_array($environment, ['test','staging'], true)) return 404;
    if ($method !== 'POST') return 405;
    if (!$tls || !is_string($key) || strlen($key) < 32 || strlen($key) > 256 || preg_match('/[\s\x00-\x1f]/', $key)) return 403;
    return hash_equals('Bearer ' . $key, $authorization) ? 200 : 403;
}

function vynx_meow_read_dispatch(MeowReadGateway $gateway, MeowReadFacade $facade, string $operation, string $body): array
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Chỉ consume/read với JSON tối đa 8 KiB; kết quả tối đa 64 KiB, lỗi trả mã chung.
    // Không có operation cấp ticket công khai hay thực thi lệnh quản trị trong dispatcher này.
    if (strlen($body) > 8192) return [413, ['error'=>'REQUEST_REJECTED']];
    try {
        if (!in_array($operation, ['consume','read'], true)) return [404, ['error'=>'REQUEST_REJECTED']];
        $input = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($input)) throw new InvalidArgumentException('Invalid request');
        // [Hai API khác nhau] consume đổi vé lấy quyền tạm, read dùng quyền đó gọi tool cụ thể qua facade.
        // Dispatcher chỉ có hai nhánh này, không có tên công cụ ghi tiền/xóa máy tùy ý do model yêu cầu.
        $result = $operation === 'consume' ? $gateway->consume($input) : $gateway->read($input, $facade);
        if (strlen(json_encode($result, JSON_THROW_ON_ERROR)) > 65536) throw new RuntimeException('Response unavailable');
        return [200, $result];
    } catch (DomainException $error) { return [403, ['error'=>'REQUEST_REJECTED']]; }
    catch (JsonException | InvalidArgumentException $error) { return [400, ['error'=>'REQUEST_REJECTED']]; }
    catch (Throwable $error) { return [503, ['error'=>'BACKEND_UNAVAILABLE']]; }
}

/** Chỉ gọi từ phần xử lý gửi tin PHP, không mở thành endpoint để trình duyệt tự hỏi quyền công cụ. */
function vynx_meow_read_issue_for_current_chat(MeowReadGateway $gateway, string $channel, string $room, string $csrf, string $guestToken = ''): array
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Backend tự sinh hai UUID cho lượt xử lý; quyền và phòng thật được gateway gắn theo session.
    $uuid = static function (): string {
        $bytes = random_bytes(16); $bytes[6] = chr((ord($bytes[6]) & 15) | 64); $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
        $hex = bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20);
    };
    return $gateway->issueCurrent($channel, $room, $csrf, $uuid(), $uuid(), $guestToken);
}
