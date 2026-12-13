(() => {
    'use strict';
    if (window.VynxMeowInsights) return;
    const instances = new WeakMap();
    const views = { compare: 'So sánh', packages: 'Gói', previous: 'Tháng trước', signals: 'Cần kiểm tra' };
    const number = value => {
        if (!Number.isSafeInteger(value) || value < 0) throw new Error('Số liệu không hợp lệ.');
        return new Intl.NumberFormat('vi-VN').format(value);
    };
    const checkedTime = value => {
        if (!Number.isSafeInteger(value) || value <= 0) return null;
        const date = new Date(value * 1000);
        return Number.isFinite(date.getTime()) ? new Intl.DateTimeFormat('vi-VN', {timeZone:'Asia/Ho_Chi_Minh', dateStyle:'short', timeStyle:'short'}).format(date) : null;
    };
    const node = (tag, text, className) => {
        const element = document.createElement(tag);
        if (text !== undefined) element.textContent = String(text);
        if (className) element.className = className;
        return element;
    };
    function iconButton(icon, label) {
        const button = node('button', undefined, 'btn btn-alt-secondary meow-insights-icon');
        button.type = 'button'; button.title = label; button.setAttribute('aria-label', label);
        const symbol = node('i', undefined, 'ri-' + icon + '-line'); symbol.setAttribute('aria-hidden', 'true');
        button.append(symbol); return button;
    }
    function table(headings, rows) {
        const wrap = node('div', undefined, 'meow-insights-scroll');
        const element = node('table');
        if (headings.length > 2) element.style.minWidth = '340px';
        const header = element.createTHead().insertRow();
        headings.forEach(title => { const th = node('th', title); th.scope = 'col'; header.append(th); });
        const body = element.createTBody();
        rows.forEach(values => { const row = body.insertRow(); values.forEach(value => row.insertCell().textContent = String(value)); });
        wrap.append(element); return wrap;
    }
    function create(root, dependencies) {
        if (instances.has(root)) return instances.get(root);
        const send = root.querySelector('#meow-send');
        if (!send) return null;
        let enabled = false, busy = false, generation = 0, report = null, room = null, view = 'compare';
        const open = iconButton('bar-chart-grouped', 'So sánh VPS và Hosting');
        open.id = 'meow-insights-open'; open.hidden = true; send.before(open);
        const dialog = node('dialog', undefined, 'meow-insights-dialog'); dialog.id = 'meow-insights-dialog';
        dialog.setAttribute('aria-labelledby', 'meow-insights-title');
        const header = node('header'); const title = node('h2', 'VPS và Hosting'); title.id = 'meow-insights-title';
        const close = iconButton('close', 'Đóng báo cáo'); header.append(title, close);
        const status = node('p', '', 'meow-insights-status'); status.setAttribute('role', 'status');
        const tabs = node('div', undefined, 'meow-insights-tabs'); tabs.setAttribute('role', 'tablist'); tabs.setAttribute('aria-label', 'Số liệu đơn hàng');
        const content = node('section', undefined, 'meow-insights-content'); content.id = 'meow-insights-content'; content.setAttribute('role', 'tabpanel');
        const tabButtons = {};
        for (const [key, label] of Object.entries(views)) {
            const button = node('button', label); button.type = 'button'; button.setAttribute('role', 'tab');
            button.id = 'meow-insights-tab-' + key; button.setAttribute('aria-controls', content.id);
            button.addEventListener('click', () => { view = key; safeRender(); }); tabButtons[key] = button; tabs.append(button);
        }
        tabs.addEventListener('keydown', event => {
            if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
            event.preventDefault(); const keys = Object.keys(views), index = keys.indexOf(view);
            view = event.key === 'Home' ? keys[0] : event.key === 'End' ? keys.at(-1) : keys[(index + (event.key === 'ArrowRight' ? 1 : -1) + keys.length) % keys.length];
            safeRender(); tabButtons[view].focus();
        });
        const footer = node('footer');
        for (const [url, label] of [['/cpanel/orders','Đơn hàng dịch vụ'],['/cpanel/vps/history','VPS đã mua'],['/cpanel/hosting/history','Hosting đã mua']]) {
            const link = node('a', label); link.href = url; footer.append(link);
        }
        dialog.append(header, status, tabs, content, footer); root.append(dialog);
        function clear() { report = null; room = null; content.replaceChildren(); status.textContent = ''; }
        function reset() { ++generation; busy = false; clear(); if (dialog.open) dialog.close(); update(); }
        function update() {
            open.hidden = !enabled; open.disabled = busy || !enabled || !dependencies.isRoomReady();
            if (dialog.open && (!enabled || !dependencies.isRoomReady() || room !== dependencies.getRoom())) reset();
        }
        function render() {
            content.replaceChildren();
            for (const [key, button] of Object.entries(tabButtons)) {
                button.setAttribute('aria-selected', String(view === key)); button.tabIndex = view === key ? 0 : -1;
            }
            content.setAttribute('aria-labelledby', tabButtons[view].id);
            if (!report) return;
            const period = report.period, current = report.current;
            if (!period || report.scope !== 'orders_and_purchased_services' || !current || !report.previous) throw new Error('Phạm vi báo cáo không hợp lệ.');
            content.append(node('p', 'Đơn hàng và dịch vụ đã mua · Giờ Việt Nam (UTC+07:00)', 'meow-insights-kicker'));
            const monitor = report.monitor;
            const monitorDetails = node('details', undefined, 'meow-insights-basis');
            const completed = monitor?.available === true && monitor.state === 'completed';
            const monitorLabel = completed ? 'Đã ghi nhận kết quả' : monitor?.state === 'running' ? 'Đang kiểm tra' : monitor?.state === 'unknown' ? 'Chưa xác minh kết quả' : 'Chưa có lần kiểm tra được xác nhận';
            monitorDetails.append(node('summary', 'Kiểm tra 24 giờ · ' + monitorLabel + (monitor?.overdue === true ? ' · Quá mốc dự kiến' : '')));
            monitorDetails.append(node('p', 'Lần hoàn tất gần nhất: ' + (checkedTime(monitor?.lastCheckedAt) ?? 'Chưa có dữ liệu') + '. Lần kế tiếp dự kiến: ' + (checkedTime(monitor?.nextCheckAt) ?? 'Chưa có dữ liệu') + '.'));
            monitorDetails.append(node('p', completed && Number.isSafeInteger(monitor.alertCount) && monitor.alertCount >= 0 ? 'Số dấu hiệu cần xem xét ở lần hoàn tất: ' + number(monitor.alertCount) + '.' : 'Chưa có số dấu hiệu cần xem xét được xác nhận; không thể kết luận bằng 0.'));
            content.append(monitorDetails);
            content.append(node('p', period.current.start + ' → ' + period.current.end + ' (không gồm mốc kết thúc)', 'meow-insights-period'));
            content.append(node('p', 'Đơn trong kỳ chỉ gồm luồng giỏ hàng; dịch vụ đã mua được thống kê riêng, không giới hạn tháng tạo đơn. Không phải tổng tiền thu toàn website.', 'meow-insights-scope'));
            const details = node('details', undefined, 'meow-insights-basis');
            details.append(node('summary', 'Phạm vi số liệu'));
            details.append(node('p', 'Đơn tạo và đơn đã thanh toán: các đơn được tạo trong kỳ, với trạng thái thanh toán ghi nhận khi đọc. Đơn cọc chưa trả đủ không tính là đã thanh toán.'));
            details.append(node('p', 'Giá trị sản phẩm đã thanh toán là tổng giá trị các dòng sản phẩm trong những đơn này, chưa trừ hoàn tiền; không phải tiền ngân hàng thực nhận hay lợi nhuận.'));
            details.append(node('p', 'Lượt bàn giao ghi nhận: dịch vụ được ghi hoàn tất trong kỳ theo thời điểm bàn giao, có thể thuộc đơn tạo trước kỳ. Đây không phải kiểm tra máy chủ đang hoạt động. Đơn có cả VPS và Hosting có thể được đếm ở cả hai cột.'));
            const products = [['vps','VPS'],['hosting','Hosting']];
            const metric = key => products.map(([kind, label]) => [label, number(current[kind].all[key])]);
            if (view === 'compare') {
                content.append(node('h3', 'Đơn hàng trong kỳ'));
                content.append(table(['Chỉ số','VPS','Hosting'], [
                    ['Đơn tạo trong kỳ', ...metric('createdOrders').map(x => x[1])],
                    ['Đơn đã thanh toán', ...metric('paidOrders').map(x => x[1])],
                    ['Giá trị sản phẩm đã thanh toán (VNĐ)', ...metric('paidOrderLineValueVnd').map(x => x[1])],
                    ['Lượt bàn giao ghi nhận', ...metric('completedServiceEvents').map(x => x[1])]
                ]));
                content.append(node('h3', 'Dịch vụ đã mua · Toàn bộ thời gian'));
                for (const [kind, label] of products) {
                    const inventory = report.inventory?.[kind];
                    content.append(node('h3', label));
                    if (inventory?.available !== true) {
                        content.append(node('p', 'Chưa lấy được số dịch vụ ' + label + '; không thể kết luận bằng 0.', 'meow-insights-caveat'));
                        continue;
                    }
                    const at = checkedTime(inventory.at);
                    if (at === null) throw new Error('Mốc thống kê không hợp lệ.');
                    content.append(table(['Chỉ số', 'Số dịch vụ'], [
                        ['Tổng đã mua', number(inventory.counts.total)],
                        ['Đang hoạt động theo dữ liệu', number(inventory.counts.active)],
                        ['Sắp hết hạn (7 ngày)', number(inventory.counts.expiring)],
                        ['Đã hết hạn', number(inventory.counts.expired)],
                        ['Cần chú ý', number(inventory.counts.attention)],
                        ['Đã đóng', number(inventory.counts.closed)]
                    ]));
                    content.append(node('p', 'Ghi nhận lúc ' + at + ' · Trạng thái và thời hạn trong hệ thống, không phải đo uptime. Sắp hết hạn nằm trong số đang hoạt động.', 'meow-insights-scope'));
                }
            } else if (view === 'packages') {
                for (const [kind, label] of products) {
                    const rows = report.packageRanking?.products?.[kind]?.all;
                    if (!Array.isArray(rows) || rows.length > 5) throw new Error('Ranking không hợp lệ.');
                    content.append(node('h3', label));
                    if (!rows.length) { content.append(node('p', 'Không có sản phẩm đã thanh toán trong kỳ.')); continue; }
                    content.append(table(['Gói','Số lượng đã thanh toán','Tỷ trọng'], rows.map(row => {
                        const name = typeof row.packageName === 'string' && row.nameSource === 'order_snapshot' ? row.packageName : 'Gói #' + number(row.packageId);
                        if (!Number.isInteger(row.shareBps) || row.shareBps < 0 || row.shareBps > 10000) throw new Error('Tỷ trọng không hợp lệ.');
                        return [name, number(row.paidUnits), new Intl.NumberFormat('vi-VN',{maximumFractionDigits:2}).format(row.shareBps / 100) + '%'];
                    })));
                }
                details.append(node('p', 'Xếp hạng 5 gói theo số lượng sản phẩm đã thanh toán. Tỷ trọng tính trên toàn bộ số lượng cùng loại dịch vụ của các đơn tạo trong kỳ. Tên gói lấy từ đơn đã lưu, không suy tên trong danh mục hiện tại.'));
            } else if (view === 'previous') {
                content.append(node('p', 'Kỳ trước: ' + period.previous.start + ' → ' + period.previous.end, 'meow-insights-period'));
                if (!period.comparable) { content.append(node('p', 'Tháng trước ngắn hơn thời lượng đã qua. Chưa có so sánh cùng thời lượng.', 'meow-insights-caveat')); content.append(details); return; }
                content.append(table(['Sản phẩm / chỉ số','Kỳ này','Kỳ trước'], products.flatMap(([kind, label]) => [
                    [label + ' · Đơn tạo', number(current[kind].all.createdOrders), number(report.previous[kind].all.createdOrders)],
                    [label + ' · Đơn đã thanh toán', number(current[kind].all.paidOrders), number(report.previous[kind].all.paidOrders)],
                    [label + ' · Giá trị sản phẩm đã thanh toán (VNĐ)', number(current[kind].all.paidOrderLineValueVnd), number(report.previous[kind].all.paidOrderLineValueVnd)],
                    [label + ' · Lượt bàn giao ghi nhận', number(current[kind].all.completedServiceEvents), number(report.previous[kind].all.completedServiceEvents)]
                ])));
                content.append(table(['Sản phẩm / chỉ số', 'Thay đổi so với kỳ trước'], products.flatMap(([kind, label]) =>
                    [['createdOrders','Đơn tạo'],['paidOrders','Đơn đã thanh toán'],['paidOrderLineValueVnd','Giá trị đã thanh toán (VNĐ)'],['completedServiceEvents','Lượt bàn giao']].map(([key, name]) => {
                        const change = report.changes?.[kind]?.all?.[key];
                        if (change?.available !== true) return [label + ' · ' + name, 'Chưa có so sánh'];
                        if (!Number.isSafeInteger(change.delta)) throw new Error('Thay đổi không hợp lệ.');
                        return [label + ' · ' + name, (change.delta > 0 ? '+' : change.delta < 0 ? '-' : '') + number(Math.abs(change.delta))];
                    })
                )));
            } else {
                content.append(table(['Sản phẩm','Toàn bộ đơn đã thanh toán, chưa ghi hoàn tất'], products.map(([kind, label]) => [label, number(report.operationalPending?.[kind])])));
                content.append(node('p', 'Toàn bộ thời gian, không giới hạn kỳ tạo đơn đang chọn.', 'meow-insights-scope'));
                content.append(node('p', 'Cần đối chiếu bước bàn giao; chưa thể kết luận tài nguyên chưa được tạo hay nguyên nhân chậm.', 'meow-insights-caveat'));
                content.append(node('p', 'Mức quan tâm và chuyển đổi: chưa có dữ liệu lượt xem đã xác minh. Xu hướng ticket: chưa đủ lịch sử vì ticket có thể bị xóa vĩnh viễn.', 'meow-insights-caveat'));
                details.append(node('p', 'Đơn cần đối chiếu có trạng thái chờ cấp, đang cấp hoặc cần hỗ trợ/đối soát. Số liệu không cho phép tự thử cấp lại hoặc kết luận lỗi nhà cung cấp.'));
            }
            content.append(details);
        }
        function safeRender() {
            try { render(); } catch { clear(); status.textContent = 'Số liệu không hợp lệ; không thể kết luận bằng 0.'; }
        }
        async function load() {
            if (busy || !enabled || !dependencies.isRoomReady()) return;
            clear(); room = dependencies.getRoom(); const selectedRoom = room; const token = ++generation;
            busy = true; status.textContent = 'Đang đọc số liệu…'; open.disabled = true;
            if (!dialog.open) dialog.showModal();
            try {
                const data = await dependencies.request('insights_read', { id: selectedRoom, period: 'month_to_date' });
                if (token !== generation || !dialog.open || selectedRoom !== dependencies.getRoom() || !dependencies.isRoomReady()) return;
                if (data.status !== 'success' || data.insights?.available !== true) throw new Error('Chưa đọc được số liệu; không thể kết luận bằng 0.');
                report = data.insights.report; render(); status.textContent = 'Đọc từ Vynx lúc ' + report.period.observedAt;
            } catch (error) {
                if (token !== generation) return;
                clear(); status.textContent = error.httpStatus === 403 || error.httpStatus === 401 ? 'Quyền hoặc phiên truy cập đã thay đổi.' : 'Chưa đọc được số liệu; không thể kết luận bằng 0.';
            } finally { if (token === generation) { busy = false; open.disabled = !enabled || !dependencies.isRoomReady(); } }
        }
        open.addEventListener('click', load); close.addEventListener('click', reset);
        dialog.addEventListener('close', () => { ++generation; busy = false; clear(); update(); });
        const api = { update, reset, setEnabled(value) { enabled = value === true; update(); } };
        instances.set(root, api); return api;
    }
    window.VynxMeowInsights = Object.freeze({ create });
})();
