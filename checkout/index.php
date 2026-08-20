<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';
require __DIR__ . '/../Frontend/layouts/layout.php';

$user = vynx_require_auth();
$productId = (int) ($_GET['product_id'] ?? $_POST['product_id'] ?? 0);
$product = $productId > 0 ? vynx_product_find($productId) : null;

if ($product === null) {
    vynx_flash('danger', 'Không tìm thấy gói VPS cần thanh toán.');
    vynx_redirect('products/');
}

$billingOptions = [
    1 => ['label' => '1 tháng', 'hint' => 'Dùng thử linh hoạt'],
    3 => ['label' => '3 tháng', 'hint' => 'Phù hợp đa số nhu cầu'],
    6 => ['label' => '6 tháng', 'hint' => 'Ổn định cho dự án dài hơn'],
    12 => ['label' => '12 tháng', 'hint' => 'Theo dõi trọn năm'],
];
$osOptions = ['Ubuntu 22.04 LTS', 'Debian 12', 'AlmaLinux 9'];
$selectedMonths = (int) ($_POST['billing_months'] ?? $_GET['months'] ?? 1);
if (!array_key_exists($selectedMonths, $billingOptions)) {
    $selectedMonths = 1;
}
$selectedOs = (string) ($_POST['os'] ?? 'Ubuntu 22.04 LTS');
if (!in_array($selectedOs, $osOptions, true)) {
    $selectedOs = 'Ubuntu 22.04 LTS';
}
$baseConfig = vynx_order_base_config($product);
$unitPrice = (float) ($product['price'] ?? 0);
$total = $unitPrice * $selectedMonths;
$walletBalance = (float) ($user['wallet_balance'] ?? 0);

if (vynx_is_post()) {
    if (!vynx_verify_csrf()) {
        vynx_flash('danger', 'Phiên thanh toán không hợp lệ, vui lòng thử lại.');
        vynx_redirect('checkout/index.php?product_id=' . $productId);
    }

    $result = vynx_checkout_create_order(
        (int) $user['id'],
        $productId,
        $selectedMonths,
        $selectedOs,
        (string) ($_POST['setup_note'] ?? '')
    );

    if (!empty($result['ok'])) {
        vynx_flash('success', 'Thanh toán thành công. Đơn VPS đã được tạo và chuyển sang trạng thái chờ setup.');
        vynx_redirect('profile/order.php?id=' . (int) $result['order_id']);
    }

    $status = (string) ($result['status'] ?? 'failed');
    if ($status === 'insufficient_balance') {
        vynx_flash('danger', 'Số dư ví chưa đủ. Bạn cần nạp thêm khoảng ' . vynx_money((float) ($result['need'] ?? 0)) . ' để mua gói này.');
        vynx_redirect('profile/index.php?tab=wallet');
    }

    $message = [
        'out_of_stock' => 'Gói VPS này hiện tạm hết hàng.',
        'invalid_price' => 'Giá gói chưa hợp lệ, vui lòng chọn gói khác.',
        'not_found' => 'Không tìm thấy gói VPS cần thanh toán.',
    ][$status] ?? 'Chưa tạo được đơn hàng, vui lòng thử lại.';
    vynx_flash('danger', $message);
    vynx_redirect('checkout/index.php?product_id=' . $productId);
}

