(function () {
    'use strict';

    if (window.VynxSounds) return;

    var sounds = {
        send: createAudio('/assets/sound/texting.wav', 0.55),
        notification: createAudio('/assets/sound/notification.wav', 0.65)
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
        }
    };
}());
