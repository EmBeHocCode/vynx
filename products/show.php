<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';
require __DIR__ . '/../Frontend/layouts/layout.php';

$productId = (int) ($_GET['id'] ?? 0);
$product = null;
$related = [];

if ($productId > 0) {
    try {
        $product = vynx_product_find($productId);
        if ($product !== null) {
            $related = array_slice(vynx_catalog_products(['category' => (string) ($product['category_slug'] ?? '')]), 0, 3);
        }
    } catch (Throwable) {
        $product = null;
    }
}

vynx_render_layout(function (array $routes) use ($product, $related): void {
?>

<main class="vynx-product-page">
    <?php if ($product === null): ?>
        <section class="vynx-product-empty glass-card">
            <span class="material-symbols-outlined" aria-hidden="true">error</span>
            <h1>Không tìm thấy sản phẩm</h1>
            <p>Gói VPS có thể đã bị tắt, bị xóa hoặc đường dẫn không hợp lệ.</p>
            <a class="btn-primary vynx-small-btn" href="<?= vc_e($routes['products'] ?? vc_url('products/')) ?>">Quay lại danh sách</a>
        </section>
    <?php else: ?>
        <?php $specs = vynx_product_specs($product); ?>
        <section class="vynx-product-detail glass-card">
            <div class="vynx-product-detail-main">
                <span class="vynx-kicker"><?= vc_e((string) ($product['category_name'] ?? 'Cloud VPS')) ?></span>
                <h1><?= vc_e((string) $product['name']) ?></h1>
                <p><?= vc_e((string) ($product['description'] ?: $product['short_description'])) ?></p>
                <div class="vynx-product-detail-meta">
                    <span><i></i><?= !empty($product['stock_status']) && $product['stock_status'] === 'in_stock' ? 'Còn mở bán' : 'Tạm hết hàng' ?></span>
                    <span><i></i>Thanh toán theo ví</span>
                    <span><i></i>Bàn giao thông tin SSH trong MyVPS</span>
                </div>
            </div>
            <aside class="vynx-product-buybox">
                <span>Giá gói</span>
                <strong><?= vc_e(vynx_money((float) $product['price'])) ?></strong>
                <small>/tháng</small>
                <a class="btn-primary" href="<?= vc_e(vc_url('checkout/index.php?product_id=' . (int) $product['id'])) ?>">Mua gói VPS</a>
                <a class="btn-secondary" href="<?= vc_e($routes['products'] ?? vc_url('products/')) ?>">Xem gói khác</a>
            </aside>
        </section>

        <section class="vynx-product-detail-grid">
            <article class="glass-card">
                <h2>Thông số cấu hình</h2>
                <div class="vynx-product-spec-table">
                    <?php foreach ($specs as $spec): ?>
                        <div>
                            <span><?= vc_e((string) $spec['label']) ?></span>
                            <strong><?= vc_e((string) $spec['value']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
            <article class="glass-card">
                <h2>Luồng sử dụng sau khi mua</h2>
                <ol class="vynx-product-flow">
                    <li>Đăng nhập tài khoản, kiểm tra ví và chọn chu kỳ sử dụng.</li>
                    <li>Xác nhận thanh toán để hệ thống tạo đơn VPS và trừ số dư ví.</li>
                    <li>Đơn chuyển sang trạng thái đang setup để chờ cập nhật thông tin máy chủ.</li>
                    <li>Khi VPS sẵn sàng, bạn theo dõi IP, SSH, thời hạn và trạng thái trong MyVPS.</li>
                </ol>
            </article>
        </section>

        <?php if ($related !== []): ?>
            <section class="vynx-product-related">
                <div class="vynx-section-head">
                    <div>
                        <span class="vynx-kicker">Gói liên quan</span>
                        <h2>Có thể phù hợp với nhu cầu gần giống</h2>
                    </div>
                </div>
                <div class="vynx-product-grid is-related">
                    <?php foreach ($related as $item): ?>
                        <?php if ((int) $item['id'] === (int) $product['id']) { continue; } ?>
                        <article class="vynx-product-card glass-card">
                            <div class="vynx-product-card-head"><span><?= vc_e((string) ($item['badge'] ?: 'Cloud VPS')) ?></span></div>
                            <h2><?= vc_e((string) $item['name']) ?></h2>
                            <p><?= vc_e((string) ($item['short_description'] ?? 'Gói VPS liên quan.')) ?></p>
                            <div class="vynx-product-price"><strong><?= vc_e(vynx_money((float) $item['price'])) ?></strong><span>/tháng</span></div>
                            <a class="btn-secondary" href="<?= vc_e(vc_url('products/show.php?id=' . (int) $item['id'])) ?>">Xem chi tiết</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php
}, [
    'title' => ($product ? (string) $product['name'] . ' - VynxCloud' : 'Chi tiết sản phẩm - VynxCloud'),
    'description' => $product ? (string) ($product['short_description'] ?? 'Chi tiết gói Cloud VPS VynxCloud') : 'Chi tiết gói Cloud VPS VynxCloud.',
    'body_class' => 'font-body-md text-body-md antialiased selection:bg-accent-pink selection:text-white min-h-screen flex flex-col',
]);
