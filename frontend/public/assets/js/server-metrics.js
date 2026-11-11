(() => {
    // VYNX-FEATURE: WEB_SERVER_METRICS | Polling OS host webshop, không phải telemetry VPS; không có số đo thì hiển thị thiếu, không giả 0%.
    'use strict';
    const panel = document.getElementById('server-metrics');
    if (!panel) return;
    const refresh = panel.querySelector('[data-refresh]');
    const automatic = panel.querySelector('[data-auto-refresh]');
    const status = panel.querySelector('[data-status]');
    const updated = panel.querySelector('[data-updated]');
    const number = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 });
    let timer, active, stopped = false;
    const finite = value => typeof value === 'number' && Number.isFinite(value) && value >= 0;
    const text = (name, value) => { panel.querySelector(`[data-metric="${name}"]`).textContent = value; };
    const percent = value => finite(value) && value <= 100 ? number.format(value) + '%' : '—';
    const bytes = value => !finite(value) ? '—' : number.format(value / (1024 ** (value >= 1024 ** 3 ? 3 : 2))) + (value >= 1024 ** 3 ? ' GB' : ' MB');
    function meter(name, value) {
        const node = panel.querySelector(`[data-meter="${name}"]`);
        node.hidden = !finite(value) || value > 100;
        node.value = node.hidden ? 0 : value;
        node.dataset.high = String(!node.hidden && value >= 90);
    }
    function clear() {
        for (const name of ['os', 'cpu', 'ram', 'memory', 'cores', 'threads', 'processes', 'uptime']) text(name, '—');
        meter('cpu', null); meter('ram', null);
        updated.textContent = 'Chưa cập nhật'; updated.removeAttribute('datetime');
    }
    function render(data) {
        // VYNX-FEATURE: WEB_SERVER_METRICS | Kiểm loại snapshot và tuổi mẫu tối đa 120 giây trước hiển thị; stale vẫn cần nhãn rõ.
        if (!['ok', 'partial', 'unavailable'].includes(data.status) || !finite(data.sampled_at)) throw new Error('Invalid metrics');
        const age = Date.now() / 1000 - data.sampled_at;
        if (age > 120 || age < -60) throw new Error('Expired metrics');
        text('os', ['Windows', 'Linux'].includes(data.os) ? data.os : 'Hệ điều hành khác');
        text('cpu', percent(data.cpu_percent)); text('ram', percent(data.memory_percent));
        text('memory', finite(data.memory_used_bytes) && finite(data.memory_total_bytes) ? `${bytes(data.memory_used_bytes)} / ${bytes(data.memory_total_bytes)}` : 'Không đọc được RAM');
        text('cores', finite(data.cpu_cores) ? number.format(data.cpu_cores) + ' nhân CPU' : 'Không đọc được số nhân');
        text('threads', finite(data.cpu_threads) ? number.format(data.cpu_threads) : '—');
        text('processes', finite(data.processes) ? number.format(data.processes) : '—');
        const minutes = Math.floor(data.uptime_seconds / 60);
        const days = Math.floor(minutes / 1440);
        text('uptime', finite(data.uptime_seconds) ? `${days ? days + ' ngày ' : ''}${Math.floor(minutes % 1440 / 60)} giờ ${minutes % 60} phút` : '—');
        meter('cpu', data.cpu_percent); meter('ram', data.memory_percent);
        panel.dataset.state = data.status === 'unavailable' ? 'error' : 'ready';
        status.textContent = data.status === 'unavailable' ? 'Không đọc được thống kê máy chủ.' : (data.stale || age >= 30 ? 'Dữ liệu cũ · Đang chờ cập nhật' : (data.status === 'partial' ? 'Một số chỉ số chưa khả dụng' : 'Đã cập nhật'));
        const date = new Date(data.sampled_at * 1000);
        updated.dateTime = date.toISOString();
        updated.textContent = 'Cập nhật ' + date.toLocaleTimeString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' });
    }
    function schedule() {
        // VYNX-FEATURE: WEB_SERVER_METRICS | Tự cập nhật mỗi 30 giây chỉ khi tab hiện và chưa dừng; không tạo polling chồng.
        clearTimeout(timer);
        if (automatic.checked && !document.hidden && !stopped) timer = setTimeout(load, 30000);
    }
    async function load() {
        if (active || stopped || document.hidden) return;
        clearTimeout(timer);
        const controller = new AbortController(); active = controller;
        const deadline = setTimeout(() => controller.abort(), 10000);
        refresh.disabled = true; panel.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(panel.dataset.endpoint, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } });
            if (response.status === 401 || response.status === 403) {
                // VYNX-FEATURE: WEB_SERVER_METRICS | Mất phiên/quyền thì tắt tự cập nhật, không tiếp tục gọi vô hạn endpoint bị từ chối.
                stopped = true; automatic.checked = false; automatic.disabled = true;
                throw new Error('Access denied');
            }
            if (!response.ok) throw new Error('Request failed');
            render(await response.json());
        } catch (error) {
            clear(); panel.dataset.state = 'error';
            status.textContent = stopped ? 'Phiên đăng nhập đã hết hạn hoặc không có quyền truy cập.' : 'Không lấy được thống kê. Vui lòng thử lại.';
        } finally {
            clearTimeout(deadline); active = null; refresh.disabled = stopped;
            panel.removeAttribute('aria-busy'); schedule();
        }
    }
    refresh.addEventListener('click', load);
    automatic.addEventListener('change', () => { if (automatic.checked) load(); else clearTimeout(timer); });
    document.addEventListener('visibilitychange', () => { if (document.hidden) clearTimeout(timer); else if (automatic.checked) load(); });
    window.addEventListener('pagehide', () => { stopped = true; clearTimeout(timer); if (active) active.abort(); });
    window.addEventListener('pageshow', event => { if (event.persisted) { stopped = automatic.disabled; if (!stopped) { refresh.disabled = false; load(); } } });
    load();
})();
