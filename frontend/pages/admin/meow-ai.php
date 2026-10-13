<?php
$title = 'Meow-AI';
$pageStyles = ['/assets/css/meow-ai-admin.css?v=3'];
require_once dirname(__DIR__, 3) . '/backend/bootstrap/init.php';
$canManage = ($data_user['level'] ?? '') === 'admin';
require_once dirname(__DIR__, 2) . '/layouts/' . (vynx_is_ai_account($data_user ?? []) ? 'ai' : 'admin') . '/header.php';
if (!empty($data_user['banned'])) { http_response_code(403); exit; }
$escape = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
?>
<main class="main-content app-content"><div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between my-4 gap-2 flex-wrap">
        <h1 class="page-title fs-18 mb-0">Meow-AI</h1>
        <a class="btn btn-alt-secondary" href="<?= $escape(vynx_url('/cpanel/meow-finance')) ?>"><i class="ri-bank-card-line me-1"></i>Tài chính</a>
        <div class="d-flex align-items-center gap-2"><span id="meow-connection" class="text-muted" role="status">Chưa kiểm tra kết nối</span><button id="meow-check" class="btn btn-alt-secondary" type="button" title="Kiểm tra kết nối" aria-label="Kiểm tra kết nối"><i class="ri-refresh-line"></i></button></div>
    </div>
    <section id="meow-admin" data-endpoint="<?= $escape(vynx_url('/model/admin/meow-ai')) ?>" data-csrf="<?= $escape(generate_csrf_token()) ?>">
        <div id="meow-notice" class="alert alert-info" role="status" hidden></div>
        <?php if ($canManage): ?>
        <div class="meow-duty d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3">
            <span id="meow-duty-status" role="status">Ca trực: đang tải</span>
            <button id="meow-shift" type="button" class="btn btn-alt-secondary" disabled><i class="ri-login-box-line me-1"></i><span>Check-in</span></button>
        </div>
        <details class="meow-settings"><summary>Cài đặt</summary><form id="meow-settings-form" class="meow-settings-fields">
            <label class="form-check form-switch"><input id="meow-enabled" type="checkbox" class="form-check-input"><span>Meow-AI</span></label>
            <label class="form-check form-switch"><input id="meow-fast" type="checkbox" class="form-check-input"><span>Ưu tiên phản hồi nhanh</span></label>
            <label class="form-check form-switch"><input id="meow-support-enabled" type="checkbox" class="form-check-input"><span>AI hỗ trợ ngoài ca trực</span></label>
            <label>Thời gian chờ (giây)<input id="meow-timeout" type="number" min="5" max="60" value="45" class="form-control" required></label>
            <label>Giới hạn ký tự<input id="meow-limit" type="number" min="100" max="4000" value="2000" class="form-control" required></label>
            <button class="btn btn-primary" type="submit"><i class="ri-save-line me-1"></i>Lưu</button>
        </form></details>
        <?php endif; ?>
        <div class="meow-workspace">
            <aside class="meow-conversations" aria-label="Hội thoại">
                <div class="meow-toolbar"><h2>Hội thoại</h2><button id="meow-new" type="button" class="btn btn-alt-secondary" title="Hội thoại mới" aria-label="Hội thoại mới"><i class="ri-add-line"></i></button></div>
                <div id="meow-list" class="meow-list"></div>
            </aside>
            <section class="meow-chat" aria-label="Chat với Meow-AI">
                <div class="meow-toolbar"><h2 id="meow-title">Chọn hội thoại</h2><div class="d-flex gap-1">
                    <button id="meow-rename" type="button" class="btn btn-alt-secondary" title="Đổi tên" aria-label="Đổi tên" disabled><i class="ri-edit-line"></i></button>
                    <button id="meow-archive" type="button" class="btn btn-alt-secondary" title="Lưu trữ" aria-label="Lưu trữ" disabled><i class="ri-archive-line"></i></button>
                </div></div>
                <form id="meow-rename-form" class="meow-rename-form" hidden><input id="meow-name" class="form-control" maxlength="120" required aria-label="Tên hội thoại"><button type="submit" class="btn btn-primary" aria-label="Lưu tên" title="Lưu tên"><i class="ri-check-line"></i></button><button id="meow-rename-cancel" class="btn btn-alt-secondary" type="button" aria-label="Hủy đổi tên" title="Hủy"><i class="ri-close-line"></i></button></form>
                <div id="meow-messages" class="meow-messages" role="log" aria-live="polite"></div>
                <form id="meow-composer" class="meow-composer"><label class="visually-hidden" for="meow-message">Tin nhắn</label><textarea id="meow-message" class="form-control" rows="2" maxlength="2000" placeholder="Nhắn với Meow-AI…" required disabled></textarea><button id="meow-send" type="submit" class="btn btn-primary" aria-label="Gửi tin nhắn" title="Gửi tin nhắn" disabled><i class="ri-send-plane-2-line"></i></button></form>
            </section>
        </div>
    </section>
</div></main>
<script src="/assets/js/meow-ai-admin.js?v=2" defer></script>
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/' . ($canManage ? 'admin' : 'ai') . '/footer.php'; ?>
