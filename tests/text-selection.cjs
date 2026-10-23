const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const css = read('frontend/public/assets/css/text-selection.css');

function documents(dir) {
    return fs.readdirSync(path.join(root, dir), { withFileTypes: true }).flatMap(entry => {
        const file = dir + '/' + entry.name;
        if (entry.isDirectory()) return documents(file);
        return entry.name.endsWith('.php') && /<head(?:\s|>)/i.test(read(file)) ? [file] : [];
    });
}
const owners = ['frontend/layouts', 'frontend/pages', 'frontend/components'].flatMap(documents);
assert.equal(owners.length, 8, 'Review new document owners before updating coverage');
for (const file of owners) {
    const source = read(file);
    assert.equal((source.match(/<link[^>]+text-selection\.css/g) || []).length, 1, file);
    assert.ok(source.indexOf('text-selection.css') < source.indexOf('</head>'), file);
    assert.match(source, /filemtime\([^\n]+text-selection\.css/);
}
console.log('PASS all 8 first-party document heads use the shared versioned stylesheet');

for (const selector of ['::selection', '::-moz-selection']) {
    const block = css.slice(css.indexOf(selector), css.indexOf('}', css.indexOf(selector)));
    for (const rule of ['background-color: #e11d48 !important', 'color: #ffffff !important',
        '-webkit-text-fill-color: #ffffff !important', 'text-shadow: none !important']) {
        assert.ok(block.includes(rule), selector + ': ' + rule);
    }
}
assert.ok(!css.includes('user-select'));
assert.ok(!read('frontend/public/assets/css/vynx-shadcn.css').includes('::selection'));
const linear = value => value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
const luminance = [225, 29, 72].reduce((sum, n, i) => sum + linear(n / 255) * [0.2126, 0.7152, 0.0722][i], 0);
const ratio = 1.05 / (luminance + 0.05);
assert.ok(ratio >= 4.5);
console.log('PASS native selection / Firefox / gradient text fallback; contrast ' + ratio.toFixed(2) + ':1');

const source = read('frontend/public/assets/js/admin-editor-selection.js');
const stylesheet = '/assets/css/text-selection.css?v=test';
let instanceCreated;
vm.runInNewContext(source, {
    document: { currentScript: { getAttribute: () => stylesheet } },
    window: { CKEDITOR: { on: (name, callback) => { assert.equal(name, 'instanceCreated'); instanceCreated = callback; } } }
});
for (const current of ['contents.css', ['contents.css', '/custom.css'], [], [stylesheet], undefined]) {
    const original = Array.isArray(current) ? current.slice() : current;
    let configLoaded;
    const editor = { config: { contentsCss: current }, on: (name, callback) => {
        assert.equal(name, 'configLoaded'); configLoaded = callback;
    } };
    instanceCreated({ editor });
    configLoaded();
    configLoaded();
    const expected = Array.isArray(original) ? original.slice() : (original ? [original] : []);
    if (!expected.includes(stylesheet)) expected.push(stylesheet);
    assert.deepEqual(Array.from(editor.config.contentsCss), expected);
    if (Array.isArray(current)) assert.deepEqual(current, original, 'Do not mutate existing config arrays');
}
vm.runInNewContext(source, { window: {}, document: { currentScript: null } });
const admin = read('frontend/layouts/admin/header.php');
assert.ok(admin.indexOf('ckeditor/ckeditor.js') < admin.indexOf('admin-editor-selection.js'));
console.log('PASS editor iframe styles preserve defaults/custom styles and avoid duplicates');
