const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const read = name => fs.readFileSync(path.join(root, name), 'utf8');

test('composer UI has no transport, storage, dynamic HTML or operational controls', () => {
    const source = read('frontend/public/assets/js/ticket-composer-ui.js');
    assert.doesNotMatch(source, /\b(fetch|XMLHttpRequest|WebSocket|sendBeacon|localStorage|sessionStorage)\s*[.(]/);
    assert.doesNotMatch(source, /innerHTML|insertAdjacentHTML|ops_state|ops_update|\.submit\(/);
    assert.match(source, /if \(input\.value\.trim\(\)\)/);
    assert.match(source, /input\.disabled \|\| input\.readOnly/);
    assert.match(source, /event\.pointerType !== 'mouse'/);
    assert.match(source, /if \(suppressClick\)/);
    assert.match(source, /vynx:account-leaving/);
});

test('both ticket views load the independently usable UI once', () => {
    for (const name of ['frontend/pages/support/view.php', 'frontend/pages/admin/ticket/view.php']) {
        const source = read(name);
        assert.equal(source.split("vynx_url('/assets/js/ticket-composer-ui.js')").length - 1, 1);
        assert.equal(source.split("vynx_url('/assets/css/ticket-composer-ui.css')").length - 1, 1);
        assert.doesNotMatch(source, /ticket-operations\.(?:js|css)|data-ticket-ops/);
    }
});

test('horizontal rail is bounded and optional information starts collapsed', () => {
    const source = read('frontend/public/assets/js/ticket-composer-ui.js');
    const css = read('frontend/public/assets/css/ticket-composer-ui.css');
    assert.match(css, /\.ticket-suggestion-rail \{[^}]*overflow-x: auto/);
    assert.match(css, /\.ticket-suggestion \{[^}]*flex: 0 0 auto/);
    assert.match(css, /max-width: 100%/);
    assert.match(css, /prefers-reduced-motion/);
    assert.match(source, /element\('details', 'ticket-related-links'\)/);
    assert.match(source, /element\('details', 'ticket-extra-info'\)/);
    assert.doesNotMatch(source, /\.open\s*=\s*true/);
    for (const target of ['/customer/orders', '/customer/history/vps', '/customer/history/hosting']) {
        assert.ok(source.includes(target));
    }
});
