<section class="vynx-server-metrics" id="server-metrics" aria-labelledby="server-metrics-title"
    data-endpoint="<?= /* VYNX-FEATURE: WEB_SERVER_METRICS | Panel OS host webshop, JS đọc endpoint đã kiểm quyền; không phải số đo từng VPS khách. */ htmlspecialchars(vynx_url('/model/admin/server-metrics'), ENT_QUOTES, 'UTF-8') ?>">
    <header class="vynx-server-metrics-heading">
        <div>
            <h2 id="server-metrics-title"><i class="ri-server-line" aria-hidden="true"></i> Máy chủ web</h2>
            <span data-metric="os">Đang lấy thông tin máy chủ</span>
        </div>
        <div class="vynx-server-metrics-controls">
            <label><input type="checkbox" data-auto-refresh checked role="switch"> Tự cập nhật</label>
            <button type="button" data-refresh aria-label="Cập nhật thống kê máy chủ" title="Cập nhật thống kê máy chủ">
                <i class="ri-refresh-line" aria-hidden="true"></i>
            </button>
        </div>
    </header>
    <div class="vynx-server-metrics-grid">
        <div class="vynx-server-stat">
            <span class="vynx-server-stat-label"><i class="ri-cpu-line" aria-hidden="true"></i> CPU đang dùng</span>
            <strong data-metric="cpu">—</strong>
            <progress data-meter="cpu" max="100" value="0" aria-label="CPU đang dùng" hidden></progress>
            <span data-metric="cores">—</span>
        </div>
        <div class="vynx-server-stat">
            <span class="vynx-server-stat-label"><i class="ri-database-2-line" aria-hidden="true"></i> RAM đang dùng</span>
            <strong data-metric="ram">—</strong>
            <progress data-meter="ram" max="100" value="0" aria-label="RAM đang dùng" hidden></progress>
            <span data-metric="memory">—</span>
        </div>
        <div class="vynx-server-stat">
            <span class="vynx-server-stat-label"><i class="ri-node-tree" aria-hidden="true"></i> Luồng CPU</span>
            <strong data-metric="threads">—</strong>
            <span class="vynx-server-stat-secondary">Tiến trình <b data-metric="processes">—</b></span>
        </div>
        <div class="vynx-server-stat">
            <span class="vynx-server-stat-label"><i class="ri-time-line" aria-hidden="true"></i> Thời gian hoạt động</span>
            <strong class="vynx-server-uptime" data-metric="uptime">—</strong>
            <span>Của hệ điều hành</span>
        </div>
    </div>
    <footer class="vynx-server-metrics-footer">
        <span data-status role="status" aria-live="polite">Đang tải thống kê…</span>
        <time data-updated>Chưa cập nhật</time>
    </footer>
    <noscript><p>Cần bật JavaScript để xem thống kê máy chủ.</p></noscript>
</section>
