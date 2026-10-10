<?php
$root = dirname(__DIR__);
$map = require $root . '/frontend/pages/landing/plan-data.php';
$checks = 0;
function check_landing(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
    echo 'PASS: ' . $message . PHP_EOL;
}
$demo = ['id' => 900001, 'name' => 'VPS Demo Basic', 'provider' => 'demo', 'cpu' => 1, 'ram' => 1, 'disk' => 20, 'pricing' => ['monthly' => ['amount' => 30000]]];
$live = ['id' => 'vps-A01', 'name' => 'Tên gói từ nhà cung cấp', 'cpu' => 2, 'ram' => 4, 'disk' => 30, 'bandwidth' => '1 TB', 'os' => 'Linux', 'pricing' => ['monthly' => ['amount' => 11000.5]]];
$plans = $map(['error' => 0, 'data' => [$demo, $live]], 10);
check_landing($plans[0]['id'] === '900001' && $plans[1]['id'] === 'vps-A01', 'Giữ nguyên mã gói, không ép ID chuỗi thành số');
check_landing($plans[0]['name'] === $demo['name'] && $plans[1]['name'] === $live['name'], 'Giữ nguyên tên gói');
check_landing($plans[0]['demo'] && !$plans[1]['demo'], 'Phân biệt demo theo provider của từng gói');
check_landing($plans[0]['price'] === 33000.0 && abs($plans[1]['price'] - 12100.55) < .000001, 'Không đổi công thức giá và lợi nhuận hiện tại');
check_landing(count($plans[0]['specs']) === 3 && count($plans[1]['specs']) === 5, 'Chỉ hiển thị thông số được cung cấp');
check_landing($plans[0]['specs'][2]['label'] === 'Lưu trữ', 'Không quảng cáo NVMe khi thiếu dữ liệu');
$minimal = $map(['error' => 0, 'data' => [['id' => 'only-id']]], 0);
check_landing($minimal[0]['specs'] === [] && $minimal[0]['price'] === null, 'Không bịa CPU, RAM, ổ đĩa hoặc giá khi thiếu dữ liệu');
check_landing($map(['error' => 1, 'data' => [$demo]], 10) === [], 'API lỗi không tạo gói giả');
check_landing($map(['error' => 0, 'data' => []], 10) === [], 'Danh mục trống hiển thị trạng thái trống');
check_landing(count($map(['error' => 0, 'data' => [$demo, $live, $demo, $live]], 0)) === 3, 'Giữ giới hạn ba gói trên landing');
$view = file_get_contents($root . '/frontend/pages/landing/index.php');
check_landing(str_contains($view, 'Thanh toán vẫn sử dụng số dư ví.') && str_contains($view, 'data-plan-provider'), 'Có cảnh báo ví và nhãn demo trước CTA');
check_landing(str_contains($view, "'/vps?package=' . rawurlencode(\$plan['id'])"), 'Giữ đường dẫn checkout và mã gói');
check_landing(!str_contains($view, 'Được chọn nhiều') && !str_contains($view, 'Bán chạy'), 'Không thêm nhãn phổ biến không có căn cứ');
check_landing(substr_count($view, 'data-admin-content="notice_home"') === 1 && strpos($view, 'data-admin-content="notice_home"') < strpos($view, '<section class="landing-hero'), 'Giữ thông báo admin ở vị trí gốc phía trên hero');
check_landing(!str_contains(file_get_contents($root . '/frontend/public/assets/css/landing-v2.css'), '--landing-primary:'), 'CSS V2 không định nghĩa lại màu thương hiệu');
check_landing(str_contains($view, 'vynx-console-real-v3-960.webp') && str_contains($view, 'dữ liệu mô phỏng'), 'Console dùng dashboard thật với dữ liệu mô phỏng theo yêu cầu đã duyệt');
check_landing(!preg_match('/vynx-(?:operations-showcase|support-console-card|datacenter-card|hero-cloud-vps|console-products|monitoring-security)\.(?:png|webp)/', $view), 'Không dùng lại ảnh landing cũ');
check_landing(!preg_match('/vynx-(?:infrastructure|hosting|automation|management|development)-v2(?:-\d+)?\.webp/', $view), 'Không còn tham chiếu bộ ảnh đồ chơi 3D đã thay');
preg_match_all('~/assets/images/landing/(vynx-[a-z0-9-]+-v3-\d+\.webp)~', $view, $assets);
$assets = array_unique($assets[1]);
check_landing(count($assets) === 12, 'Có đủ ảnh responsive và crop workstation mobile riêng');
foreach ($assets as $asset) {
    $info = getimagesize($root . '/frontend/public/assets/images/landing/' . $asset);
    check_landing($info !== false && $info['mime'] === 'image/webp', 'Asset WebP hợp lệ: ' . $asset);
}
echo "Kết quả: $checks/$checks đạt. Không kết nối database hoặc provider." . PHP_EOL;
