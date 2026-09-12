<?php
if (!empty($user) || !isset($db)) {
    return;
}

$guestPolicyDocuments = legal_get_active_documents($db, ['terms', 'privacy']);
if (count($guestPolicyDocuments) !== 2) {
    return;
}

$guestPolicySignatureParts = [];
foreach ($guestPolicyDocuments as $guestPolicyDocument) {
    $guestPolicySignatureParts[] = (string)$guestPolicyDocument['id']
        . ':' . (string)$guestPolicyDocument['version']
        . ':' . (string)$guestPolicyDocument['content_hash'];
}
$guestPolicySignature = hash('sha256', implode('|', $guestPolicySignatureParts));
$guestPolicyUrl = isset($landingUrl) && is_callable($landingUrl)
    ? $landingUrl
    : static fn(string $path): string => '/' . ltrim($path, '/');
?>

<div
    class="vynx-console-policy-gate"
    data-console-policy-gate
    data-policy-mode="guest"
    data-storage-key="vynx-guest-policy-ack"
    data-session-nonce="guest"
    data-policy-signature="<?= htmlspecialchars($guestPolicySignature, ENT_QUOTES, 'UTF-8') ?>"
    data-requires-persistence="false"
    data-ready-label="Xác nhận và tiếp tục"
    aria-hidden="true"
    hidden
>
    <div class="vynx-console-policy-backdrop" aria-hidden="true"></div>
    <section
        class="vynx-console-policy-dialog"
        data-policy-dialog
        role="dialog"
        aria-modal="true"
        aria-labelledby="vynx-guest-policy-title"
        aria-describedby="vynx-guest-policy-description"
        tabindex="-1"
    >
        <header class="vynx-console-policy-header">
            <span class="vynx-console-policy-icon" aria-hidden="true"><i class="ri-shield-check-line"></i></span>
            <div>
                <span class="vynx-console-policy-kicker">Trước khi tiếp tục</span>
                <h1 class="vynx-console-policy-title" id="vynx-guest-policy-title">Xác nhận chính sách Vynx</h1>
            </div>
        </header>

        <div class="vynx-console-policy-body">
            <p class="vynx-console-policy-intro" id="vynx-guest-policy-description">
                Vynx dành 5 giây để bạn mở và xem nội dung. Đọc kỹ giúp bạn hiểu quyền lợi, cách sử dụng dữ liệu và phạm vi hỗ trợ trước khi tiếp tục.
            </p>

            <div class="vynx-console-policy-documents">
                <?php foreach ($guestPolicyDocuments as $guestPolicyDocument) : ?>
                <a class="vynx-console-policy-document" href="<?= htmlspecialchars($guestPolicyUrl('/policies/' . $guestPolicyDocument['slug']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                    <span>
                        <strong><?= htmlspecialchars((string)$guestPolicyDocument['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small>Phiên bản <?= htmlspecialchars((string)$guestPolicyDocument['version'], ENT_QUOTES, 'UTF-8') ?></small>
                    </span>
                    <i class="ri-external-link-line" aria-hidden="true"></i>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="vynx-console-policy-wait" data-policy-wait role="status" aria-live="polite">
                <i class="ri-time-line" aria-hidden="true"></i>
                <span data-policy-wait-text>Checkbox sẽ mở sau <strong><span data-policy-countdown>5</span> giây</strong>.</span>
            </div>
        </div>

        <form class="vynx-console-policy-footer" data-policy-form>
            <label class="vynx-console-policy-check" for="vynx-guest-policy-checkbox">
                <input id="vynx-guest-policy-checkbox" data-policy-checkbox type="checkbox" value="1" disabled required>
                <span>Tôi xác nhận đã có cơ hội đọc <a href="<?= htmlspecialchars($guestPolicyUrl('/policies/terms'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Điều khoản sử dụng</a> và <a href="<?= htmlspecialchars($guestPolicyUrl('/policies/privacy'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Chính sách bảo mật</a>.</span>
            </label>

            <button class="vynx-console-policy-submit" data-policy-submit type="submit" disabled>
                <span data-policy-submit-label>Chờ 5 giây</span>
                <i class="ri-arrow-right-line" aria-hidden="true"></i>
            </button>
        </form>
    </section>
</div>
