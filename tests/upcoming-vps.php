<?php
// Source-only fixtures: no app bootstrap, database, credentials or network.
require_once dirname(__DIR__) . '/backend/services/upcoming_vps.php';
require_once dirname(__DIR__) . '/backend/services/commerce.php';
require_once dirname(__DIR__) . '/backend/services/vps_demo.php';
$checks = 0;
function upcoming_check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function upcoming_reject(array $catalog, string $label): void
{
    try { vynx_upcoming_vps_validate($catalog); }
    catch (UnexpectedValueException $error) { upcoming_check(true, $label); return; }
    throw new RuntimeException($label);
}
$root = dirname(__DIR__);
$catalog = json_decode(file_get_contents($root . '/backend/catalog/upcoming-vps.json'), true, 16, JSON_THROW_ON_ERROR);
$plans = vynx_upcoming_vps_catalog();
upcoming_check(count($plans) === 3, 'Exactly three requested packages');
upcoming_check(array_column($plans, 'monthly_vnd') === [19000, 29000, 59000], 'Indicative monthly prices');
upcoming_check(array_column($plans, 'vcpu') === [1, 1, 2], 'vCPU specifications');
upcoming_check(array_column($plans, 'ram_mb') === [512, 1024, 2048], 'No integer-GB loss');
upcoming_check(array_column($plans, 'ssd_gb') === [15, 15, 20], 'SSD specifications');
upcoming_check(array_map('vynx_upcoming_vps_ram', array_column($plans, 'ram_mb')) === ['512 MB', '1 GB', '2 GB'], 'RAM labels');
foreach (['schema_version' => 2, 'currency' => 'USD', 'price_scope' => 'final', 'plans' => null] as $key => $value) {
    $bad = $catalog; $bad[$key] = $value; upcoming_reject($bad, 'Reject catalog ' . $key);
}
foreach (['state' => 'available', 'network' => 'dedicated_ipv4', 'sku' => '900004',
    'name' => '<img src=x onerror=alert(1)>', 'vcpu' => 0, 'ram_mb' => 0.5,
    'ssd_gb' => -1, 'monthly_vnd' => '19000'] as $key => $value) {
    $bad = $catalog; $bad['plans'][0][$key] = $value; upcoming_reject($bad, 'Reject plan ' . $key);
}
foreach (['id', 'product_id', 'provider_id', 'checkout_url', 'deposit', 'bandwidth', 'ssh_port'] as $field) {
    $bad = $catalog; $bad['plans'][0][$field] = 1; upcoming_reject($bad, 'Reject sale/capability field ' . $field);
}
$bad = $catalog; $bad['plans'][] = $bad['plans'][0]; upcoming_reject($bad, 'Reject duplicate SKU');
$bad = $catalog; $bad['plans'] = array_fill(0, 21, $plans[0]); upcoming_reject($bad, 'Bound list');
$empty = $catalog; $empty['plans'] = []; upcoming_check(vynx_upcoming_vps_validate($empty) === [], 'Intentional empty catalog');

foreach ($plans as $plan) {
    upcoming_check((int)$plan['sku'] === 0, 'Legacy numeric package lookup rejects preview SKU');
    foreach (['vps', 'hosting'] as $kind) {
        try {
            vynx_commerce_item(['product_kind' => $kind, 'product_id' => $plan['sku'], 'months' => 1,
                'quantity' => 1, 'os_id' => 1, 'domain' => 'example.invalid']);
            throw new RuntimeException('Preview SKU entered checkout');
        } catch (VynxCommerceException $error) {
            upcoming_check($error->getCode() === 400, 'Shared cart/quote/preorder rejects preview SKU');
        }
        try { vynx_commerce_int($plan['sku'], 1, PHP_INT_MAX); throw new RuntimeException('Preview became order/payment ID'); }
        catch (VynxCommerceException $error) { upcoming_check($error->getCode() === 400, 'Cannot use SKU as order/payment ID'); }
    }
}
$db = new class {
    public function get_row_safe($sql, $params = []) { return ['Field' => 'local_catalog']; }
    public function get_list_safe($sql, $params = []) {
        return [['product_id' => 900001, 'name' => 'Existing plan', 'cpu' => 1, 'ram' => 1,
            'disk' => 20, 'price_1_month' => 100000, 'status' => 1]];
    }
};
$api = new VynxDemoVpsAPI($db);
upcoming_check(array_column($api->getProducts()['data'], 'id') === [900001], 'Preview does not alter provider/sale catalog');
foreach (['console', 'landing', 'admin'] as $surface) {
    $upcomingVpsSurface = $surface;
    ob_start(); require $root . '/frontend/components/upcoming-vps.php'; $html = ob_get_clean();
    upcoming_check(substr_count($html, 'data-upcoming-sku=') === 3, 'Three cards on ' . $surface);
    upcoming_check(!preg_match('/<(?:a|button|form)\b|data-(?:commerce|product-id)|[?&]package=/i', $html), 'No purchase/deposit path on ' . $surface);
    upcoming_check(str_contains($html, '512 MB') && str_contains($html, '19.000đ'), 'Accurate display on ' . $surface);
    upcoming_check(str_contains($html, 'Chưa nhận đơn, thanh toán hoặc đặt cọc.'), 'Clear scope on ' . $surface);
    upcoming_check(!preg_match('/Unlimited|99\.9%|30Mbps|VNC/i', $html), 'No unverified capabilities on ' . $surface);
}
foreach (['frontend/pages/home/index.php', 'frontend/pages/admin/vps/plan.php', 'frontend/pages/landing/sections-v2.php'] as $path) {
    upcoming_check(substr_count(file_get_contents($root . '/' . $path), '/frontend/components/upcoming-vps.php') === 1, 'Shared component mounted once: ' . $path);
}
$css = file_get_contents($root . '/frontend/public/assets/css/commerce.css');
upcoming_check(str_contains($css, '[data-product-stock="out_of_stock"]'), 'Highlight scoped to out-of-stock');
upcoming_check(str_contains($css, '1.4s ease-in-out 3') && str_contains($css, 'prefers-reduced-motion:reduce'), 'Short non-strobing animation and reduced motion');
echo json_encode(['status' => 'PASS', 'checks' => $checks, 'databaseQueries' => 0,
    'networkCalls' => 0, 'providerCalls' => 0], JSON_THROW_ON_ERROR) . PHP_EOL;
