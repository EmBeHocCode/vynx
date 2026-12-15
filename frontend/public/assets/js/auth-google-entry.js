(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        const button = document.querySelector('[data-google-entry]');
        const consent = document.getElementById('accept_policies');
        if (!button || !consent) return;
        function report(message) {
            if (typeof window.showMessage === 'function') window.showMessage(message, 'warning');
            const status = document.getElementById('google-entry-status');
            if (status) status.textContent = message;
        }
        button.addEventListener('click', function (event) {
            event.preventDefault();
            if (!consent.checked) {
                report('Vui lòng tích đồng ý Điều khoản sử dụng và đã đọc Chính sách bảo mật.');
                consent.focus();
                return;
            }
            const captcha = window.VynxAuthCaptcha ? window.VynxAuthCaptcha.getResponse() : '';
            if (!captcha) { report('Vui lòng hoàn thành CAPTCHA trước khi đăng nhập Google.'); return; }
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = button.dataset.googleEntry;
            const fields = {action: 'login', csrf_token: window.csrf_token || '', accept_policies: '1', captcha: captcha, next: button.dataset.next || ''};
            Object.keys(fields).forEach(function (name) {
                const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = fields[name]; form.appendChild(input);
            });
            document.body.appendChild(form);
            button.disabled = true;
            form.submit();
        });
    });
}());