vynx_render_layout(function (array $routes) use ($product, $billingOptions, $osOptions, $selectedMonths, $selectedOs, $baseConfig, $unitPrice, $total, $walletBalance): void {
?>

<main class="vynx-product-page vynx-checkout-page">
    <section class="vynx-checkout-hero glass-card">
        <div>
            <span class="vynx-kicker">Checkout VPS</span>
            <h1>Kiểm tra gói trước khi thanh toán.</h1>
            <p>Chọn chu kỳ sử dụng, hệ điều hành và xác nhận thanh toán bằng ví VynxCloud. Sau khi thanh toán, đơn sẽ xuất hiện trong MyVPS để theo dõi setup.</p>
        </div>
        <a class="btn-secondary vynx-small-btn" href="<?= vc_e(vc_url('products/show.php?id=' . (int) $product['id'])) ?>">Quay lại chi tiết</a>
    </section>

    <?php require __DIR__ . '/../Frontend/partials/flash.php'; ?>

    <form class="vynx-checkout-grid" method="post" action="<?= vc_e(vc_url('checkout/index.php')) ?>">
        <?= vynx_csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

        <section class="vynx-checkout-card glass-card">
            <div class="vynx-checkout-card-head">
                <span class="material-symbols-outlined" aria-hidden="true">dns</span>
                <div>
                    <h2><?= vc_e((string) $product['name']) ?></h2>
                    <p><?= vc_e((string) ($product['short_description'] ?? 'Gói VPS cho dự án số.')) ?></p>
                </div>
            </div>

            <div class="vynx-checkout-spec-grid">
                <?php foreach ($baseConfig as $label => $value): ?>
                    <span><small><?= vc_e(strtoupper($label)) ?></small><b><?= vc_e((string) $value) ?></b></span>
                <?php endforeach; ?>
            </div>

            <fieldset class="vynx-checkout-options">
                <legend>Chu kỳ thanh toán</legend>
                <div class="vynx-checkout-choice-grid" data-checkout-billing>
                    <?php foreach ($billingOptions as $months => $option): ?>
                        <label class="<?= $selectedMonths === $months ? 'active' : '' ?>">
                            <input type="radio" name="billing_months" value="<?= (int) $months ?>" data-months="<?= (int) $months ?>" <?= $selectedMonths === $months ? 'checked' : '' ?>>
                            <strong><?= vc_e($option['label']) ?></strong>
                            <small><?= vc_e($option['hint']) ?></small>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="vynx-checkout-options">
                <legend>Hệ điều hành</legend>
                <div class="vynx-checkout-choice-grid is-os">
                    <?php foreach ($osOptions as $os): ?>
                        <label class="<?= $selectedOs === $os ? 'active' : '' ?>">
                            <input type="radio" name="os" value="<?= vc_e($os) ?>" <?= $selectedOs === $os ? 'checked' : '' ?>>
                            <strong><?= vc_e($os) ?></strong>
                            <small>Phù hợp chạy web, API và thao tác SSH.</small>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <label class="vynx-checkout-note" for="setup_note">
                <span>Ghi chú setup</span>
                <textarea id="setup_note" name="setup_note" rows="4" placeholder="Ví dụ: ưu tiên Ubuntu, cài web server cơ bản, hostname mong muốn..."></textarea>
            </label>
        </section>

        <aside class="vynx-checkout-summary glass-card" data-unit-price="<?= vc_e((string) $unitPrice) ?>">
            <h2>Tóm tắt thanh toán</h2>
            <div class="vynx-checkout-summary-row">
                <span>Giá gói</span>
                <strong><?= vc_e(vynx_money($unitPrice)) ?>/tháng</strong>
            </div>
            <div class="vynx-checkout-summary-row">
                <span>Chu kỳ</span>
                <strong data-checkout-months><?= (int) $selectedMonths ?> tháng</strong>
            </div>
            <div class="vynx-checkout-summary-row">
                <span>Số dư ví</span>
                <strong><?= vc_e(vynx_money($walletBalance)) ?></strong>
            </div>
            <div class="vynx-checkout-total">
                <span>Cần thanh toán</span>
                <strong data-checkout-total><?= vc_e(vynx_money($total)) ?></strong>
            </div>
            <?php if ($walletBalance + 0.009 < $total): ?>
                <p class="vynx-checkout-warning">Ví chưa đủ cho lựa chọn hiện tại. Bạn có thể nạp thêm ở tab ví rồi quay lại thanh toán.</p>
                <a class="btn-secondary" href="<?= vc_e(vc_url('profile/index.php?tab=wallet')) ?>">Nạp ví</a>
            <?php endif; ?>
            <button class="btn-primary" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                Xác nhận mua gói
            </button>
            <small class="vynx-checkout-safe">Thanh toán sẽ trừ ví và tạo đơn VPS ở trạng thái chờ setup.</small>
        </aside>
    </form>
</main>

<?php
}, [
    'title' => 'Thanh toán ' . (string) $product['name'] . ' - VynxCloud',
    'description' => 'Xác nhận mua gói VPS bằng ví VynxCloud.',
    'body_class' => 'font-body-md text-body-md antialiased selection:bg-accent-pink selection:text-white min-h-screen flex flex-col',
]);
