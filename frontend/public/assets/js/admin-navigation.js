(() => {
    'use strict';
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const pathOf = value => {
        const url = new URL(value, location.href);
        if (url.origin !== location.origin) return null;
        // Support both the root deployment and a local installation in a subdirectory.
        const match = url.pathname.match(/(?:^|\/)cpanel(?:\/.*)?$/);
        return match ? match[0].replace(/^\/?/, '/').replace(/\/+$/, '') : null;
    };
    const canonicalPath = path => {
        if (/^\/cpanel\/user\/edit\/[^/]+$/.test(path)) return '/cpanel/users/list';
        if (/^\/cpanel\/coupon\/edit\/[^/]+$/.test(path)) return '/cpanel/coupons';
        if (path === '/cpanel/cloudvps/plans') return '/cpanel/vps/plan';
        if (path === '/cpanel/blog/list') return '/cpanel/forum/posts';
        return path;
    };

    function update() {
        const current = canonicalPath(pathOf(location.href));
        let selected = null, score = -1;
        sidebar.querySelectorAll('a.nav-main-link:not([data-toggle="submenu"])').forEach(link => {
            link.classList.remove('active');
            link.removeAttribute('aria-current');
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#')) return;
            const path = pathOf(href);
            if (path && current && (current === path || current.startsWith(path + '/')) && path.length > score) {
                selected = link;
                score = path.length;
            }
        });
        sidebar.querySelectorAll('[data-admin-current-branch]').forEach(link => link.removeAttribute('data-admin-current-branch'));
        if (!selected) return;
        selected.classList.add('active');
        selected.setAttribute('aria-current', 'page');
        let item = selected.closest('.nav-main-item');
        while (item && sidebar.contains(item)) {
            const toggle = item.querySelector(':scope > .nav-main-link-submenu');
            if (toggle) {
                item.classList.add('open');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.setAttribute('data-admin-current-branch', 'true');
            }
            item = item.parentElement?.closest('.nav-main-item');
        }
    }

    update();
    document.addEventListener('DOMContentLoaded', update, { once: true });
    window.addEventListener('popstate', update);
    document.addEventListener('vynx:list-updated', update);
})();
