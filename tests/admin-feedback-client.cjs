const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require.resolve('../frontend/public/assets/js/admin-feedback.js'), 'utf8');
function setup({payload = '[]', swal = true} = {}) {
    const popups = [], notices = [], timers = [], errors = [];
    const make = () => ({dataset: {}, children: [], attributes: {}, listeners: {},
        setAttribute(key, value) {this.attributes[key] = value;},
        append(...children) {this.children.push(...children);},
        appendChild(child) {this.children.push(child);},
        addEventListener(key, fn) {this.listeners[key] = fn;},
        remove() {this.removed = true;}
    });
    const window = {setTimeout: (fn, ms) => timers.push({fn, ms})};
    if (swal) window.Swal = {fire: options => {popups.push(options);return Promise.resolve();}};
    const document = {getElementById: () => payload === null ? null : {textContent: payload}, createElement: make, body: {appendChild: el => notices.push(el)}};
    vm.runInNewContext(source, {window, document, console: {error: message => errors.push(message)}});
    return {window, popups, notices, timers, errors};
}
const good = setup({payload: JSON.stringify([{type: 'success', message: 'Saved'}])});
assert.equal(good.popups[0].toast, true);
assert.equal(good.popups[0].timer, 5000);
assert.equal(good.popups[0].showConfirmButton, false);
assert.equal(good.popups[0].showCloseButton, true);
assert.equal(good.popups[0].position, 'top-end');
assert.equal(good.popups[0].backdrop, false);
assert.equal(good.popups[0].customClass.container, 'vynx-admin-feedback-container');
assert.equal(good.popups[0].customClass.popup, 'vynx-admin-feedback-toast');
console.log('PASS: success floats without blocking and auto-dismisses after five seconds');
good.window.VynxAdminFeedback.show('</script><img onerror=bad()>', 'error');
assert.equal(good.popups[1].titleText, '</script><img onerror=bad()>');
assert.equal(good.popups[1].html, undefined);
assert.equal(good.popups[1].timer, undefined);
console.log('PASS: error remains dismissible and message is plain text');
const fallback = setup({swal: false, payload: JSON.stringify([{type: 'info', message: 'Notice'}])});
assert.equal(fallback.notices[0].dataset.vynxFeedback, 'info');
assert.equal(fallback.notices[0].attributes.role, 'status');
assert.equal(fallback.notices[0].children[0].textContent, 'Notice');
assert.equal(fallback.timers[0].ms, 5000);
fallback.timers[0].fn();
assert.equal(fallback.notices[0].removed, true);
console.log('PASS: blocked CDN still has a safe floating notice and shared sound marker');
fallback.window.VynxAdminFeedback.show('Error', 'error');
const error = fallback.notices[1];
assert.equal(error.attributes.role, 'alert');
error.children[1].listeners.click();
assert.equal(error.removed, true);
console.log('PASS: fallback error has accessible close control');
assert.equal(setup({payload: '{bad'}).errors.length, 1);
assert.equal(setup({payload: null}).popups.length, 0);
console.log('PASS: missing or malformed payload never opens a native alert');
