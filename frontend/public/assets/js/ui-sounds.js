(function () {
    'use strict';

    if (window.VynxSounds) return;

    var scriptUrl = document.currentScript && document.currentScript.src;
    var sounds = {
        send: createAudio(resolveUrl('/assets/sound/texting.mp3'), 0.55),
        notification: createAudio(resolveUrl('/assets/sound/notification.mp3'), 0.65)
    };
    var pending = {};
    var notificationIds = {};
    var preferenceKey = 'vynx-ui-sounds-muted';
    var muted = readMuted();
    var unlocked = false;
    var lastAttempt = -Infinity;

    function readMuted() {
        try { return window.localStorage.getItem(preferenceKey) === '1'; }
        catch (error) { return false; }
    }

    function resolveUrl(path) {
        if (typeof window.vynxUrl === 'function') {
            return window.vynxUrl(path);
        }
        return scriptUrl ? new URL('../' + path.replace(/^\/assets\//, ''), scriptUrl).href : path;
    }

    function createAudio(source, volume) {
        if (typeof window.Audio !== 'function') return null;
        var audio = new window.Audio(source);
        audio.preload = 'auto';
        audio.volume = volume;
        audio.setAttribute('playsinline', '');
        try {
            audio.load();
        } catch (error) {
            // Trình duyệt sẽ tự tải khi play nếu preload chưa khả dụng.
        }
        return audio;
    }

    function queue(type, finish) {
        if (pending[type] && pending[type].finish) pending[type].finish('coalesced');
        pending[type] = { at: Date.now(), finish: finish };
    }

    function play(type, finish) {
        finish = finish || function () {};
        if (muted) { finish('muted'); return Promise.resolve(false); }
        if (!unlocked) { queue(type, finish); return Promise.resolve(false); }
        var audio = sounds[type === 'send' ? 'send' : 'notification'];
        if (!audio) { finish('failed'); return Promise.resolve(false); }
        if (performance.now() - lastAttempt < 650) {
            finish('coalesced');
            return Promise.resolve(false);
        }
        var attemptedAt = performance.now();
        lastAttempt = attemptedAt;

        try {
            audio.pause();
            audio.currentTime = 0;
            audio.playbackRate = {success: 1.08, error: 0.85, warning: 0.94}[type] || 1;
            var result = audio.play();
            if (!result || typeof result.then !== 'function') {
                finish('played');
                announcePlayed(type);
                return Promise.resolve(true);
            }

            return result.then(function () {
                if (muted) { audio.pause(); finish('muted'); return false; }
                finish('played');
                announcePlayed(type);
                return true;
            }).catch(function (error) {
                if (lastAttempt === attemptedAt) lastAttempt = -Infinity;
                if (error && error.name === 'NotAllowedError' && !muted) queue(type, finish);
                else finish('failed');
                return false;
            });
        } catch (error) {
            if (lastAttempt === attemptedAt) lastAttempt = -Infinity;
            if (error && error.name === 'NotAllowedError' && !muted) queue(type, finish);
            else finish('failed');
            return Promise.resolve(false);
        }
    }

    function announcePlayed(type) {
        if (typeof window.CustomEvent !== 'function') return;
        document.dispatchEvent(new window.CustomEvent('vynx:sound-played', {
            detail: { type: type }
        }));
    }

    function unlockAndFlush(event) {
        if (event && event.isTrusted === false) return;
        unlocked = true;
        var queued = pending;
        pending = {};
        Object.keys(queued).forEach(function (type) {
            if (Date.now() - queued[type].at <= 30000) play(type, queued[type].finish);
            else if (queued[type].finish) queued[type].finish('expired');
        });
    }

    function setMuted(value, persist) {
        muted = Boolean(value);
        if (persist !== false) {
            try { window.localStorage.setItem(preferenceKey, muted ? '1' : '0'); }
            catch (error) { /* Khi không dùng được bộ nhớ trình duyệt, vẫn giữ lựa chọn cho trang hiện tại. */ }
        }
        if (muted) {
            Object.keys(pending).forEach(function (type) {
                if (pending[type].finish) pending[type].finish('muted');
            });
            pending = {};
            Object.keys(sounds).forEach(function (type) { if (sounds[type]) sounds[type].pause(); });
        }
        document.dispatchEvent(new window.CustomEvent('vynx:sound-preference', {detail: {muted: muted}}));
    }

    document.addEventListener('pointerdown', unlockAndFlush, { passive: true });
    document.addEventListener('keydown', unlockAndFlush);
    window.addEventListener('storage', function (event) {
        if (event.key === preferenceKey || event.key === null) setMuted(readMuted(), false);
    });

    window.VynxSounds = {
        playSend: function () {
            return play('send');
        },
        playNotification: function () {
            return play('notification');
        },
        playFeedback: function (type) {
            return play(['success', 'error', 'warning', 'info', 'question'].includes(type) ? type : 'info');
        },
        isMuted: function () { return muted; },
        setMuted: setMuted,
        playNotificationOnce: function (notificationId, userId) {
            notificationId = Math.max(0, Number(notificationId) || 0);
            if (!notificationId) return Promise.resolve(false);
            var storageKey = 'vynx-last-notification-sound-id-' + String(userId || '0');
            var state = notificationIds[storageKey] || (notificationIds[storageKey] = {last: 0, pending: 0});
            try {
                state.last = Math.max(state.last, Number(window.localStorage.getItem(storageKey)) || 0);
            } catch (error) {
                // Âm thanh vẫn hoạt động trong trang hiện tại khi storage bị chặn.
            }
            if (notificationId <= Math.max(state.last, state.pending)) return Promise.resolve(false);
            state.pending = notificationId;
            return play('notification', function (result) {
                if (state.pending === notificationId) state.pending = 0;
                if (result !== 'played' && result !== 'muted' && result !== 'coalesced') return;
                state.last = Math.max(state.last, notificationId);
                try {
                    var stored = Number(window.localStorage.getItem(storageKey)) || 0;
                    window.localStorage.setItem(storageKey, String(Math.max(stored, state.last)));
                } catch (error) { /* Cơ chế loại thông báo trùng trong bộ nhớ của trang vẫn được áp dụng. */ }
            });
        }
    };
}());
