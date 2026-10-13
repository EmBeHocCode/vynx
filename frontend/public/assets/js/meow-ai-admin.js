(() => {
    'use strict';
    const root = document.getElementById('meow-admin');
    if (!root) return;
    const el = (id) => document.getElementById('meow-' + id);
    let selected = null;
    let settings = { enabled: false, max_message: 2000 };
    let storageReady = false;
    let sending = false;
    let viewVersion = 0;
    let conversations = [];
    let checkedIn = false;
    const time = (value) => new Date(value * 1000).toLocaleString('vi-VN');
    function notice(message, error = false) {
        el('notice').hidden = false;
        el('notice').textContent = message;
        el('notice').className = 'alert ' + (error ? 'alert-danger' : 'alert-info');
        if (window.VynxAdminFeedback) window.VynxAdminFeedback.show(message, error ? 'error' : 'success');
    }
    async function request(action, fields = null, id = null) {
        const url = new URL(root.dataset.endpoint, location.origin);
        const options = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
        if (fields !== null) {
            options.method = 'POST';
            options.body = new URLSearchParams({ ...fields, action, csrf_token: root.dataset.csrf });
        } else {
            url.searchParams.set('action', action);
            if (id) url.searchParams.set('id', id);
        }
        const controller = new AbortController();
        options.signal = controller.signal;
        const timeout = setTimeout(() => controller.abort(), 75000);
        try {
            const response = await fetch(url, options);
            const data = await response.json();
            if (!response.ok || data.status !== 'success') throw new Error(data.message || 'Yêu cầu thất bại.');
            return data;
        } catch (error) {
            if (error.name === 'AbortError') throw new Error('Hết thời gian chờ. Kiểm tra lịch sử trước khi gửi lại.');
            if (error instanceof SyntaxError || error instanceof TypeError) throw new Error('Mất kết nối hoặc phiên đăng nhập hết hạn.');
            throw error;
        } finally { clearTimeout(timeout); }
    }
    function controls() {
        el('message').disabled = sending || !selected || !settings.enabled || !storageReady;
        el('send').disabled = el('message').disabled;
        el('new').disabled = sending || !storageReady;
        el('rename').disabled = sending || !selected;
        el('archive').disabled = sending || !selected;
        el('message').maxLength = settings.max_message;
    }
    async function state() {
        const data = await request('state');
        settings = data.settings;
        storageReady = data.storage_ready;
        if (data.can_manage) {
        el('enabled').checked = settings.enabled;
        el('fast').checked = settings.fast;
        el('support-enabled').checked = settings.support_enabled;
        checkedIn = data.duty.checked_in;
        el('shift').disabled = !data.duty.storage_ready;
        el('shift').querySelector('span').textContent = checkedIn ? 'Check-out' : 'Check-in';
        el('shift').querySelector('i').className = (checkedIn ? 'ri-logout-box-line' : 'ri-login-box-line') + ' me-1';
        el('duty-status').textContent = !data.duty.storage_ready ? 'Ca trực: chưa cài migration' : (data.duty.staff_count > 0 ? 'Nhân viên trực: ' + data.duty.staff_count : (data.duty.mode === 'ai' ? 'Ngoài ca trực · Meow-AI hỗ trợ' : 'Ngoài ca trực · AI đang tắt'));
        el('timeout').value = settings.timeout;
        el('limit').value = settings.max_message;
        }
        if (!storageReady) notice('Chưa cài bảng lưu hội thoại.', true);
        else if (!data.configured) notice('Chưa cấu hình URL HTTPS và API key phía server.', true);
        controls();
    }
    async function list() {
        if (!storageReady) return;
        conversations = (await request('list')).conversations;
        el('list').replaceChildren();
        if (!conversations.length) {
            const empty = document.createElement('p'); empty.className = 'meow-empty'; empty.textContent = 'Chưa có hội thoại'; el('list').append(empty);
        }
        conversations.forEach((item) => {
            const button = document.createElement('button'); button.type = 'button'; button.textContent = item.title;
            button.setAttribute('aria-current', String(item.id === selected));
            button.addEventListener('click', () => select(item.id).catch((error) => notice(error.message, true)));
            el('list').append(button);
        });
    }
    async function loadMessages(id = selected) {
        if (!id) return;
        const version = ++viewVersion;
        const data = await request('messages', null, id);
        if (selected !== id || version !== viewVersion) return;
        el('title').textContent = data.conversation.title;
        el('messages').replaceChildren();
        data.messages.forEach((item) => {
            const article = document.createElement('article'); article.className = 'meow-message'; article.dataset.speaker = item.speaker;
            const name = document.createElement('strong'); name.textContent = item.speaker === 'assistant' ? 'Meow-AI' : 'Bạn';
            const text = document.createElement('p'); text.textContent = item.content;
            const timestamp = document.createElement('time'); timestamp.dateTime = new Date(Number(item.timestamp) * 1000).toISOString(); timestamp.textContent = time(Number(item.timestamp));
            article.append(name, text, timestamp);
            if (item.status !== 'sent') { const status = document.createElement('small'); status.textContent = item.status === 'failed' ? 'Chưa nhận được phản hồi; kiểm tra kết nối trước khi gửi lại.' : 'Đang chờ phản hồi'; article.append(status); }
            el('messages').append(article);
        });
        el('messages').scrollTop = el('messages').scrollHeight;
    }
    async function select(id) {
        if (sending) return;
        selected = id; el('rename-form').hidden = true; controls();
        await list(); await loadMessages();
    }
    const handle = (id, event, fn) => el(id)?.addEventListener(event, async (e) => { e.preventDefault(); try { await fn(e); } catch (error) { notice(error.message, true); } });
    handle('check', 'click', async () => {
        el('check').disabled = true;
        try { const data = await request('connection', {}); el('connection').textContent = data.message; }
        catch (error) { el('connection').textContent = 'Kết nối thất bại'; throw error; }
        finally { el('check').disabled = false; }
    });
    handle('settings-form', 'submit', async () => {
        await request('settings', { enabled: el('enabled').checked ? '1' : '0', fast: el('fast').checked ? '1' : '0', support_enabled: el('support-enabled').checked ? '1' : '0', timeout: el('timeout').value, max_message: el('limit').value });
        await state(); notice('Đã lưu cài đặt Meow-AI.');
    });
    handle('new', 'click', async () => { const data = await request('create', {}); await select(data.id); });
    handle('shift', 'click', async () => { el('shift').disabled = true; try { await request(checkedIn ? 'check_out' : 'check_in', {}); await state(); } finally { el('shift').disabled = false; } });
    handle('rename', 'click', () => { el('rename-form').hidden = false; el('name').value = el('title').textContent; el('name').focus(); el('name').select(); });
    handle('rename-cancel', 'click', () => { el('rename-form').hidden = true; });
    handle('rename-form', 'submit', async () => { await request('rename', { id: selected, title: el('name').value }); el('rename-form').hidden = true; await list(); await loadMessages(); });
    handle('archive', 'click', async () => {
        if (!confirm('Lưu trữ hội thoại này? Nội dung không bị xóa khỏi bộ nhớ Meow-AI.')) return;
        await request('archive', { id: selected }); selected = null; ++viewVersion; el('messages').replaceChildren(); el('title').textContent = 'Chọn hội thoại'; controls(); await list();
    });
    handle('composer', 'submit', async () => {
        if (sending || !selected || !settings.enabled) return;
        const message = el('message').value.trim(); if (!message) return;
        sending = true; controls();
        el('send').setAttribute('aria-busy', 'true');
        el('notice').hidden = false; el('notice').className = 'alert alert-info'; el('notice').textContent = 'Meow-AI đang trả lời…';
        try { await request('send', { id: selected, message }); el('message').value = ''; el('notice').hidden = true; }
        finally { sending = false; el('send').removeAttribute('aria-busy'); controls(); await loadMessages(); await list(); }
    });
    (async () => { await state(); await list(); if (conversations.length) await select(conversations[0].id); })().catch((error) => notice(error.message, true));
})();
