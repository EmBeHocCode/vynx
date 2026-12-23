<?php
// VYNX-FEATURE: AI_ADMIN_CHAT | Trang phòng chat riêng yêu cầu ai.chat; nút cấu hình chỉ hiện khi có system.write.
$title = 'Meow-AI';
$pageStyles = ['/assets/css/meow-ai-admin.css?v=8', '/assets/css/meow-ai-tickets.css?v=1', '/assets/css/customer-message-links.css?v=1', '/assets/css/meow-ai-insights.css?v=1'];
require_once dirname(__DIR__, 3) . '/backend/bootstrap/init.php';
require_once dirname(__DIR__, 3) . '/backend/services/meow_ai.php';
$canManage = vynx_ai_can($data_user, 'system.write');
$canReview = vynx_admin_can($data_user, 'content.write');
// VYNX-FEATURE: AI_ADMIN_CHAT | Browser nhận endpoint/CSRF và chủ tùy chọn giao diện; API key/model và quyền dữ liệu không lấy từ DOM.
if (!vynx_ai_can($data_user, 'ai.chat')) { http_response_code(403); exit; }
require_once dirname(__DIR__, 2) . '/layouts/admin/header.php';
$escape = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
?>
<main class="main-content app-content meow-page"><div class="container-fluid">
    <div class="meow-page-heading">
        <div class="meow-page-brand"><span class="meow-brand-icon" aria-hidden="true"><i class="ri-robot-2-line"></i></span><h1>Meow-AI</h1></div>
        <div class="meow-page-actions">
            <span id="meow-connection" class="meow-connection" role="status" data-state="unchecked">Chưa kiểm tra kết nối</span>
            <button id="meow-check" class="btn btn-alt-secondary meow-icon-button" type="button" title="Kiểm tra kết nối" aria-label="Kiểm tra kết nối"><i class="ri-refresh-line" aria-hidden="true"></i></button>
            <button id="meow-appearance-open" class="btn btn-alt-secondary meow-icon-button" type="button" title="Giao diện chat" aria-label="Giao diện chat"><i class="ri-palette-line" aria-hidden="true"></i></button>
            <a class="btn btn-alt-secondary meow-finance-link" href="<?= $escape(vynx_url('/cpanel/meow-finance')) ?>"><i class="ri-bank-card-line" aria-hidden="true"></i><span>Tài chính</span></a>
            <?php if ($canReview): ?>
            <button id="meow-review-open" type="button" class="btn btn-alt-secondary meow-finance-link d-none" aria-controls="meow-review-workflow" hidden><i class="ri-star-half-line" aria-hidden="true"></i><span>Kiểm duyệt đánh giá</span></button>
            <?php endif; ?>
        </div>
    </div>
    <section id="meow-admin" data-preference-owner="<?= (int)$data_user['id'] ?>" data-endpoint="<?= $escape(vynx_url('/model/admin/meow-ai')) ?>" data-csrf="<?= $escape(generate_csrf_token()) ?>">
        <div id="meow-notice" class="alert alert-info" role="status" hidden></div>
        <?php if ($canManage): ?>
        <details class="meow-settings"><summary><i class="ri-settings-3-line" aria-hidden="true"></i>Cài đặt<i class="ri-arrow-down-s-line meow-settings-chevron" aria-hidden="true"></i></summary><form id="meow-settings-form" class="meow-settings-fields">
            <label class="form-check form-switch"><input id="meow-enabled" type="checkbox" class="form-check-input"><span>Meow-AI</span></label>
            <label class="form-check form-switch"><input id="meow-fast" type="checkbox" class="form-check-input"><span>Ưu tiên phản hồi nhanh</span></label>
            <label class="form-check form-switch"><input id="meow-support-enabled" type="checkbox" class="form-check-input"><span>AI hỗ trợ ngoài ca trực</span></label>
            <label>Thời gian chờ (giây)<input id="meow-timeout" type="number" min="5" max="60" value="45" class="form-control" required></label>
            <label>Giới hạn ký tự<input id="meow-limit" type="number" min="100" max="4000" value="2000" class="form-control" required></label>
            <button class="btn btn-primary" type="submit"><i class="ri-save-line me-1"></i>Lưu</button>
        </form></details>
        <?php endif; ?>
        <div class="meow-workspace">
            <aside id="meow-history" class="meow-conversations" aria-label="Hội thoại">
                <div class="meow-toolbar"><h2>Hội thoại <span id="meow-count" class="meow-count">0</span></h2><button id="meow-new" type="button" class="btn btn-alt-secondary" title="Hội thoại mới" aria-label="Hội thoại mới"><i class="ri-add-line" aria-hidden="true"></i></button></div>
                <div class="meow-history-tabs" role="group" aria-label="Loại hội thoại"><button id="meow-active-tab" type="button" aria-pressed="true">Đang mở</button><button id="meow-archived-tab" type="button" aria-pressed="false">Lưu trữ</button></div>
                <div class="meow-search"><i class="ri-search-line" aria-hidden="true"></i><input id="meow-search" type="search" class="form-control" placeholder="Tìm hội thoại" aria-label="Tìm hội thoại" autocomplete="off"></div>
                <div id="meow-list" class="meow-list"></div>
            </aside>
            <button id="meow-history-close" class="meow-history-scrim" type="button" aria-label="Đóng danh sách hội thoại" hidden></button>
            <section class="meow-chat" aria-label="Chat với Meow-AI">
                <div class="meow-toolbar meow-chat-toolbar"><div class="meow-chat-heading"><button id="meow-history-toggle" class="btn btn-alt-secondary meow-history-toggle" type="button" title="Danh sách hội thoại" aria-label="Danh sách hội thoại" aria-controls="meow-history" aria-expanded="false"><i class="ri-side-bar-line" aria-hidden="true"></i></button><h2 id="meow-title">Chọn hội thoại</h2></div><div class="d-flex gap-1">
                    <button id="meow-rename" type="button" class="btn btn-alt-secondary" title="Đổi tên" aria-label="Đổi tên" disabled><i class="ri-edit-line"></i></button>
                    <button id="meow-archive" type="button" class="btn btn-alt-secondary" title="Lưu trữ" aria-label="Lưu trữ" disabled><i class="ri-archive-line"></i></button>
                    <button id="meow-delete" type="button" class="btn btn-alt-secondary" title="Xóa hội thoại" aria-label="Xóa hội thoại" disabled><i class="ri-delete-bin-line"></i></button>
                </div></div>
                <div class="meow-room-meta"><span><i class="ri-lock-line" aria-hidden="true"></i> Phòng riêng</span><button id="meow-memory" type="button" title="Đồng bộ bộ nhớ" disabled>Bộ nhớ riêng</button></div>
                <form id="meow-rename-form" class="meow-rename-form" hidden><input id="meow-name" class="form-control" maxlength="120" required aria-label="Tên hội thoại"><button type="submit" class="btn btn-primary" aria-label="Lưu tên" title="Lưu tên"><i class="ri-check-line"></i></button><button id="meow-rename-cancel" class="btn btn-alt-secondary" type="button" aria-label="Hủy đổi tên" title="Hủy"><i class="ri-close-line"></i></button></form>
                <div id="meow-messages" class="meow-messages" role="log" aria-live="polite"></div>
                <div class="meow-composer-area">
                    <form id="meow-composer" class="meow-composer"><label class="visually-hidden" for="meow-message">Tin nhắn</label><textarea id="meow-message" class="form-control" rows="1" maxlength="2000" placeholder="Nhắn với Meow-AI…" required disabled></textarea><button id="meow-send" type="submit" class="btn btn-primary" aria-label="Gửi tin nhắn" title="Gửi tin nhắn" disabled><i class="ri-arrow-up-line" aria-hidden="true"></i></button></form>
                    <div class="meow-composer-meta"><span id="meow-chat-status" role="status">Đang tải hội thoại…</span><span id="meow-characters">0 / 2000</span></div>
                </div>
            </section>
        </div>
        <?php if ($canReview): ?>
        <dialog id="meow-review-workflow" class="meow-ticket-workflow" aria-labelledby="meow-review-title">
            <header class="meow-ticket-header">
                <h2 id="meow-review-title">Kiểm duyệt đánh giá</h2>
                <button type="button" data-review-tool="close" aria-label="Đóng" title="Đóng"><i class="ri-close-line" aria-hidden="true"></i></button>
            </header>
            <p data-review-tool="notice" class="meow-ticket-notice" role="status" hidden></p>
            <div class="meow-ticket-layout">
                <aside class="meow-ticket-index" aria-label="Danh sách đánh giá">
                    <label for="meow-review-filter">Trạng thái</label>
                    <select id="meow-review-filter" data-review-tool="filter">
                        <option value="pending">Chờ duyệt</option>
                        <option value="approved">Đã duyệt</option>
                    </select>
                    <button type="button" data-review-tool="refresh" aria-label="Tải lại danh sách" title="Tải lại danh sách"><i class="ri-refresh-line" aria-hidden="true"></i></button>
                    <div data-review-tool="list" class="meow-ticket-list"></div>
                    <div class="meow-ticket-actions"><button type="button" data-review-tool="more" hidden>Xem thêm</button></div>
                </aside>
                <section class="meow-ticket-detail" aria-label="Xử lý đánh giá">
                    <div class="meow-ticket-detail-heading">
                        <h3 data-review-tool="selected">Chưa chọn đánh giá</h3>
                        <a data-review-tool="link" data-review-path="<?= $escape(vynx_url('/cpanel/reviews')) ?>" target="_blank" rel="noopener noreferrer" hidden><span>Mở trang đánh giá</span> <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a>
                    </div>
                    <form data-review-tool="form">
                        <div data-review-tool="reason-field" hidden>
                            <label for="meow-review-reason">Lý do</label>
                            <input id="meow-review-reason" data-review-tool="reason" type="text" maxlength="300">
                        </div>
                        <div class="meow-ticket-actions">
                            <button type="submit" data-review-tool="preview" disabled><i class="ri-eye-line" aria-hidden="true"></i> Xem trước</button>
                        </div>
                    </form>
                    <section data-review-tool="approval" class="meow-ticket-approval" aria-label="Xác nhận kiểm duyệt" hidden>
                        <h3 data-review-tool="approval-title"></h3>
                        <p data-review-tool="approval-detail"></p>
                        <time data-review-tool="expires"></time>
                        <div class="meow-ticket-actions">
                            <button type="button" data-review-tool="cancel">Hủy</button>
                            <button type="button" class="btn btn-primary" data-review-tool="confirm" disabled>Xác nhận</button>
                        </div>
                    </section>
                </section>
            </div>
        </dialog>
        <?php endif; ?>
        <dialog id="meow-appearance" class="meow-appearance" aria-labelledby="meow-appearance-title">
            <div class="meow-appearance-heading"><h2 id="meow-appearance-title">Giao diện chat</h2><div>
                <button id="meow-appearance-reset" type="button" title="Khôi phục mặc định" aria-label="Khôi phục mặc định"><i class="ri-restart-line" aria-hidden="true"></i></button>
                <button id="meow-appearance-close" type="button" title="Đóng" aria-label="Đóng"><i class="ri-close-line" aria-hidden="true"></i></button>
            </div></div>
            <div class="meow-appearance-row"><label for="meow-appearance-preset">Giao diện</label><select id="meow-appearance-preset" class="form-select"><option value="system">Theo hệ thống</option><option value="light">Sáng</option><option value="dark">Tối</option><option value="linear">Linear</option><option value="custom">Tùy chỉnh</option></select></div>
            <?php foreach (['accent'=>'Màu nhấn','background'=>'Nền','foreground'=>'Màu chữ'] as $key=>$label): ?>
            <div class="meow-appearance-row"><label for="meow-appearance-<?= $key ?>"><?= $label ?></label><div class="meow-color-control"><input id="meow-appearance-<?= $key ?>" type="color" aria-label="<?= $label ?>"><input id="meow-appearance-<?= $key ?>-hex" type="text" maxlength="7" pattern="#[0-9a-fA-F]{6}" aria-label="Mã màu <?= $label ?>" spellcheck="false" autocomplete="off"></div></div>
            <?php endforeach; ?>
            <details class="meow-appearance-advanced" open><summary>Kích thước và khoảng cách</summary>
                <?php foreach (['inset'=>['Khoảng cách với rìa',8,120,24], 'text'=>['Văn bản',12,22,14], 'avatar'=>['Ảnh đại diện',24,64,32], 'name'=>['Tên tài khoản',11,20,12], 'spacing'=>['Khoảng cách tin nhắn',12,48,22]] as $key=>[$label,$min,$max,$value]): ?>
                <div class="meow-appearance-row meow-size-row"><label for="meow-appearance-<?= $key ?>"><?= $label ?></label><div><input id="meow-appearance-<?= $key ?>" type="range" min="<?= $min ?>" max="<?= $max ?>" value="<?= $value ?>"><output for="meow-appearance-<?= $key ?>" id="meow-appearance-<?= $key ?>-value"><?= $value ?> px</output></div></div>
                <?php endforeach; ?>
            </details>
            <p id="meow-appearance-status" role="status"></p>
        </dialog>
    </section>
</div></main>
<script src="/assets/js/meow-ai-appearance.js?v=1" defer></script>
<script src="/assets/js/customer-message-links.js?v=1" defer></script>
<?php
require_once dirname(__DIR__, 3) . '/backend/services/ticket_service_workflow.php';
if (!vynx_ticket_service_enabled() && is_file(dirname(__DIR__, 3) . '/backend/services/ticket_operations_http.php')):
    require_once dirname(__DIR__, 3) . '/backend/services/ticket_operations_http.php';
    if (vynx_ticket_ops_enabled(dirname(__DIR__, 3))): ?>
<link rel="stylesheet" href="/assets/css/ticket-operations.css?v=1">
<script src="/assets/js/ticket-operations.js?v=1" defer></script>
<?php endif; endif; ?>
<script src="/assets/js/meow-ai-tickets.js?v=3" defer></script>
<script src="/assets/js/meow-ai-insights.js?v=2" defer></script>
<script src="/assets/js/meow-ai-admin.js?v=11" defer></script>
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/footer.php'; ?>
