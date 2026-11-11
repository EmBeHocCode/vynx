(function () {
    // VYNX-FEATURE: ADMIN_FEEDBACK | Hiển thị flash JSON sau redirect; dùng textContent để nội dung thông báo không thành HTML thực thi.
    'use strict';

    function show(message, type) {
        type = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
        message = String(message || '');
        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire({
                toast: true, position: 'top-end', icon: type, titleText: message,
                backdrop: false,
                customClass: {container: 'vynx-admin-feedback-container', popup: 'vynx-admin-feedback-toast'},
                showConfirmButton: false, showCloseButton: true,
                timer: type === 'error' ? undefined : 5000, timerProgressBar: type !== 'error',
                didOpen: function (toast) {
                    toast.addEventListener('mouseenter', window.Swal.stopTimer);
                    toast.addEventListener('mouseleave', window.Swal.resumeTimer);
                }
            });
        }
        const toast = document.createElement('div');
        toast.className = 'vynx-admin-toast';
        toast.dataset.vynxFeedback = type;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        const text = document.createElement('span');
        text.textContent = message;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn btn-sm btn-icon btn-outline-secondary';
        close.setAttribute('aria-label', 'Đóng thông báo');
        close.title = 'Đóng thông báo';
        const icon = document.createElement('i');
        icon.className = 'ri-close-line';
        icon.setAttribute('aria-hidden', 'true');
        close.appendChild(icon);
        close.addEventListener('click', function () { toast.remove(); });
        toast.append(text, close);
        document.body.appendChild(toast);
        if (type !== 'error') window.setTimeout(function () { toast.remove(); }, 5000);
    }

    window.VynxAdminFeedback = {show: show};
    const data = document.getElementById('vynx-admin-feedback');
    if (!data) return;
    try {
        JSON.parse(data.textContent).forEach(function (notice) { show(notice.message, notice.type); });
    } catch (error) {
        console.error('Invalid Admin feedback payload.');
    }
})();
