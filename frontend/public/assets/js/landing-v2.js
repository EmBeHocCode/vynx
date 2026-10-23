(function () {
    'use strict';
    if (!document.body.classList.contains('landing-v2')) return;

    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    var tokens = getComputedStyle(document.body);
    var duration = parseFloat(tokens.getPropertyValue('--v2-duration')) || 640;
    var stagger = parseFloat(tokens.getPropertyValue('--v2-stagger')) || 85;
    var easing = tokens.getPropertyValue('--v2-ease').trim() || 'ease-out';
    var activeAnimations = new Set();

    var clock = document.querySelector('[data-header-clock]');
    var clockTimer = 0;
    function updateClock() {
        clearTimeout(clockTimer);
        if (!clock || document.hidden) return;
        var now = new Date();
        var options = { timeZone: 'Asia/Ho_Chi_Minh' };
        clock.querySelector('[data-clock-date]').textContent = now.toLocaleDateString('vi-VN', Object.assign({ day: '2-digit', month: '2-digit', year: 'numeric' }, options));
        clock.querySelector('[data-clock-time]').textContent = now.toLocaleTimeString('vi-VN', Object.assign({ hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }, options));
        clock.dateTime = now.toISOString();
        clockTimer = setTimeout(updateClock, 1000 - now.getMilliseconds());
    }
    updateClock();

    document.querySelectorAll('.landing-section-heading[data-reveal]').forEach(function (heading) {
        var rule = document.createElement('span');
        rule.className = 'v2-section-rule';
        rule.setAttribute('aria-hidden', 'true');
        heading.appendChild(rule);
    });

    // No CSS hides content: failed/disabled JS leaves every section readable.
    function animate(element, frames, options) {
        if (reduced.matches || !element.animate || document.hidden) return null;
        var animation;
        try { animation = element.animate(frames, Object.assign({ duration: duration, easing: easing }, options)); }
        catch (error) { return null; }
        activeAnimations.add(animation);
        animation.finished.then(function () { activeAnimations.delete(animation); }, function () { activeAnimations.delete(animation); });
        return animation;
    }

    if ('IntersectionObserver' in window) {
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var element = entry.target;
                var style = element.dataset.reveal;
                var transform = style === 'scale' ? 'translate3d(0,32px,0) scale(.94)' : style === 'slide' ? 'translate3d(-32px,0,0)' : 'none';
                var group = element.parentElement;
                var delay = group.matches('.landing-process-grid,.v2-service-grid,.v2-capability-grid')
                    ? Array.prototype.indexOf.call(group.children, element) * stagger : 0;
                animate(element, [{ opacity: .2, transform: transform }, { opacity: 1, transform: 'none' }], { duration: style === 'fade' ? 480 : duration, delay: delay, fill: 'backwards' });
                var rule = element.querySelector('.v2-section-rule');
                if (rule) animate(rule, [{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], { duration: 1000, delay: 100, fill: 'backwards' });
                var image = element.querySelector('.v2-service-visual img,.v2-console-frame img,.v2-resource-racks');
                if (image) animate(image, [{ transform: 'translate3d(0,22px,0) scale(1.08)' }, { transform: 'none' }], { duration: 1100, delay: delay, fill: 'backwards' });
                if (group.matches('.landing-process-grid')) group.classList.add('is-traced');
                revealObserver.unobserve(element);
            });
        }, { threshold: .08, rootMargin: '0px 0px -24px 0px' });
        document.querySelectorAll('[data-reveal]').forEach(function (element) {
            if (element.id === 'console-preview' && window.VynxEntrance && window.VynxEntrance.claimed) return;
            revealObserver.observe(element);
        });
    }

    var header = document.querySelector('[data-landing-header]');
    var scrollFrame = 0;
    function updateHeader() {
        scrollFrame = 0;
        if (header) header.classList.toggle('is-scrolled', window.scrollY > 32);
    }
    window.addEventListener('scroll', function () {
        if (!scrollFrame) scrollFrame = requestAnimationFrame(updateHeader);
    }, { passive: true });
    updateHeader();
    window.addEventListener('pageshow', updateHeader);

    if ('IntersectionObserver' in window) {
        var sectionLinks = Array.from(document.querySelectorAll('.landing-nav a[href^="#"]'));
        var navigationObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                sectionLinks.forEach(function (link) {
                    if (link.hash === '#' + entry.target.id) link.setAttribute('aria-current', 'location');
                    else link.removeAttribute('aria-current');
                });
            });
        }, { rootMargin: '-18% 0px -55% 0px' });
        sectionLinks.forEach(function (link) { var section = document.querySelector(link.hash); if (section) navigationObserver.observe(section); });
    }

    // Move only a pre-rendered light texture. No gradient painting on every frame.
    var stage = document.querySelector('[data-hero-stage]');
    var light = document.querySelector('[data-hero-light]');
    var lightFrame = 0;
    var stageVisible = true;
    var position = { x: window.innerWidth / 2, y: 475 };
    var target = { x: position.x, y: position.y };
    var lastTime = 0;
    var stageTop = 0;
    function canLightRun() { return stage && light && stageVisible && finePointer.matches && !reduced.matches && !document.hidden; }
    function cancelLight() {
        if (lightFrame) cancelAnimationFrame(lightFrame);
        lightFrame = 0;
        lastTime = 0;
    }
    function renderLight(time) {
        lightFrame = 0;
        if (!canLightRun()) return;
        var delta = lastTime ? Math.min(time - lastTime, 40) : 16;
        lastTime = time;
        var blend = 1 - Math.exp(-delta / 140);
        position.x += (target.x - position.x) * blend;
        position.y += (target.y - position.y) * blend;
        light.style.transform = 'translate3d(' + (position.x - 525).toFixed(2) + 'px,' + (position.y - 425).toFixed(2) + 'px,0)';
        if (Math.abs(target.x - position.x) + Math.abs(target.y - position.y) > .2) lightFrame = requestAnimationFrame(renderLight);
        else lastTime = 0;
    }
    function queueLight() { if (canLightRun() && !lightFrame) lightFrame = requestAnimationFrame(renderLight); }
    if (stage && light) {
        stageTop = stage.getBoundingClientRect().top + window.scrollY;
        stage.addEventListener('pointermove', function (event) {
            if (event.pointerType === 'touch' || !canLightRun()) return;
            target.x = event.pageX;
            target.y = event.pageY - stageTop;
            queueLight();
        }, { passive: true });
        stage.addEventListener('pointerleave', function () {
            target.x = window.innerWidth / 2; target.y = 475; queueLight();
        }, { passive: true });
        window.addEventListener('resize', function () { stageTop = stage.getBoundingClientRect().top + window.scrollY; }, { passive: true });
        if ('IntersectionObserver' in window) {
            var lightObserver = new IntersectionObserver(function (entries) {
                stageVisible = entries[0].isIntersecting;
                if (!stageVisible) cancelLight();
            });
            lightObserver.observe(stage);
        }
    }

    // Progressive enhancement: without JS, all use cases remain ordinary articles.
    var compactSignals = window.matchMedia('(max-width:640px)');
    function layoutSignalMaps() {
        var compact = compactSignals.matches;
        var positions = compact ? [[15, 40], [205, 40], [205, 210], [15, 210]] : [[20, 40], [210, 40], [400, 40], [400, 205]];
        var paths = compact ? ['M155 72H205', 'M275 104V210', 'M205 242H155'] : ['M160 72H210', 'M350 72H400', 'M470 104V205'];
        document.querySelectorAll('.v2-signal-map').forEach(function (map) {
            map.setAttribute('viewBox', compact ? '0 0 360 365' : '0 0 560 300');
            map.querySelectorAll('[data-signal-node]').forEach(function (node, index) {
                node.setAttribute('transform', 'translate(' + positions[index].join(' ') + ')');
                var port = node.querySelector('.v2-node-port');
                port.setAttribute('cx', compact && index === 1 ? '70' : compact && index === 2 ? '0' : '140');
                port.setAttribute('cy', compact && index === 1 ? '64' : '32');
            });
            map.querySelectorAll('.v2-signal-routes path:not(.v2-signal-return)').forEach(function (path, index) { path.setAttribute('d', paths[index]); });
            map.querySelectorAll('[data-signal-segment]').forEach(function (path, index) { path.setAttribute('d', paths[index]); });
            map.querySelector('.v2-signal-return').style.display = compact ? 'none' : '';
            map.querySelectorAll('.v2-signal-annotation').forEach(function (label, index) {
                label.setAttribute('x', compact ? '15' : '20');
                label.setAttribute('y', String((compact ? 325 : 235) + index * 20));
            });
        });
    }
    layoutSignalMaps();
    compactSignals.addEventListener('change', layoutSignalMaps);
    var signalRuns = new WeakMap();
    function runSignal(panel) {
        var figure = panel.querySelector('[data-signal-figure]');
        if (!figure || document.hidden) return;
        var previous = signalRuns.get(figure) || [];
        previous.forEach(function (animation) { animation.cancel(); });
        var status = figure.querySelector('[data-signal-status]');
        var animations = [];
        status.textContent = reduced.matches ? 'Sơ đồ gợi ý · Chế độ tĩnh' : 'Đang phát luồng minh họa';
        figure.querySelectorAll('[data-signal-segment]').forEach(function (segment, index) {
            var animation = animate(segment, [
                { opacity: 0, strokeDashoffset: '1', offset: 0 },
                { opacity: 1, strokeDashoffset: '1', offset: .05 },
                { opacity: 1, strokeDashoffset: '0', offset: .8 },
                { opacity: 0, strokeDashoffset: '0', offset: 1 }
            ], { duration: 900, delay: index * 500, easing: 'linear', fill: 'backwards' });
            if (animation) animations.push(animation);
        });
        figure.querySelectorAll('[data-signal-node] rect').forEach(function (node, index) {
            var animation = animate(node, [{ stroke: '#49414f' }, { stroke: '#fb7185', offset: .45 }, { stroke: '#49414f' }], { duration: 750, delay: index * 500 });
            if (animation) animations.push(animation);
        });
        signalRuns.set(figure, animations);
        Promise.all(animations.map(function (animation) { return animation.finished.catch(function () {}); })).then(function () {
            if (signalRuns.get(figure) === animations) status.textContent = reduced.matches ? 'Sơ đồ gợi ý · Chế độ tĩnh' : 'Luồng minh họa hoàn tất';
        });
    }
    document.querySelectorAll('[data-signal-play]').forEach(function (button) {
        button.hidden = false;
        button.addEventListener('click', function () { runSignal(button.closest('[data-use-panel]')); });
    });
    var showcase = document.querySelector('[data-use-cases]');
    if (showcase) {
        var tablist = showcase.querySelector('[role="tablist"]');
        var tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
        var panels = Array.from(showcase.querySelectorAll('[data-use-panel]'));
        function selectTab(index, moveFocus) {
            panels.forEach(function (panel) {
                var figure = panel.querySelector('[data-signal-figure]');
                (signalRuns.get(figure) || []).forEach(function (animation) { animation.cancel(); });
            });
            tabs.forEach(function (tab, tabIndex) {
                var selected = index === tabIndex;
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
                panels[tabIndex].hidden = !selected;
            });
            if (moveFocus) tabs[index].focus({ preventScroll: true });
            animate(panels[index], [{ opacity: .35, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 300 });
            if (showcase.classList.contains('is-tabs-ready')) runSignal(panels[index]);
        }
        panels.forEach(function (panel, index) {
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tabs[index].id);
            panel.tabIndex = 0;
        });
        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { selectTab(index, false); });
            tab.addEventListener('keydown', function (event) {
                var next = index;
                if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
                else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
                else if (event.key === 'Home') next = 0;
                else if (event.key === 'End') next = tabs.length - 1;
                else return;
                event.preventDefault(); selectTab(next, true);
            });
        });
        selectTab(0, false);
        tablist.hidden = false;
        showcase.classList.add('is-tabs-ready');
        if ('IntersectionObserver' in window) {
            var signalObserver = new IntersectionObserver(function (entries) {
                if (!entries[0].isIntersecting) return;
                var panel = panels.find(function (item) { return !item.hidden; });
                if (panel) runSignal(panel);
                signalObserver.unobserve(showcase);
            }, { threshold: .35 });
            signalObserver.observe(showcase);
        }
    }

    document.querySelectorAll('.landing-faq-list details').forEach(function (details) {
        var answer = details.querySelector('.v2-faq-answer');
        var closing = false;
        details.querySelector('summary').addEventListener('click', function (event) {
            if (!details.open || reduced.matches || !answer.animate) return;
            event.preventDefault();
            if (closing) return;
            closing = true;
            var animation = animate(answer, [{ opacity: 1 }, { opacity: 0 }], { duration: 150 });
            if (!animation) { details.open = false; closing = false; return; }
            var finish = function () { details.open = false; closing = false; };
            animation.finished.then(finish, finish);
        });
        details.addEventListener('toggle', function () {
            if (details.open) animate(answer, [{ opacity: 0, transform: 'translateY(-5px)' }, { opacity: 1, transform: 'none' }], { duration: 220 });
        });
    });

    var nav = document.querySelector('[data-landing-navigation]');
    var menuButton = document.querySelector('[data-landing-menu-toggle]');
    if (nav && menuButton) {
        nav.querySelectorAll('[data-support-chat-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (nav.classList.contains('is-open')) { menuButton.click(); menuButton.focus(); }
            });
        });
        nav.addEventListener('focusout', function (event) {
            if (!event.relatedTarget) return;
            if (!nav.contains(event.relatedTarget) && event.relatedTarget !== menuButton && nav.classList.contains('is-open')) menuButton.click();
        });
        document.addEventListener('click', function (event) {
            // Shared menu code replaces its icon during this same click.
            // The event path keeps the original button even after that replacement.
            var path = event.composedPath();
            if (nav.classList.contains('is-open') && !path.includes(nav) && !path.includes(menuButton)) menuButton.click();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !event.defaultPrevented && nav.contains(document.activeElement)) menuButton.focus();
        });
    }

    function stopMotion() {
        cancelLight();
        if (reduced.matches) activeAnimations.forEach(function (animation) { animation.cancel(); });
        if (!finePointer.matches || reduced.matches) {
            if (light) light.style.transform = '';
            position.x = target.x = window.innerWidth / 2;
            position.y = target.y = 475;
        }
    }
    reduced.addEventListener('change', stopMotion);
    finePointer.addEventListener('change', stopMotion);
    document.addEventListener('visibilitychange', function () {
        updateClock();
        cancelLight();
        activeAnimations.forEach(function (animation) {
            if (document.hidden) animation.pause();
            else if (!reduced.matches) animation.play();
        });
    });
    window.addEventListener('pageshow', updateClock);
    window.addEventListener('pagehide', function () { clearTimeout(clockTimer); cancelLight(); if (scrollFrame) cancelAnimationFrame(scrollFrame); });
}());
