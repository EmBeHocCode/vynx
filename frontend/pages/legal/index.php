<?php
// VYNX-FEATURE: LEGAL_POLICIES | Trang đọc chính sách theo slug/version đang hiệu lực, không tự ghi nhận người dùng đã đồng ý khi chỉ mở xem.
require __DIR__ . '/_context.php';

$documentSlug = strtolower(trim((string)($_GET['doc'] ?? 'terms')));
$allowedSlugs = ['terms', 'privacy', 'payment-refund', 'service', 'support'];
if (!in_array($documentSlug, $allowedSlugs, true)) {
    $documentSlug = 'terms';
}

$document = legal_get_active_document_by_slug($db, $documentSlug);
$documents = legal_get_active_documents($db);
if (!$document) {
    http_response_code(404);
    exit('Chính sách chưa được phát hành.');
}

$landingTitle = $document['title'] . ' | Vynx';
$landingDescription = (string)$document['summary'];
$landingCanonicalPath = '/policies/' . $documentSlug;

require $projectRoot . '/frontend/layouts/landing/header.php';
?>

<section class="legal-hero" aria-labelledby="legal-page-title">
    <div class="landing-container legal-hero-inner">
        <a class="legal-back-link" href="<?= htmlspecialchars($landingUrl('/policies'), ENT_QUOTES, 'UTF-8') ?>">
            <i class="ri-arrow-left-line" aria-hidden="true"></i> Trung tâm chính sách
        </a>
        <span class="landing-eyebrow"><i class="ri-shield-check-line" aria-hidden="true"></i> Minh bạch dịch vụ</span>
        <h1 id="legal-page-title"><?= htmlspecialchars($document['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($document['summary'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="legal-version-row" aria-label="Thông tin phiên bản">
            <span>Phiên bản <?= htmlspecialchars($document['version'], ENT_QUOTES, 'UTF-8') ?></span>
            <span>Hiệu lực <?= date('d/m/Y', strtotime((string)$document['effective_at'])) ?></span>
        </div>
    </div>
</section>

<section class="legal-content-section">
    <div class="landing-container legal-layout">
        <aside class="legal-navigation" aria-label="Danh sách chính sách">
            <p class="legal-navigation-label">Chính sách Vynx</p>
            <?php foreach (legal_default_documents() as $definition) :
                $isActive = $definition['slug'] === $documentSlug;
            ?>
                <a href="<?= htmlspecialchars($landingUrl('/policies/' . $definition['slug']), ENT_QUOTES, 'UTF-8') ?>"<?= $isActive ? ' aria-current="page" class="is-active"' : '' ?>>
                    <?= htmlspecialchars($definition['title'], ENT_QUOTES, 'UTF-8') ?>
                    <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                </a>
            <?php endforeach; ?>
        </aside>

        <article class="legal-document">
            <div class="legal-demo-notice">
                <i class="ri-information-line" aria-hidden="true"></i>
                <div>
                    <strong>Phạm vi đồ án</strong>
                    <p>Vynx hiện là sản phẩm đồ án. Nội dung này mô phỏng một bộ chính sách rõ ràng cho website thương mại điện tử dịch vụ cloud và cần được rà soát pháp lý trước khi kinh doanh thật.</p>
                </div>
            </div>

            <?php if (array_key_exists('html', $document['sections'])): ?>
                <div class="vynx-admin-content" data-admin-content="page_policy"><?= (string)$document['sections']['html'] ?></div>
            <?php else: ?>
            <?php foreach ($document['sections'] as $section) : ?>
                <section class="legal-document-section">
                    <h2><?= htmlspecialchars((string)($section['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php foreach (($section['paragraphs'] ?? []) as $paragraph) : ?>
                        <p><?= htmlspecialchars((string)$paragraph, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                    <?php if (!empty($section['bullets'])) : ?>
                        <ul>
                            <?php foreach ($section['bullets'] as $bullet) : ?>
                                <li><?= htmlspecialchars((string)$bullet, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

            <?php endif; ?>

            <div class="legal-contact-card">
                <div>
                    <span>Cần làm rõ chính sách?</span>
                    <strong>Gửi Ticket để Vynx hỗ trợ đúng ngữ cảnh.</strong>
                </div>
                <a class="landing-button landing-button-primary" href="<?= htmlspecialchars($landingUrl('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>">
                    Mở Ticket <i class="ri-arrow-right-line" aria-hidden="true"></i>
                </a>
            </div>
        </article>
    </div>
</section>

</main>

<?php require $projectRoot . '/frontend/layouts/landing/footer.php'; ?>
