<?php
/*
 * VYNX-FEATURE: LEGAL_POLICIES | Chính sách và chấp thuận phiên bản
 */
require __DIR__ . '/_context.php';

if (!$landingIsAuthenticated) {
    header('Location: ' . $landingUrl('/login'));
    exit;
}

if (legal_user_has_current_acceptances($db, (int)$data_user['id'])) {
    header('Location: ' . legal_safe_redirect((string)($_GET['next'] ?? '/home')));
    exit;
}

$requiredDocuments = legal_get_active_documents($db, ['terms', 'privacy']);
$landingTitle = 'Xác nhận chính sách | Vynx';
$landingDescription = 'Xác nhận Điều khoản sử dụng và Chính sách bảo mật để tiếp tục vào Vynx Console.';
$landingCanonicalPath = '/policies/consent';
$legalError = (string)($_SESSION['legal_error'] ?? '');
unset($_SESSION['legal_error']);
$nextPath = legal_safe_redirect((string)($_GET['next'] ?? '/home'));

require $projectRoot . '/frontend/layouts/landing/header.php';
?>

<section class="legal-consent-section" aria-labelledby="legal-consent-title">
    <div class="landing-container legal-consent-container">
        <div class="legal-consent-panel">
            <span class="legal-consent-icon"><i class="ri-shield-user-line" aria-hidden="true"></i></span>
            <span class="landing-eyebrow">Một bước trước khi vào Console</span>
            <h1 id="legal-consent-title">Xác nhận chính sách Vynx</h1>
            <p>Vui lòng đọc phiên bản hiện hành. Vynx lưu lại phiên bản bạn xác nhận để giao dịch và hỗ trợ sau này minh bạch hơn.</p>

            <?php if ($legalError !== '') : ?>
                <div class="legal-form-error" role="alert"><?= htmlspecialchars($legalError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div class="legal-consent-documents">
                <?php foreach ($requiredDocuments as $requiredDocument) : ?>
                    <a href="<?= htmlspecialchars($landingUrl('/policies/' . $requiredDocument['slug']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                        <span>
                            <strong><?= htmlspecialchars($requiredDocument['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small>Phiên bản <?= htmlspecialchars($requiredDocument['version'], ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                        <i class="ri-external-link-line" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>

            <form action="<?= htmlspecialchars($landingUrl('/model/legal/accept'), ENT_QUOTES, 'UTF-8') ?>" method="post" class="legal-consent-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="next" value="<?= htmlspecialchars($nextPath, ENT_QUOTES, 'UTF-8') ?>">
                <label class="legal-checkbox-row" for="accept_policies">
                    <input type="checkbox" id="accept_policies" name="accept_policies" value="1" required>
                    <span>Tôi đã đọc và đồng ý với <a href="<?= htmlspecialchars($landingUrl('/policies/terms'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Điều khoản sử dụng</a>, đồng thời xác nhận đã đọc <a href="<?= htmlspecialchars($landingUrl('/policies/privacy'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Chính sách bảo mật</a>.</span>
                </label>
                <button class="landing-button landing-button-primary landing-button-lg" type="submit">
                    Xác nhận và vào Console <i class="ri-arrow-right-line" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </div>
</section>

</main>

<?php require $projectRoot . '/frontend/layouts/landing/footer.php'; ?>
