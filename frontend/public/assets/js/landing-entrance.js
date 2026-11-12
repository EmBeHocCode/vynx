(function () {
    'use strict';
    var layer = document.querySelector('[data-vynx-entrance]');
    if (!layer) return;
    var runs = [];
    var finished = false;
    var started = false;
    var watchdog = 0;
    var preparation = 0;
    var pending = [];
    var reduced;
    var controller = { claimed: false, active: false };
    controller.defer = function (work) {
        if (controller.active) pending.push(work);
        else work();
    };
    window.VynxEntrance = controller;
    var intentEvents = ['pointerdown', 'touchstart', 'wheel', 'keydown', 'focusin'];

    // Không giữ thao tác nhập hoặc khóa cuộn. Khi người dùng muốn tương tác, hiện ngay giao diện hoàn chỉnh.
    function finish() {
        if (finished) return;
        finished = true;
        controller.active = false;
        cancelAnimationFrame(preparation);
        preparation = 0;
        clearTimeout(watchdog);
        layer.hidden = true;
        document.body.classList.remove('v2-entrance-active');
        runs.forEach(function (run) { run.cancel(); });
        runs = [];
        intentEvents.forEach(function (name) { window.removeEventListener(name, finish, true); });
        window.removeEventListener('scroll', finish);
        window.removeEventListener('pagehide', finish);
        document.removeEventListener('visibilitychange', onVisibility);
        if (reduced) reduced.removeEventListener('change', finish);
        // Để trình duyệt vẽ khung hình intro cuối trước, rồi khởi tạo hiệu ứng GPU bằng các tác vụ riêng.
        pending.splice(0).forEach(function (work, index) {
            setTimeout(work, 80 + index * 120);
        });
    }
    function onVisibility() { if (document.hidden) finish(); }

    try {
        reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        var seen = sessionStorage.getItem('vynx:entrance:v1');
        sessionStorage.setItem('vynx:entrance:v1', '1');
        var navigation = performance.getEntriesByType('navigation')[0];
        var internal = document.referrer && new URL(document.referrer).origin === location.origin;
        if (seen || internal || reduced.matches || document.hidden || location.hash || window.scrollY > 0 ||
            (navigation && navigation.type !== 'navigate') || !layer.animate || !document.timeline ||
            getComputedStyle(layer).position !== 'fixed') return;

        controller.claimed = controller.active = true;
        document.body.classList.add('v2-entrance-active');
        var epoch;
        var ease = 'cubic-bezier(.22,1,.36,1)';
        function cue(element, frames, at, length, curve) {
            if (!element || finished) return null;
            var run = element.animate(frames, {
                duration: length, delay: at, easing: curve || ease, fill: 'both'
            });
            runs.push(run);
            run.startTime = epoch;
            // Nếu hiệu ứng bị từ chối hoặc lỗi, không được để phần đầu trang bị ẩn dở dang.
            run.finished.catch(function () { if (!finished) finish(); });
            return run;
        }
        intentEvents.forEach(function (name) { window.addEventListener(name, finish, { capture: true, passive: true }); });
        window.addEventListener('scroll', finish, { passive: true });
        window.addEventListener('pagehide', finish);
        document.addEventListener('visibilitychange', onVisibility);
        reduced.addEventListener('change', finish);
        // Giới hạn thời gian chờ khi thiếu HTML hoặc điểm khởi chạy; bộ hẹn giờ này không điều khiển tốc độ hiệu ứng.
        watchdog = setTimeout(finish, 3000);
        controller.start = function () {
            if (finished || started) return;
            started = true;
            layer.hidden = false;
            // Tránh việc phông web nạp muộn làm đổi kích thước chữ thương hiệu đang chuyển động.
            var word = layer.querySelector('.v2-entrance-word');
            if (word && document.fonts && !document.fonts.check('800 1em "Be Vietnam Pro"')) {
                word.style.fontFamily = '"Segoe UI", sans-serif';
            }
            preparation = requestAnimationFrame(function () {
                preparation = requestAnimationFrame(play);
            });
        };
        function play() {
            preparation = 0;
            if (finished) return;
            try {
                // Cho trình duyệt hai lượt vẽ để chuẩn bị lớp ghép trước khi bắt đầu đồng hồ hiệu ứng chung.
                epoch = document.timeline.currentTime;
                clearTimeout(watchdog);
                watchdog = setTimeout(finish, 4500);
                cue(layer, [
                    { transform: 'translate3d(0,0,0)', opacity: 1 },
                    { transform: 'translate3d(0,-100%,0)', opacity: 0 }
                ], 1550, 1100, 'cubic-bezier(.65,0,.2,1)');
                layer.querySelectorAll('.v2-entrance-word b').forEach(function (glyph, index) {
                    cue(glyph, [{ transform: 'translate3d(0,112%,0) rotate(7deg)' }, { transform: 'none' }], index * 90, 950);
                });
                cue(layer.querySelector('.v2-entrance-title'), [{ transform: 'scale(1.06) translateY(0)' }, { transform: 'scale(.98) translateY(-28px)' }], 0, 2650);
                cue(layer.querySelector('.v2-entrance-caption'), [{ opacity: 0, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }], 420, 600);
                cue(layer.querySelector('[data-intro-glow]'), [{ opacity: .2, transform: 'scale(.85)' }, { opacity: .85, transform: 'scale(1.1)' }], 0, 2650);
                layer.querySelectorAll('circle').forEach(function (dot, index) {
                    cue(dot, [{ opacity: 0, transform: 'translateY(12px)' }, { opacity: .55, offset: .4 }, { opacity: 0, transform: 'translateY(-16px)' }], 160 + index * 45, 2250);
                });
                // Trang xuất hiện dần bên dưới màn chuyển cảnh đang di chuyển, thay vì chỉ bật lên
                // khi chữ thương hiệu kết thúc. Cả hai hoàn tất trước bước dọn hiệu ứng.
                cue(document.querySelector('[data-hero-stage]'), [
                    { transform: 'translate3d(0,56px,0) scale(1.025)', opacity: .55 },
                    { transform: 'none', opacity: 1 }
                ], 1550, 1800);
                var rise = [{ opacity: 0, transform: 'translate3d(0,20px,0)' }, { opacity: 1, transform: 'none' }];
                cue(document.querySelector('.landing-hero .landing-eyebrow'), rise, 1800, 700);
                document.querySelectorAll('[data-hero-line]').forEach(function (line, index) {
                    cue(line, [{ transform: 'translate3d(0,115%,0)' }, { transform: 'none' }], 1900 + index * 150, 900);
                });
                cue(document.querySelector('.landing-hero-copy > p'), rise, 2350, 700);
                cue(document.querySelector('.landing-hero-actions'), rise, 2520, 700);
                cue(document.querySelector('.landing-hero-points'), rise, 2650, 700);
                var last = cue(document.querySelector('#console-preview'), [
                    { opacity: 0, transform: 'translate3d(0,48px,0) scale(.96)' },
                    { opacity: 1, transform: 'none' }
                ], 2760, 840);
                layer.hidden = false;
                if (last) last.finished.then(finish, finish);
                else finish();
            } catch (error) { finish(); }
        }
    } catch (error) { finish(); }
}());
