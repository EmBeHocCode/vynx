(() => {
  // VYNX-FEATURE: AI_FINANCE | UI evidence/đề nghị/audit; data-can-* không cấp quyền ghi tiền, mọi action vẫn do server xác thực.
  'use strict';
  const root = document.getElementById('meow-finance');
  if (!root) return;
  const byId = (id) => document.getElementById(id);
  const notice = byId('finance-notice');
  const canManage = root.dataset.canManage === '1';
  const canPropose = root.dataset.canPropose === '1';
  const money = (value) => new Intl.NumberFormat('vi-VN').format(Number(value)) + ' VNĐ';
  const labels = { credit: 'Cộng ví', debit: 'Trừ ví', refund: 'Hoàn vào ví', confirm: 'Xác nhận giao dịch', pending: 'Chờ duyệt', executed: 'Đã xử lý', rejected: 'Đã hủy' };
  let busy = false;
  function report(message, error = false) {
    notice.textContent = message;
    notice.className = 'alert ' + (error ? 'alert-danger' : 'alert-info');
    notice.hidden = false;
  }
  async function request(action, data) {
    // VYNX-FEATURE: AI_FINANCE | GET đọc state, POST kèm CSRF cho thay đổi; chỉ dùng endpoint backend đã cấu hình ở trang.
    const url = new URL(root.dataset.endpoint, location.origin);
    const options = { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } };
    if (data) {
      options.method = 'POST';
      options.body = new URLSearchParams({ action, csrf_token: root.dataset.csrf, ...data });
    } else url.searchParams.set('action', action);
    const response = await fetch(url, options);
    const json = await response.json();
    if (!response.ok || json.status !== 'success') throw new Error(json.message || 'Không thể hoàn tất yêu cầu.');
    return json;
  }
  function confirm(message) {
    const dialog = byId('finance-confirm');
    if (dialog.open) return Promise.resolve(false);
    byId('finance-confirm-text').textContent = message;
    return new Promise((resolve) => {
      dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
      dialog.returnValue = 'cancel';
      dialog.showModal();
    });
  }
  async function mutate(action, data, message) {
    // VYNX-FEATURE: AI_FINANCE | Khóa thao tác đồng thời và chờ dialog xác nhận; nhãn replayed là kết quả server, không tự cộng tiền client.
    if (busy) return;
    busy = true;
    try {
      if (!(await confirm(message))) return;
      const result = await request(action, { ...data, confirmed: '1' });
      report(result.replayed ? 'Yêu cầu đã xử lý trước đó. Không thay đổi tiền lần hai.' : 'Đã hoàn tất yêu cầu.');
      await load();
    } catch (error) { report(error.message, true); }
    finally { busy = false; }
  }
  function actionButton(icon, title, callback) {
    const button = document.createElement('button');
    button.type = 'button'; button.className = 'btn btn-alt-secondary';
    button.title = title; button.setAttribute('aria-label', title);
    const symbol = document.createElement('i'); symbol.className = 'ri-' + icon + '-line';
    button.append(symbol); button.addEventListener('click', callback);
    return button;
  }
  function table(container, headings, rows, render) {
    // VYNX-FEATURE: AI_FINANCE | Dựng bảng bằng DOM/textContent, dữ liệu giao dịch không được đưa nguyên vào innerHTML.
    container.replaceChildren();
    if (!rows.length) { const empty = document.createElement('p'); empty.className = 'text-muted'; empty.textContent = 'Chưa có dữ liệu.'; container.append(empty); return; }
    const element = document.createElement('table'); element.className = 'table';
    const head = element.createTHead().insertRow();
    headings.forEach((text) => { const cell = document.createElement('th'); cell.scope = 'col'; cell.textContent = text; head.append(cell); });
    const body = element.createTBody();
    rows.forEach((row) => {
      const tr = body.insertRow();
      render(row).forEach((value) => { const td = tr.insertCell(); if (value instanceof Node) td.append(value); else td.textContent = String(value ?? ''); });
    });
    container.append(element);
  }
  async function load() {
    // VYNX-FEATURE: AI_FINANCE | Tải lại policy/evidence/request/transaction/audit từ nguồn thật; không suy số liệu tài chính từ câu chat.
    const { data } = await request('state');
    byId('finance-mode').textContent = Number(data.policy.auto_enabled) ? 'AI tự duyệt ngoài ca: bật' : 'AI tự duyệt ngoài ca: tắt';
    byId('finance-budget').textContent = data.day + ' · ' + money(data.daily_used) + ' / ' + money(data.policy.daily_limit);
    if (data.can_manage && canManage) {
      byId('finance-read').checked = Boolean(Number(data.policy.read_enabled));
      byId('finance-auto').checked = Boolean(Number(data.policy.auto_enabled));
      byId('finance-order-limit').value = data.policy.per_order_limit;
      byId('finance-day-limit').value = data.policy.daily_limit;
    }
    table(byId('finance-evidence'), ['Đơn/căn cứ', 'Khách #', 'Thao tác', 'Số tiền', 'Đề nghị'], data.evidence, (row) => [
      row.order_key, row.user_id, labels[row.action], money(row.amount),
      canPropose ? actionButton('add', 'Tạo đề nghị', () => mutate('propose', { evidence_id: row.id, nonce: crypto.randomUUID().replaceAll('-', '') }, `Tạo đề nghị ${labels[row.action]} ${money(row.amount)} cho khách #${row.user_id}, căn cứ ${row.order_key}?`)) : 'Chỉ xem'
    ]);
    table(byId('finance-requests'), ['Đơn/căn cứ', 'Khách #', 'Thao tác', 'Số tiền', 'Trạng thái', 'Duyệt'], data.requests, (row) => {
      const actions = document.createElement('div'); actions.className = 'finance-actions';
      if (canManage && row.status === 'pending' && Number(row.expires_at) * 1000 > Date.now()) {
        actions.append(actionButton('check', 'Duyệt và thực hiện', () => mutate('approve', { id: row.id }, `${labels[row.action]} ${money(row.amount)} cho khách #${row.user_id}? Số dư lúc preview: ${money(row.balance_before)}. Căn cứ: ${row.order_key}.`)));
        actions.append(actionButton('close', 'Hủy đề nghị', () => mutate('reject', { id: row.id }, 'Hủy đề nghị ' + row.id + '?')));
      }
      return [row.order_key, row.user_id, labels[row.action], money(row.amount), row.status === 'pending' && Number(row.expires_at)*1000 <= Date.now() ? 'Hết hạn' : labels[row.status], actions];
    });
    table(byId('finance-transactions'), ['Giao dịch #', 'Khách #', 'Số tiền', 'Phương thức', 'Thời gian'], data.transactions, (row) => [row.id, row.user_id, money(row.amount), row.payment_method, new Date(Number(row.create_time)*1000).toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' })]);
    const events = { proposed: 'Tạo đề nghị', executed: 'Đã xử lý', rejected: 'Hủy đề nghị', policy_changed: 'Đổi quyền/hạn mức', evidence_issued: 'Cấp căn cứ' };
    table(byId('finance-audit'), ['Nhật ký #', 'Tài khoản #', 'Sự kiện', 'Thao tác', 'Số tiền', 'Thời gian'], data.audit, (row) => [row.id, row.actor_id, events[row.event] || row.event, labels[row.action] || '', money(row.amount), row.created_at]);
  }
  byId('finance-refresh').addEventListener('click', () => load().catch((error) => report(error.message, true)));
  byId('finance-policy-form')?.addEventListener('submit', (event) => {
    event.preventDefault();
    mutate('policy', { read_enabled: byId('finance-read').checked ? '1' : '0', auto_enabled: byId('finance-auto').checked ? '1' : '0', per_order_limit: byId('finance-order-limit').value, daily_limit: byId('finance-day-limit').value }, 'Lưu quyền và hạn mức tài chính? Các preview cũ sẽ mất hiệu lực.');
  });
  load().catch((error) => report(error.message, true));
})();
