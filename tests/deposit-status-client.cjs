const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

class Element {
    constructor() {
        this.classes = new Set(['d-none']);
        this.classList = {
            add: value => this.classes.add(value), remove: value => this.classes.delete(value),
            toggle: (value, active) => active ? this.classes.add(value) : this.classes.delete(value)
        };
        this.listeners = {};
        this.style = {};
        this.dataset = {};
        this.children = [];
        this.value = '';
    }
    addEventListener(name, fn) { this.listeners[name] = fn; }
    removeAttribute(name) { delete this[name]; }
    append(el) { this.children.push(el); }
    prepend(el) { this.children.unshift(el); }
    querySelector() { return null; }
    focus() { this.focused = true; }
}

function setup() {
    const elements = {};
    const events = {};
    const timers = new Map();
    const requests = [];
    const results = [];
    const popups = [];
    let timerId = 0;
    let now = 0;
    const windowEvents = {};
    const element = id => elements[id] || (elements[id] = new Element());
    element('bankForm').dataset.depositEndpoint = '/api/deposit/status';
    const select = element('bankSelect');
    select.value = '1';
    select.selectedIndex = 0;
    select.options = [{dataset: {
        qr: 'https://img.vietqr.io/image/MBBank-example-qronly.png?amount=0&addInfo=DH333&accountName=TEST',
        bankName: 'MBBank', accountNumber: 'example', accountName: 'TEST', transfer: 'DH333'
    }}];
    const balance = new Element();
    const doc = {
        hidden: false, addEventListener: (name, fn) => events[name] = fn,
        getElementById: element, createElement: () => new Element(),
        querySelectorAll: () => [balance]
    };
    const context = {
        document: doc,
        window: {location: {origin: 'https://example.test', search: ''}, addEventListener: (name, fn) => windowEvents[name] = fn},
        performance: {now: () => now},
        URL, AbortController,
        setTimeout: (fn, delay) => { timers.set(++timerId, {fn, delay}); return timerId; },
        clearTimeout: id => timers.delete(id),
        closeBillingSelectMenus() {},
        showBillingPopup: data => popups.push(data),
        formatMoney: value => Number(value).toLocaleString('en-US'),
        fetch: async url => { requests.push(url.toString()); return results.shift(); }
    };
    vm.runInNewContext(fs.readFileSync(require.resolve('../frontend/public/assets/js/deposit-status.js'), 'utf8'), context);
    events.DOMContentLoaded();
    const enqueue = (data, status = 200) => results.push({ok: status === 200, status, json: async () => data});
    const generate = async () => {
        element('amountInput').value = '10000';
        enqueue({status: 'success', cursor: 2, balance_formatted: '20,000 đ', server_time: 1791009000, qr_ttl_seconds: 900});
        await element('generateQrBtn').listeners.click({preventDefault() {}});
    };
    const poll = async () => {
        const [id, task] = [...timers].find(([, task]) => task.delay === 5000);
        timers.delete(id);
        await task.fn();
    };
    const advance = async ms => {
        now += ms;
        const taskEntry = [...timers].find(([, task]) => task.delay === 1000);
        if (taskEntry) {
            timers.delete(taskEntry[0]);
            await taskEntry[1].fn();
        }
    };
    return {element, select, enqueue, generate, poll, timers, requests, popups, balance, doc, results, advance, windowEvents, events};
}

