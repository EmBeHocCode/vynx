const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname, '../frontend/layouts/app/header.php'), 'utf8');
const start = source.indexOf('          const currentUrl = new URL(window.location.href);');
const end = source.indexOf('      }, 0);', start);
assert.ok(start >= 0 && end > start);
const run = new Function('window', 'document', 'URL', source.slice(start, end));

function activeMenu(url, base = '') {
    const links = ['/home', '/home?tab=vps', '/hosting', '/cronjob', '/customer/history/vps'].map(href => {
        const classes = new Set(['active']);
        const item = {classList: {add: x => classes.add(x), remove: x => classes.delete(x)}};
        return {href: base + href, classes, item, getAttribute: () => base + href, closest: selector => selector === '.pc-item' ? item : null};
    });
    run({location: {href: url, origin: 'https://vynxcloud.me'}, vynxUrl: p => base + p}, {
        querySelectorAll: selector => selector.includes('.pc-item.active') ? links.map(x => x.item) : links
    }, URL);
    return links.filter(x => x.classes.has('active')).map(x => x.href);
}
assert.deepEqual(activeMenu('https://vynxcloud.me/home'), ['/home']);
assert.deepEqual(activeMenu('https://vynxcloud.me/home?tab=vps'), ['/home?tab=vps']);
assert.deepEqual(activeMenu('https://vynxcloud.me/home?utm_source=test&tab=vps'), ['/home?tab=vps']);
assert.deepEqual(activeMenu('https://vynxcloud.me/vps?package=1'), ['/home?tab=vps']);
assert.deepEqual(activeMenu('https://vynxcloud.me/hosting/3'), ['/hosting']);
assert.deepEqual(activeMenu('https://vynxcloud.me/cronjob'), ['/cronjob']);
assert.deepEqual(activeMenu('https://vynxcloud.me/customer/history/vps'), ['/customer/history/vps']);
assert.deepEqual(activeMenu('https://vynxcloud.me/vynx_v1.1.0/home?tab=vps', '/vynx_v1.1.0'), ['/vynx_v1.1.0/home?tab=vps']);
assert.deepEqual(activeMenu('https://vynxcloud.me/vynx_v1.1.0/vps?package=1', '/vynx_v1.1.0'), ['/vynx_v1.1.0/home?tab=vps']);
console.log('PASS: one active Console item for catalog, orders, service subpaths, extra query parameters and local subfolder');
