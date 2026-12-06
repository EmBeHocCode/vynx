<?php
// VYNX-FEATURE: SUPPORT_CHAT | Cấu hình widget chỉ chứa route, CSRF và danh tính hiển thị; không gửi khóa bridge/model cho browser.
$supportChatConsole = !isset($landingUrl);
$supportChatUrl = $landingUrl ?? static fn($path) => vynx_url($path);
$supportChatAuthenticated = $landingIsAuthenticated ?? (!empty($user) && !empty($data_user['id']));
$supportChatAccountLabel = $landingAccountLabel ?? (string)(($data_user['name'] ?? '') ?: ($data_user['username'] ?? ''));
$supportChatConfig = [
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Widget là chat khách, không phải phòng admin; backend kiểm user/guest/visit và ca trước trả lời AI.
    'endpoint' => $supportChatUrl('/model/support-chat'),
    'csrfToken' => generate_csrf_token(),
    'isAuthenticated' => $supportChatAuthenticated,
    'userId' => $supportChatAuthenticated ? (int)$data_user['id'] : null,
    'accountLabel' => $supportChatAuthenticated ? $supportChatAccountLabel : '',
    'ticketBaseUrl' => $supportChatUrl('/customer/ticket/view/'),
];
?>

<div class="landing-support-chat<?= $supportChatConsole ? ' vynx-console-chat' : '' ?>" id="landing-support-chat" data-support-chat hidden>
    <button class="landing-support-chat-backdrop" type="button" data-support-chat-close tabindex="-1" aria-label="Đóng chat hỗ trợ"></button>
    <section class="landing-support-chat-dialog" role="dialog" aria-modal="true" aria-labelledby="landing-support-chat-title" aria-describedby="landing-support-chat-description">
        <header class="landing-support-chat-header">
            <span class="landing-support-chat-brand" aria-hidden="true">
                <span class="landing-support-chat-identity-avatar" data-support-chat-avatar><i class="ri-customer-service-2-line"></i></span>
                <span class="landing-support-chat-presence"></span>
            </span>
            <span class="landing-support-chat-heading">
                <strong id="landing-support-chat-title" data-support-chat-title>Chat hỗ trợ Vynx</strong>
                <small id="landing-support-chat-description" data-support-chat-description>Tiếp nhận yêu cầu 24/7</small>
            </span>
            <button class="landing-support-chat-close" type="button" data-support-chat-close aria-label="Đóng chat hỗ trợ">
                <i class="ri-close-line" aria-hidden="true"></i>
            </button>
        </header>

        <div class="landing-support-chat-content">
            <div class="landing-support-chat-loading" data-support-chat-loading>
                <span class="landing-support-chat-spinner" aria-hidden="true"></span>
                <span>Đang tải hội thoại…</span>
            </div>

            <div class="landing-support-chat-notice" data-support-chat-notice role="status" hidden></div>

            <form class="landing-support-chat-identity" data-support-chat-identity hidden>
                <span class="landing-support-chat-welcome-icon" aria-hidden="true"><i class="ri-chat-smile-3-line"></i></span>
                <h2>Chị có thể hỗ trợ gì cho bạn?</h2>
                <p>Cho Vynx biết tên và email liên hệ cho yêu cầu hỗ trợ này. Bạn có thể tiếp tục hội thoại khi quay lại.</p>
                <label>
                    <span>Tên của bạn</span>
                    <input type="text" name="guest_name" maxlength="100" autocomplete="name" placeholder="Ví dụ: Minh Anh" required>
                </label>
                <label>
                    <span>Email nhận phản hồi</span>
                    <input type="email" name="guest_email" maxlength="190" autocomplete="email" placeholder="ban@example.com" required>
                </label>
                <button type="submit">
                    Bắt đầu trò chuyện <i class="ri-arrow-right-line" aria-hidden="true"></i>
                </button>
                <small>Thông tin chỉ được dùng để hỗ trợ yêu cầu này.</small>
            </form>

            <div class="landing-support-chat-conversation" data-support-chat-conversation hidden>
                <div class="landing-support-chat-messages" data-support-chat-messages role="log" aria-live="polite" aria-relevant="additions">
                    <div class="landing-support-chat-intro" data-support-chat-intro>
                        <span aria-hidden="true"><i class="ri-sparkling-2-line"></i></span>
                        <strong>Xin chào<?= $supportChatAuthenticated && $supportChatAccountLabel !== '' ? ', ' . htmlspecialchars($supportChatAccountLabel, ENT_QUOTES, 'UTF-8') : '' ?>!</strong>
                        <p>Hãy gửi câu hỏi về Cloud VPS, Hosting, đơn hàng hoặc tài khoản. Đội ngũ Vynx sẽ phản hồi ngay trong cuộc trò chuyện này.</p>
                    </div>
                </div>

                <section class="landing-support-chat-completion" data-support-chat-completion aria-labelledby="support-chat-completion-title" hidden>
                    <strong id="support-chat-completion-title">Anh/chị cần hỗ trợ gì thêm không ạ?</strong>
                    <p>Chọn Không sẽ xóa hội thoại ở cả bạn và đội ngũ hỗ trợ.</p>
                    <div>
                        <button type="button" data-support-chat-continue><i class="ri-chat-3-line" aria-hidden="true"></i> Tiếp tục</button>
                        <button type="button" data-support-chat-end><i class="ri-close-line" aria-hidden="true"></i> Không</button>
                    </div>
                </section>

                <div class="landing-support-chat-typing" data-support-chat-typing role="status" aria-live="polite"><span hidden>Đang soạn tin<span class="support-typing-dots" aria-hidden="true">…</span></span></div>
                <form class="landing-support-chat-composer" data-support-chat-composer>
                    <textarea name="message" rows="1" maxlength="2000" placeholder="Nhập nội dung cần hỗ trợ…" aria-label="Nội dung cần hỗ trợ" required></textarea>
                    <button type="submit" aria-label="Gửi tin nhắn">
                        <i class="ri-send-plane-2-fill" aria-hidden="true"></i>
                    </button>
                </form>

                <footer class="landing-support-chat-footer">
                    <span><i class="ri-chat-history-line" aria-hidden="true"></i> Chọn Không để kết thúc và xóa hội thoại.</span>
                </footer>
            </div>
        </div>
    </section>
</div>

<script>
window.vynxSupportChatConfig = <?= json_encode($supportChatConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
</script>

<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/customer-message-links.css'), ENT_QUOTES, 'UTF-8') ?>?v=1">
<script src="<?= htmlspecialchars(vynx_url('/assets/js/customer-message-links.js'), ENT_QUOTES, 'UTF-8') ?>?v=1"></script>