(async () => {
    const h = setup();
    await h.generate();
    assert.equal(h.element('paymentInfo').classes.has('d-none'), false);
    assert.equal(new URL(h.element('qrImage').src).searchParams.get('amount'), '10000');
    assert.equal(new URL(h.element('qrImage').src).searchParams.get('addInfo'), 'DH333');
    assert.equal(h.element('qrContainer').classes.has('d-none'), true);
    assert.match(h.element('qrStatus').textContent, /Đang tải/);
    await h.advance(2000);
    h.element('qrImage').onload();
    assert.equal(h.element('qrContainer').classes.has('d-none'), false);
    assert.equal(h.element('qrCountdown').textContent, '15:00');
    await h.advance(1000);
    assert.equal(h.element('qrCountdown').textContent, '14:59');
    h.enqueue({status: 'success', paid: false, balance_formatted: '20,000 đ'});
    await h.poll();
    assert.equal(h.popups.length, 0);
    assert.match(h.requests[1], /after=2/);
    h.enqueue({status: 'success', paid: true, balance_formatted: '30,000 đ', payment: {
        id: 3, trans_id: 'SEPAY-test', payment_method: 'MBBank', description: 'DH333', amount: '10000', create_time: 1791009000
    }});
    await h.poll();
    assert.equal(h.element('paymentInfo').classes.has('d-none'), true);
    assert.equal(h.element('qrImage').src, undefined);
    assert.equal(h.element('paymentSuccess').classes.has('d-none'), false);
    assert.equal(h.balance.textContent, '30,000 đ');
    assert.equal(h.element('depositHistory').children.length, 1);
    assert.equal(h.popups[0].icon, 'success');
    assert.match(h.element('paymentSuccessTime').textContent, /2026/);
    assert.equal([...h.timers.values()].some(task => task.delay === 1000), false);
    assert.equal([...h.timers.values()].some(task => task.delay === 5000), false);
    console.log('PASS: QR, cursor, pending, success popup/panel, wallet, history and polling stop');

    const lost = setup();
    await lost.generate();
    lost.enqueue({}, 503);
    await lost.poll();
    assert.equal(lost.element('paymentInfo').classes.has('d-none'), false);
    assert.equal(lost.popups.length, 0);
    assert.match(lost.element('paymentWaiting').textContent, /kết nối lại/);
    lost.enqueue({}, 401);
    await lost.poll();
    assert.equal([...lost.timers.values()].some(task => task.delay === 5000), false);
    assert.match(lost.element('paymentWaiting').textContent, /hết hạn/);
    console.log('PASS: network retry and expired login never falsely confirm payment');

    const switched = setup();
    await switched.generate();
    switched.select.value = '';
    switched.select.listeners.change();
    assert.equal([...switched.timers.values()].some(task => task.delay === 5000), false);
    assert.equal(switched.element('paymentInfo').classes.has('d-none'), true);
    assert.equal(switched.element('qrImage').src, undefined);
    console.log('PASS: changing bank removes old QR and stops monitoring');

    const stale = setup();
    await stale.generate();
    let resolve;
    stale.results.push(new Promise(done => resolve = done));
    const inFlight = stale.poll();
    stale.select.value = '';
    stale.select.listeners.change();
    resolve({ok: true, status: 200, json: async () => ({
        status: 'success', paid: true, payment: {id: 3}, balance_formatted: '30,000 đ'
    })});
    await inFlight;
    assert.equal(stale.popups.length, 0);
    assert.equal(stale.element('paymentSuccess').classes.has('d-none'), true);
    console.log('PASS: stale in-flight response cannot complete a different bank selection');

    const expired = setup();
    await expired.generate();
    expired.element('qrImage').onload();
    expired.windowEvents.pagehide();
    assert.equal(expired.timers.size, 0);
    expired.enqueue({status: 'success', paid: false, balance_formatted: '20,000 đ'});
    await expired.advance(901000);
    expired.windowEvents.pageshow({persisted: true});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(expired.element('qrCountdown').textContent, '00:00');
    assert.equal(expired.element('qrContainer').classes.has('d-none'), true);
    assert.equal(expired.element('qrImage').src, undefined);
    assert.match(expired.element('paymentWaiting').textContent, /vẫn đang/);
    expired.enqueue({status: 'success', paid: true, balance_formatted: '30,000 đ', payment: {
        id: 3, trans_id: 'late-transfer', payment_method: 'MBBank', description: 'DH333', amount: 10000, create_time: 1791009901
    }});
    await expired.poll();
    assert.equal(expired.popups[0].icon, 'success');
    console.log('PASS: bfcache resumes elapsed countdown; expired QR hides but late payment still succeeds');

    const failedImage = setup();
    await failedImage.generate();
    failedImage.element('qrImage').onerror();
    assert.equal(failedImage.element('qrContainer').classes.has('d-none'), true);
    assert.match(failedImage.element('qrStatus').textContent, /Không tải được/);
    assert.equal([...failedImage.timers.values()].some(task => task.delay === 1000), false);
    assert.equal([...failedImage.timers.values()].some(task => task.delay === 5000), true);

    const slowImage = setup();
    await slowImage.generate();
    await slowImage.advance(21000);
    assert.match(slowImage.element('qrStatus').textContent, /tải quá lâu/);
    assert.equal(slowImage.element('qrImage').src, undefined);
    assert.equal([...slowImage.timers.values()].some(task => task.delay === 5000), true);
    console.log('PASS: broken/slow QR never starts a countdown or displays an empty code; polling remains active');

    for (const [name, configure] of [
        ['configured minimum', s => { s.element('amountInput').min = '20000'; }],
        ['configured maximum', s => { s.element('amountInput').max = '5000'; }],
        ['disabled bank deposits', s => { s.select.disabled = true; }]
    ]) {
        const blocked = setup();
        configure(blocked);
        await blocked.generate();
        assert.equal(blocked.requests.length, 0);
        assert.equal(blocked.popups[0].icon, 'error');
        assert.equal(blocked.element('qrImage').src, undefined);
        console.log('PASS: ' + name + ' blocks new QR without a request');
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
