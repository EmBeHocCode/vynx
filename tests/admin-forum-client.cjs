const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup({status = 'published', confirm = true, valid = true, response} = {}) {
    const button = {disabled: false};
    const classes = new Set(['d-none']);
    const error = {textContent: '', classList: {add: x => classes.add(x), remove: x => classes.delete(x)}};
    const requests = [], popups = [], redirects = [];
    let submit;
    let resolve;
    const pending = new Promise(done => {resolve = done;});
    const form = {
        dataset: {api: '/model/forum/action', listUrl: '/cpanel/forum/posts'},
        reportValidity: () => valid,
        querySelector: selector => selector.includes('submit') ? button : error,
        addEventListener: (_, fn) => {submit = fn;}
    };
    class Data extends Map {constructor() {super([['status', status], ['csrf_token', 'fixture-token']]);}}
    vm.runInNewContext(fs.readFileSync(require.resolve('../frontend/public/assets/js/admin-forum.js'), 'utf8'), {
        document: {querySelectorAll: () => [form]}, FormData: Data,
        window: {confirm: () => confirm, Swal: {fire: async data => popups.push(data)}, location: {assign: url => redirects.push(url)}},
        fetch: async (url, options) => {requests.push({url, options});return response || pending;}
    });
    return {submit: () => submit({preventDefault() {}}), button, error, classes, requests, popups, redirects, resolve};
}

(async () => {
    const saved = setup({response: {ok: true, json: async () => ({status: 'success', message: 'Saved'})}});
    await saved.submit();
    assert.equal(saved.requests[0].options.body.get('csrf_token'), 'fixture-token');
    assert.equal(saved.requests[0].options.body.get('is_pinned'), '0');
    assert.equal(saved.requests[0].options.credentials, 'same-origin');
    assert.equal(saved.popups[0].icon, 'success');
    assert.deepEqual(saved.redirects, ['/cpanel/forum/posts']);
    console.log('PASS: successful save keeps CSRF, pin state and success feedback');

    const failed = setup({response: {ok: false, json: async () => ({status: 'error', message: 'Not saved'})}});
    await failed.submit();
    assert.equal(failed.error.textContent, 'Not saved');
    assert.equal(failed.classes.has('d-none'), false);
    assert.equal(failed.button.disabled, false);
    assert.equal(failed.redirects.length, 0);
    console.log('PASS: failed save stays in form and re-enables controls');

    const cancelled = setup({status: 'hidden', confirm: false});
    await cancelled.submit();
    assert.equal(cancelled.requests.length, 0);
    console.log('PASS: cancelled hide sends no request');

    const invalid = setup({valid: false});
    await invalid.submit();
    assert.equal(invalid.requests.length, 0);
    console.log('PASS: invalid form sends no request');

    const busy = setup();
    const first = busy.submit();
    assert.equal(busy.button.disabled, true);
    await busy.submit();
    assert.equal(busy.requests.length, 1);
    busy.resolve({ok: true, json: async () => ({status: 'success', message: 'Saved'})});
    await first;
    assert.equal(busy.button.disabled, false);
    console.log('PASS: duplicate submission is blocked while saving');
})().catch(error => {console.error(error);process.exitCode = 1;});
