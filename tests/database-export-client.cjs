const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require.resolve('../frontend/public/assets/js/database-export.js'), 'utf8');
function setup({confirmed = true, status = 200, contentType = 'application/sql', networkError = false} = {}) {
    const state = {calls: 0, downloads: [], notices: [], confirmations: [], timers: []};
    const button = {disabled: false, setAttribute() {}, removeAttribute() {}};
    const form = {action: 'https://fixture.invalid/cpanel/database/export', querySelector: () => button, addEventListener: (_, fn) => state.submit = fn};
    const window = {Swal: {fire: async options => {state.confirmations.push(options);return {isConfirmed: confirmed};}}, VynxAdminFeedback: {show: (message, type) => state.notices.push({message, type})}, setTimeout: fn => state.timers.push(fn)};
    const document = {getElementById: () => form, body: {appendChild() {}}, createElement: () => ({click() {state.downloads.push(this.download);}, remove() {}})};
    vm.runInNewContext(source, {window, document, FormData: function () {}, URL: {createObjectURL: () => 'blob:fixture', revokeObjectURL() {}}, fetch: async (_, options) => {
        state.calls++; state.options = options;
        if (networkError) throw new Error('Network unavailable');
        return {ok: status === 200, headers: {get: name => name === 'Content-Type' ? contentType : 'attachment; filename="vynx-full-fixture.sql"'}, blob: async () => ({}), text: async () => 'Export denied'};
    }});
    return {state, button, form};
}
(async () => {
    const good = setup();
    await good.state.submit({preventDefault() {}});
    assert.equal(good.state.options.method, 'POST');
    assert.equal(good.state.options.credentials, 'same-origin');
    assert.deepEqual(good.state.downloads, ['vynx-full-fixture.sql']);
    assert.equal(good.state.notices[0].type, 'success');
    assert.equal(good.button.disabled, false);
    assert.ok(good.state.confirmations[0].text.includes('Git'));
    console.log('PASS: confirmed POST downloads named SQL, warns about sensitive data and restores control');
    const cancel = setup({confirmed: false});
    await cancel.state.submit({preventDefault() {}});
    assert.equal(cancel.state.calls, 0); assert.equal(cancel.state.notices.length, 0);
    console.log('PASS: cancellation sends no request or success notice');
    for (const options of [{status: 403, contentType: 'text/plain'}, {status: 429, contentType: 'text/plain'}, {contentType: 'text/html'}, {networkError: true}]) {
        const failed = setup(options); await failed.state.submit({preventDefault() {}});
        assert.equal(failed.state.downloads.length, 0); assert.equal(failed.state.notices[0].type, 'error'); assert.equal(failed.button.disabled, false);
    }
    console.log('PASS: denial, throttling, login HTML and network errors never download invalid SQL');
    const duplicate = setup();
    await Promise.all([duplicate.state.submit({preventDefault() {}}), duplicate.state.submit({preventDefault() {}})]);
    assert.equal(duplicate.state.calls, 1);
    console.log('PASS: repeated clicks cannot start duplicate exports');
})().catch(error => {console.error(error); process.exitCode = 1;});
