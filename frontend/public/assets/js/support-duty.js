(() => {
    'use strict';
    const root = document.getElementById('support-duty');
    if (!root) return;
    const button = document.getElementById('meow-shift');
    const status = document.getElementById('meow-duty-status');
    const personal = document.getElementById('support-duty-personal');
    const error = document.getElementById('support-duty-error');
    let duty = null;
    let busy = false;
    let stopped = false;
    let timer;
    function render() {
        button.disabled = busy || stopped || !duty?.storage_ready;
        button.setAttribute('aria-busy', String(busy));
        button.querySelector('span').textContent = duty?.checked_in ? 'Check-out' : 'Check-in';
        button.querySelector('i').className = (duty?.checked_in ? 'ri-logout-box-line' : 'ri-login-box-line') + ' me-1';
        if (!duty) return;
        personal.textContent = 'Ca trực của bạn: ' + (duty.checked_in ? 'đã check-in' : 'đã check-out');
        status.textContent = !duty.storage_ready ? 'Ca trực chưa sẵn sàng. Cần cài migration.'
            : duty.staff_count > 0 ? 'Đội ngũ Vynx hỗ trợ · Nhân viên trực: ' + duty.staff_count
            : duty.mode === 'ai' ? 'Meow-AI hỗ trợ' : 'Ngoài ca trực · AI đang tắt';
    }
    async function request(action) {
        const url = new URL(root.dataset.endpoint, location.origin);
        const options = { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } };
        if (action === 'duty') url.searchParams.set('action', action);
        else {
            options.method = 'POST';
            options.body = new URLSearchParams({ action, csrf_token: root.dataset.csrf });
        }
        const controller = new AbortController();
        options.signal = controller.signal;
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(url, options);
            if (response.status === 401 || response.status === 403) {
                stopped = true;
                throw new Error('Phiên đăng nhập hết hạn hoặc không còn quyền. Hãy tải lại trang.');
            }
            const data = await response.json();
            if (!response.ok || data.status !== 'success') throw new Error(data.message || 'Không cập nhật được ca trực.');
            return data.duty;
        } catch (e) {
            if (e.name === 'AbortError') throw new Error('Hết thời gian chờ. Trạng thái ca trực sẽ được kiểm tra lại.');
            if (e instanceof SyntaxError || e instanceof TypeError) throw new Error('Không tải được ca trực. Kiểm tra kết nối hoặc tải lại trang.');
            throw e;
        } finally { clearTimeout(timeout); }
    }
    async function update(action = 'duty') {
        if (busy || stopped) return;
        clearTimeout(timer);
        busy = true;
        render();
        try {
            duty = await request(action);
            error.hidden = true;
            if (action !== 'duty' && window.VynxAdminFeedback) {
                window.VynxAdminFeedback.show(duty.checked_in ? 'Đã check-in ca trực.' : 'Đã check-out ca trực.', 'success');
            }
        } catch (e) {
            error.textContent = e.message;
            error.hidden = false;
            if (action !== 'duty' && window.VynxAdminFeedback) window.VynxAdminFeedback.show(e.message, 'error');
            // POST bị hết thời gian chờ vẫn có thể đã lưu xong. Tải lại trạng thái, không tự gửi lại thao tác thay đổi dữ liệu.
            duty = null;
            status.textContent = 'Chưa xác nhận được trạng thái ca trực';
            personal.textContent = 'Ca trực của bạn: chưa xác nhận';
        } finally {
            busy = false;
            render();
            if (!stopped && !document.hidden) timer = setTimeout(() => update(), 15000);
        }
    }
    button.addEventListener('click', () => {
        if (!button.disabled && duty) update(duty.checked_in ? 'check_out' : 'check_in');
    });
    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer);
        if (!document.hidden) update();
    });
    update();
})();
