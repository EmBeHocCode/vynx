document.querySelectorAll('[data-admin-forum-form]').forEach(function (form) {
    // VYNX-FEATURE: FORUM | Chặn submit chồng, giữ CSRF trong FormData và hỏi lại khi ẩn bài; quyền thật do forum/action kiểm.
    let busy = false;
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (busy || !form.reportValidity()) return;
        const button = form.querySelector('button[type="submit"]');
        const errorBox = form.querySelector('[data-forum-error]');
        const data = new FormData(form);
        if (!data.has('is_pinned')) data.set('is_pinned', '0');
        const status = data.get('status');
        if (status === 'hidden' && !window.confirm('Ẩn bài viết này khỏi diễn đàn?')) return;
        busy = true;
        button.disabled = true;
        errorBox.classList.add('d-none');
        try {
            // VYNX-FEATURE: FORUM | Chỉ chuyển về danh sách khi HTTP và envelope cùng thành công; lỗi gán textContent để không chèn HTML.
            const response = await fetch(form.dataset.api, {method: 'POST', credentials: 'same-origin', body: data});
            const result = await response.json();
            if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Không thể lưu bài viết.');
            if (window.Swal) await window.Swal.fire({icon: 'success', title: 'Đã lưu', text: result.message});
            else window.alert(result.message);
            window.location.assign(form.dataset.listUrl);
        } catch (error) {
            errorBox.textContent = error.message || 'Không thể kết nối. Vui lòng thử lại.';
            errorBox.classList.remove('d-none');
        } finally {
            busy = false;
            button.disabled = false;
        }
    });
});
