(() => {
    'use strict';
    if (window.VynxTicketComposerUI) {
        window.VynxTicketComposerUI.mount();
        return;
    }
    const mounted = new WeakSet();
    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    }
    function mount() {
        document.querySelectorAll('.ticket-detail-page, .admin-ticket-detail-page').forEach(root => {
            if (mounted.has(root)) return;
            const footer = root.querySelector('#ticketReplyBox');
            const input = root.querySelector('#tk_reply');
            if (!footer || !input) return;
            mounted.add(root);
            root.classList.add('ticket-ui-ready');
            const scope = new AbortController();
            const options = { signal: scope.signal };
            const admin = root.classList.contains('admin-ticket-detail-page');
            const tools = element('div', 'ticket-composer-tools');
            const rail = element('div', 'ticket-suggestion-rail');
            rail.setAttribute('role', 'group');
            rail.setAttribute('aria-label', admin ? 'Gợi ý phản hồi' : 'Yêu cầu hỗ trợ');
            const feedback = element('span', 'ticket-composer-feedback');
            feedback.setAttribute('role', 'status');
            feedback.setAttribute('aria-live', 'polite');
            const suggestions = admin ? [
                ['Mã đơn hàng', 'Bạn gửi giúp mình đường dẫn chi tiết đơn hàng cần hỗ trợ nhé.'],
                ['Thông tin sự cố', 'Bạn mô tả giúp mình lỗi đang gặp và thời điểm bắt đầu xảy ra nhé. Vui lòng không gửi mật khẩu hoặc mã xác thực.'],
                ['Trạng thái hiển thị', 'Bạn cho mình biết trạng thái đang hiển thị trong trang quản lý dịch vụ nhé.'],
                ['Thông báo lỗi', 'Bạn gửi giúp mình nội dung thông báo lỗi, nhớ che thông tin riêng tư nếu có nhé.']
            ] : [
                ['Đơn hàng', 'Mình cần hỗ trợ về đơn hàng.'],
                ['Thanh toán', 'Mình cần kiểm tra trạng thái thanh toán của đơn hàng.'],
                ['Chưa nhận dịch vụ', 'Mình đã thanh toán nhưng chưa nhận được dịch vụ.'],
                ['Sự cố VPS', 'VPS của mình đang gặp sự cố, mình cần được hỗ trợ.'],
                ['Sự cố Hosting', 'Hosting của mình đang gặp sự cố, mình cần được hỗ trợ.'],
                ['Tài khoản', 'Mình cần hỗ trợ về tài khoản.']
            ];
            let suppressClick = false;
            suggestions.forEach(([label, message]) => {
                const button = element('button', 'ticket-suggestion', label);
                button.type = 'button';
                button.addEventListener('click', event => {
                    if (suppressClick) { event.preventDefault(); return; }
                    if (input.disabled || input.readOnly || !root.contains(input)) return;
                    if (input.value.trim()) {
                        feedback.textContent = 'Bạn đang có nội dung chưa gửi.';
                        input.focus();
                        return;
                    }
                    input.value = message;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    feedback.textContent = '';
                    input.focus();
                }, options);
                rail.append(button);
            });
            let drag = null;
            rail.addEventListener('pointerdown', event => {
                if (event.pointerType !== 'mouse' || event.button !== 0) return;
                drag = { id: event.pointerId, x: event.clientX, left: rail.scrollLeft, moved: false };
            }, options);
            window.addEventListener('pointermove', event => {
                if (!drag || event.pointerId !== drag.id) return;
                if (Math.abs(event.clientX - drag.x) > 6) drag.moved = true;
                if (!drag.moved) return;
                suppressClick = true;
                rail.classList.add('is-dragging');
                rail.scrollLeft = drag.left - (event.clientX - drag.x);
                event.preventDefault();
            }, options);
            function stopDrag(event) {
                if (!drag || event.pointerId !== drag.id) return;
                drag = null;
                rail.classList.remove('is-dragging');
                // The compatibility click follows pointerup in the same event turn.
                setTimeout(() => { suppressClick = false; }, 0);
            }
            window.addEventListener('pointerup', stopDrag, options);
            window.addEventListener('pointercancel', stopDrag, options);
            window.addEventListener('blur', () => {
                drag = null;
                suppressClick = false;
                rail.classList.remove('is-dragging');
            }, options);
            rail.addEventListener('wheel', event => {
                if (event.ctrlKey || event.shiftKey || Math.abs(event.deltaX) > Math.abs(event.deltaY)) return;
                const before = rail.scrollLeft;
                const unit = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? rail.clientWidth : 1;
                rail.scrollLeft += event.deltaY * unit;
                if (rail.scrollLeft !== before) event.preventDefault();
            }, { ...options, passive: false });
            rail.addEventListener('keydown', event => {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                const buttons = Array.from(rail.querySelectorAll('button'));
                const index = buttons.indexOf(document.activeElement);
                if (index < 0) return;
                const next = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1
                    : Math.max(0, Math.min(buttons.length - 1, index + (event.key === 'ArrowRight' ? 1 : -1)));
                buttons[next].focus();
                buttons[next].scrollIntoView({ block: 'nearest', inline: 'nearest' });
                event.preventDefault();
            }, options);
            tools.append(rail);
            if (!admin) {
                const details = element('details', 'ticket-related-links');
                details.append(element('summary', '', 'Đơn hàng và dịch vụ'));
                const links = element('nav', 'ticket-related-nav');
                links.setAttribute('aria-label', 'Đơn hàng và dịch vụ của bạn');
                [['Đơn hàng', '/customer/orders'], ['VPS', '/customer/history/vps'], ['Hosting', '/customer/history/hosting']]
                    .forEach(([label, href]) => {
                        const link = element('a', '', label);
                        link.href = href;
                        links.append(link);
                    });
                details.append(links);
                tools.append(details);
            } else {
                const sidebar = root.querySelector('.col-xl-4');
                if (sidebar && !sidebar.querySelector('.ticket-extra-info')) {
                    const details = element('details', 'ticket-extra-info');
                    details.append(element('summary', '', 'Thông tin ticket'));
                    while (sidebar.firstChild) details.append(sidebar.firstChild);
                    sidebar.append(details);
                }
            }
            tools.append(feedback);
            footer.prepend(tools);
            input.addEventListener('input', () => { feedback.textContent = ''; }, options);
            document.addEventListener('vynx:account-leaving', () => scope.abort(), { ...options, once: true });
            window.addEventListener('pagehide', event => { if (!event.persisted) scope.abort(); }, options);
        });
    }
    window.VynxTicketComposerUI = { mount };
    mount();
})();
