<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';
require __DIR__ . '/../Frontend/layouts/layout.php';

$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$searchQuery = trim((string) ($_GET['q'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'featured'));
$validSorts = ['featured', 'price_asc', 'price_desc', 'latest'];

if (!in_array($sort, $validSorts, true)) {
    $sort = 'featured';
}

$categories = [];
$products = [];
$catalogError = '';

try {
    $categories = vynx_catalog_categories();
    $products = vynx_catalog_products([
        'category' => $selectedCategory,
        'q' => $searchQuery,
        'sort' => $sort,
    ]);
} catch (Throwable $error) {
    $catalogError = 'Danh sách gói VPS hiện chưa sẵn sàng. Vui lòng thử lại sau hoặc liên hệ hỗ trợ để kiểm tra.';
}

vynx_render_layout(function (array $routes) use ($categories, $products, $selectedCategory, $searchQuery, $sort, $catalogError): void {
?>

<main class="vynx-product-page">
    <section class="vynx-product-hero reveal active">
        <div class="vynx-product-hero-copy">
            <span class="vynx-kicker">Bảng gói VPS</span>
            <h1><span>Chọn VPS theo</span><span>nhu cầu triển khai.</span></h1>
            <p>Xem nhanh cấu hình CPU, RAM, SSD/NVMe và mức giá theo tháng. Mỗi gói được trình bày rõ thông số, phù hợp cho website, API nhỏ hoặc nhu cầu học Linux.</p>
            <div class="vynx-product-trust">
                <span><i></i>Website</span>
                <span><i></i>API nhỏ</span>
                <span><i></i>Học Linux</span>
                <span><i></i>Thanh toán ví</span>
            </div>
        </div>
        <div class="vynx-product-terminal glass-card" aria-label="Tóm tắt gói VPS">
            <div class="vynx-product-panel-top">
                <span></span><span></span><span></span>
                <b>Đang mở bán</b>
            </div>
            <p class="vynx-product-panel-label">Gợi ý chọn gói</p>
            <strong><?= count($products) ?> gói VPS đang mở bán</strong>
            <p class="vynx-product-panel-text">Lọc gói theo nhu cầu, xem giá trước khi mua và tiếp tục thanh toán khi đã chọn được cấu hình phù hợp.</p>
            <dl class="vynx-product-panel-list">
                <div><dt>Nhóm gói</dt><dd><?= count($categories) ?></dd></div>
                <div><dt>Tìm kiếm</dt><dd>Tên gói</dd></div>
                <div><dt>Sau mua</dt><dd>MyVPS</dd></div>
            </dl>
            <span class="vynx-product-panel-status"><i></i> Có thể mua ngay</span>
        </div>
    </section>

    <section class="vynx-product-toolbar glass-card" aria-label="Bộ lọc sản phẩm">
        <form method="get" action="<?= vc_e($routes['products'] ?? vc_url('products/')) ?>">
            <label>
                <span>Tìm gói VPS</span>
                <input type="search" name="q" value="<?= vc_e($searchQuery) ?>" placeholder="Nhập CPU, RAM, tên gói...">
            </label>
            <label>
                <span>Danh mục</span>
                <select name="category">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $category): ?>
                        <?php $slug = (string) ($category['slug'] ?? ''); ?>
                        <option value="<?= vc_e($slug) ?>" <?= $selectedCategory === $slug ? 'selected' : '' ?>>
                            <?= vc_e((string) ($category['name'] ?? 'Danh mục')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Sắp xếp</span>
                <select name="sort">
                    <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Nổi bật</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
                    <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Mới nhất</option>
                </select>
            </label>
            <button class="btn-primary" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
                Lọc
            </button>
        </form>
    </section>

    <?php if ($catalogError !== ''): ?>
        <section class="vynx-product-empty glass-card">
            <span class="material-symbols-outlined" aria-hidden="true">cloud_off</span>
            <h2>Chưa hiển thị được gói VPS</h2>
            <p><?= vc_e($catalogError) ?></p>
        </section>
    <?php elseif ($products === []): ?>
        <section class="vynx-product-empty glass-card">
            <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
            <h2>Không tìm thấy gói phù hợp</h2>
            <p>Thử bỏ bớt bộ lọc hoặc nhập từ khóa ngắn hơn để xem lại toàn bộ gói VPS.</p>
            <a class="btn-secondary vynx-small-btn" href="<?= vc_e($routes['products'] ?? vc_url('products/')) ?>">Xem tất cả gói</a>
        </section>
    <?php else: ?>
        <section class="vynx-product-grid" aria-label="Danh sách gói VPS">
            <?php foreach ($products as $product): ?>
                <?php $primarySpecs = vynx_product_primary_specs($product); ?>
                <article class="vynx-product-card glass-card <?= !empty($product['is_featured']) ? 'is-featured' : '' ?>">
                    <div class="vynx-product-card-head">
                        <span><?= vc_e((string) ($product['badge'] ?: $product['category_name'] ?? 'Cloud VPS')) ?></span>
                        <?php if (!empty($product['is_featured'])): ?><b>Bán chạy</b><?php endif; ?>
                    </div>
                    <h2><?= vc_e((string) $product['name']) ?></h2>
                    <p><?= vc_e((string) ($product['short_description'] ?? 'Gói Cloud VPS cho nhu cầu triển khai thực tế.')) ?></p>
                    <div class="vynx-product-price">
                        <strong><?= vc_e(vynx_money((float) $product['price'])) ?></strong>
                        <span>/tháng</span>
                    </div>
                    <div class="vynx-product-specs">
                        <?php foreach ($primarySpecs as $label => $value): ?>
                            <span><small><?= vc_e($label) ?></small><b><?= vc_e($value) ?></b></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="vynx-product-actions">
                        <a class="btn-primary" href="<?= vc_e(vc_url('products/show.php?id=' . (int) $product['id'])) ?>">Xem chi tiết</a>
                        <a class="btn-secondary" href="<?= vc_e(vc_url('checkout/index.php?product_id=' . (int) $product['id'])) ?>">Mua gói</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<?php
}, [
    'title' => 'Sản phẩm Cloud VPS - VynxCloud',
    'description' => 'Danh sách gói Cloud VPS VynxCloud cho website, API, học Linux và dự án cá nhân.',
    'body_class' => 'font-body-md text-body-md antialiased selection:bg-accent-pink selection:text-white min-h-screen flex flex-col',
]);
