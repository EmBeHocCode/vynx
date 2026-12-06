(function () {
    'use strict';
    if (window.VynxCustomerMessageLinks && window.VynxCustomerMessageLinks.version === 1) return;
    var origin = 'https://vynxcloud.me';
    var originals = new WeakMap();

    function destination(value) {
        if (typeof value !== 'string' || value.length > 512 || /[%\\\s<>"'`]|\.\./.test(value) || /[?#]$/.test(value)) return null;
        var absolute = value.charAt(0) === '/' && value.charAt(1) !== '/' ? origin + value : value;
        var url;
        try { url = new URL(absolute); } catch (error) { return null; }
        if (url.origin !== origin || url.href !== absolute || url.username || url.password || url.port) return null;
        var path = url.pathname, query = url.search, hash = url.hash, label = null;
        var fixed = {
            '/': 'Trang chủ', '/home': 'Danh mục dịch vụ', '/vps': 'Cloud VPS', '/hosting': 'Hosting',
            '/reviews': 'Đánh giá khách hàng', '/forum': 'Diễn đàn', '/login': 'Đăng nhập',
            '/register': 'Đăng ký tài khoản', '/forgot-password': 'Khôi phục tài khoản',
            '/policies': 'Chính sách', '/chinh-sach-bao-mat': 'Chính sách bảo mật',
            '/deposit': 'Nạp số dư', '/customer/profile': 'Hồ sơ tài khoản',
            '/customer/security': 'Bảo mật tài khoản', '/customer/log': 'Nhật ký tài khoản',
            '/customer/notifications': 'Thông báo', '/customer/orders': 'Đơn hàng',
            '/customer/payments': 'Thanh toán', '/customer/deposit': 'Lịch sử nạp tiền',
            '/customer/balance': 'Biến động số dư', '/customer/invoice': 'Hóa đơn dịch vụ',
            '/customer/ticket': 'Yêu cầu hỗ trợ', '/customer/affiliate': 'Tiếp thị liên kết',
            '/customer/reviews': 'Đánh giá của bạn', '/customer/history/vps': 'Dịch vụ VPS',
            '/customer/history/hosting': 'Dịch vụ Hosting'
        };
        if (path === '/home' && (query === '?tab=vps' || query === '?tab=hosting')) {
            label = query === '?tab=vps' ? 'Gói Cloud VPS' : 'Gói Hosting';
        } else if (path === '/vps' && /^\?package=[1-9][0-9]{0,9}$/.test(query) && Number(query.slice(9)) <= 2147483647) {
            label = 'Gói Cloud VPS #' + query.slice(9);
        } else if (query === '') {
            label = fixed[path] || null;
            var id = /^\/hosting\/([1-9][0-9]{0,9})$/.exec(path);
            if (id && Number(id[1]) <= 2147483647) label = 'Gói Hosting #' + id[1];
            if (/^\/forum\/post\/[1-9][0-9]{0,9}$/.test(path)) label = 'Bài viết diễn đàn';
            if (/^\/(?:user|profile)\/[1-9][0-9]{0,9}$/.test(path)) label = 'Hồ sơ thành viên';
            if (/^\/customer\/ticket\/view\/[1-9][0-9]{0,9}$/.test(path)) label = 'Chi tiết yêu cầu hỗ trợ';
            if (/^\/customer\/orders\/[a-f0-9]{32}$/.test(path)) label = 'Chi tiết đơn hàng';
            var policies = {'terms':'Điều khoản sử dụng','privacy':'Chính sách bảo mật','payment-refund':'Thanh toán và hoàn tiền','service':'Chính sách dịch vụ','support':'Chính sách hỗ trợ'};
            var slug = /^\/policies\/(terms|privacy|payment-refund|service|support)$/.exec(path);
            if (slug) label = policies[slug[1]];
        }
        if (!label) return null;
        var anchors = {
            '/': ['#faq', '#hero'], '/customer/profile': ['#profile-editor'],
            '/customer/security': ['#account-password', '#account-2fa', '#login-sessions', '#security-events', '#google-account'],
            '/customer/notifications': ['#email-preferences'], '/forum': ['#forum-chat']
        };
        if (hash && (anchors[path] || []).indexOf(hash) === -1) return null;
        return {href:url.href, label:label};
    }

    function preserveCopy(element) {
        element.addEventListener('copy', function (event) {
            var selection = window.getSelection();
            if (!event.clipboardData || !selection || selection.rangeCount !== 1 || !originals.has(element)) return;
            var selected = selection.getRangeAt(0), contents = document.createRange();
            contents.selectNodeContents(element);
            if (selected.compareBoundaryPoints(Range.START_TO_START, contents) <= 0 &&
                selected.compareBoundaryPoints(Range.END_TO_END, contents) >= 0) {
                event.clipboardData.setData('text/plain', originals.get(element));
                event.preventDefault();
            }
        });
    }

    function render(element, message) {
        if (!element) return;
        var raw = String(message == null ? '' : message);
        if (!originals.has(element)) preserveCopy(element);
        originals.set(element, raw);
        element.classList.add('vynx-message-text');
        element.replaceChildren();
        if (raw.length > 100000) { element.textContent = raw; return; }
        var tokens = /\[([^\]\r\n]{1,160})\]\(([^()\s]+)\)|https?:\/\/[^\s<>"'`\[\]]+/g;
        var match, cursor = 0, count = 0, fragment = document.createDocumentFragment();
        while ((match = tokens.exec(raw)) && count < 16) {
            var markdown = match[1] !== undefined;
            var text = match[0], value = markdown ? match[2] : text.replace(/[.,!;:)]+$/, '');
            var target = destination(value);
            if (markdown && (/[<>\\\x00-\x1f\x7f]/.test(match[1]) || raw.charAt(match.index - 1) === '!')) target = null;
            fragment.appendChild(document.createTextNode(raw.slice(cursor, match.index)));
            if (target) {
                var link = document.createElement('a'), label = document.createElement('span'), icon = document.createElement('i');
                link.className = 'vynx-message-link';
                link.href = target.href;
                link.target = '_blank'; link.rel = 'noopener noreferrer'; link.referrerPolicy = 'no-referrer';
                link.title = target.label + ' (mở trong tab mới)'; link.setAttribute('aria-label', link.title);
                // Reviewed route labels prevent deceptive Markdown labels from disguising destinations.
                label.textContent = target.label;
                icon.className = 'ri-arrow-right-up-line'; icon.setAttribute('aria-hidden', 'true');
                link.appendChild(label); link.appendChild(icon); fragment.appendChild(link);
                if (!markdown) fragment.appendChild(document.createTextNode(text.slice(value.length)));
                count += 1;
            } else fragment.appendChild(document.createTextNode(text));
            cursor = tokens.lastIndex;
        }
        fragment.appendChild(document.createTextNode(raw.slice(cursor)));
        element.appendChild(fragment);
    }

    function hydrate(container) {
        if (!container) return;
        container.querySelectorAll('.ticket-bubble-text').forEach(function (element) {
            if (!originals.has(element)) render(element, element.textContent);
        });
    }
    window.VynxCustomerMessageLinks = Object.freeze({version:1, render:render, hydrate:hydrate, destination:destination,
        originalText:function (element) { return originals.has(element) ? originals.get(element) : element.textContent; }});
}());
