(function () {
    // VYNX-FEATURE: VPS_RECONCILIATION | UI nhập quyết định/căn cứ đối soát; không tự hoàn tiền hoặc gọi provider trực tiếp từ browser.
    'use strict';
    const form = document.getElementById('resolution-form');
    if (!form) return;
    const modal = document.getElementById('resolution-modal');
    const decision = form.elements.decision;
    const button = document.getElementById('resolution-submit');
    const error = document.getElementById('resolution-error');
    let current = null;
    function updateFields() {
        // VYNX-FEATURE: VPS_RECONCILIATION | Hoàn tiền cần xác nhận provider đã hủy; live buy thành công cần thông tin bàn giao, backend kiểm lại tất cả.
        const refund = decision.value === 'refunded';
        const liveBuy = !refund && current?.dataset.operation === 'buy' && current?.dataset.provider === 'live';
        document.getElementById('resolution-live-fields').hidden = !liveBuy;
        document.getElementById('resolution-cancel-label').hidden = !refund;
        form.elements.provider_cancelled.required = refund;
        for (const name of ['remote_id', 'ip_address', 'password']) {
            form.elements[name].disabled = !liveBuy;
            form.elements[name].required = liveBuy;
        }
    }
    document.querySelectorAll('[data-resolution-open]').forEach(opener => {
        opener.addEventListener('click', () => {
            current = opener;
            form.reset();
            form.elements.operation_key.value = opener.dataset.resolutionOpen;
            decision.querySelector('[value="paid"]').disabled = opener.dataset.completable !== '1';
            error.hidden = true;
            updateFields();
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    });
    decision.addEventListener('change', updateFields);
    modal.addEventListener('hidden.bs.modal', () => { form.elements.password.value = ''; });
    // VYNX-FEATURE: VPS_RECONCILIATION | Xóa mật khẩu khỏi form khi đóng/success và không lưu vào localStorage hoặc log.
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled || !form.reportValidity()) return;
        button.disabled = true;
        error.hidden = true;
        try {
            const result = await fetch(window.vynxUrl ? window.vynxUrl('/model/admin/vps/reconcile') : '/model/admin/vps/reconcile', { method: 'POST', credentials: 'same-origin', body: new FormData(form) });
            const response = await result.json();
            if (!result.ok || response.status !== 'success') throw new Error(response.msg || 'Không thể xử lý đối soát.');
            form.elements.password.value = '';
            bootstrap.Modal.getOrCreateInstance(modal).hide();
            await Swal.fire({ icon: 'success', title: 'Đã đối soát', text: response.msg });
            window.location.reload();
        } catch (failure) {
            error.textContent = failure.message || 'Mất kết nối. Tải lại danh sách để kiểm tra kết quả trước khi thao tác tiếp.';
            error.hidden = false;
        } finally { button.disabled = false; }
    });
}());
