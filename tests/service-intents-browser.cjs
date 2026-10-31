const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(value => { const at = value.indexOf('='); return [value.slice(0, at), value.slice(at + 1)]; }));
const { chromium } = require(args['--module'] || 'playwright');
const root = path.resolve(__dirname, '..');
const scripts = ['jquery.min.js', 'service-intents.js'].map(file => fs.readFileSync(path.join(root, 'frontend/public/assets/js', file), 'utf8'));
const html = `<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Isolated service intent test</title>
<body><button id="submit">Nâng cấp</button><button id="changed">Yêu cầu khác</button><button id="check">Kiểm tra kết quả</button><div role="status" id="message"></div>
${scripts.map(source => '<script>' + source.replace(/<\/script/gi, '<\\/script') + '</script>').join('')}
<script>
window.Swal={fire:function(a,b){document.getElementById('message').textContent=typeof a==='object'?a.title+' '+a.text:a+' '+b;return Promise.resolve({isConfirmed:false});},showLoading:function(){}};
window.intent=VynxServiceIntents({scope:'fixture-1-7',csrf:'fixture-csrf',statusUrl:'/status',statusData:{action:'checkout_status',vps_id:7,csrf_token:'fixture-csrf'}});
document.getElementById('submit').onclick=function(){intent.submit('upgrade','/upgrade',{vps_id:7,cpu:1,ram:0,disk:0},function(){window.done=true;});};
document.getElementById('changed').onclick=function(){intent.submit('upgrade','/upgrade',{vps_id:7,cpu:2,ram:0,disk:0});};
document.getElementById('check').onclick=function(){intent.check();};
</script></body></html>`;

(async () => {
    const browser = await chromium.launch({ headless: true, channel: args['--channel'] || 'msedge' });
    const context = await browser.newContext();
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const requests = [];
    let reply = '<b>synthetic broken JSON after completed operation</b>';
    let statusReply = { status: 'pending', terminal: false, msg: 'Chờ đối soát' };
    let release = null;
    const pass = label => console.log('PASS: ' + label);
    const saved = () => page.evaluate(() => JSON.parse(sessionStorage.getItem('vynx-service-intent:v1:fixture-1-7')));
    const click = async id => { await page.locator(id).click(); await page.waitForFunction(() => jQuery.active === 0); };
    try {
        await page.route('**/*', async route => {
            const pathname = new URL(route.request().url()).pathname;
            if (pathname === '/intents') return route.fulfill({ contentType: 'text/html', body: html });
            if (pathname !== '/upgrade' && pathname !== '/status') throw new Error('Unexpected request outside fixture: ' + pathname);
            requests.push({ path: pathname, data: Object.fromEntries(new URLSearchParams(route.request().postData() || '')) });
            if (reply === 'defer' && pathname === '/upgrade') await new Promise(resolve => { release = resolve; });
            const body = pathname === '/status' ? JSON.stringify(statusReply) : typeof reply === 'string' ? reply : JSON.stringify(reply);
            return route.fulfill({ contentType: 'application/json', body });
        });
        await page.goto('http://127.0.0.1:9999/intents');
        await click('#submit');
        const first = await saved();
        assert(first && first.key); assert.equal(requests[0].data.idempotency_key, first.key);
        assert.match(await page.locator('#message').innerText(), /Chưa xác nhận kết quả/);
        pass('HTTP 200 malformed JSON retains the original intent and explains uncertain outcome');
        await click('#submit');
        assert.equal(requests[1].data.idempotency_key, first.key);
        pass('Retry after parsererror reuses the same key');
        await page.reload();
        assert.equal((await saved()).key, first.key);
        pass('Page reload preserves the intent and payload');
        await click('#check');
        assert.equal(requests.at(-1).path, '/status');
        assert.equal(requests.at(-1).data.idempotency_key, first.key);
        assert.equal(requests.at(-1).data.cpu, undefined);
        assert.equal((await saved()).key, first.key);
        pass('Recovery performs only a read-only status request and preserves a pending key');
        const before = requests.length;
        await click('#changed'); assert.equal(requests.length, before);
        pass('Changing resources cannot silently replace an uncertain purchase intent');
        reply = { status: 'error', terminal: true, msg: 'Đã từ chối và hoàn tiền' };
        await click('#submit'); assert.equal(await saved(), null);
        pass('Definitive refunded rejection clears the intent');
        reply = 'defer';
        await page.locator('#submit').click();
        await page.waitForFunction(() => jQuery.active === 1);
        const second = await saved(); assert.notEqual(second.key, first.key);
        const count = requests.length;
        await page.locator('#submit').click(); assert.equal(requests.length, count);
        reply = { status: 'pending', terminal: false, msg: 'Chờ đối soát' }; release();
        await page.waitForFunction(() => jQuery.active === 0);
        pass('Double click dispatches once; the next deliberate transaction gets a new key');
        statusReply = { status: 'success', terminal: true, msg: 'Đã hoàn tất' };
        await click('#check');
        await page.waitForFunction(() => sessionStorage.getItem('vynx-service-intent:v1:fixture-1-7') === null);
        pass('Paid status clears the saved intent before reload');
        await page.evaluate(() => Object.defineProperty(window, 'sessionStorage', { configurable: true, value: { getItem(){return null;},setItem(){throw new Error('Storage unavailable');} } }));
        const prior = requests.length;
        await click('#submit'); assert.equal(requests.length, prior);
        pass('Unavailable browser storage fails closed before dispatch');
        assert.deepEqual(errors, []);
        pass('No unhandled browser errors');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
