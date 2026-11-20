/* VYNX-FEATURE: LIST_NAVIGATION | Chỉ thay dữ liệu bảng đọc; không chạy lại script, form hay thao tác quản trị. */
(function () {
    'use strict';
    if (window.VynxListNavigation || !window.fetch || !window.DOMParser) return;
    window.VynxListNavigation = true;
    const selector = '[data-vynx-pagination]';
    const view = String(Date.now()) + Math.random().toString(36).slice(2);
    const containerSelector = '[data-vynx-list-region], .card, .vynx-admin-panel, .settings-section';
    let sequence = 0, controller = null, hoverTimer = null, tracking = false;
    const pending = new Map();
    const status = document.createElement('div');
    status.className = 'vynx-navigation-status';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    document.body.append(status);

    function locationFor(anchor) {
        if (!anchor || anchor.hasAttribute('download') || (anchor.target && anchor.target !== '_self')) return null;
        const url = new URL(anchor.href, location.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname || url.hash || !/^\d+$/.test(url.searchParams.get('page') || '')) return null;
        return url;
    }
    function locate(nav, doc) {
        const container = nav.closest(containerSelector);
        if (!container || container.querySelectorAll(selector).length !== 1) return null;
        const tables = container.querySelectorAll('table');
        if (tables.length !== 1 || tables[0].tBodies.length !== 1 || tables[0].classList.contains('dataTable')) return null;
        const body = tables[0].tBodies[0];
        // Danh sách có control hoặc script riêng phải dùng chuyển trang đầy đủ để không làm mất listener/trạng thái form.
        if (body.querySelector('button,input,select,textarea,form,script,[onclick],[onchange],[data-action]')) return null;
        return { container, body, nav, index: Array.from(doc.querySelectorAll(selector)).indexOf(nav) };
    }
    async function request(url, signal) {
        const response = await fetch(url.href, { credentials: 'same-origin', cache: 'no-store', signal, headers: { 'X-Requested-With': 'VynxListNavigation' } });
        if (!response.ok || response.redirected || !response.headers.get('content-type')?.includes('text/html')) throw new Error('Full navigation required');
        return response.text();
    }
    function rememberPosition(region) {
        tracking = true;
        history.replaceState({ ...history.state, vynxList: { view, index: region.index } }, '', location.href);
    }
    async function navigate(url, region, push) {
        const ticket = ++sequence;
        if (controller) controller.abort();
        controller = new AbortController();
        const signal = controller.signal;
        const scroll = { top: window.scrollY, left: window.scrollX };
        region.nav.setAttribute('aria-busy', 'true');
        status.textContent = 'Đang lấy dữ liệu trang ' + url.searchParams.get('page');
        try {
            const cached = pending.get(url.href);
            pending.clear();
            const html = cached && Date.now() - cached.time < 3000 ? await cached.promise : await request(url, signal);
            if (signal.aborted || ticket !== sequence) return;
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextNav = doc.querySelectorAll(selector)[region.index];
            const next = nextNav && locate(nextNav, doc);
            if (!next || next.index !== region.index) throw new Error('List shape changed');
            const wrapper = region.body.closest('.table-responsive, .table-wrapper, .presentation-table-scroll');
            // Trang cuối ít dòng vẫn giữ chiều cao vùng bảng để trình duyệt không kéo vị trí cuộn lên đột ngột.
            if (wrapper) wrapper.style.minHeight = Math.max(wrapper.getBoundingClientRect().height, parseFloat(wrapper.style.minHeight) || 0) + 'px';
            if (push) rememberPosition(region);
            region.body.replaceWith(document.importNode(next.body, true));
            const replacement = document.importNode(nextNav, true);
            region.nav.replaceWith(replacement);
            if (doc.title) document.title = doc.title;
            if (push) history.pushState({ ...history.state, vynxList: { view, index: region.index } }, '', url.href);
            window.scrollTo({ ...scroll, behavior: 'instant' });
            const active = replacement.querySelector('[aria-current="page"]');
            if (active) { active.tabIndex = -1; active.focus({ preventScroll: true }); }
            status.textContent = 'Đã hiển thị trang ' + (active?.textContent.trim() || url.searchParams.get('page'));
            document.dispatchEvent(new CustomEvent('vynx:list-updated', { detail: { url: url.href } }));
        } catch (error) {
            if (!signal.aborted && ticket === sequence) location.assign(url.href);
        } finally {
            region.nav.removeAttribute('aria-busy');
        }
    }
    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const anchor = event.target.closest(selector + ' a[href]');
        const url = locationFor(anchor);
        const region = anchor && locate(anchor.closest(selector), document);
        if (!url || !region) return;
        event.preventDefault();
        navigate(url, region, true);
    });
    document.addEventListener('pointerover', function (event) {
        if (navigator.connection?.saveData || document.hidden) return;
        const anchor = event.target.closest(selector + ' a[href]');
        const url = locationFor(anchor);
        if (!url || !locate(anchor.closest(selector), document) || pending.has(url.href)) return;
        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(function () {
            pending.clear();
            const promise = request(url).catch(() => null);
            pending.set(url.href, { time: Date.now(), promise });
        }, 120);
    });
    document.addEventListener('pointerout', function (event) {
        if (event.target.closest(selector)) clearTimeout(hoverTimer);
    });
    window.addEventListener('popstate', function (event) {
        if (!tracking) return;
        const entry = event.state?.vynxList;
        if (!entry || entry.view !== view) { location.reload(); return; }
        const nav = document.querySelectorAll(selector)[entry.index];
        const region = nav && locate(nav, document);
        if (region) navigate(new URL(location.href), region, false);
        else location.reload();
    });
})();
