/*
 * VYNX-FEATURE: CHAT_RENDERING | Văn bản hội thoại và lối tắt quản trị được cho phép
 * Chỉ câu trả lời bot có liên kết trang xem cố định; không dựng HTML từ nội dung chat.
 */
(() => {
    'use strict';
    const root = document.getElementById('meow-admin');
    if (!root) return;
    const el = (id) => document.getElementById('meow-' + id);
    let selected = null;
    let settings = { enabled: false, max_message: 2000 };
    let storageReady = false;
    let sending = false;
    let loadingConversation = false;
    let viewVersion = 0;
    let listVersion = 0;
    let conversations = [];
    let loadedSearch = '';
    let searchTimer;
    let archivedView = false;
    let selectedArchived = false;
    let memoryStatus = 'none';
    let participants = {};
    const ticketTools = window.VynxMeowTickets?.create(root, { request: (action, fields) => request(action, fields), getRoom: () => selected, isRoomReady: () => !!selected && !selectedArchived && !sending && !loadingConversation && storageReady && settings.enabled });
    const time = (value) => new Date(value * 1000).toLocaleString('vi-VN');
    const day = (value) => new Date(value * 1000).toLocaleDateString('vi-VN');
    const shortTime = (value) => new Date(value * 1000).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
    const workspace = root.querySelector('.meow-workspace');
    const mobile = window.matchMedia('(max-width: 767px)');
    function historyOpen(open, restoreFocus = false) {
        open = open && mobile.matches;
        workspace.classList.toggle('is-history-open', open);
        el('history-toggle').setAttribute('aria-expanded', String(open));
        el('history-close').hidden = !open;
        root.querySelector('.meow-chat').inert = open;
        if (open) {
            el('history').setAttribute('role', 'dialog');
            el('history').setAttribute('aria-modal', 'true');
            el('search').focus();
        } else {
            el('history').removeAttribute('role');
            el('history').removeAttribute('aria-modal');
            if (restoreFocus && mobile.matches) el('history-toggle').focus();
        }
    }
    function composerSize() {
        const input = el('message');
        input.style.height = 'auto';
        input.style.height = Math.min(124, Math.max(34, input.scrollHeight)) + 'px';
        el('characters').textContent = input.value.length + ' / ' + settings.max_message;
    }
    function emptyChat() {
        const empty = document.createElement('div'); empty.className = 'meow-chat-empty';
        const icon = document.createElement('i'); icon.className = 'ri-robot-2-line'; icon.setAttribute('aria-hidden', 'true');
        const title = document.createElement('h3'); title.textContent = 'Meow-AI';
        const text = document.createElement('p'); text.textContent = selected ? 'Chưa có tin nhắn' : 'Chưa chọn hội thoại';
        empty.append(icon, title, text); el('messages').replaceChildren(empty);
    }
    const shortcuts = Object.freeze({
        '/cpanel/home': 'Tổng quan',
        '/cpanel/search': 'Tìm kiếm',
        '/cpanel/logs': 'Nhật ký hoạt động',
        '/cpanel/transactions': 'Biến động số dư',
        '/cpanel/users/list': 'Thành viên',
        '/cpanel/services/mode': 'Chế độ kinh doanh',
        '/cpanel/hosting/server': 'Máy chủ Hosting',
        '/cpanel/hosting/package': 'Gói Hosting',
        '/cpanel/hosting/history': 'Hosting đã mua',
        '/cpanel/vps/plan': 'Gói VPS',
        '/cpanel/vps/addon': 'Tùy chọn VPS',
        '/cpanel/vps/history': 'VPS đã mua',
        '/cpanel/vps/config': 'Cấu hình VPS',
        '/cpanel/vps/reconciliation': 'Đối soát VPS',
        '/cpanel/cronjob/history': 'Lịch sử Cronjob',
        '/cpanel/cronjob/config': 'Cấu hình Cronjob',
        '/cpanel/orders': 'Đơn hàng dịch vụ',
        '/cpanel/recharge': 'Lịch sử tiền vào',
        '/cpanel/recharge/bank/config': 'Cấu hình ngân hàng',
        '/cpanel/coupons': 'Mã giảm giá',
        '/cpanel/promotions': 'Khuyến mãi',
        '/cpanel/affiliate/history': 'Lịch sử hoa hồng',
        '/cpanel/affiliate/withdraw': 'Lịch sử rút hoa hồng',
        '/cpanel/affiliate/config': 'Tiếp thị liên kết',
        '/cpanel/reviews': 'Đánh giá khách hàng',
        '/cpanel/forum/posts': 'Diễn đàn',
        '/cpanel/email-campaigns': 'Chiến dịch email',
        '/cpanel/theme': 'Giao diện website',
        '/cpanel/settings': 'Cài đặt website',
        '/cpanel/ticket': 'Hỗ trợ và ticket',
        '/cpanel/meow-ai': 'Chat quản trị',
        '/cpanel/meow-finance': 'Đề xuất tài chính'
    });
    function shortcutNode(value) {
        let url;
        try { url = new URL(value); } catch { return null; }
        if (value !== 'https://vynxcloud.me' + url.pathname || url.origin !== 'https://vynxcloud.me'
            || url.username || url.password || url.search || url.hash
            || !Object.prototype.hasOwnProperty.call(shortcuts, url.pathname)) return null;
        const link = document.createElement('a'); link.className = 'meow-message-shortcut';
        link.href = value; link.target = '_blank'; link.rel = 'noopener noreferrer';
        link.title = shortcuts[url.pathname] + ' (mở tab mới)';
        link.setAttribute('aria-label', link.title);
        const label = document.createElement('span'); label.textContent = shortcuts[url.pathname];
        const icon = document.createElement('i'); icon.className = 'ri-arrow-right-up-line'; icon.setAttribute('aria-hidden', 'true');
        link.append(label, icon); return link;
    }
    function messageContent(node, content, speaker) {
        content = String(content ?? '');
        if (speaker !== 'assistant') { node.append(document.createTextNode(content)); return; }
        const tokens = /\[[^\]\r\n]*\]\([^\r\n)]*\)|(?:https?:\/\/|javascript:|data:|\/\/)[^\s<>"']*/gi;
        let cursor = 0;
        for (const match of content.matchAll(tokens)) {
            node.append(document.createTextNode(content.slice(cursor, match.index)));
            const token = match[0];
            const markdown = token.match(/^\[[^\]\r\n]*\]\(([^\r\n)]*)\)$/);
            let value = markdown ? markdown[1] : token;
            let suffix = '';
            if (!markdown && /[.,;!]$/.test(value)) { suffix = value.slice(-1); value = value.slice(0, -1); }
            if (!markdown && content[match.index - 1] === '(' && value.endsWith(')')) {
                suffix = ')' + suffix; value = value.slice(0, -1);
            }
            const boundary = match.index === 0 || /[\s([{]/.test(content[match.index - 1]);
            const link = boundary ? shortcutNode(value) : null;
            if (link) { node.append(link); node.append(document.createTextNode(suffix)); }
            else node.append(document.createTextNode(token));
            cursor = match.index + token.length;
        }
        node.append(document.createTextNode(content.slice(cursor)));
    }
    function messageNode(item) {
        const article = document.createElement('article'); article.className = 'meow-message'; article.dataset.speaker = item.speaker;
        const identity = participants[item.speaker];
        const localUrl = value => {
            if (typeof value !== 'string' || !value.startsWith('/') || value.startsWith('//')) return '';
            const url = new URL(value, location.origin); return url.origin === location.origin ? url.href : '';
        };
        const profileUrl = localUrl(identity?.profile_url);
        const avatar = document.createElement(profileUrl ? 'a' : 'span'); avatar.className = 'meow-message-avatar';
        if (profileUrl) { avatar.href = profileUrl; avatar.title = identity.name; avatar.setAttribute('aria-label', 'Hồ sơ ' + identity.name); }
        if (localUrl(identity?.avatar_url)) {
            const image = document.createElement('img'); image.src = localUrl(identity.avatar_url); image.alt = ''; image.width = 32; image.height = 32; avatar.append(image);
            if (localUrl(identity.frame_url)) { const frame = document.createElement('img'); frame.src = localUrl(identity.frame_url); frame.alt = ''; frame.className = 'meow-avatar-frame'; avatar.classList.add('has-avatar-frame'); avatar.append(frame); }
        } else { const icon = document.createElement('i'); icon.className = item.speaker === 'assistant' ? 'ri-robot-2-line' : 'ri-user-line'; icon.setAttribute('aria-hidden','true'); avatar.append(icon); }
        const body = document.createElement('div'); body.className = 'meow-message-body';
        const name = document.createElement('strong');
        const label = document.createElement(profileUrl ? 'a' : 'span'); label.textContent = identity?.name || (item.speaker === 'assistant' ? 'Meow-AI' : 'Bạn');
        if (profileUrl) label.href = profileUrl; name.append(label);
        const text = document.createElement('p'); messageContent(text, item.content, item.speaker);
        const meta = document.createElement('div'); meta.className = 'meow-message-meta';
        const timestamp = document.createElement('time'); timestamp.dateTime = new Date(Number(item.timestamp) * 1000).toISOString(); timestamp.textContent = shortTime(Number(item.timestamp)); timestamp.title = time(Number(item.timestamp));
        meta.append(timestamp);
        if (item.speaker === 'assistant') {
            const copy = document.createElement('button'); copy.type = 'button'; copy.className = 'meow-message-copy'; copy.title = 'Sao chép câu trả lời'; copy.setAttribute('aria-label', 'Sao chép câu trả lời');
            const copyIcon = document.createElement('i'); copyIcon.className = 'ri-file-copy-line'; copyIcon.setAttribute('aria-hidden', 'true'); copy.append(copyIcon);
            copy.addEventListener('click', async () => {
                try {
                    if (!navigator.clipboard) throw new Error('Clipboard unavailable');
                    await navigator.clipboard.writeText(item.content);
                    copyIcon.className = 'ri-check-line'; copy.title = 'Đã sao chép'; copy.setAttribute('aria-label', 'Đã sao chép');
                    setTimeout(() => { copyIcon.className = 'ri-file-copy-line'; copy.title = 'Sao chép câu trả lời'; copy.setAttribute('aria-label', 'Sao chép câu trả lời'); }, 1600);
                } catch { notice('Không thể sao chép. Vui lòng kiểm tra quyền clipboard của trình duyệt.', true); }
            });
            meta.append(copy);
        }
        body.append(name, text, meta);
        if (item.status !== 'sent') { const status = document.createElement('small'); status.className = 'meow-delivery'; status.textContent = item.status === 'sending' ? 'Đang gửi…' : item.status === 'failed' ? 'Chưa nhận được phản hồi; kiểm tra kết nối trước khi gửi lại.' : 'Đang chờ phản hồi'; body.append(status); }
        article.append(avatar, body); return article;
    }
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
            if (action === 'list') {
                url.searchParams.set('archived', archivedView ? '1' : '0');
                url.searchParams.set('q', el('search').value.trim());
            }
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
        el('message').disabled = sending || loadingConversation || !selected || selectedArchived || !settings.enabled || !storageReady;
        el('send').disabled = el('message').disabled || !el('message').value.trim();
        el('new').disabled = sending || !storageReady;
        el('rename').disabled = sending || loadingConversation || !selected;
        el('archive').disabled = sending || loadingConversation || !selected;
        el('delete').disabled = sending || loadingConversation || !selected;
        el('archive').title = selectedArchived ? 'Khôi phục' : 'Lưu trữ';
        el('archive').setAttribute('aria-label', el('archive').title);
        el('archive').querySelector('i').className = selectedArchived ? 'ri-inbox-unarchive-line' : 'ri-archive-line';
        el('memory').disabled = sending || loadingConversation || !selected || !selectedArchived || memoryStatus === 'synced';
        el('memory').textContent = memoryStatus === 'synced' ? 'Đã đồng bộ bộ nhớ' : memoryStatus === 'pending' ? 'Chờ đồng bộ bộ nhớ' : 'Bộ nhớ riêng';
        el('active-tab').disabled = sending; el('archived-tab').disabled = sending;
        el('active-tab').setAttribute('aria-pressed', String(!archivedView)); el('archived-tab').setAttribute('aria-pressed', String(archivedView));
        el('message').maxLength = settings.max_message;
        el('chat-status').textContent = sending ? 'Đang xử lý…' : !storageReady ? 'Hội thoại chưa sẵn sàng' : selectedArchived ? 'Đã lưu trữ' : !settings.enabled ? 'Meow-AI đang tắt' : !selected ? 'Chưa chọn hội thoại' : 'Meow-AI';
        ticketTools?.update();
        composerSize();
    }
    async function state() {
        const data = await request('state');
        settings = data.settings;
        storageReady = data.storage_ready;
        participants = data.participants || {};
        ticketTools?.setEnabled(data.ticket_workflow_enabled === true);
        if (data.can_manage) {
        el('enabled').checked = settings.enabled;
        el('fast').checked = settings.fast;
        el('support-enabled').checked = settings.support_enabled;
        el('timeout').value = settings.timeout;
        el('limit').value = settings.max_message;
        }
        if (!storageReady) notice('Chưa cài bảng lưu hội thoại.', true);
        else if (!data.configured) notice('Chưa cấu hình URL HTTPS và API key phía server.', true);
        controls();
    }
    function renderList() {
        const query = el('search').value.trim().toLocaleLowerCase('vi-VN');
        const visible = query === loadedSearch ? conversations : conversations.filter(item => item.title.toLocaleLowerCase('vi-VN').includes(query));
        el('count').textContent = String(conversations.length);
        el('list').replaceChildren();
        if (!visible.length) {
            const empty = document.createElement('p'); empty.className = 'meow-empty'; empty.textContent = query ? 'Không tìm thấy hội thoại' : 'Chưa có hội thoại'; el('list').append(empty);
        }
        visible.forEach((item) => {
            const button = document.createElement('button'); button.type = 'button'; button.title = item.title; button.setAttribute('aria-label', item.title);
            const icon = document.createElement('i'); icon.className = 'ri-chat-3-line'; icon.setAttribute('aria-hidden', 'true');
            const copy = document.createElement('span'); copy.className = 'meow-list-copy';
            const title = document.createElement('span'); title.className = 'meow-list-title'; title.textContent = item.title; copy.append(title);
            const date = new Date(String(item.updated_at).replace(' ', 'T'));
            if (!Number.isNaN(date.getTime())) { const stamp = document.createElement('small'); stamp.textContent = date.toLocaleDateString('vi-VN'); copy.append(stamp); }
            button.append(icon, copy);
            button.setAttribute('aria-current', String(item.id === selected));
            button.addEventListener('click', () => select(item.id).catch((error) => notice(error.message, true)));
            el('list').append(button);
        });
    }
    async function list() {
        if (!storageReady) return;
        const version = ++listVersion;
        const query = el('search').value.trim().toLocaleLowerCase('vi-VN');
        const rows = (await request('list')).conversations;
        if (version !== listVersion) return;
        conversations = rows;
        loadedSearch = query;
        renderList();
    }
    async function loadMessages(id = selected) {
        if (!id) return;
        const version = ++viewVersion;
        const data = await request('messages', null, id);
        if (selected !== id || version !== viewVersion) return;
        el('title').textContent = data.conversation.title;
        selectedArchived = Number(data.conversation.archived) === 1;
        memoryStatus = data.conversation.memory_status;
        controls();
        el('messages').replaceChildren();
        let previousDay = null;
        data.messages.forEach((item) => {
            const currentDay = day(Number(item.timestamp));
            if (currentDay !== previousDay) { const divider = document.createElement('div'); divider.className = 'meow-day'; divider.textContent = currentDay; el('messages').append(divider); previousDay = currentDay; }
            el('messages').append(messageNode(item));
        });
        if (!data.messages.length) emptyChat();
        el('messages').scrollTop = el('messages').scrollHeight;
    }
    async function select(id) {
        if (sending) return;
        ticketTools?.reset();
        selected = id; selectedArchived = archivedView; loadingConversation = true; el('rename-form').hidden = true;
        el('title').textContent = 'Đang tải hội thoại…'; emptyChat(); controls();
        historyOpen(false, true);
        try { await list(); await loadMessages(id); }
        finally { if (selected === id) { loadingConversation = false; controls(); } }
    }
    function clearSelection() {
        ticketTools?.reset();
        selected = null; selectedArchived = false; loadingConversation = false; memoryStatus = 'none'; ++viewVersion;
        el('rename-form').hidden = true; emptyChat(); el('title').textContent = 'Chọn hội thoại'; controls();
    }
    function removeFromView(id) {
        ++listVersion;
        conversations = conversations.filter(item => item.id !== id);
        clearSelection(); renderList();
    }
    async function changeView(archived) {
        if (sending) return;
        archivedView = archived; clearSelection(); await list();
        if (conversations.length) await select(conversations[0].id);
    }
    async function mutate(action, fields) {
        if (sending) return;
        sending = true; controls();
        try { return await request(action, fields); }
        finally { sending = false; controls(); }
    }
    el('search').addEventListener('input', () => {
        clearTimeout(searchTimer);
        ++listVersion;
        renderList();
        searchTimer = setTimeout(() => list().catch(error => notice(error.message, true)), 300);
    });
    el('message').addEventListener('input', controls);
    el('message').addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && event.keyCode !== 229) {
            event.preventDefault();
            if (!el('send').disabled) el('composer').requestSubmit();
        }
    });
    el('history-toggle').addEventListener('click', () => historyOpen(true));
    el('history-close').addEventListener('click', () => historyOpen(false, true));
    mobile.addEventListener('change', () => historyOpen(false));
    root.addEventListener('keydown', event => {
        if (!workspace.classList.contains('is-history-open')) return;
        if (event.key === 'Escape') { event.preventDefault(); historyOpen(false, true); }
        if (event.key === 'Tab') {
            const focusable = el('history').querySelectorAll('button:not(:disabled), input:not(:disabled)');
            const first = focusable[0], last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    const handle = (id, event, fn) => el(id)?.addEventListener(event, async (e) => { e.preventDefault(); try { await fn(e); } catch (error) { notice(error.message, true); } });
    handle('check', 'click', async () => {
        el('check').disabled = true;
        el('connection').textContent = 'Đang kiểm tra…'; el('connection').dataset.state = 'checking';
        try { const data = await request('connection', {}); el('connection').textContent = data.message; el('connection').dataset.state = 'connected'; }
        catch (error) { el('connection').textContent = 'Kết nối thất bại'; el('connection').dataset.state = 'failed'; throw error; }
        finally { el('check').disabled = false; }
    });
    handle('settings-form', 'submit', async () => {
        await request('settings', { enabled: el('enabled').checked ? '1' : '0', fast: el('fast').checked ? '1' : '0', support_enabled: el('support-enabled').checked ? '1' : '0', timeout: el('timeout').value, max_message: el('limit').value });
        await state(); notice('Đã lưu cài đặt Meow-AI.');
    });
    handle('active-tab', 'click', () => changeView(false));
    handle('archived-tab', 'click', () => changeView(true));
    handle('new', 'click', async () => { const data = await mutate('create', {}); archivedView = false; el('search').value = ''; await select(data.id); });
    handle('rename', 'click', () => { el('rename-form').hidden = false; el('name').value = el('title').textContent; el('name').focus(); el('name').select(); });
    handle('rename-cancel', 'click', () => { el('rename-form').hidden = true; });
    handle('rename-form', 'submit', async () => { await mutate('rename', { id: selected, title: el('name').value }); el('rename-form').hidden = true; await list(); await loadMessages(); });
    handle('archive', 'click', async () => {
        if (sending) return;
        const restore = selectedArchived;
        if (!confirm(restore ? 'Khôi phục hội thoại này?' : 'Lưu trữ hội thoại này vào bộ nhớ riêng?')) return;
        const id = selected;
        const data = await mutate(restore ? 'restore' : 'archive', { id });
        removeFromView(id); await list();
        notice(data.memory_status === 'pending' ? 'Đã lưu thay đổi. Bộ nhớ riêng đang chờ đồng bộ với Meow-AI.' : restore ? 'Đã khôi phục hội thoại.' : 'Đã lưu trữ hội thoại.');
    });
    handle('delete', 'click', async () => {
        if (sending || !confirm('Xóa vĩnh viễn hội thoại và thu hồi bộ nhớ liên quan? Không thể khôi phục từ giao diện.')) return;
        const id = selected;
        const data = await mutate('delete', { id, confirm: 'delete' });
        removeFromView(id); await list();
        notice(data.memory_status === 'pending' ? 'Đã xóa hội thoại tại web. Đang chờ Meow-AI thu hồi bộ nhớ; phòng đã xóa không còn được dùng để trả lời.' : 'Đã xóa hội thoại và thu hồi bộ nhớ.');
    });
    handle('memory', 'click', async () => {
        const data = await mutate('sync_memory', { id: selected }); memoryStatus = data.memory_status; controls();
        notice(memoryStatus === 'synced' ? 'Đã đồng bộ bộ nhớ riêng.' : 'Chưa đồng bộ được bộ nhớ. Nội dung lưu trữ vẫn được giữ tại web.', memoryStatus !== 'synced');
    });
    handle('composer', 'submit', async () => {
        if (sending || loadingConversation || !selected || selectedArchived || !storageReady || !settings.enabled) return;
        const message = el('message').value.trim(); if (!message) return;
        if (ticketTools?.canHandle(message) && await ticketTools.handleMessage(message)) { el('message').value = ''; controls(); return; }
        const id = selected;
        el('message').value = '';
        sending = true; controls();
        el('send').setAttribute('aria-busy', 'true');
        el('notice').hidden = true;
        el('messages').querySelector('.meow-chat-empty')?.remove();
        const pending = messageNode({speaker: 'user', content: message, timestamp: Math.floor(Date.now() / 1000), status: 'sending'});
        pending.dataset.delivery = 'pending'; el('messages').append(pending);
        const typing = document.createElement('div'); typing.className = 'meow-typing'; typing.setAttribute('role', 'status');
        const icon = document.createElement('i'); icon.className = 'ri-loader-4-line'; icon.setAttribute('aria-hidden', 'true');
        const label = document.createElement('span'); label.textContent = 'Đang gửi và chờ Meow-AI…'; typing.append(icon, label);
        el('messages').append(typing); el('messages').scrollTop = el('messages').scrollHeight;
        try {
            await request('send', { id, message });
            pending.dataset.delivery = 'sent'; pending.querySelector('.meow-delivery').textContent = 'Đã gửi';
            el('notice').hidden = true;
        } catch (error) {
            el('message').value = message;
            pending.dataset.delivery = 'unconfirmed';
            pending.querySelector('.meow-delivery').textContent = 'Chưa xác nhận gửi. Kiểm tra lịch sử trước khi gửi lại.';
            notice(error.message, true);
        } finally {
            typing.remove();
            try { await loadMessages(id); await list(); }
            catch { notice('Chưa tải được lịch sử mới. Kiểm tra kết nối và tải lại hội thoại trước khi gửi lại.', true); }
            sending = false; el('send').removeAttribute('aria-busy'); controls();
            if (!el('message').disabled) el('message').focus({preventScroll:true});
        }
    });
    emptyChat();
    (async () => { await state(); await list(); if (conversations.length) await select(conversations[0].id); })().catch((error) => notice(error.message, true));
    let syncing = false;
    async function retryMemory() {
        if (document.hidden || sending || syncing || !storageReady) return;
        syncing = true;
        try {
            await request('sync_pending', {});
            if (!sending && selectedArchived) await loadMessages();
        } catch { /* Giữ công việc trong hàng chờ ở trạng thái pending; các thao tác thông thường sẽ báo lỗi kết nối. */ }
        finally { syncing = false; }
    }
    setInterval(retryMemory, 60000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) retryMemory(); });
})();
