(function () {
    'use strict';
    var scene = document.querySelector('[data-vynx-atmosphere]');
    if (!scene) return;
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    // Ánh sáng phần đầu trang và Console không thuộc phạm vi điều khiển của bộ hiệu ứng này.
    var surfaces = Array.from(document.querySelectorAll('.v2-service-card,.v2-bento,.landing-plan-card,.v2-signal-figure,.landing-process-grid li'));
    var visible = new Set(), states = new Map();
    var frame = 0, lastTime = 0, suspended = false, geometryDirty = true;
    var depth = 0, targetDepth = 0;
    surfaces.forEach(function (surface) { states.set(surface,{ current: 0, target: 0 }); });
    function enabled() { return !suspended && !document.hidden && !reduced.matches && fine.matches; }
    function render(time) {
        frame = 0;
        if (!enabled()) return;
        var delta = lastTime ? Math.max(0,Math.min(time-lastTime,64)) : 16;
        lastTime = time;
        var blend = 1-Math.exp(-delta/300);
        if (geometryDirty) {
            var range = Math.max(1,document.documentElement.scrollHeight-window.innerHeight);
            targetDepth = -24 * Math.max(0,Math.min(1,window.scrollY/range));
            // Gộp các lần đọc kích thước bố cục; chỉ cập nhật độ sâu cho bề mặt đang nằm trong vùng nhìn thấy.
            visible.forEach(function (surface) {
                var state = states.get(surface), box = surface.getBoundingClientRect();
                state.target = Math.max(-4.5,Math.min(4.5,(window.innerHeight/2-box.top+state.current-box.height/2)*.01));
            });
            geometryDirty = false;
        }
        depth += (targetDepth-depth)*blend;
        scene.style.setProperty('--space-depth',depth.toFixed(2)+'px');
        var distance = Math.abs(targetDepth-depth);
        visible.forEach(function (surface) {
            var state = states.get(surface);
            state.current += (state.target-state.current)*blend;
            surface.style.setProperty('--surface-drift',state.current.toFixed(2)+'px');
            distance += Math.abs(state.target-state.current);
        });
        if (distance > .02) frame = requestAnimationFrame(render);
        else lastTime = 0;
    }
    function queue() { if (enabled() && !frame) { lastTime = 0; frame = requestAnimationFrame(render); } }
    function refresh() {
        if (frame) cancelAnimationFrame(frame);
        frame = 0;
        lastTime = 0;
        if (suspended || document.hidden || reduced.matches) scene.setAttribute('data-paused','');
        else scene.removeAttribute('data-paused');
        if (!enabled()) {
            scene.style.removeProperty('--space-depth');
            surfaces.forEach(function (surface) {
                surface.style.removeProperty('--surface-drift');
                states.get(surface).current = states.get(surface).target = 0;
            });
            depth = targetDepth = 0;
        } else { geometryDirty = true; queue(); }
    }
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) visible.add(entry.target);
                else visible.delete(entry.target);
            });
            geometryDirty = true;
            queue();
        },{ rootMargin: '80px' });
        surfaces.forEach(function (surface) { observer.observe(surface); });
    }
    window.addEventListener('scroll',function () { geometryDirty = true; queue(); },{passive:true});
    window.addEventListener('resize',function () { geometryDirty = true; queue(); },{passive:true});
    reduced.addEventListener('change',refresh);
    fine.addEventListener('change',refresh);
    document.addEventListener('visibilitychange',refresh);
    window.addEventListener('pagehide',function () { suspended = true; refresh(); });
    window.addEventListener('pageshow',function () { suspended = false; refresh(); });
    refresh();
}());
