(function () {
    // VYNX-FEATURE: DATABASE_EXPORT | Cảnh báo SQL nhạy cảm và hỏi xác nhận trước POST form có CSRF; không nhập/restore SQL ở browser.
    'use strict';
    const form = document.getElementById('database-export-form');
    if (!form) return;
    let busy = false;
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (busy) return;
        busy = true;
        const button = form.querySelector('button');
        try {
            const warning = 'File SQL chứa toàn bộ dữ liệu người dùng, giao dịch và thông tin kết nối lưu trong database. Chỉ nhập vào database local riêng; không chia sẻ công khai hoặc đưa lên Git.';
            const confirmed = window.Swal ? (await window.Swal.fire({icon: 'warning', titleText: 'Xuất SQL đầy đủ?', text: warning, showCancelButton: true, confirmButtonText: 'Xuất và tải xuống', cancelButtonText: 'Hủy'})).isConfirmed : window.confirm(warning);
            if (!confirmed) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form), credentials: 'same-origin'});
            if (!response.ok || !(response.headers.get('Content-Type') || '').startsWith('application/sql')) {
                const message = (response.headers.get('Content-Type') || '').startsWith('text/plain') ? await response.text() : 'Không thể tải SQL. Vui lòng tải lại trang và thử lại.';
                throw new Error(message);
            }
            const blob = await response.blob();
            // VYNX-FEATURE: DATABASE_EXPORT | Chỉ tải khi HTTP/content-type đúng; URL blob tạm được thu hồi sau khi kích hoạt download.
            const url = URL.createObjectURL(blob);
            const download = document.createElement('a');
            const filename = /filename="([a-zA-Z0-9_.-]+)"/.exec(response.headers.get('Content-Disposition') || '');
            download.href = url;
            download.download = filename ? filename[1] : 'vynx-full.sql';
            document.body.appendChild(download);
            download.click();
            download.remove();
            window.setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
            window.VynxAdminFeedback.show('Đã xuất SQL đầy đủ và bắt đầu tải xuống.', 'success');
        } catch (error) {
            window.VynxAdminFeedback.show(error.message || 'Không thể xuất SQL. Vui lòng thử lại.', 'error');
        } finally {
            busy = false;
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    });
})();
