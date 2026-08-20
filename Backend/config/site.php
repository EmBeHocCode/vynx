<?php
declare(strict_types=1);

function vc_detect_base_url(): string
{
    $configured = getenv('VYNX_BASE_URL');
    if (is_string($configured) && trim($configured) !== '') {
        $base = '/' . trim($configured, '/') . '/';
        return $base === '//' ? '/' : $base;
    }

    $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if (str_starts_with($scriptName, '/VynxCloud/')) {
        return '/VynxCloud/';
    }

    return '/';
}

define('VC_BASE_URL', vc_detect_base_url());

function vc_url(string $path = ''): string
{
    return VC_BASE_URL . ltrim($path, '/');
}

function vc_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/helpers/auth.php';
require_once dirname(__DIR__) . '/helpers/products.php';
require_once dirname(__DIR__) . '/helpers/orders.php';

$site = [
    'name' => 'VynxCloud',
    'tagline' => 'Cloud VPS linh hoạt cho website và dự án số',
    'description' => 'VynxCloud cung cấp gói Cloud VPS, ví thanh toán, quản lý đơn hàng và khu vực MyVPS trong một tài khoản.',
];

$navItems = [
    ['label' => 'Trang chủ', 'href' => vc_url('#home')],
    ['label' => 'Gói VPS', 'href' => vc_url('products/')],
    ['label' => 'Quản lý VPS', 'href' => vc_url('#control')],
    ['label' => 'Quy trình', 'href' => vc_url('#workflow')],
    ['label' => 'FAQ', 'href' => vc_url('#faq')],
];

$plans = [];
try {
    foreach (array_slice(vynx_catalog_products(['sort' => 'featured']), 0, 3) as $product) {
        $specs = [];
        foreach (vynx_product_specs($product) as $spec) {
            $specs[] = trim((string) $spec['value']);
            if (count($specs) >= 4) {
                break;
            }
        }

        $plans[] = [
            'id' => (int) $product['id'],
            'name' => (string) $product['name'],
            'badge' => (string) ($product['badge'] ?: $product['category_name']),
            'price' => vynx_money((float) $product['price']),
            'desc' => (string) ($product['short_description'] ?? ''),
            'specs' => $specs,
            'featured' => !empty($product['is_featured']),
        ];
    }
} catch (Throwable) {
    $plans = [];
}

$useCases = [
    ['kicker' => 'WEB', 'title' => 'Website & Landing page', 'text' => 'Triển khai website giới thiệu, trang bán hàng hoặc ứng dụng PHP/Node.js với chi phí dễ kiểm soát.'],
    ['kicker' => 'SSH', 'title' => 'Học Linux & SSH', 'text' => 'Thực hành Ubuntu Server, SSH, Nginx, Apache và thao tác quản trị máy chủ trong môi trường riêng.'],
    ['kicker' => 'API', 'title' => 'API & dự án cá nhân', 'text' => 'Chạy API, webhook, backend nhỏ hoặc dịch vụ cần online liên tục để phục vụ học tập và sản phẩm thật.'],
    ['kicker' => 'JOB', 'title' => 'Cronjob & worker', 'text' => 'Vận hành tác vụ định kỳ, queue nhỏ, script nền hoặc bot hỗ trợ với lịch chạy chủ động.'],
];

$controlItems = [
    'Theo dõi trạng thái VPS đang hoạt động, hết hạn hoặc tạm ngưng',
    'Xem thông tin IP, hostname, SSH user, SSH port và tài nguyên gần nhất',
    'Quản lý ví, giao dịch, đơn hàng và lịch sử dịch vụ',
    'Nắm nhanh VPS sắp hết hạn hoặc cần kiểm tra vận hành',
];

$workflow = [
    ['step' => '01', 'title' => 'Chọn gói VPS', 'text' => 'Xem cấu hình CPU, RAM, dung lượng, giá theo tháng và chọn gói phù hợp nhu cầu.'],
    ['step' => '02', 'title' => 'Tạo tài khoản', 'text' => 'Đăng ký hoặc đăng nhập để lưu hồ sơ, số dư ví, đơn hàng và lịch sử dịch vụ.'],
    ['step' => '03', 'title' => 'Thanh toán', 'text' => 'Nạp ví, áp mã giảm giá nếu có và xác nhận đơn mua VPS trên hệ thống.'],
    ['step' => '04', 'title' => 'Theo dõi MyVPS', 'text' => 'Xem thông tin SSH, trạng thái dịch vụ, thời hạn sử dụng và các thao tác quản lý VPS.'],
];

$faqs = [
    ['q' => 'Sau khi mua thì xem VPS ở đâu?', 'a' => 'Thông tin VPS nằm trong MyVPS, gồm IP, hostname, SSH user, SSH port, thời hạn, trạng thái và lịch sử dịch vụ.'],
    ['q' => 'Người mới có dùng được không?', 'a' => 'Có. VynxCloud trình bày theo từng bước: chọn gói, tạo tài khoản, thanh toán, sau đó xem hướng dẫn SSH trong MyVPS.'],
    ['q' => 'VPS dùng để làm gì?', 'a' => 'VPS phù hợp để chạy website, API, học Linux, thử nghiệm backend, chạy cronjob hoặc vận hành dịch vụ nhỏ.'],
    ['q' => 'Nếu quên mật khẩu tài khoản thì sao?', 'a' => 'Bạn có thể dùng trang quên mật khẩu để tạo yêu cầu đặt lại thông tin đăng nhập và tiếp tục quản lý dịch vụ.'],
];
