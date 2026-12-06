<?php
$root = dirname(__DIR__, 3);
$_SERVER['DOCUMENT_ROOT'] = $root;
require_once $root . '/frontend/layouts/admin/header.php';
require_once $root . '/frontend/layouts/admin/sidebar.php';
require_once $root . '/backend/services/admin_search.php';
$result = admin_search_load($db, $data_user, $_GET);
$escape = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<main class="main-content app-content">
    <div class="container-fluid py-4">
        <h1 class="h3 mb-3">Tìm kiếm quản trị</h1>
        <form class="d-flex gap-2 mb-4" method="get" action="<?= $escape(vynx_url('/cpanel/search')) ?>">
            <input class="form-control" name="q" type="search" value="<?= $escape($result['query']) ?>" aria-label="Từ khóa tìm kiếm" autofocus>
            <button class="btn btn-primary flex-shrink-0" type="submit" title="Tìm kiếm" aria-label="Tìm kiếm"><i class="ri-search-line" aria-hidden="true"></i></button>
        </form>
        <?php if ($result['query'] !== '' && !$result['sections']): ?>
        <p class="text-muted" role="status">Không có kết quả phù hợp.</p>
        <?php endif; ?>
        <?php foreach ($result['sections'] as $section): ?>
        <section class="border-bottom pb-3 mb-4" aria-label="<?= $escape($section['title']) ?>">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <h2 class="h5 mb-0"><?= $escape($section['title']) ?> <span class="text-muted small">(<?= (int)$section['total'] ?>)</span></h2>
                <a class="link-primary" href="<?= $escape(vynx_url($section['url'])) ?>">Xem tất cả <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
            </div>
            <ul class="list-unstyled mb-0">
                <?php foreach ($section['rows'] as $row): ?>
                <li class="py-2 border-bottom text-break">
                    <a href="<?= $escape(vynx_url($section['url'])) ?>" class="fw-semibold"><?= $escape($row['title']) ?></a>
                    <div class="text-muted small"><?= $escape($row['detail']) ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endforeach; ?>
    </div>
</main>
<?php require_once $root . '/frontend/layouts/admin/footer.php'; ?>
