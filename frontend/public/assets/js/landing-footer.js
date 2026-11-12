/* Hiệu ứng hiện chân trang chạy hữu hạn; không có JavaScript, WAAPI hoặc bộ quan sát thì nội dung vẫn hiện. */
(function () {
    'use strict';
    var footer = document.querySelector('[data-footer-motion]');
    if (!footer || !('IntersectionObserver' in window) || !footer.animate) return;
    var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var targets = Array.from(footer.querySelectorAll('[data-footer-reveal]'));
    var seen = new Set(), runs = new Map(), disposed = false;
    function settle(element) {
        var animation = runs.get(element);
        if (animation) { animation.cancel(); runs.delete(element); }
        element.dataset.footerState = 'complete';
    }
    function settleAll() { targets.forEach(settle); }
    var observer = new IntersectionObserver(function (entries) {
        entries.filter(function (entry) { return entry.isIntersecting; }).forEach(function (entry, index) {
            var element = entry.target;
            if (disposed || seen.has(element)) return;
            seen.add(element); observer.unobserve(element);
            if (motion.matches || document.hidden) { settle(element); return; }
            try {
                var animation = element.animate([
                    { opacity: 0, transform: 'translateY(18px)' },
                    { opacity: 1, transform: 'translateY(0)' }
                ], { duration: 640, delay: Math.min(index, 3) * 65, easing: 'cubic-bezier(.22,1,.36,1)', fill: 'backwards' });
                runs.set(element, animation);
                element.dataset.footerState = 'running';
                animation.onfinish = function () { settle(element); };
            } catch (error) { settle(element); }
        });
    }, { threshold: .08 });
    targets.forEach(function (element) { observer.observe(element); });
    function onFocus(event) {
        var element = event.target.closest('[data-footer-reveal]');
        if (!element) return;
        seen.add(element); observer.unobserve(element); settle(element);
    }
    function onMotion() { if (motion.matches) settleAll(); }
    function onVisibility() { if (document.hidden) settleAll(); }
    function onPageHide(event) { settleAll(); if (!event.persisted) destroy(); }
    function destroy() {
        if (disposed) return;
        disposed = true; settleAll(); observer.disconnect();
        footer.removeEventListener('focusin', onFocus);
        motion.removeEventListener('change', onMotion);
        document.removeEventListener('visibilitychange', onVisibility);
        window.removeEventListener('pagehide', onPageHide);
        window.removeEventListener('vynx:footer-destroy', destroy);
    }
    footer.addEventListener('focusin', onFocus);
    motion.addEventListener('change', onMotion);
    document.addEventListener('visibilitychange', onVisibility);
    window.addEventListener('pagehide', onPageHide);
    window.addEventListener('vynx:footer-destroy', destroy);
}());
