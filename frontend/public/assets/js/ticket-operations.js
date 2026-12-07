(() => {
    'use strict';
    if (window.VynxTicketOperations) { window.VynxTicketOperations.mountAll(); return; }
    const mounted = new WeakMap();
    let serial = 0;
    const categories = { billing: 'Đơn hàng/thanh toán', provisioning: 'Chưa nhận dịch vụ', technical: 'Lỗi VPS/Hosting', account: 'Tài khoản', other: 'Vấn đề khác' };
    const priorities = { normal: 'Bình thường', high: 'Cao' };
    const modes = { bot: 'Bot hỗ trợ', waiting_human: 'Chờ nhân viên', human: 'Nhân viên hỗ trợ' };
    const own = (map, key) => Object.prototype.hasOwnProperty.call(map, key);
    const id = value => Number.isSafeInteger(value) && value > 0;
    const referenceOK = (kind, ref) => typeof ref === 'string' && (kind === 'order' ? /^[a-f0-9]{32}$/.test(ref) : ['vps', 'hosting'].includes(kind) && /^[1-9][0-9]{0,9}$/.test(ref));
    const labelOK = label => typeof label === 'string' && label.length > 0 && label.length <= 160;
    const node = (tag, text, className) => {
        const element = document.createElement(tag);
        if (text !== undefined) element.textContent = text;
        if (className) element.className = className;
        return element;
    };

    // The only wire-contract mapping; message reply/fetch never passes through here.
    async function requestOps(config, action, fields, signal) {
        const token = config.csrfToken || (typeof csrf_token === 'string' ? csrf_token : '');
        if (!token) throw new Error('csrf');
        const body = new URLSearchParams({ action, ticket_id: config.ticketId, csrf_token: token, ...fields });
        const response = await fetch(config.endpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store', signal, headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body });
        if (!response.ok) throw new Error('http');
        const result = await response.json();
        if (result?.status !== 'success') throw new Error('rejected');
        return result;
    }

    function parseState(result, admin) {
        if (result.ticketOps === null) return null;
        const state = result.ticketOps;
        if (!state || !Number.isSafeInteger(state.revision) || state.revision < 0 || !own(categories, state.category) || !own(priorities, state.priority) || !own(modes, state.mode) || !(state.assigneeId === null || id(state.assigneeId))) throw new Error('state');
        if (!(state.objectKind === 'none' && (state.objectRef === null || state.objectRef === '')) && !referenceOK(state.objectKind, state.objectRef)) throw new Error('object');
        const objects = result.objects === undefined ? [] : result.objects;
        const assignees = admin && result.assignees !== undefined ? result.assignees : [];
        if (!Array.isArray(objects) || objects.length > 50 || !objects.every(item => item && referenceOK(item.kind, item.reference) && labelOK(item.label))) throw new Error('objects');
        if (!Array.isArray(assignees) || assignees.length > 50 || !assignees.every(item => item && id(item.id) && labelOK(item.label))) throw new Error('assignees');
        if (new Set(objects.map(item => item.kind + ':' + item.reference)).size !== objects.length || new Set(assignees.map(item => item.id)).size !== assignees.length) throw new Error('duplicates');
        return { ...state, objects, assignees, automationEligible: result.automationEligible === true };
    }

    function mount(root, configuration = {}) {
        if (mounted.has(root)) return mounted.get(root);
        const card = root.closest('.ticket-conversation-card');
        const textarea = configuration.composer ?? card?.querySelector('#tk_reply');
        if ((!card && !textarea) || (textarea && !(textarea instanceof HTMLTextAreaElement)) || !/^[1-9][0-9]*$/.test(root.dataset.ticketId)) return;
        const admin = root.dataset.ticketOps === 'admin'; // Presentation only; server authorizes every action.
        const path = admin ? '/model/admin/ticket/action' : '/model/ticket/action';
        const endpoint = configuration.endpoint ?? (window.vynxUrl ? window.vynxUrl(path) : path);
        if (typeof endpoint !== 'string' || (configuration.csrfToken !== undefined && typeof configuration.csrfToken !== 'string')) return;
        try {
            const url = new URL(endpoint, location.href);
            if (url.origin !== location.origin || url.username || url.password || url.hash) return;
        } catch (_) { return; }
        const config = { admin, ticketId: root.dataset.ticketId, endpoint, csrfToken: configuration.csrfToken };
        const scope = new AbortController();
        const options = { signal: scope.signal };
        let state = null, busy = false, unknown = false, disposed = false, request = null, lastRead = 0;
        const heading = node('div', undefined, 'ticket-ops-heading');
        const identity = node('div', undefined, 'ticket-ops-identity');
        const mode = node('strong');
        const summary = node('span', '', 'ticket-ops-summary');
        identity.append(mode, summary);
        const quick = node('div', undefined, 'ticket-ops-quick');
        const toggle = node('button', undefined, 'ticket-ops-toggle'); toggle.type = 'button';
        toggle.setAttribute('aria-label', admin ? 'Điều phối' : 'Liên kết đơn'); toggle.title = admin ? 'Điều phối' : 'Liên kết đơn';
        const toggleIcon = node('i', undefined, admin ? 'ri-equalizer-line' : 'ri-link'); toggleIcon.setAttribute('aria-hidden', 'true');
        toggle.append(toggleIcon, node('span', admin ? 'Điều phối' : 'Liên kết đơn'));
        const details = node('div', undefined, 'ticket-ops-details'); details.hidden = true; details.id = 'ticket-ops-details-' + (++serial);
        toggle.setAttribute('aria-controls', details.id); toggle.setAttribute('aria-expanded', 'false');
        function expand(value) { details.hidden = !value; toggle.setAttribute('aria-expanded', String(value)); }
        toggle.addEventListener('click', () => expand(details.hidden), options);
        const refresh = node('button', undefined, 'ticket-ops-refresh');
        refresh.type = 'button'; refresh.title = 'Làm mới trạng thái'; refresh.setAttribute('aria-label', 'Làm mới trạng thái');
        const icon = node('i', undefined, 'ri-refresh-line'); icon.setAttribute('aria-hidden', 'true'); refresh.append(icon);
        quick.append(toggle); heading.append(identity, quick);
        const controls = node('div', undefined, 'ticket-ops-controls');
        const preview = node('p', '', 'ticket-ops-preview');
        const notice = node('p', '', 'ticket-ops-notice'); notice.setAttribute('role', 'status'); notice.setAttribute('aria-live', 'polite'); notice.setAttribute('aria-atomic', 'true');
        details.append(controls, preview);
        root.replaceChildren(heading, details, notice);
        root.setAttribute('role', 'region'); root.setAttribute('aria-label', 'Điều phối hỗ trợ');
        const strip = node('div', undefined, 'ticket-ops-suggestions'); strip.hidden = true;
        strip.setAttribute('role', 'group'); strip.setAttribute('aria-label', 'Chọn nhóm vấn đề'); strip.tabIndex = 0;
        const chips = [];
        for (const [value, label] of (admin ? [] : Object.entries(categories))) {
            const chip = node('button', label); chip.type = 'button'; chip.dataset.category = value; chip.setAttribute('aria-pressed', 'false');
            chip.addEventListener('click', () => update(admin ? 'triage' : 'select_category', admin ? { category: value, priority: state.priority } : { category: value }), options);
            chips.push(chip); strip.append(chip);
        }
        if (textarea && !admin) {
            if (configuration.composer) textarea.before(strip);
            else textarea.parentElement.before(strip);
        }
        const mutations = () => [...root.querySelectorAll('[data-operation], select'), ...chips];
        function disabled() {
            mutations().forEach(element => { element.disabled = busy || unknown || !state; });
            if (state) {
                const human = quick.querySelector('[data-operation="request_human"]');
                if (human) human.disabled ||= state.mode !== 'bot';
            }
            refresh.disabled = busy; root.setAttribute('aria-busy', String(busy));
        }
        function field(container, label, select) {
            const wrapper = node('label', undefined, 'ticket-ops-field'); wrapper.append(node('span', label), select); container.append(wrapper);
        }
        function selectFor(label, items) {
            const select = node('select'); select.setAttribute('aria-label', label);
            for (const [value, text] of items) { const option = node('option', text); option.value = value; select.append(option); }
            return select;
        }
        function button(container, text, operation, callback) {
            const element = node('button', text); element.type = 'button'; element.dataset.operation = operation;
            element.addEventListener('click', callback, options); container.append(element); return element;
        }
        function render() {
            root.hidden = !state; strip.hidden = admin || !state || !textarea?.isConnected;
            if (!state) return;
            mode.textContent = state.mode === 'bot' && !state.automationEligible ? 'Nhân viên hỗ trợ' : modes[state.mode]; root.dataset.mode = state.mode;
            const object = state.objects.find(item => item.kind === state.objectKind && item.reference === state.objectRef);
            const assigned = state.assignees.find(item => item.id === state.assigneeId);
            summary.textContent = admin ? assigned?.label || (state.assigneeId ? 'Đã phân công' : 'Chưa phân công') : object?.label || (state.objectKind === 'none' ? 'Chưa liên kết đơn/dịch vụ' : 'Đã liên kết');
            summary.title = summary.textContent;
            chips.forEach(chip => chip.setAttribute('aria-pressed', String(chip.dataset.category === state.category)));
            controls.replaceChildren(); quick.replaceChildren(toggle); preview.textContent = '';
            const objectRow = node('div', undefined, 'ticket-ops-row ticket-ops-object-row');
            objectRow.setAttribute('role', 'group'); objectRow.setAttribute('aria-label', 'Liên kết đơn hàng hoặc dịch vụ');
            const objects = selectFor('Đơn hàng hoặc dịch vụ', [['', 'Chọn đơn hàng/dịch vụ'], ...state.objects.map((item, index) => [String(index), item.label])]);
            const selected = state.objects.findIndex(item => item.kind === state.objectKind && item.reference === state.objectRef);
            objects.value = selected < 0 ? '' : String(selected);
            field(objectRow, 'Đơn hàng/dịch vụ', objects);
            objects.addEventListener('change', () => { preview.textContent = objects.value === '' ? '' : 'Sẽ liên kết: ' + state.objects[Number(objects.value)].label; }, options);
            button(objectRow, 'Liên kết', 'select_object', () => {
                const item = objects.value === '' ? null : state.objects[Number(objects.value)];
                if (item) update('select_object', { object_kind: item.kind, object_ref: item.reference });
                else { notice.textContent = 'Chọn một đơn hàng hoặc dịch vụ trước.'; objects.focus(); }
            });
            if (admin) {
                const triageRow = node('div', undefined, 'ticket-ops-row ticket-ops-triage-row');
                triageRow.setAttribute('role', 'group'); triageRow.setAttribute('aria-label', 'Phân loại và tiếp nhận');
                const category = selectFor('Nhóm vấn đề', Object.entries(categories)); category.value = state.category;
                const priority = selectFor('Mức ưu tiên', Object.entries(priorities)); priority.value = state.priority;
                field(triageRow, 'Nhóm vấn đề', category); field(triageRow, 'Mức ưu tiên', priority);
                const triagePreview = () => { preview.textContent = 'Sẽ phân loại: ' + categories[category.value] + ' · ' + priorities[priority.value]; };
                category.addEventListener('change', triagePreview, options); priority.addEventListener('change', triagePreview, options);
                button(triageRow, 'Lưu phân loại', 'triage', () => update('triage', { category: category.value, priority: priority.value }));
                button(triageRow, 'Tôi tiếp nhận', 'take', () => update('take', {}));
                button(triageRow, state.automationEligible ? 'Trả về bot' : 'Bỏ phân công', 'release', () => update('release', {}));
                const assignee = selectFor('Nhân viên phụ trách', [['', 'Chọn nhân viên'], ...state.assignees.map(item => [String(item.id), item.label])]);
                assignee.value = state.assigneeId ? String(state.assigneeId) : '';
                field(objectRow, 'Nhân viên phụ trách', assignee);
                assignee.addEventListener('change', () => { preview.textContent = assignee.value ? 'Sẽ giao cho: ' + assignee.selectedOptions[0].textContent : ''; }, options);
                button(objectRow, 'Giao nhân viên', 'assign', () => {
                    if (assignee.value) update('assign', { assignee_id: assignee.value });
                    else { notice.textContent = 'Chọn nhân viên trước.'; assignee.focus(); }
                });
                controls.append(triageRow);
            } else {
                if (state.automationEligible && state.mode === 'waiting_human' && state.assigneeId === null) {
                    const back = button(quick, 'Về với bot', 'return_bot', () => update('return_bot', {})); back.setAttribute('aria-label', 'Tiếp tục với bot');
                } else button(quick, 'Gặp nhân viên', 'request_human', () => update('request_human', {}));
            }
            objectRow.append(refresh); controls.append(objectRow);
            disabled();
        }
        async function invoke(action, fields) {
            const controller = new AbortController(); request = controller;
            const timeout = setTimeout(() => controller.abort(), 10000);
            try { return await requestOps(config, action, fields, controller.signal); }
            finally { clearTimeout(timeout); if (request === controller) request = null; }
        }
        async function read() {
            if (busy || disposed) return;
            busy = true; lastRead = Date.now(); disabled();
            try {
                const result = await invoke('ops_state', {});
                if (disposed) return;
                state = parseState(result, admin); unknown = false; notice.textContent = ''; render();
            } catch (_) {
                if (disposed) return;
                unknown = true;
                root.hidden = false;
                if (!state) mode.textContent = 'Trạng thái hỗ trợ';
                if (!refresh.isConnected) details.append(refresh);
                expand(true); notice.dataset.kind = 'error';
                notice.textContent = 'Chưa đọc được trạng thái. Hãy làm mới trước khi thao tác.';
            } finally { busy = false; if (!disposed) disabled(); }
        }
        async function update(operation, fields) {
            if (busy || unknown || !state || disposed) return;
            const restoreFocus = root.contains(document.activeElement);
            busy = true; notice.dataset.kind = ''; notice.textContent = 'Đang cập nhật…'; disabled();
            try {
                const bytes = crypto.getRandomValues(new Uint8Array(16));
                const requestId = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
                const result = await invoke('ops_update', { operation, revision: String(state.revision), request_id: requestId, ...fields });
                if (disposed) return;
                state = parseState(result, admin); unknown = false; render(); expand(false); notice.dataset.kind = 'success'; notice.textContent = state ? 'Đã cập nhật.' : '';
            } catch (_) {
                if (disposed) return;
                unknown = true;
                expand(true); notice.dataset.kind = 'error';
                notice.textContent = 'Chưa xác nhận được cập nhật. Làm mới trạng thái trước khi thao tác tiếp; không tự gửi lại.';
            } finally {
                busy = false;
                if (!disposed) {
                    disabled();
                    if (restoreFocus && (document.activeElement === document.body || details.contains(document.activeElement))) {
                        (unknown ? refresh : toggle).focus({ preventScroll: true });
                    }
                }
            }
        }
        refresh.addEventListener('click', read, options);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && Date.now() - lastRead >= 60000 && root.isConnected) read();
        }, options);
        // Mouse dragging is separate from native touch panning and never steals text-area input.
        let drag = null, suppressClick = false;
        strip.addEventListener('pointerdown', event => {
            if (event.pointerType !== 'mouse' || event.button !== 0) return;
            suppressClick = false; drag = { x: event.clientX, scroll: strip.scrollLeft, moved: false, pointer: event.pointerId };
        }, options);
        strip.addEventListener('pointermove', event => {
            if (!drag) return;
            const distance = event.clientX - drag.x;
            if (Math.abs(distance) > 6 && !drag.moved) { drag.moved = true; strip.setPointerCapture(drag.pointer); strip.classList.add('is-dragging'); }
            if (drag.moved) { strip.scrollLeft = drag.scroll - distance; event.preventDefault(); }
        }, options);
        const stopDrag = () => { if (drag?.moved) suppressClick = true; drag = null; strip.classList.remove('is-dragging'); };
        strip.addEventListener('pointerup', stopDrag, options); strip.addEventListener('pointercancel', stopDrag, options);
        strip.addEventListener('lostpointercapture', stopDrag, options);
        window.addEventListener('pointerup', stopDrag, options);
        strip.addEventListener('click', event => {
            if (suppressClick && event.detail !== 0) { event.preventDefault(); event.stopImmediatePropagation(); suppressClick = false; }
        }, { ...options, capture: true });
        strip.addEventListener('wheel', event => {
            if (event.ctrlKey || Math.abs(event.deltaX) > Math.abs(event.deltaY)) return;
            const delta = event.deltaY * (event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? strip.clientWidth : 1);
            const max = strip.scrollWidth - strip.clientWidth;
            if ((delta > 0 && strip.scrollLeft < max - 1) || (delta < 0 && strip.scrollLeft > 1)) {
                strip.scrollLeft = Math.max(0, Math.min(max, strip.scrollLeft + delta)); event.preventDefault();
            }
        }, { ...options, passive: false });
        strip.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const current = chips.indexOf(document.activeElement);
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? chips.length - 1 : Math.max(0, Math.min(chips.length - 1, current + (event.key === 'ArrowRight' ? 1 : -1)));
            chips[next].focus({ preventScroll: true });
            strip.scrollLeft += chips[next].getBoundingClientRect().left - strip.getBoundingClientRect().left - 8;
        }, options);
        function dispose() {
            if (disposed) return;
            disposed = true; request?.abort(); scope.abort(); observer.disconnect(); strip.remove(); root.hidden = true; mounted.delete(root);
        }
        const observer = new MutationObserver(() => {
            if (!root.isConnected) dispose();
            else if (textarea && !textarea.isConnected) { root.hidden = true; dispose(); }
        });
        observer.observe(document.body, { childList: true, subtree: true });
        document.addEventListener('vynx:account-leaving', dispose, options);
        document.addEventListener('vynx:ticket-ended', () => { root.hidden = true; dispose(); }, options);
        window.addEventListener('pagehide', event => { if (!event.persisted) dispose(); }, options);
        const instance = { dispose, refresh: read };
        mounted.set(root, instance); read();
        return instance;
    }
    const mountAll = () => document.querySelectorAll('[data-ticket-ops]').forEach(root => mount(root));
    window.VynxTicketOperations = { mount, mountAll };
    mountAll();
})();
