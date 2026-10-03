const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const message = 'Tính năng nạp thẻ cào tạm ngưng hoạt động.';

function setup({direct = false, swal = true} = {}) {
    const events = {};
    const popups = [];
    const alerts = [];
    const document = {
        currentScript: {dataset: {pausedMessage: message}},
        addEventListener: (name, listener) => events[name] = listener,
        querySelector: () => direct ? {} : null
    };
    const window = {alert: text => alerts.push(text)};
    if (swal) window.Swal = {fire: options => popups.push(options)};
    vm.runInNewContext(fs.readFileSync(require.resolve('../frontend/public/assets/js/card-topup-paused.js'), 'utf8'), {document, window});
    return {events, popups, alerts};
}
const menu = setup();
let prevented = false;
let stopped = false;
menu.events.click({
    target: {closest: selector => selector === '[data-card-topup-paused]' ? {} : null},
    preventDefault: () => prevented = true,
    stopPropagation: () => stopped = true
});
assert.equal(prevented && stopped, true);
assert.equal(menu.popups[0].text, message);
assert.equal(menu.popups[0].title, 'Nạp thẻ cào - Tạm đóng');
menu.events.click({target: {closest: () => null}, preventDefault: () => assert.fail('Unrelated link blocked')});
assert.equal(menu.popups.length, 1);
console.log('PASS: paused menu shows notice without navigating; other links are unaffected');

const direct = setup({direct: true});
direct.events.DOMContentLoaded();
assert.equal(direct.popups[0].text, message);
const fallback = setup({direct: true, swal: false});
fallback.events.DOMContentLoaded();
assert.equal(fallback.alerts[0], message);
console.log('PASS: direct card URL shows notice; missing popup library has an alert fallback');
