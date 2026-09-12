(function () {
    'use strict';

    if (window.VynxSounds) return;

    var sounds = {
        send: createAudio('/assets/sound/texting.mp3', 0.55),
        notification: createAudio('/assets/sound/notification.mp3', 0.65)
    };
    var pending = { send: false, notification: false };
    var unlocked = false;

    function createAudio(source, volume) {
        if (typeof window.Audio !== 'function') return null;
        var audio = new window.Audio(source);
        audio.preload = 'auto';
        audio.volume = volume;
        return audio;
    }

    function play(type) {
        var audio = sounds[type];
        if (!audio) return Promise.resolve(false);

        try {
            audio.pause();
            audio.currentTime = 0;
            var result = audio.play();
            if (!result || typeof result.then !== 'function') {
                pending[type] = false;
                announcePlayed(type);
                return Promise.resolve(true);
            }

            return result.then(function () {
                pending[type] = false;
                announcePlayed(type);
                return true;
            }).catch(function () {
                pending[type] = true;
                return false;
            });
        } catch (error) {
            pending[type] = true;
            return Promise.resolve(false);
        }
    }

    function announcePlayed(type) {
        if (typeof window.CustomEvent !== 'function') return;
        document.dispatchEvent(new window.CustomEvent('vynx:sound-played', {
            detail: { type: type }
        }));
    }

    function prime(audio) {
        if (!audio) return Promise.resolve();
        var previousMuted = audio.muted;
        audio.muted = true;
        audio.currentTime = 0;

        try {
            var result = audio.play();
            if (!result || typeof result.then !== 'function') {
                audio.pause();
                audio.currentTime = 0;
                audio.muted = previousMuted;
                return Promise.resolve();
            }

            return result.catch(function () {
                return null;
            }).then(function () {
                audio.pause();
                audio.currentTime = 0;
                audio.muted = previousMuted;
            });
        } catch (error) {
            audio.muted = previousMuted;
            return Promise.resolve();
        }
    }

    function unlockAndFlush() {
        if (unlocked) {
            if (pending.send) play('send');
            if (pending.notification) play('notification');
            return;
        }

        Promise.all([prime(sounds.send), prime(sounds.notification)]).then(function () {
            unlocked = true;
            if (pending.send) play('send');
            if (pending.notification) play('notification');
        });
    }

    document.addEventListener('pointerdown', unlockAndFlush, { passive: true });
    document.addEventListener('keydown', unlockAndFlush);

    window.VynxSounds = {
        playSend: function () {
            return play('send');
        },
        playNotification: function () {
            return play('notification');
        },
        playNotificationOnce: function (notificationId, userId) {
            notificationId = Math.max(0, Number(notificationId) || 0);
            if (!notificationId) return Promise.resolve(false);
            var storageKey = 'vynx-last-notification-sound-id-' + String(userId || '0');
            var lastSoundedId = 0;
            try {
                lastSoundedId = Math.max(0, Number(window.localStorage.getItem(storageKey)) || 0);
            } catch (error) {
                // Âm thanh vẫn hoạt động trong trang hiện tại khi storage bị chặn.
            }
            if (notificationId <= lastSoundedId) return Promise.resolve(false);
            try {
                window.localStorage.setItem(storageKey, String(notificationId));
            } catch (error) {
                // Không chặn âm thanh chỉ vì trình duyệt từ chối storage.
            }
            return play('notification');
        }
    };
}());
