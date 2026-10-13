const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const events = {};
const played = [];
let observer;
let nativeCalls = 0;

function element(classes, text = '') {
    const names = new Set(classes.split(' '));
    return {
        nodeType: 1, isConnected: true, hidden: false, style: {}, dataset: {}, textContent: text,
        classList: {contains: value => names.has(value), add: value => names.add(value), remove: value => names.delete(value)},
        matches: function (selector) { return selector.split(',').some(part => {
            part = part.trim();
            return part.startsWith('.') ? names.has(part.slice(1)) : part === '[data-vynx-feedback]' && !!this.dataset.vynxFeedback;
        }); },
        querySelector: function (selector) { return selector === '.swal2-icon' ? this.icon : {textContent: this.textContent}; },
        querySelectorAll: () => [],
        closest: function (selector) { return this.matches(selector) ? this : null; }
    };
}
const document = {
    documentElement: {},
    addEventListener: (name, fn) => events[name] = fn,
    querySelector: () => null,
    querySelectorAll: () => []
};
const window = {
    VynxSounds: {playFeedback: type => played.push(type), isMuted: () => false},
    alert: () => { nativeCalls++; return 42; },
    MutationObserver: class { constructor(fn) { observer = fn; } observe() {} }
};
vm.runInNewContext(fs.readFileSync(require.resolve('../frontend/public/assets/js/feedback-sounds.js'), 'utf8'), {window, document});
events.DOMContentLoaded();
const emit = node => observer([{target: node, addedNodes: [node]}]);

const success = element('swal2-popup', 'Thành công');
success.icon = element('swal2-icon swal2-success');
emit(success);
emit(success);
assert.deepEqual(played, ['success']);
const loading = element('swal2-popup swal2-loading', 'Đang xử lý');
loading.icon = element('swal2-icon swal2-info');
emit(loading);
assert.equal(played.length, 1);
success.icon = element('swal2-icon swal2-error');
emit(success);
assert.equal(played.at(-1), 'error');
console.log('PASS: SweetAlert/mixin DOM cues once per state, preserves loading silence and detects changed results');

emit(element('fui-toast', 'Đang tải'));
assert.equal(played.length, 2);
emit(element('fui-toast fui-toast-success', 'Đã đăng nhập'));
emit(element('sn-notify sn-notify-warning', 'Thông báo admin'));
const toast = element('toast', 'Thông báo');
emit(toast);
assert.equal(played.length, 4);
toast.classList.add('show');
emit(toast);
assert.deepEqual(played.slice(-3), ['success', 'warning', 'info']);
assert.equal(window.alert('Lưu thành công!'), 42);
assert.equal(nativeCalls, 1);
assert.equal(played.at(-1), 'success');
events['vynx:feedback']({detail: {type: 'info'}});
assert.equal(played.at(-1), 'info');
const inline = element('', 'Đã lưu');
inline.dataset.vynxFeedback = 'success';
emit(inline);
assert.equal(played.at(-1), 'success');
console.log('PASS: auth FuiToast, admin Notify, Bootstrap toast, native alerts and future custom feedback event');

const modal = element('modal', 'Thông báo trang chủ');
modal.dataset.vynxFeedback = 'info';
const beforeModal = played.length;
emit(modal);
assert.equal(played.length, beforeModal);
modal.classList.add('show');
emit(modal);
emit(modal);
assert.equal(played.length, beforeModal + 1);
modal.classList.remove('show');
emit(modal);
modal.classList.add('show');
emit(modal);
assert.equal(played.length, beforeModal + 2);
console.log('PASS: explicit announcement modal is silent while hidden and cues on each opening');

for (const hasExistingControl of [true, false]) {
    let ready;
    const generated = [];
    const theme = {
        className: 'btn vynx-theme-toggle', classList: {contains: () => false},
        parentElement: {matches: () => false}, before: button => generated.push(button)
    };
    const testDocument = {
        documentElement: {}, addEventListener: (name, fn) => { if (name === 'DOMContentLoaded') ready = fn; },
        querySelector: () => hasExistingControl ? {} : null,
        querySelectorAll: selector => selector === '[data-theme-toggle], [data-landing-theme-toggle]' ? [theme] : [],
        createElement: () => ({setAttribute() {}, appendChild() {}})
    };
    const testWindow = {VynxSounds: window.VynxSounds, alert: () => {}, MutationObserver: window.MutationObserver};
    vm.runInNewContext(fs.readFileSync(require.resolve('../frontend/public/assets/js/feedback-sounds.js'), 'utf8'), {window: testWindow, document: testDocument});
    ready();
    assert.equal(generated.length, hasExistingControl ? 0 : 1);
}
console.log('PASS: existing template sound control is not duplicated; other pages still get a control');
