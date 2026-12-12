(() => {
    'use strict';
    if (window.VynxTicketServiceWorkflow) return;
    const mounted = new WeakMap();
    const states = new Set(['bot', 'waiting_human', 'human', 'awaiting_customer']);
    const labels = {
        bot: 'Bot đang hỗ trợ', waiting_human: 'Đang chờ nhân viên',
        human: 'Nhân viên đang hỗ trợ', awaiting_customer: 'Bạn còn cần hỗ trợ không?'
    };
    function node(tag, cls, text) {
        const el = document.createElement(tag);
        el.className = cls;
        if (text) el.textContent = text;
        return el;
    }
    function nonce() {
        return Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
    }
    function valid(raw, ticketId) {
        return raw && states.has(raw.state) && Number.isSafeInteger(raw.revision) && raw.revision >= 0
            && Number.isSafeInteger(raw.expected_last_reply_id) && raw.expected_last_reply_id >= 0
            && raw.ticket_id === ticketId && ['is_assigned_to_me', 'can_claim', 'can_offer_resolution', 'can_resolve']
                .every(key => typeof raw[key] === 'boolean')
            && (raw.resolution_token == null || (typeof raw.resolution_token === 'string'
                && /^[a-zA-Z0-9_-]{16,256}$/.test(raw.resolution_token)));
    }
    function mount(config) {
        const { root, thread, ticketId, role, endpoint, csrfToken, onDeleted } = config;
        if (!root || !thread || mounted.has(thread) || !['customer', 'admin'].includes(role)
            || !Number.isSafeInteger(ticketId) || ticketId <= 0 || !csrfToken) return;
        const expected = role === 'admin' ? '/model/admin/ticket/action' : '/model/ticket/action';
        const url = new URL(endpoint, location.origin);
        if (url.origin !== location.origin || url.pathname !== expected || url.search || url.hash) return;
        const footer = root.querySelector('#ticketReplyBox');
        if (!footer) return;
        const scope = new AbortController();
        const opts = { signal: scope.signal };
        const strip = node('section', 'ticket-service-strip');
        strip.setAttribute('aria-label', 'Trạng thái hỗ trợ');
        strip.hidden = true;
        const status = node('span', 'ticket-service-label');
        const buttons = node('div', 'ticket-service-actions');
        const feedback = node('p', 'ticket-service-feedback');
        feedback.setAttribute('role', 'status');
        feedback.setAttribute('aria-live', 'polite');
        strip.append(status, buttons, feedback);
        footer.prepend(strip);
        let state = null, busy = false, uncertain = false, ended = false, reading = false;
        let dialog = null, pendingRequest = null, attemptedAutoClaim = false;
        const controller = {
            update(result) {
                if (!alive() || !result || result.status !== 'success') return;
                if (result.deleted === true) { if (result.ticket_id === ticketId) deleted(); return; }
                if (!valid(result.workflow, ticketId)) return;
                const next = result.workflow;
                if (state && (next.revision < state.revision
                    || (next.revision === state.revision && next.expected_last_reply_id < state.expected_last_reply_id)
                    || (next.revision === state.revision && next.state !== state.state))) return;
                if (dialog && state && (next.revision !== state.revision
                    || next.expected_last_reply_id !== state.expected_last_reply_id)) closeDialog();
                state = next;
                root.dataset.ticketWorkflow = 'active';
                if (role === 'admin') {
                    const legacy = root.querySelector('button[onclick="adminCloseTicket()"]');
                    if (legacy) legacy.hidden = true;
                }
                render();
                if (role === 'admin' && next.state === 'waiting_human' && next.can_claim && !attemptedAutoClaim) {
                    attemptedAutoClaim = true;
                    setTimeout(() => { if (alive() && state === next) write('flow_claim'); }, 0);
                }
            }
        };
        mounted.set(thread, controller);
        function alive() { return !scope.signal.aborted && root.isConnected && !ended; }
        function closeDialog() {
            if (!dialog) return;
            const old = dialog;
            dialog = null;
            old.close();
            old.remove();
        }
        function deleted() {
            if (!alive()) return;
            ended = true;
            closeDialog();
            scope.abort();
            strip.remove();
            if (typeof onDeleted === 'function') onDeleted();
            document.dispatchEvent(new CustomEvent('vynx:ticket-workflow-deleted', { detail: { ticketId } }));
        }
        function actionButton(text, action, destructive = false) {
            const button = node('button', 'btn btn-sm ' + (destructive ? 'btn-outline-danger' : 'btn-outline-primary'), text);
            button.type = 'button';
            button.disabled = busy;
            button.dataset.flowAction = action;
            button.addEventListener('click', () => {
                if (!alive() || busy) return;
                if (action === 'flow_resolve') confirmDelete();
                else if (action === 'flow_state') readState(true);
                else write(action);
            }, opts);
            return button;
        }
        function render() {
            if (!state || !alive()) return;
            strip.hidden = false;
            strip.dataset.state = state.state;
            status.textContent = labels[state.state];
            if (role === 'admin' && state.state === 'awaiting_customer') status.textContent = 'Chờ khách xác nhận hoàn tất';
            buttons.replaceChildren();
            if (uncertain) {
                buttons.append(actionButton('Cập nhật trạng thái', 'flow_state'));
                return;
            }
            if (role === 'admin') {
                if (state.can_claim) buttons.append(actionButton('Nhận hỗ trợ', 'flow_claim'));
                if (state.can_offer_resolution) buttons.append(actionButton('Hỏi khách đã xong chưa', 'flow_ask_resolution'));
            } else {
                if (state.state === 'awaiting_customer' && state.can_resolve && state.resolution_token)
                    buttons.append(actionButton('Còn cần hỗ trợ', 'flow_continue'));
                if (state.can_resolve && state.resolution_token)
                    buttons.append(actionButton('Đã xong, xóa ticket', 'flow_resolve', true));
            }
        }
        async function request(action, fields = {}) {
            const body = new URLSearchParams({ action, ticket_id: String(ticketId), csrf_token: csrfToken, ...fields });
            pendingRequest = new AbortController();
            const timer = setTimeout(() => pendingRequest?.abort(), 10000);
            const local = pendingRequest;
            try {
                const response = await fetch(url.href, {
                    method: 'POST', credentials: 'same-origin', signal: local.signal,
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body.toString()
                });
                const result = await response.json();
                if (!response.ok || result?.status !== 'success') throw new Error('unconfirmed');
                return result;
            } finally {
                clearTimeout(timer);
                if (pendingRequest === local) pendingRequest = null;
            }
        }
        async function readState(explicit = false) {
            if (!alive() || reading || busy) return;
            reading = true;
            try {
                const result = await request('flow_state');
                if (!alive()) return;
                if (result.deleted === true && result.ticket_id !== ticketId) throw new Error('foreign_delete');
                if (result.deleted !== true && !valid(result.workflow, ticketId)) throw new Error('invalid');
                if (explicit) { uncertain = false; feedback.textContent = ''; }
                controller.update(result);
            } catch (_) {
                if (alive() && explicit) feedback.textContent = 'Chưa xác minh được trạng thái. Không gửi lại thao tác trước.';
            } finally { reading = false; if (alive()) render(); }
        }
        async function write(action, expectedRevision = state?.revision) {
            if (!alive() || busy || uncertain || reading || !state || state.revision !== expectedRevision) return;
            const allowed = role === 'admin'
                ? (action === 'flow_claim' && state.can_claim) || (action === 'flow_ask_resolution' && state.can_offer_resolution)
                : state.can_resolve && state.resolution_token
                    && (action === 'flow_resolve' || (action === 'flow_continue' && state.state === 'awaiting_customer'));
            if (!allowed || !crypto?.getRandomValues) return;
            busy = true;
            feedback.textContent = 'Đang xác nhận…';
            render();
            const fields = { revision: String(state.revision), expected_last_reply_id: String(state.expected_last_reply_id), nonce: nonce() };
            if (role === 'customer') fields.resolution_token = state.resolution_token;
            if (action === 'flow_resolve') fields.confirm_delete = '1';
            try {
                const result = await request(action, fields);
                if (!alive()) return;
                if (action === 'flow_resolve' && (result.deleted !== true || result.ticket_id !== ticketId)) throw new Error('delete_unconfirmed');
                if (!result.deleted && (!valid(result.workflow, ticketId) || result.workflow.revision <= expectedRevision))
                    throw new Error('write_unconfirmed');
                controller.update(result);
                if (alive()) feedback.textContent = action === 'flow_claim' ? 'Đã nhận hỗ trợ.' : 'Đã cập nhật.';
            } catch (_) {
                if (!alive()) return;
                uncertain = true;
                feedback.textContent = 'Chưa nhận được xác nhận. Hãy cập nhật trạng thái trước; không gửi lại thao tác.';
            } finally { busy = false; if (alive()) render(); }
        }
        function confirmDelete() {
            if (dialog || !state) return;
            const revision = state.revision;
            const input = root.querySelector('#tk_reply');
            const hasDraft = Boolean(input?.value.trim());
            const returnFocus = document.activeElement;
            dialog = node('dialog', 'ticket-service-confirm');
            dialog.setAttribute('aria-labelledby', 'ticket-service-confirm-title');
            const title = node('h3', '', 'Xóa ticket và hội thoại?');
            title.id = 'ticket-service-confirm-title';
            const text = node('p', '', 'Nội dung hỗ trợ sẽ bị xóa vĩnh viễn và không thể mở lại từ lịch sử ticket.');
            const draft = node('p', 'ticket-service-draft', 'Bạn còn nội dung chưa gửi. Hủy để tiếp tục soạn hoặc xác nhận bỏ nội dung này cùng ticket.');
            draft.hidden = !hasDraft;
            const actions = node('div', 'ticket-service-confirm-actions');
            const cancel = node('button', 'btn btn-outline-secondary', 'Quay lại');
            const confirm = node('button', 'btn btn-danger', 'Đã xong, xóa ticket');
            cancel.type = confirm.type = 'button';
            actions.append(cancel, confirm);
            dialog.append(title, text, draft, actions);
            root.append(dialog);
            cancel.addEventListener('click', () => { closeDialog(); returnFocus?.focus(); }, opts);
            confirm.addEventListener('click', () => {
                closeDialog();
                if (state?.revision !== revision) { feedback.textContent = 'Ticket vừa thay đổi. Vui lòng kiểm tra lại.'; return; }
                write('flow_resolve', revision);
            }, opts);
            dialog.addEventListener('cancel', event => { event.preventDefault(); closeDialog(); returnFocus?.focus(); }, opts);
            dialog.showModal();
            cancel.focus();
        }
        if (role === 'admin') {
            const legacyClose = root.querySelector('button[onclick="adminCloseTicket()"]');
            legacyClose?.addEventListener('click', event => {
                if (!state) return;
                event.preventDefault(); event.stopImmediatePropagation();
                if (state.can_offer_resolution) write('flow_ask_resolution');
                else feedback.textContent = 'Nhận hỗ trợ trước khi hỏi khách xác nhận hoàn tất.';
            }, { ...opts, capture: true });
        }
        const teardown = () => {
            pendingRequest?.abort(); closeDialog(); scope.abort(); mounted.delete(thread); strip.remove();
        };
        document.addEventListener('vynx:account-leaving', teardown, { ...opts, once: true });
        document.addEventListener('vynx:ticket-ended', teardown, { ...opts, once: true });
        window.addEventListener('pagehide', event => { if (!event.persisted) teardown(); }, opts);
        readState();
    }
    window.VynxTicketServiceWorkflow = {
        mount,
        update(thread, result) { mounted.get(thread)?.update(result); }
    };
})();
