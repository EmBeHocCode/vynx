const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const tick = () => new Promise(resolve => setImmediate(resolve));
function setup({storage = new Map(), storageFails = false, audio = true} = {}) {
    const events = {};
    const windowEvents = {};
    const audios = [];
    const emitted = [];
    let now = 0;
    let nextError = null;
    const on = (target, name, fn) => (target[name] || (target[name] = [])).push(fn);
    const emit = (target, name, event = {}) => (target[name] || []).forEach(fn => fn(event));
    class Audio {
        constructor(src) { this.src = src; this.plays = 0; audios.push(this); }
        setAttribute() {}
        load() {}
        pause() {}
        play() {
            this.plays++;
            if (nextError) { const error = nextError; nextError = null; return Promise.reject(error); }
            return Promise.resolve();
        }
    }
    const document = {
        addEventListener: (name, fn) => on(events, name, fn),
        dispatchEvent: event => { emitted.push(event); emit(events, event.type, event); }
    };
    const window = {
        Audio: audio ? Audio : undefined,
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options.detail; } },
        vynxUrl: path => '/vynx' + path,
        addEventListener: (name, fn) => on(windowEvents, name, fn),
        localStorage: {
            getItem: key => { if (storageFails) throw new Error('storage disabled'); return storage.get(key); },
            setItem: (key, value) => { if (storageFails) throw new Error('storage disabled'); storage.set(key, value); }
        }
    };
    const context = {window, document, performance: {now: () => now}, Date: {now: () => 1800000000000 + now}};
    const run = () => vm.runInNewContext(fs.readFileSync(require.resolve('../frontend/public/assets/js/ui-sounds.js'), 'utf8'), context);
    run();
    return {window, document, storage, audios, emitted, run,
        advance: ms => now += ms,
        gesture: event => emit(events, 'pointerdown', event || {isTrusted: true}),
        storageEvent: event => emit(windowEvents, 'storage', event),
        failNext: name => nextError = Object.assign(new Error(name), {name})};
}

(async () => {
    const h = setup();
    assert.equal(await h.window.VynxSounds.playFeedback('success'), false);
    assert.equal(h.audios[1].plays, 0);
    h.gesture({isTrusted: false});
    assert.equal(h.audios[1].plays, 0);
    h.gesture();
    await tick();
    assert.equal(h.audios[1].plays, 1);
    assert.equal(h.audios[1].src, '/vynx/assets/sound/notification.mp3');
    assert.equal(h.emitted[0].detail.type, 'success');
    await h.window.VynxSounds.playFeedback('error');
    assert.equal(h.audios[1].plays, 1);
    h.advance(700);
    await h.window.VynxSounds.playFeedback('error');
    assert.equal(h.audios[1].plays, 2);
    assert.equal(h.audios[1].playbackRate, 0.85);
    h.run();
    assert.equal(h.audios.length, 2);
    console.log('PASS: trusted interaction, correct asset paths, feedback variants, throttling and single initialization');

    h.window.VynxSounds.setMuted(true);
    h.advance(700);
    await h.window.VynxSounds.playNotificationOnce(8, 333);
    await h.window.VynxSounds.playSend();
    assert.equal(h.audios[0].plays, 0);
    assert.equal(h.audios[1].plays, 2);
    assert.equal(h.storage.get('vynx-last-notification-sound-id-333'), '8');
    const reload = setup({storage: h.storage});
    assert.equal(reload.window.VynxSounds.isMuted(), true);
    h.storage.set('vynx-ui-sounds-muted', '0');
    h.storageEvent({key: 'vynx-ui-sounds-muted'});
    assert.equal(h.window.VynxSounds.isMuted(), false);
    console.log('PASS: mute applies to every sound, persists across pages and syncs between tabs');

    const n = setup();
    await n.window.VynxSounds.playNotificationOnce(12, 333);
    await n.window.VynxSounds.playNotificationOnce(12, 333);
    assert.equal(n.storage.get('vynx-last-notification-sound-id-333'), undefined);
    n.gesture();
    await tick();
    assert.equal(n.audios[1].plays, 1);
    assert.equal(n.storage.get('vynx-last-notification-sound-id-333'), '12');
    n.advance(700);
    await n.window.VynxSounds.playNotificationOnce(12, 333);
    assert.equal(n.audios[1].plays, 1);
    const otherPage = setup({storage: n.storage});
    otherPage.gesture();
    await otherPage.window.VynxSounds.playNotificationOnce(12, 333);
    assert.equal(otherPage.audios[1].plays, 0);
    console.log('PASS: notification is remembered only after playback; same ID cannot replay on another page');

    const denied = setup();
    denied.gesture();
    denied.failNext('NotAllowedError');
    await denied.window.VynxSounds.playNotificationOnce(15, 333);
    assert.equal(denied.storage.get('vynx-last-notification-sound-id-333'), undefined);
    denied.gesture();
    await tick();
    assert.equal(denied.audios[1].plays, 2);
    assert.equal(denied.storage.get('vynx-last-notification-sound-id-333'), '15');
    const broken = setup();
    broken.gesture();
    broken.failNext('NotSupportedError');
    await broken.window.VynxSounds.playFeedback('info');
    broken.advance(700);
    broken.gesture();
    assert.equal(broken.audios[1].plays, 1);
    console.log('PASS: autoplay rejection retries on a gesture; broken assets do not retry indefinitely');

    const privateMode = setup({storageFails: true});
    privateMode.gesture();
    await privateMode.window.VynxSounds.playNotificationOnce(19, 333);
    privateMode.advance(700);
    await privateMode.window.VynxSounds.playNotificationOnce(19, 333);
    assert.equal(privateMode.audios[1].plays, 1);
    assert.equal(await setup({audio: false}).window.VynxSounds.playSend(), false);
    const stale = setup();
    await stale.window.VynxSounds.playFeedback('info');
    stale.advance(31000);
    stale.gesture();
    assert.equal(stale.audios[1].plays, 0);
    console.log('PASS: blocked storage, absent Audio and stale queued cues fail quietly');
})().catch(error => { console.error(error); process.exitCode = 1; });
