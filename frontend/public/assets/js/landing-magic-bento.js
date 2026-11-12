/*
 * Chuyển tương tác ReactBits MagicBento sang các thẻ PHP/DOM hiện có.
 * Nguồn: mã JavaScript/CSS MagicBento do người dùng cung cấp; ../licenses/react-bits-LICENSE.md.
 * GSAP hiện có điều khiển chuyển động xuất hiện. Bộ này chỉ xử lý tương tác khi thẻ đã vào vị trí.
 */
(function () {
    'use strict';
    if (!document.body.classList.contains('landing-v2') || !('IntersectionObserver' in window)) return;
    var cards = Array.from(document.querySelectorAll('.v2-service-card,.v2-bento,.landing-plan-card,.landing-process-grid li'));
    if (!cards.length) return;
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    var TILT = 3.5, MAGNET = 2.5, RADIUS = 300, COUNT = 14;
    var states = [], groups = new Map(), visible = new Set();
    var pointer = { x: -1e5, y: -1e5, inside: false, down: null };
    var raf = 0, last = 0, dirty = true, suspended = false, disposed = false;
    var properties = ['--mb-x','--mb-y','--mb-near','--mb-hot','--mb-rx','--mb-ry','--mb-tx','--mb-ty','--mb-press','--mb-wx','--mb-wy','--mb-wr','--mb-wa'];
    var clamp = function (value, min, max) { return Math.min(max, Math.max(min, value)); };
    function enabled() { return !disposed && !suspended && !document.hidden && !reduced.matches && fine.matches && window.innerWidth > 640; }
    function entered(card) { return !['pending','running','deferred'].includes(card.dataset.animatedState); }
    function createLayer(tag, name) {
        var node = document.createElement(tag);
        node.className = 'v2-magic-effect v2-magic-' + name;
        node.setAttribute('aria-hidden', 'true');
        return node;
    }
    cards.forEach(function (card) {
        var parent = card.parentElement;
        if (!groups.has(parent)) groups.set(parent, {
            cards: [], box: null, light: { x: 0, y: 0, near: 0, ready: false },
            wave: { x: 0, y: 0, t: -1, duration: 1.1, reach: 0 }
        });
        var state = {
            card: card, group: groups.get(parent), box: null, written: {},
            hot: 0, rx: 0, ry: 0, tx: 0, ty: 0, vrx: 0, vry: 0, vtx: 0, vty: 0,
            press: 1, vpress: 0, stars: 0, particles: null, context: null, drawn: false, lastDraw: 0,
            light: createLayer('span', 'light'), border: createLayer('span', 'border'), canvas: createLayer('canvas', 'stars')
        };
        state.group.cards.push(state); states.push(state);
        card.appendChild(state.light); card.appendChild(state.canvas); card.appendChild(state.border);
        card.setAttribute('data-magic-card', '');
        card.dataset.magicState = 'rest';
    });
    function write(state, name, value) {
        if (state.written[name] === value) return;
        state.written[name] = value; state.card.style.setProperty(name, value);
    }
    // Tọa độ bố cục cố ý không tính các phép nghiêng/nhấn/hover do chính thẻ tạo ra.
    function layoutBox(card) {
        var parent = card.offsetParent;
        var origin = parent ? parent.getBoundingClientRect() : {left: -window.scrollX, top: -window.scrollY};
        return {
            left: origin.left + (parent ? parent.clientLeft - parent.scrollLeft : 0) + card.offsetLeft,
            top: origin.top + (parent ? parent.clientTop - parent.scrollTop : 0) + card.offsetTop,
            width: card.offsetWidth, height: card.offsetHeight
        };
    }
    function measure() {
        states.forEach(function (state) { state.box = layoutBox(state.card); });
        groups.forEach(function (group) {
            var boxes = group.cards.map(function (state) { return state.box; });
            group.box = {
                left: Math.min.apply(null, boxes.map(function (b) { return b.left; })),
                top: Math.min.apply(null, boxes.map(function (b) { return b.top; })),
                right: Math.max.apply(null, boxes.map(function (b) { return b.left + b.width; })),
                bottom: Math.max.apply(null, boxes.map(function (b) { return b.top + b.height; }))
            };
        });
        dirty = false;
    }
    function clearStars(state) {
        if (state.context && state.drawn) {
            state.context.setTransform(1,0,0,1,0,0);
            state.context.clearRect(0,0,state.canvas.width,state.canvas.height);
        }
        state.drawn = false; state.lastDraw = 0;
    }
    function reset(state) {
        properties.forEach(function (name) { state.card.style.removeProperty(name); });
        state.written = {};
        ['hot','rx','ry','tx','ty','vrx','vry','vtx','vty','vpress','stars'].forEach(function (key) { state[key] = 0; });
        state.press = 1; clearStars(state);
        state.card.dataset.magicState = enabled() ? 'rest' : 'static';
    }
    function stop() {
        cancelAnimationFrame(raf); raf = 0; last = 0;
        pointer.inside = false; pointer.down = null;
        states.forEach(reset);
        groups.forEach(function (g) { g.light.near = 0; g.light.ready = false; g.wave.t = -1; });
    }
    // Dùng lò xo giảm chấn chia bước như MagicBento, nhưng giảm biên độ để phù hợp giao diện dịch vụ cloud.
    function spring(state, key, velocity, target, stiffness, damping, dt, epsilon) {
        var steps = Math.max(1, Math.ceil(dt / (1 / 240))), h = dt / steps;
        for (var i = 0; i < steps; i++) {
            state[velocity] += (stiffness * (target - state[key]) - damping * state[velocity]) * h;
            state[key] += state[velocity] * h;
        }
        if (Math.abs(target - state[key]) < epsilon && Math.abs(state[velocity]) < epsilon * 5) {
            state[key] = target; state[velocity] = 0; return false;
        }
        return true;
    }
    function drawStars(state, lx, ly, dt, now) {
        var rect = state.box, canvas = state.canvas;
        if (!state.context) {
            try { state.context = canvas.getContext('2d'); } catch (error) { return; }
        }
        var context = state.context;
        if (!context) return;
        if (now - state.lastDraw < 1000 / 30 && state.stars > .004) return;
        var elapsed = state.lastDraw ? Math.min(.1, (now - state.lastDraw) / 1000) : dt;
        state.lastDraw = now;
        var ratio = Math.min(window.devicePixelRatio || 1, 1.5, Math.sqrt(1200000 / Math.max(1, rect.width * rect.height)));
        var width = Math.max(1, Math.round(rect.width * ratio)), height = Math.max(1, Math.round(rect.height * ratio));
        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width; canvas.height = height; state.particles = null;
        }
        context.setTransform(1,0,0,1,0,0); context.clearRect(0,0,canvas.width,canvas.height);
        if (state.stars < .004) { state.drawn = false; return; }
        if (!state.particles) state.particles = Array.from({length:COUNT}, function () {
            return { x: Math.random()*rect.width, y: Math.random()*rect.height, vx: (Math.random()-.5)*6,
                vy: -4-Math.random()*10, size: .6+Math.random()*1.1, phase: Math.random()*Math.PI*2, rate: 1.2+Math.random()*2.4 };
        });
        var light = document.documentElement.getAttribute('data-landing-theme') === 'light';
        var rgb = light ? '160,41,65' : '199,83,107', reach = RADIUS * .75;
        context.setTransform(ratio,0,0,ratio,0,0);
        state.particles.forEach(function (particle) {
            particle.x += particle.vx * elapsed; particle.y += particle.vy * elapsed;
            if (particle.y < -4) { particle.y = rect.height + 4; particle.x = Math.random()*rect.width; }
            if (particle.x < -4) particle.x = rect.width+4;
            if (particle.x > rect.width+4) particle.x = -4;
            var distance = Math.hypot(particle.x-lx, particle.y-ly) / reach;
            if (distance >= 1) return;
            var falloff = 1-distance*distance*(3-2*distance);
            var twinkle = .55+.45*Math.sin(now*.001*particle.rate+particle.phase);
            var alpha = state.stars*falloff*twinkle*.65;
            if (alpha < .01) return;
            context.fillStyle = 'rgba('+rgb+','+alpha.toFixed(3)+')';
            context.beginPath(); context.arc(particle.x,particle.y,particle.size,0,Math.PI*2); context.fill();
        });
        state.drawn = true;
    }
    function frame(now) {
        raf = 0;
        if (!enabled() || !visible.size) return;
        var dt = last ? clamp((now-last)/1000, .0005, .05) : 1/60;
        last = now;
        if (dirty) measure();
        var busy = false;
        groups.forEach(function (group) {
            var box = group.box, light = group.light;
            var onScreen = group.cards.some(function (state) { return visible.has(state.card); });
            if (!onScreen) return;
            var near = pointer.inside && pointer.x > box.left-RADIUS*.5 && pointer.x < box.right+RADIUS*.5 &&
                pointer.y > box.top-RADIUS*.5 && pointer.y < box.bottom+RADIUS*.5 ? 1 : 0;
            if (!light.ready && near) { light.x = pointer.x; light.y = pointer.y; light.ready = true; }
            if (near) {
                var follow = 1-Math.exp(-dt/.05);
                light.x += (pointer.x-light.x)*follow; light.y += (pointer.y-light.y)*follow;
                if (Math.abs(pointer.x-light.x)+Math.abs(pointer.y-light.y) > .3) busy = true;
            }
            light.near += (near-light.near)*(1-Math.exp(-dt/(near > light.near ? .12 : .4)));
            if (Math.abs(near-light.near) < .002) light.near = near; else busy = true;
            var wave = group.wave, waveRadius = 0, waveAlpha = 0;
            if (wave.t >= 0) {
                wave.t += dt;
                var progress = Math.min(1,wave.t/wave.duration);
                waveRadius = wave.reach*(1-Math.pow(1-progress,2.2));
                waveAlpha = Math.pow(1-progress,1.3);
                if (progress >= 1) { wave.t = -1; waveAlpha = 0; } else busy = true;
            }
            group.cards.forEach(function (state) {
                if (!visible.has(state.card) || !entered(state.card)) return;
                var rect = state.box, px = pointer.x-rect.left, py = pointer.y-rect.top;
                var inside = pointer.inside && px >= 0 && py >= 0 && px <= rect.width && py <= rect.height;
                var hot = inside ? 1 : 0;
                state.hot += (hot-state.hot)*(1-Math.exp(-dt/(hot > state.hot ? .14 : .32)));
                if (Math.abs(hot-state.hot) < .002) state.hot = hot; else busy = true;
                var u = clamp(px/Math.max(1,rect.width),0,1)-.5, v = clamp(py/Math.max(1,rect.height),0,1)-.5;
                [['rx','vrx',inside?-v*2*TILT:0],['ry','vry',inside?u*2*TILT:0],
                 ['tx','vtx',inside?u*2*MAGNET:0],['ty','vty',inside?v*2*MAGNET:0]].forEach(function (axis) {
                    if (spring(state,axis[0],axis[1],axis[2],170,20,dt,.002)) busy = true;
                });
                if (spring(state,'press','vpress',pointer.down === state.card ? .992 : 1,420,28,dt,.0002)) busy = true;
                var lx = light.x-rect.left, ly = light.y-rect.top;
                write(state,'--mb-x',lx.toFixed(1)+'px'); write(state,'--mb-y',ly.toFixed(1)+'px');
                write(state,'--mb-near',light.near.toFixed(3)); write(state,'--mb-hot',state.hot.toFixed(3));
                write(state,'--mb-rx',state.rx.toFixed(3)+'deg'); write(state,'--mb-ry',state.ry.toFixed(3)+'deg');
                write(state,'--mb-tx',state.tx.toFixed(2)+'px'); write(state,'--mb-ty',state.ty.toFixed(2)+'px');
                write(state,'--mb-press',state.press.toFixed(4));
                write(state,'--mb-wx',(wave.x-rect.left).toFixed(1)+'px'); write(state,'--mb-wy',(wave.y-rect.top).toFixed(1)+'px');
                write(state,'--mb-wr',waveRadius.toFixed(1)+'px'); write(state,'--mb-wa',waveAlpha.toFixed(3));
                var starTarget = inside ? 1 : 0;
                state.stars += (starTarget-state.stars)*(1-Math.exp(-dt/(starTarget ? .3 : .5)));
                if (state.stars < .004 && !starTarget) state.stars = 0;
                if (state.stars > 0 || starTarget) { drawStars(state,lx,ly,dt,now); busy = true; }
                else if (state.drawn) clearStars(state);
                state.card.dataset.magicState = inside ? 'active' : state.hot || light.near || waveAlpha ? 'settling' : 'rest';
            });
        });
        if (busy) raf = requestAnimationFrame(frame); else last = 0;
    }
    function wake() { if (enabled() && visible.size && !raf) raf = requestAnimationFrame(frame); }
    function accepts(event) {
        return enabled() && event.pointerType !== 'touch' && !event.target?.closest?.('[data-landing-header],[data-zalo-modal],[data-support-chat]');
    }
    function move(event) {
        if (!accepts(event)) { leave(); return; }
        pointer.x = event.clientX; pointer.y = event.clientY; pointer.inside = true; wake();
    }
    function leave() { pointer.inside = false; pointer.down = null; wake(); }
    function down(event) {
        if (event.button !== 0 || !accepts(event)) return;
        move(event); pointer.down = event.target?.closest?.('[data-magic-card]') || null;
    }
    function release() { pointer.down = null; wake(); }
    function click(event) {
        if (!enabled() || event.button > 0) return;
        var card = event.target?.closest?.('[data-magic-card]');
        var state = states.find(function (item) { return item.card === card; });
        if (!state || !entered(card) || !visible.has(card)) return;
        if (dirty) measure();
        var rect = state.box, wave = state.group.wave, bounds = state.group.box;
        var x = event.detail===0 ? rect.left+rect.width/2 : event.clientX;
        var y = event.detail===0 ? rect.top+rect.height/2 : event.clientY;
        wave.x = x; wave.y = y; wave.t = 0;
        wave.reach = Math.max(Math.hypot(x-bounds.left,y-bounds.top),Math.hypot(x-bounds.right,y-bounds.top),
            Math.hypot(x-bounds.left,y-bounds.bottom),Math.hypot(x-bounds.right,y-bounds.bottom))+140;
        wake();
    }
    function scroll() { dirty = true; pointer.down = null; wake(); }
    function refresh() { stop(); dirty = true; }
    function pageHide(event) { suspended = true; stop(); if (!event.persisted) destroy(); }
    function pageShow() { suspended = false; refresh(); }
    var intersection = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) visible.add(entry.target);
            else { visible.delete(entry.target); var state = states.find(function (s) { return s.card===entry.target; }); if (state) reset(state); }
        });
        dirty = true;
        if (!visible.size) stop(); else wake();
    });
    cards.forEach(function (card) { intersection.observe(card); });
    var resize = null;
    if ('ResizeObserver' in window) {
        resize = new ResizeObserver(scroll);
        groups.forEach(function (_, parent) { resize.observe(parent); });
    }
    window.addEventListener('pointermove',move,{passive:true});
    window.addEventListener('pointerdown',down,{passive:true});
    window.addEventListener('pointerup',release,{passive:true});
    window.addEventListener('pointercancel',release,{passive:true});
    document.documentElement.addEventListener('pointerleave',leave);
    document.addEventListener('click',click);
    window.addEventListener('scroll',scroll,{passive:true,capture:true});
    window.addEventListener('resize',refresh,{passive:true});
    document.addEventListener('visibilitychange',refresh);
    reduced.addEventListener('change',refresh); fine.addEventListener('change',refresh);
    window.addEventListener('pagehide',pageHide); window.addEventListener('pageshow',pageShow);
    function destroy() {
        if (disposed) return;
        stop(); disposed = true;
        intersection.disconnect(); resize?.disconnect();
        window.removeEventListener('pointermove',move); window.removeEventListener('pointerdown',down);
        window.removeEventListener('pointerup',release); window.removeEventListener('pointercancel',release);
        document.documentElement.removeEventListener('pointerleave',leave); document.removeEventListener('click',click);
        window.removeEventListener('scroll',scroll,{capture:true}); window.removeEventListener('resize',refresh);
        document.removeEventListener('visibilitychange',refresh);
        reduced.removeEventListener('change',refresh); fine.removeEventListener('change',refresh);
        window.removeEventListener('pagehide',pageHide); window.removeEventListener('pageshow',pageShow);
        window.removeEventListener('vynx:magic-bento-destroy',destroy);
        states.forEach(function (state) {
            state.light.remove(); state.border.remove(); state.canvas.remove();
            state.card.removeAttribute('data-magic-card'); delete state.card.dataset.magicState;
            state.context = null; state.particles = null;
        });
    }
    window.addEventListener('vynx:magic-bento-destroy',destroy);
    refresh();
}());
