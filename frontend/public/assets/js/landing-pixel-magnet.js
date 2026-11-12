/*
 * Tự triển khai hiệu ứng theo kiểu Pixel Magnet cho PHP/DOM; không phải mã nguồn React Bits Pro.
 * Ý nghĩa các tham số công khai: https://pro.reactbits.dev/docs/components/pixel-magnet
 */
(function () {
    'use strict';
    if (window.VynxPixelMagnet) return;
    var instances = new WeakMap();
    var clamp = function (n, lo, hi) { return Math.max(lo, Math.min(hi, n)); };
    function number(value, fallback, lo, hi) {
        var n = Number(value);
        return Number.isFinite(n) ? clamp(n, lo, hi) : fallback;
    }
    function color(value, fallback) {
        var hex = /^#[0-9a-f]{6}$/i.test(value || '') ? value : fallback;
        return [1, 3, 5].map(function (i) { return parseInt(hex.slice(i, i + 2), 16); });
    }
    function PixelMagnet(host, options) {
        if (instances.has(host)) return instances.get(host);
        options = options || {};
        this.host = host;
        this.options = {
            count: Math.round(number(options.count, 50, 1, 150)),
            flow: options.flow === 'expand' ? 'expand' : 'contract',
            spread: number(options.spread, .5, .05, 2),
            follow: number(options.follow, 6, .1, 30),
            decay: number(options.decay, 1.2, .1, 10),
            color: color(options.color, '#852541'),
            hotColor: color(options.hotColor, '#f70052'),
            cursorInteraction: options.cursorInteraction !== false,
            velocityActivation: options.velocityActivation !== false,
            backgroundColor: 'transparent'
        };
        this.canvas = document.createElement('canvas');
        this.canvas.className = 'vynx-pixel-magnet';
        this.canvas.setAttribute('aria-hidden', 'true');
        this.canvas.setAttribute('role', 'presentation');
        try { this.context = this.canvas.getContext('2d', {alpha: true}); } catch (error) {}
        if (!this.context || !('IntersectionObserver' in window) || !('ResizeObserver' in window)) return;
        host.prepend(this.canvas);
        instances.set(host, this);
        this.reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.fine = window.matchMedia('(hover: hover) and (pointer: fine)');
        this.removers = [];
        this.raf = 0;
        this.last = 0;
        this.visible = false;
        this.suspended = false;
        this.destroyed = false;
        this.width = this.height = this.dpr = 0;
        this.strength = 0;
        this.heat = 0;
        this.phase = 0;
        this.pointer = {x: 0, y: 0, fx: 0, fy: 0, time: 0, energy: 0, inside: false, ready: false};
        // Sắp điểm theo vòng hướng tâm có giá trị khởi tạo ổn định, không để từng hạt tự bay ngẫu nhiên.
        var seed = 1099;
        var random = function () { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; };
        this.pixels = Array.from({length: this.options.count}, function () {
            return {angle: random() * Math.PI * 2, phase: random(), size: .7 + random() * 1.5,
                rate: .22 + random() * .35, turn: (random() - .5) * .35};
        });
        var self = this;
        this.tickBound = function (now) { self.tick(now); };
        this.listen(host, 'pointerenter', function (event) { self.move(event); });
        this.listen(host, 'pointermove', function (event) { self.move(event); }, {passive: true});
        this.listen(host, 'pointerleave', function () { self.pointer.inside = false; self.wake(); });
        this.listen(host, 'pointercancel', function () { self.reset(); });
        this.listen(window, 'blur', function () { self.reset(); });
        this.listen(window, 'scroll', function () { self.reset(); }, {passive: true});
        this.listen(document, 'visibilitychange', function () { self.reset(); });
        this.listen(this.reduced, 'change', function () { self.reset(); });
        this.listen(this.fine, 'change', function () { self.reset(); });
        this.listen(window, 'pagehide', function (event) {
            if (event.persisted) { self.suspended = true; self.reset(); } else self.destroy();
        });
        this.listen(window, 'pageshow', function (event) {
            if (event.persisted) { self.suspended = false; self.measure(); self.reset(); }
        });
        this.listen(host, 'vynx:pixel-magnet-destroy', function () { self.destroy(); });
        this.intersection = new IntersectionObserver(function (entries) {
            self.visible = entries.some(function (entry) { return entry.isIntersecting; });
            self.reset();
        }, {threshold: 0});
        this.intersection.observe(host);
        this.resize = new ResizeObserver(function () { self.measure(); self.reset(); });
        this.resize.observe(host);
        this.measure();
        this.reset();
    }
    PixelMagnet.prototype.listen = function (target, name, handler, options) {
        target.addEventListener(name, handler, options);
        this.removers.push(function () { target.removeEventListener(name, handler, options); });
    };
    PixelMagnet.prototype.enabled = function () {
        return !this.destroyed && !this.suspended && !document.hidden && this.visible &&
            !this.reduced.matches && this.fine.matches && this.options.cursorInteraction;
    };
    PixelMagnet.prototype.measure = function () {
        var box = this.host.getBoundingClientRect();
        this.width = Math.max(1, box.width);
        this.height = Math.max(1, box.height);
        this.dpr = Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(1400000 / (this.width * this.height)));
        this.canvas.width = Math.max(1, Math.round(this.width * this.dpr));
        this.canvas.height = Math.max(1, Math.round(this.height * this.dpr));
    };
    PixelMagnet.prototype.clear = function () {
        this.context.setTransform(1, 0, 0, 1, 0, 0);
        this.context.clearRect(0, 0, this.canvas.width, this.canvas.height);
    };
    PixelMagnet.prototype.reset = function () {
        cancelAnimationFrame(this.raf);
        this.raf = 0;
        this.last = 0;
        this.strength = this.heat = 0;
        this.pointer.inside = this.pointer.ready = false;
        this.pointer.energy = 0;
        this.clear();
        this.host.dataset.pixelMagnetState = this.enabled() ? 'idle' : 'static';
    };
    PixelMagnet.prototype.move = function (event) {
        if (!this.enabled() || event.pointerType === 'touch' || event.isPrimary === false) return;
        // Theo dõi chuột ở phần tử cha để tính cả tiêu đề/nút; không giữ hoặc hủy thao tác nhập mặc định.
        var box = this.host.getBoundingClientRect(), now = performance.now(), p = this.pointer;
        var x = clamp(event.clientX - box.left, 0, box.width);
        var y = clamp(event.clientY - box.top, 0, box.height);
        var elapsed = Math.max(.008, (now - p.time) / 1000);
        var velocity = p.ready ? Math.hypot(x - p.x, y - p.y) / elapsed : 0;
        var remaining = p.energy * Math.exp(-this.options.decay * (now - p.time) / 1000);
        p.energy = this.options.velocityActivation ?
            Math.max(remaining, clamp(velocity / Math.max(400, this.height * 1.6), 0, 1), p.ready ? 0 : .28) : 1;
        p.x = x; p.y = y; p.time = now; p.inside = true;
        if (!p.ready) { p.fx = x; p.fy = y; p.ready = true; }
        this.wake();
    };
    PixelMagnet.prototype.wake = function () {
        if (this.raf || !this.enabled() || !this.pointer.ready) return;
        this.last = performance.now();
        this.raf = requestAnimationFrame(this.tickBound);
    };
    PixelMagnet.prototype.draw = function () {
        this.clear();
        if (this.strength < .003) return;
        var ctx = this.context, o = this.options, p = this.pointer;
        var radius = this.height * .5 * o.spread;
        var cell = Math.max(2, this.height / 100);
        var heat = clamp(this.heat / .85, 0, 1);
        var rgb = o.color.map(function (value, i) { return Math.round(value + (o.hotColor[i] - value) * heat); });
        ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
        ctx.fillStyle = 'rgb(' + rgb.join(',') + ')';
        var light = document.documentElement.getAttribute('data-landing-theme') === 'light';
        this.pixels.forEach(function (pixel) {
            var cycle = (pixel.phase + this.phase * pixel.rate) % 1;
            var progress = o.flow === 'contract' ? 1 - cycle : cycle;
            var distance = radius * (.06 + .94 * progress);
            var angle = pixel.angle + this.phase * pixel.turn;
            var x = p.fx + Math.cos(angle) * distance * 1.35;
            var y = p.fy + Math.sin(angle) * distance * .85;
            var size = Math.max(2, cell * pixel.size);
            // Làm mờ dần ở đầu/cuối chu kỳ và mép canvas, không phản xạ vận tốc khiến hạt bật ngược.
            var fade = Math.min(1, cycle * 7, (1 - cycle) * 7);
            var edge = clamp(Math.min(x, y, this.width - x, this.height - y) / 18, 0, 1);
            ctx.globalAlpha = this.strength * fade * edge * (light ? .72 : .85);
            ctx.fillRect(Math.round(x / cell) * cell, Math.round(y / cell) * cell, size, size);
        }, this);
        ctx.globalAlpha = 1;
    };
    PixelMagnet.prototype.tick = function (now) {
        this.raf = 0;
        if (!this.enabled()) { this.reset(); return; }
        var dt = clamp((now - this.last) / 1000, .001, .1);
        this.last = now;
        var p = this.pointer, o = this.options;
        var activation = p.energy * Math.exp(-o.decay * Math.max(0, now - p.time) / 1000);
        if (!p.inside) activation *= .65;
        // Bám đuổi theo hàm mũ tạo quán tính nhưng không nảy vượt biên như lò xo.
        var follow = 1 - Math.exp(-o.follow * dt);
        p.fx += (p.x - p.fx) * follow;
        p.fy += (p.y - p.fy) * follow;
        this.heat += (activation - this.heat) * (1 - Math.exp(-12 * dt));
        this.strength += (activation - this.strength) * (1 - Math.exp(-9 * dt));
        this.phase += dt * (.45 + this.heat * .85);
        this.draw();
        if (activation < .003 && this.strength < .004) {
            this.clear();
            this.host.dataset.pixelMagnetState = 'idle';
            return;
        }
        this.host.dataset.pixelMagnetState = 'active';
        this.raf = requestAnimationFrame(this.tickBound);
    };
    PixelMagnet.prototype.destroy = function () {
        if (this.destroyed || !this.context) return;
        this.destroyed = true;
        this.reset();
        this.intersection.disconnect();
        this.resize.disconnect();
        this.removers.forEach(function (remove) { remove(); });
        this.removers = [];
        this.canvas.remove();
        delete this.host.dataset.pixelMagnetState;
        instances.delete(this.host);
    };
    PixelMagnet.get = function (host) { return instances.get(host); };
    window.VynxPixelMagnet = PixelMagnet;
    document.querySelectorAll('[data-pixel-magnet]').forEach(function (host) {
        var options;
        try { options = JSON.parse(host.getAttribute('data-pixel-magnet') || '{}'); } catch (error) { options = {}; }
        new PixelMagnet(host, options);
    });
}());
