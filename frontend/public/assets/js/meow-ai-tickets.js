(() => {
    'use strict';
    window.VynxMeowTickets = Object.freeze({ create(root, api) {
        let enabled = false, busy = false, version = 0, detail = null, approval = null, blocked = false;
        let operations = null, operationsHost = null;
        const launcher = document.createElement('button');
        launcher.type = 'button'; launcher.className = 'btn btn-alt-secondary'; launcher.hidden = true;
        launcher.title = 'Điều phối ticket'; launcher.setAttribute('aria-label', launcher.title);
        launcher.innerHTML = '<i class="ri-customer-service-2-line" aria-hidden="true"></i>';
        root.querySelector('.meow-chat-toolbar > div:last-child').prepend(launcher);
        const dialog = document.createElement('dialog'); dialog.className = 'meow-ticket-workflow';
        dialog.setAttribute('aria-labelledby', 'meow-ticket-heading');
        dialog.innerHTML = `<header class="meow-ticket-header"><h2 id="meow-ticket-heading">Điều phối ticket</h2><button type="button" data-ticket="close" title="Đóng" aria-label="Đóng"><i class="ri-close-line" aria-hidden="true"></i></button></header>
            <p data-ticket="notice" class="meow-ticket-notice" role="status" hidden></p>
            <div class="meow-ticket-layout"><aside class="meow-ticket-index" aria-label="Danh sách ticket"><form data-ticket="lookup"><label for="meow-ticket-id">Mã ticket</label><div class="meow-ticket-lookup"><input id="meow-ticket-id" type="number" min="1" max="2147483647" step="1" required><button type="submit" title="Mở ticket" aria-label="Mở ticket"><i class="ri-search-line" aria-hidden="true"></i></button></div></form>
            <label for="meow-ticket-filter">Trạng thái</label><select id="meow-ticket-filter"><option value="open">Chờ hỗ trợ</option><option value="answered">Đã phản hồi</option></select><button type="button" data-ticket="refresh" title="Tải lại danh sách" aria-label="Tải lại danh sách"><i class="ri-refresh-line" aria-hidden="true"></i></button><div data-ticket="list" class="meow-ticket-list"></div></aside>
            <section class="meow-ticket-detail" aria-label="Chi tiết ticket"><div class="meow-ticket-detail-heading"><h3 data-ticket="title">Chưa chọn ticket</h3><a data-ticket="link" target="_blank" rel="noopener noreferrer" hidden>Mở ticket <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
            <div data-ticket="messages" class="meow-ticket-messages"></div><form data-ticket="draft" class="meow-ticket-draft"><label for="meow-ticket-body">Bản nháp phản hồi</label><textarea id="meow-ticket-body" rows="5" aria-describedby="meow-ticket-body-count" disabled></textarea><output id="meow-ticket-body-count" class="meow-ticket-body-count">0 / 2.000 ký tự</output><div class="meow-ticket-actions"><button data-ticket="suggest" type="button" disabled><i class="ri-draft-line" aria-hidden="true"></i> Soạn bản nháp</button><button data-ticket="preview" type="submit" disabled><i class="ri-eye-line" aria-hidden="true"></i> Xem trước</button></div></form>
            <section data-ticket="approval" class="meow-ticket-approval" aria-label="Xác nhận phản hồi" hidden><h3 data-ticket="approval-title"></h3><p data-ticket="preview-body"></p><time data-ticket="expires"></time><div class="meow-ticket-actions"><button data-ticket="cancel" type="button">Hủy</button><button data-ticket="confirm" type="button"><i class="ri-send-plane-line" aria-hidden="true"></i> Xác nhận gửi</button></div></section>
            <button data-ticket="check-result" class="meow-ticket-check-result" type="button" hidden><i class="ri-refresh-line" aria-hidden="true"></i> Kiểm tra kết quả</button></section></div>`;
        root.append(dialog);
        const el = name => dialog.querySelector('[data-ticket="' + name + '"]');
        const body = dialog.querySelector('#meow-ticket-body');
        const filter = dialog.querySelector('#meow-ticket-filter');
        const ticketId = dialog.querySelector('#meow-ticket-id');
        function notice(text, error = false) { el('notice').hidden = !text; el('notice').textContent = text; el('notice').dataset.error = String(error); }
        function invalidate() { approval = null; el('approval').hidden = true; el('preview-body').textContent = ''; }
        function clearOperations() {
            operations?.dispose(); operations = null;
            operationsHost?.remove(); operationsHost = null;
        }
        function mountOperations(id) {
            clearOperations();
            if (!window.VynxTicketOperations) return;
            operationsHost = document.createElement('div'); operationsHost.className = 'ticket-conversation-card';
            const panel = document.createElement('div'); panel.className = 'ticket-ops';
            panel.dataset.ticketOps = 'admin'; panel.dataset.ticketId = String(id); panel.hidden = true;
            operationsHost.append(panel); el('messages').before(operationsHost);
            operations = window.VynxTicketOperations.mount(panel, {
                composer: body, csrfToken: root.dataset.csrf,
                endpoint: new URL('/model/admin/ticket/action', location.origin).href
            });
        }
        function update() {
            launcher.hidden = !enabled; launcher.disabled = !api.isRoomReady() || busy;
            const writable = detail?.canReply === true && !busy && !blocked && api.isRoomReady();
            const count = body.value.length > 4000 ? 2001 : Array.from(body.value).length;
            const countLabel = dialog.querySelector('#meow-ticket-body-count');
            countLabel.textContent = (count > 2000 ? 'Hơn 2.000' : count.toLocaleString('vi-VN')) + ' / 2.000 ký tự';
            countLabel.dataset.invalid = String(count > 2000);
            body.disabled = !writable;
            el('suggest').disabled = !writable; el('preview').disabled = !writable || !body.value.trim() || count > 2000;
            el('confirm').disabled = busy || blocked || !approval || approval.expiresAt * 1000 <= Date.now();
            el('cancel').disabled = busy || !approval; el('close').disabled = busy;
            el('refresh').disabled = busy; el('check-result').disabled = busy;
        }
        async function request(action, fields = {}) {
            const room = api.getRoom();
            if (!enabled || !room || !api.isRoomReady()) throw new Error('Hội thoại hoặc quyền thao tác không còn khả dụng.');
            const result = await api.request(action, { ...fields, id: room });
            if (api.getRoom() !== room) throw new Error('Hội thoại đã thay đổi.');
            return result;
        }
        async function run(action) {
            if (busy) return;
            busy = true; update();
            try { await action(); } catch (error) { notice(error.message || 'Chưa hoàn tất thao tác ticket.', true); }
            finally { busy = false; update(); }
        }
        function setLink(id) {
            const link = el('link'); link.hidden = !Number.isSafeInteger(id) || id < 1;
            if (!link.hidden) link.href = new URL('/cpanel/ticket/view/' + id, location.origin).href;
            else link.removeAttribute('href');
        }
        async function list() {
            const current = ++version;
            const data = await request('ticket_list', { status: filter.value });
            if (current !== version || !dialog.open) return;
            const list = el('list'); list.replaceChildren();
            if (!Array.isArray(data.tickets) || data.tickets.length > 25) throw new Error('Danh sách ticket không hợp lệ.');
            if (!data.tickets.length) { const empty = document.createElement('p'); empty.textContent = 'Không có ticket trong danh sách.'; list.append(empty); }
            for (const item of data.tickets) {
                if (!Number.isSafeInteger(item.id) || item.id < 1) continue;
                const button = document.createElement('button'); button.type = 'button';
                const label = document.createElement('strong'); label.textContent = '#' + item.id;
                const subject = document.createElement('span'); subject.textContent = String(item.subject ?? (item.status === 'answered' ? 'Đã phản hồi' : 'Chờ hỗ trợ'));
                button.append(label, subject); button.addEventListener('click', () => run(() => read(item.id))); list.append(button);
            }
        }
        async function read(id) {
            if (!Number.isSafeInteger(id) || id < 1 || id > 2147483647) throw new Error('Mã ticket không hợp lệ.');
            const current = ++version; invalidate();
            const data = await request('ticket_read', { ticket_id: String(id) });
            if (current !== version || !dialog.open) return;
            if (data.ticket?.id !== id || !/^[a-f0-9]{64}$/.test(data.snapshot) || !Array.isArray(data.messages) || data.messages.length > 20) throw new Error('Chi tiết ticket không hợp lệ.');
            detail = data; ticketId.value = String(id); body.value = '';
            mountOperations(id);
            el('title').textContent = '#' + id + ' · ' + String(data.ticket.subject ?? ''); setLink(id);
            const messages = el('messages'); messages.replaceChildren();
            for (const item of data.messages) {
                const row = document.createElement('article'); row.className = 'meow-ticket-message';
                const sender = document.createElement('strong'); sender.textContent = item.sender === 'customer' ? 'Khách hàng' : 'Hỗ trợ viên';
                const text = document.createElement('p');
                if (window.VynxCustomerMessageLinks) window.VynxCustomerMessageLinks.render(text, String(item.message ?? ''));
                else text.textContent = String(item.message ?? '');
                row.append(sender, text);
                if (item.truncated) { const note = document.createElement('small'); note.textContent = 'Nội dung dài: mở ticket để xem đầy đủ.'; row.append(note); }
                messages.append(row);
            }
            if (blocked) notice('Chưa xác định được kết quả lần gửi trước. Cần kiểm tra ticket trước khi gửi tiếp.', true);
            else notice(data.canReply ? '' : 'Ticket này không nhận phản hồi trong đợt triển khai hiện tại.', !data.canReply);
            update();
        }
        async function suggest() {
            if (!detail) return; invalidate();
            const data = await request('ticket_suggest', { ticket_id: String(detail.ticket.id), snapshot: detail.snapshot });
            if (data.source === 'manual_required') { notice('Chưa có bản nháp phù hợp. Cần nội dung do hỗ trợ viên biên soạn.'); return; }
            if (typeof data.body !== 'string' || data.body.length > 8000) throw new Error('Bản nháp không hợp lệ.');
            body.value = data.body; notice('Bản nháp chưa được gửi.'); body.focus();
        }
        async function preview() {
            if (!detail || blocked) return;
            const data = await request('ticket_draft', { ticket_id: String(detail.ticket.id), snapshot: detail.snapshot, body: body.value });
            if (!/^[a-f0-9]{64}$/.test(data.approval?.token) || data.approval.ticketId !== detail.ticket.id
                || typeof data.approval.body !== 'string' || !Number.isSafeInteger(data.approval.expiresAt)) throw new Error('Xác nhận phản hồi không hợp lệ.');
            approval = data.approval; body.value = approval.body;
            el('approval-title').textContent = 'Gửi phản hồi tới ticket #' + approval.ticketId;
            el('preview-body').textContent = approval.body;
            el('expires').textContent = 'Xác nhận hết hạn lúc ' + new Date(approval.expiresAt * 1000).toLocaleTimeString('vi-VN');
            el('expires').dateTime = new Date(approval.expiresAt * 1000).toISOString();
            el('approval').hidden = false; notice('Chưa gửi phản hồi.');
            el('approval').scrollIntoView({ block: 'nearest' });
        }
        function outcome(data) {
            if (data.sendStatus === 'committed' && Number.isSafeInteger(data.receipt?.replyId) && data.receipt.replyId > 0
                && Number.isSafeInteger(data.receipt.ticketId) && data.receipt.ticketId > 0) {
                notice('Đã lưu phản hồi #' + data.receipt.replyId + ' tại ticket #' + data.receipt.ticketId + '.');
                blocked = false; el('check-result').hidden = true; invalidate(); body.value = '';
                return;
            }
            if (data.sendStatus === 'denied' || ['CANCELLED', 'EXPIRED'].includes(data.approvalState)) {
                blocked = false; invalidate(); el('check-result').hidden = true;
                if (detail) detail.canReply = false;
                notice('Chưa gửi phản hồi theo xác nhận này. Cần tải lại ticket và duyệt nội dung mới.', true);
                return;
            }
            blocked = true; invalidate(); el('check-result').hidden = false;
            notice('Chưa xác định được kết quả gửi. Kiểm tra ticket trước khi thực hiện tiếp; không tự gửi lại.', true);
        }
        async function confirmReply() {
            if (!approval || blocked || approval.expiresAt * 1000 <= Date.now()) { invalidate(); throw new Error('Xác nhận đã hết hạn.'); }
            const token = approval.token;
            blocked = true; el('confirm').disabled = true;
            try { const data = await request('ticket_confirm', { token }); outcome(data); }
            catch { outcome({ sendStatus: 'unknown' }); }
        }
        async function checkResult() { outcome(await request('ticket_status')); }
        async function open(id = null, autoDraft = false) {
            if (!enabled || !api.isRoomReady()) return false;
            if (!dialog.open) dialog.showModal();
            await run(async () => {
                const status = await request('ticket_status');
                blocked = ['CLAIMED', 'UNKNOWN'].includes(status.approvalState);
                if (blocked) { outcome({ sendStatus:'unknown' }); if (Number.isSafeInteger(status.ticketId)) setLink(status.ticketId); }
                await list();
                if (id !== null) { await read(id); if (autoDraft && !blocked) await suggest(); }
            });
            return true;
        }
        launcher.addEventListener('click', () => open());
        el('close').addEventListener('click', () => { if (!busy) dialog.close(); });
        dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
        dialog.addEventListener('close', () => { ++version; clearOperations(); launcher.focus(); });
        el('lookup').addEventListener('submit', event => { event.preventDefault(); run(() => read(Number(ticketId.value))); });
        filter.addEventListener('change', () => run(list)); el('refresh').addEventListener('click', () => run(list));
        el('suggest').addEventListener('click', () => run(suggest));
        el('draft').addEventListener('submit', event => { event.preventDefault(); run(preview); });
        body.addEventListener('input', () => { invalidate(); update(); });
        el('confirm').addEventListener('click', () => run(confirmReply));
        el('cancel').addEventListener('click', () => run(async () => { if (approval) await request('ticket_cancel', { token:approval.token }); invalidate(); notice('Đã hủy xác nhận; chưa gửi phản hồi.'); }));
        el('check-result').addEventListener('click', () => run(checkResult));
        function command(message) {
            const value = message.normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/gi, 'd').trim().toLowerCase();
            return value.match(/^(xem|mo|kiem tra|soan phan hoi|phan loai|uu tien|giao|tiep nhan|dieu phoi|quan ly) ticket(?:\s*#?\s*([1-9][0-9]{0,9}))?[.!?]?$/);
        }
        return Object.freeze({
            setEnabled(value) { enabled = value === true; if (!enabled && dialog.open) dialog.close(); update(); },
            update,
            canHandle(message) { return enabled && command(message) !== null; },
            reset() { ++version; clearOperations(); detail = null; invalidate(); body.value = ''; blocked = false; el('messages').replaceChildren(); if (dialog.open) dialog.close(); update(); },
            async handleMessage(message) {
                const match = command(message);
                if (!match || !enabled) return false;
                return await open(match[2] ? Number(match[2]) : null, match[1] === 'soan phan hoi');
            }
        });
    }});
})();
