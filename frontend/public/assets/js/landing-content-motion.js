/*
 * ReactBits ShinyText / AnimatedContent, Copyright (c) 2026 David Haz.
 * Bản chuyển mã được cung cấp sang PHP/DOM; xem ../licenses/react-bits-LICENSE.md.
 * Các timeline GSAP của thẻ không can thiệp chuyển động hover/độ sâu đang dùng thuộc tính CSS translate.
 */
(function () {
    'use strict';
    if (!document.body.classList.contains('landing-v2')) return;
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var compact = window.matchMedia('(max-width:640px)');
    var suspended = false, disposed = false;
    var heading = document.getElementById('landing-hero-title');
    var lines = Array.from(document.querySelectorAll('[data-shiny-text]'));
    var frame = 0, start = null, flip = false, visible = true;
    var settings = { speed: 1.1, shineWidth: 53, softness: .8, angle: 115, glow: .45 };
    var FALLOFF = [0, .2, .4, .6, .8, 1];
    var supported = window.CSS && CSS.supports('background-clip', 'text');
    var items = [];

    // Nội suy màu có xét gamma và dải chuyển màu mềm theo cùng cách với ShinyText.
    function blend(from, to, amount) {
        function channel(a, b) {
            return Math.round(Math.pow(Math.pow(a / 255, 2.2) * (1 - amount) + Math.pow(b / 255, 2.2) * amount, 1 / 2.2) * 255);
        }
        var alpha = from[3] * (1 - amount) + to[3] * amount;
        if (alpha <= 0) return 'rgba(0, 0, 0, 0)';
        function weigh(a, b) { return (a * from[3] * (1 - amount) + b * to[3] * amount) / alpha; }
        var r = from[3] === to[3] ? channel(from[0], to[0]) : Math.round(weigh(from[0], to[0]));
        var g = from[3] === to[3] ? channel(from[1], to[1]) : Math.round(weigh(from[1], to[1]));
        var b = from[3] === to[3] ? channel(from[2], to[2]) : Math.round(weigh(from[2], to[2]));
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + Math.round(alpha * 1000) / 1000 + ')';
    }
    function gradient(pos, fill, shine) {
        var half = settings.shineWidth / 2;
        var core = half * (1 - settings.softness), fade = half - core;
        var stops = [];
        [-1, 1].forEach(function (side) {
            FALLOFF.forEach(function (f) {
                stops.push([pos + side * (core + fade * (1 - f)), f * f * (3 - 2 * f)]);
            });
        });
        stops.sort(function (a, b) { return a[0] - b[0]; });
        var list = stops.map(function (stop) { return blend(fill, shine, stop[1]) + ' ' + stop[0].toFixed(2) + '%'; });
        return 'linear-gradient(' + settings.angle + 'deg, ' + blend(fill, shine, 0) + ' 0%, ' + list.join(', ') + ', ' + blend(fill, shine, 0) + ' 100%)';
    }
    function colors() {
        var light = document.documentElement.getAttribute('data-landing-theme') === 'light';
        items.forEach(function (item, index) {
            item.base = light ? (index ? [104, 99, 109, 1] : [74, 65, 75, 1]) : (index ? [167, 164, 174, 1] : [181, 181, 181, 1]);
            item.shine = light ? [21, 18, 23, 1] : [255, 255, 255, 1];
            item.clear = item.shine.slice(0, 3).concat(0);
            item.glow.style.opacity = light ? '.18' : String(settings.glow);
        });
    }
    function draw(pos) {
        items.forEach(function (item) {
            item.root.style.backgroundImage = pos === null ? 'linear-gradient(' + blend(item.base, item.base, 0) + ', ' + blend(item.base, item.base, 0) + ')' : gradient(pos, item.base, item.shine);
            item.glow.style.backgroundImage = pos === null ? 'none' : gradient(pos, item.clear, item.shine);
        });
    }
    function canRun() { return !disposed && !suspended && !document.hidden && !reduced.matches && visible && !(window.VynxEntrance && window.VynxEntrance.active); }
    function tick(now) {
        frame = 0;
        if (!canRun()) { syncShine(); return; }
        if (start === null) start = now;
        var t = Math.min(1, Math.max(0, (now - start) / (settings.speed * 1000)));
        var eased = .5 - Math.cos(Math.PI * t) / 2;
        var extent = settings.shineWidth / 2 + 2;
        var from = flip ? 100 + extent : -extent;
        var to = flip ? -extent : 100 + extent;
        draw(from + (to - from) * eased);
        if (t === 1) { flip = !flip; start = now; }
        frame = requestAnimationFrame(tick);
    }
    function syncShine() {
        cancelAnimationFrame(frame); frame = 0; start = null;
        colors(); draw(null);
        items.forEach(function (item) { item.root.dataset.shinyState = reduced.matches ? 'static' : canRun() ? 'running' : 'paused'; });
        if (items.length && canRun()) frame = requestAnimationFrame(tick);
    }
    if (supported) {
        lines.forEach(function (root) {
            var glow = document.createElement('span');
            glow.className = 'v2-shiny-glow';
            glow.textContent = root.textContent;
            glow.setAttribute('aria-hidden', 'true');
            root.appendChild(glow);
            root.classList.add('is-shiny-ready');
            items.push({ root: root, glow: glow });
        });
    }

    var shineObserver = null;
    if (heading && 'IntersectionObserver' in window) {
        shineObserver = new IntersectionObserver(function (entries) {
            visible = entries.some(function (entry) { return entry.isIntersecting; });
            syncShine();
        });
        shineObserver.observe(heading);
    }
    var themeObserver = new MutationObserver(syncShine);
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-landing-theme'] });

    // Dùng vòng đời fromTo / ScrollTrigger / context của AnimatedContent, không cần lớp bọc React.
    var gsap = window.gsap, ScrollTrigger = window.ScrollTrigger;
    var cards = Array.from(document.querySelectorAll('.v2-service-card,.v2-bento,.landing-plan-card,.landing-process-grid li'));
    var seen = new Set(), cardRuns = [], cardContext = null;
    var hasGsap = !!(gsap && ScrollTrigger);
    function resetCards() {
        cardRuns.forEach(function (run) { run.timeline.kill(); run.trigger.kill(); });
        cardRuns = [];
        if (cardContext) { cardContext.revert(); cardContext = null; }
    }
    function setupCards() {
        resetCards();
        if (!hasGsap || disposed || suspended) return;
        if (reduced.matches) {
            cards.forEach(function (card) { card.dataset.animatedState = 'static'; });
            return;
        }
        var mobile = compact.matches;
        cardContext = gsap.context(function () {
            cards.forEach(function (card) {
                if (seen.has(card)) return;
                var row = Array.from(card.parentElement.children).filter(function (sibling) {
                    return cards.includes(sibling) && Math.abs(sibling.offsetTop - card.offsetTop) < 3;
                });
                var delay = Math.max(0, row.indexOf(card)) * .13;
                var timeline = gsap.timeline({
                    paused: true,
                    onStart: function () { card.dataset.animatedState = 'running'; },
                    onComplete: function () {
                        seen.add(card);
                        card.dataset.animatedState = 'complete';
                        gsap.set(card, { clearProps: 'filter,transform,opacity,willChange' });
                    }
                });
                timeline.fromTo(card, {
                    y: mobile ? 40 : 96, opacity: 0, scale: .985, filter: 'blur(' + (mobile ? 4 : 8) + 'px)'
                }, {
                    y: 0, opacity: 1, scale: 1, filter: 'blur(0px)', duration: 1.3, ease: 'power2.out',
                    immediateRender: true
                }, delay);
                card.dataset.animatedState = 'pending';
                var trigger = ScrollTrigger.create({
                    trigger: card, start: 'top 80%', once: true,
                    onEnter: function () {
                        // Không đặt sẵn trạng thái ẩn: thiếu JavaScript hoặc thư viện thì nội dung vẫn hiển thị.
                        if (document.hidden) { card.dataset.animatedState = 'deferred'; return; }
                        card.style.willChange = 'transform,opacity,filter';
                        timeline.play();
                    }
                });
                cardRuns.push({ card: card, timeline: timeline, trigger: trigger });
            });
        });
    }
    if (hasGsap) {
        gsap.registerPlugin(ScrollTrigger);
        cards.forEach(function (card) { card.setAttribute('data-animated-content', ''); });
        try { setupCards(); }
        catch (error) {
            resetCards(); hasGsap = false;
            cards.forEach(function (card) { card.removeAttribute('data-animated-content'); });
        }
    }
    function onMotion() {
        syncShine(); setupCards();
        if (reduced.matches) cards.forEach(function (card) { card.dataset.animatedState = 'static'; });
    }
    function onCompact() { setupCards(); }
    function onFocus(event) {
        var card = event.target.closest('[data-animated-content]');
        if (!card) return;
        var run = cardRuns.find(function (item) { return item.card === card; });
        if (run) run.timeline.progress(1);
    }
    function onVisibility() {
        syncShine();
        cardRuns.forEach(function (run) {
            if (document.hidden) run.timeline.pause();
            else if (run.card.dataset.animatedState === 'running') run.timeline.play();
            else if (run.card.dataset.animatedState === 'deferred') run.timeline.play();
            else if (run.trigger.isActive) run.timeline.play();
        });
    }
    function onPageHide(event) {
        suspended = true; syncShine();
        if (!event.persisted) destroy();
        else cardRuns.forEach(function (run) { run.timeline.pause(); });
    }
    function onPageShow(event) {
        suspended = false;
        if (event.persisted) { setupCards(); ScrollTrigger && ScrollTrigger.refresh(); }
        syncShine();
    }
    function destroy() {
        if (disposed) return;
        disposed = true;
        cancelAnimationFrame(frame); frame = 0;
        resetCards();
        shineObserver && shineObserver.disconnect();
        themeObserver.disconnect();
        reduced.removeEventListener('change', onMotion);
        compact.removeEventListener('change', onCompact);
        document.removeEventListener('visibilitychange', onVisibility);
        document.removeEventListener('focusin', onFocus);
        window.removeEventListener('pagehide', onPageHide);
        window.removeEventListener('pageshow', onPageShow);
        window.removeEventListener('vynx:content-motion-destroy', destroy);
        items.forEach(function (item) {
            item.glow.remove(); item.root.classList.remove('is-shiny-ready');
            item.root.style.removeProperty('background-image');
            item.root.dataset.shinyState = 'disposed';
        });
        cards.forEach(function (card) { card.removeAttribute('data-animated-content'); });
    }
    reduced.addEventListener('change', onMotion);
    compact.addEventListener('change', onCompact);
    document.addEventListener('visibilitychange', onVisibility);
    document.addEventListener('focusin', onFocus);
    window.addEventListener('pagehide', onPageHide);
    window.addEventListener('pageshow', onPageShow);
    window.addEventListener('vynx:content-motion-destroy', destroy);
    syncShine();
    if (window.VynxEntrance && window.VynxEntrance.active && window.VynxEntrance.defer) {
        window.VynxEntrance.defer(function () { if (!disposed) syncShine(); });
    }
}());
