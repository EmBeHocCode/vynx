const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const crypto = require('node:crypto');
const { chromium } = require(process.env.VYNX_TEST_PLAYWRIGHT || 'playwright');

const repo = path.resolve(__dirname, '..');
const assets = path.join(repo, 'frontend/public');
const jsPath = path.join(assets, 'assets/js/meow-ai-admin.js');
const cssPath = path.join(assets, 'assets/css/meow-ai-admin.css');
const viewPath = path.join(repo, 'frontend/pages/admin/meow-ai.php');
const script = fs.readFileSync(jsPath, 'utf8');
const view = fs.readFileSync(viewPath, 'utf8');
const php = fs.readFileSync(path.join(repo, 'backend/services/admin-reference.php'), 'utf8');
const output = fs.mkdtempSync(path.join(os.tmpdir(), 'vynx-cpanel-shortcuts-20261202-'));
const results = [];
function check(label, fn) { fn(); results.push(label); }
const rooms = [
    { id: 'a'.repeat(32), title: 'Hướng dẫn quản trị', updated_at: '2026-12-02 15:00:00', archived: 0, memory_status: 'none' },
    { id: 'b'.repeat(32), title: 'Trao đổi dịch vụ', updated_at: '2026-12-02 14:00:00', archived: 0, memory_status: 'none' }
];
const overview = 'Mình có thể xem các mục quản trị sau:\n\n'
    + '1. Tổng quan và báo cáo: https://vynxcloud.me/cpanel/home\n'
    + '2. Quản lý ưu đãi: [mở mục này](https://vynxcloud.me/cpanel/coupons)\n'
    + '3. Tài khoản khách: https://vynxcloud.me/cpanel/users/list\n'
    + '4. Danh mục dịch vụ: https://vynxcloud.me/cpanel/vps/plan\n'
    + '5. Phiếu hỗ trợ: https://vynxcloud.me/cpanel/ticket\n\n'
    + 'Em chưa thực hiện thay đổi quản trị.';
const message = (content, speaker = 'assistant', index = 0) => ({
    content, speaker, timestamp: 1796220000 + index, status: 'sent'
});
let messages = [message('Cho em xem các mục quản trị.', 'user'), message(overview, 'assistant', 1)];
let theme = 'light';
const requests = [];
const errors = [];
const blocked = [];
let clipboard = '';

// Render the real view's static chat DOM, not its PHP bootstrap or account data.
function fixture() {
    let body = view.slice(view.indexOf('<main'), view.indexOf('<script src="/assets/js/meow-ai-appearance'));
    body = body.replace(/<dialog\b[\s\S]*?<\/dialog>/, '');
    body = body.replace(/data-endpoint="[^"]*"/, 'data-endpoint="/model/admin/meow-ai"')
        .replace(/data-csrf="[^"]*"/, 'data-csrf="synthetic-fixture-only"')
        .replace(/<\?[\s\S]*?\?>/g, '');
    return `<!doctype html><html lang="vi" data-theme="${theme}"><head><meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <link rel="stylesheet" href="/assets/vendor/remixicon-4.6.0/remixicon.css">
        <style>
        * {box-sizing:border-box} :root {--background:#fafafa;--card:#fff;--foreground:#24272d;--border:#e3e5e9;--muted-foreground:#616773;--primary:#e91651}
        html[data-theme=dark] {--background:#121216;--card:#1c1c20;--foreground:#f1f1f4;--border:#37373d;--muted-foreground:#b3b3be;--primary:#f06488}
        body {margin:0;font-family:'Segoe UI',sans-serif;background:var(--background);color:var(--foreground)}
        main {padding:0 16px 16px}.container-fluid {width:100%;max-width:1300px;margin:auto}
        button,input,textarea {font:inherit}button {cursor:pointer}button:disabled {cursor:default;opacity:.5}
        .btn {border:1px solid var(--border);border-radius:6px;padding:7px 10px;background:var(--card);color:var(--foreground);text-decoration:none}
        .d-flex {display:flex}.gap-1 {gap:4px}.form-control {width:100%;padding:6px;border:1px solid var(--border);border-radius:6px}
        .visually-hidden {position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
        [hidden] {display:none!important}
        </style><link rel="stylesheet" href="/assets/css/meow-ai-admin.css?v=8"></head><body>${body}
        <script src="/assets/js/meow-ai-admin.js?v=8"></script></body></html>`;
}

function colour(value) {
    const nums = value.slice(0, 3).map(v => v / 255);
    return nums.map(v => v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)
        .reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
}

(async () => {
    const paths = [...php.match(/\$paths=\[([\s\S]*?)\];/)[1].matchAll(/'(\/cpanel\/[^']+)'/g)].map(m => m[1]);
    const labels = Object.fromEntries([...script.match(/const shortcuts = Object.freeze\(\{([\s\S]*?)\}\);/)[1]
        .matchAll(/'([^']+)': '([^']+)'/g)].map(m => [m[1], m[2]]));
    check('Exact safe-view allowlist matches backend validator', () => assert.deepEqual(Object.keys(labels).sort(), paths.sort()));
    check('View cache-busts both changed assets', () => {
        assert.match(view, /meow-ai-admin\.css\?v=8/); assert.match(view, /meow-ai-admin\.js\?v=8/);
    });
    check('Renderer does not use HTML interpretation', () => assert.doesNotMatch(script, /innerHTML|outerHTML|insertAdjacentHTML|DOMParser|document\.write\(/));
    const browser = await chromium.launch({ headless: true, channel: 'msedge' });
    try {
        const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
        await context.exposeBinding('fixtureClipboard', (_, text) => { clipboard = text; });
        await context.addInitScript(() => Object.defineProperty(navigator, 'clipboard', {
            configurable: true, value: { writeText: text => window.fixtureClipboard(text) }
        }));
        await context.route('**/*', async route => {
            const url = new URL(route.request().url());
            if (url.origin === 'https://vynxcloud.me' && paths.includes(url.pathname)) {
                return route.fulfill({ contentType: 'text/html', body: '<!doctype html><title>Safe local destination</title><p>Intercepted fixture page</p>' });
            }
            if (url.origin !== 'https://panel.test') {
                blocked.push(url.origin); return route.abort();
            }
            if (url.pathname === '/cpanel/meow-ai') return route.fulfill({ contentType: 'text/html', body: fixture() });
            if (url.pathname.startsWith('/assets/')) {
                const relative = url.pathname.slice(1);
                const allowed = ['assets/js/meow-ai-admin.js', 'assets/css/meow-ai-admin.css',
                    'assets/vendor/remixicon-4.6.0/remixicon.css', 'assets/vendor/remixicon-4.6.0/remixicon.woff2'];
                if (!allowed.includes(relative)) return route.abort();
                const mime = relative.endsWith('.js') ? 'application/javascript' : relative.endsWith('.css') ? 'text/css' : 'font/woff2';
                return route.fulfill({ contentType: mime, body: fs.readFileSync(path.join(assets, relative)) });
            }
            if (url.pathname === '/model/admin/meow-ai') {
                const post = new URLSearchParams(route.request().postData() || '');
                const action = url.searchParams.get('action') || post.get('action');
                const query = url.searchParams.get('q') || '';
                const archived = url.searchParams.get('archived') || '0';
                requests.push({ action, query, archived, method: route.request().method() });
                let data;
                if (action === 'state') data = { settings: { enabled: true, max_message: 4000 }, storage_ready: true,
                    configured: true, can_manage: false, participants: { user: { name: 'Bạn' }, assistant: { name: 'Meow-AI' } } };
                else if (action === 'list') {
                    if (query === 'chậm') await new Promise(resolve => setTimeout(resolve, 850));
                    const found = query ? [{ ...rooms[0], title: query === 'nhanh' ? 'Kết quả mới nhất' : 'Khớp nội dung, không khớp tiêu đề' }] : rooms;
                    data = { conversations: found.map(item => ({ ...item, archived: Number(archived) })) };
                } else if (action === 'messages') data = { conversation: rooms[0], messages };
                else if (action === 'sync_pending') data = {};
                else throw new Error('Unexpected fixture action: ' + action);
                return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ status: 'success', ...data }) });
            }
            throw new Error('Unexpected fixture URL: ' + url.pathname);
        });
        const page = await context.newPage();
        page.setDefaultTimeout(10000);
        page.on('pageerror', e => errors.push(e.message));
        const goto = async () => {
            await page.goto('https://panel.test/cpanel/meow-ai');
            await page.locator('#meow-messages article').last().waitFor();
            await page.waitForFunction(() => !document.getElementById('meow-message').disabled);
        };
        await goto();
        const links = page.locator('.meow-message p a.meow-message-shortcut');
        check('Five historical assistant shortcuts have reviewed names', () => assert.equal(paths.length, 32));
        assert.deepEqual(await links.allTextContents(), ['Tổng quan', 'Mã giảm giá', 'Thành viên', 'Gói VPS', 'Hỗ trợ và ticket']);
        results.push('Historical raw and Markdown URLs render exactly five compact named links');
        assert.equal(await links.first().getAttribute('target'), '_blank');
        assert.equal(await links.first().getAttribute('rel'), 'noopener noreferrer');
        assert.equal(await links.first().locator('i.ri-arrow-right-up-line[aria-hidden=true]').count(), 1);
        results.push('Reviewed arrow icon, new-tab target and opener/referrer isolation attributes');
        await page.locator('.meow-message[data-speaker=assistant] .meow-message-copy').click();
        await page.waitForFunction(() => document.querySelector('.meow-message-copy').title === 'Đã sao chép');
        check('Copy keeps exact original URLs/Markdown/newlines', () => assert.equal(clipboard, overview));
        const beforeUrl = page.url();
        const [popup] = await Promise.all([context.waitForEvent('page'), links.nth(1).click()]);
        await popup.waitForURL('https://vynxcloud.me/cpanel/coupons');
        assert.equal(await popup.evaluate(() => window.opener), null);
        assert.equal(await popup.evaluate(() => document.referrer), '');
        assert.equal(page.url(), beforeUrl);
        await popup.close();
        results.push('Actual shortcut click opens intercepted safe page, keeps room and has no opener/referrer');
        await links.first().focus();
        await page.keyboard.press('Tab');
        const focus = await links.nth(1).evaluate(node => ({ keyboard: node.matches(':focus-visible'), outline: getComputedStyle(node).outlineStyle, width: getComputedStyle(node).outlineWidth }));
        assert.equal(focus.keyboard, true);
        assert.notEqual(focus.outline, 'none'); assert.equal(focus.width, '2px');
        results.push('Keyboard focus is visible');
        for (const mode of ['light', 'dark']) for (const width of [1440, 390, 320]) {
            await page.setViewportSize({ width, height: 1000 });
            await page.evaluate(mode => { document.documentElement.dataset.theme = mode; document.getElementById('meow-messages').scrollTop = 0; }, mode);
            const geometry = await links.evaluateAll(nodes => nodes.map(node => {
                const b = node.getBoundingClientRect(), p = node.closest('.meow-message-body').getBoundingClientRect(), css = getComputedStyle(node);
                const rgb = value => { const canvas = document.createElement('canvas'); canvas.width = canvas.height = 1;
                    const context = canvas.getContext('2d'); context.fillStyle = value; context.fillRect(0, 0, 1, 1);
                    return Array.from(context.getImageData(0, 0, 1, 1).data).slice(0, 3); };
                return { left: b.left, right: b.right, height: b.height, parentLeft: p.left, parentRight: p.right,
                    foreground: rgb(css.color), background: rgb(css.backgroundColor), radius: css.borderRadius };
            }));
            for (const box of geometry) {
                assert.ok(box.left >= box.parentLeft - 1 && box.right <= box.parentRight + 1 && box.right <= width);
                assert.ok(box.height >= 32); assert.equal(box.radius, '6px');
                const a = colour(box.foreground), b = colour(box.background);
                assert.ok((Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05) >= 4.5);
            }
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            await page.screenshot({ path: path.join(output, `shortcuts-${mode}-${width}.png`), fullPage: true });
            results.push(`Theme/layout/contrast/five-links screenshot ${mode} ${width}px`);
        }
        const userText = '<img src=x onerror="window.injected=1">\nhttps://vynxcloud.me/cpanel/orders\n[orders](https://vynxcloud.me/cpanel/orders)';
        messages = [message(userText, 'user'), message(paths.map(p => 'https://vynxcloud.me' + p).join('\n'))];
        await goto();
        assert.equal(await page.locator('.meow-message[data-speaker=user] p').textContent(), userText);
        assert.equal(await page.locator('.meow-message[data-speaker=user] p a').count(), 0);
        assert.equal(await links.count(), paths.length);
        assert.deepEqual(await links.evaluateAll(nodes => nodes.map(n => new URL(n.href).pathname).sort()), paths.sort());
        results.push('All 32 exact approved view paths work; user content remains plain text');
        const unsafe = [
            'http://vynxcloud.me/cpanel/home', '//vynxcloud.me/cpanel/home', 'javascript:https://vynxcloud.me/cpanel/home',
            'data:text/html,https://vynxcloud.me/cpanel/home', 'https://vynxcloud.me.evil.invalid/cpanel/home',
            'https://evil.invalid/?next=https://vynxcloud.me/cpanel/home', 'https://user:test@vynxcloud.me/cpanel/home',
            'https://vynxcloud.me@evil.invalid/cpanel/home', 'https://vynxcloud.me:443/cpanel/home',
            'https://VYNXCLOUD.ME/cpanel/home', 'https://vynxcloud.me/cpanel/home?x=1',
            'https://vynxcloud.me/cpanel/home?', 'https://vynxcloud.me/cpanel/home#',
            'https://vynxcloud.me/cpanel/home#token', 'https://vynxcloud.me/cpanel/./home',
            'https://vynxcloud.me/cpanel/a/../home', 'https://vynxcloud.me/cpanel/%68ome',
            'https://vynxcloud.me/cpanel/%2e/home', 'https://vynxcloud.me/cpanel/home%3fsecret',
            'https://vynxcloud.me/cpanel/home%00', 'https://vynxcloud.me/cpanel/home/../../model/admin/delete',
            'https://vynxcloud.me/cpanel/database/export', 'https://vynxcloud.me/model/admin/delete',
            'https://vynxcloud.me/model/admin/meow-ai?action=delete', 'https://vynxcloud.me/cpanel/approve',
            'https://vynxcloud.me/cpanel/unknown', 'https://vynxcloud.me/cpanel/home/',
            'prefixhttps://vynxcloud.me/cpanel/home', '[unknown](/cpanel/home)',
            '[unsafe](javascript:alert(1))', '[unsafe](https://vynxcloud.me/cpanel/orders?approve=1)',
            '[unsafe](https://evil.invalid/cpanel/orders)',
            '<a href="https://vynxcloud.me/cpanel/orders" onclick="window.injected=1">bad</a>',
            '<svg onload="window.injected=1"></svg><script>window.injected=1</script>'
        ];
        messages = unsafe.map(text => message(text));
        await goto();
        assert.equal(await links.count(), 0);
        assert.deepEqual(await page.locator('.meow-message p').allTextContents(), unsafe);
        assert.equal(await page.locator('.meow-message p img, .meow-message p script, .meow-message p svg, .meow-message p iframe').count(), 0);
        assert.equal(await page.evaluate(() => window.injected), undefined);
        results.push(`${unsafe.length} unsafe/unknown/noncanonical URL and HTML cases stay unchanged plain text`);
        messages = [message('Trước\n\nhttps://vynxcloud.me/cpanel/orders.\nSau'),
            message('[<img onerror=alert(1)>](https://vynxcloud.me/cpanel/ticket)')];
        await goto();
        assert.equal(await links.count(), 2);
        assert.equal(await page.locator('.meow-message p').first().textContent(), 'Trước\n\nĐơn hàng dịch vụ.\nSau');
        assert.equal(await page.locator('.meow-message p img').count(), 0);
        results.push('Prose punctuation/newlines preserved; Markdown label never controls trusted link text or HTML');
        await page.setViewportSize({ width: 1440, height: 1000 });
        const initialLists = requests.filter(r => r.action === 'list').length;
        await page.locator('#meow-search').fill('tồn');
        await page.waitForTimeout(80);
        await page.locator('#meow-search').fill('tồn kho');
        await page.waitForFunction(() => document.querySelector('#meow-list')?.textContent.includes('Khớp nội dung'));
        assert.equal(requests.filter(r => r.action === 'list').length, initialLists + 1);
        assert.equal(requests.filter(r => r.action === 'list').at(-1).query, 'tồn kho');
        assert.equal(await page.locator('#meow-list button').count(), 1);
        results.push('Existing 300ms debounce/server q search retains matches from message content, not title-only');
        await page.locator('#meow-search').fill('chậm');
        await page.waitForTimeout(360);
        assert.equal(requests.filter(r => r.action === 'list').at(-1).query, 'chậm');
        await page.locator('#meow-search').fill('nhanh');
        await page.waitForFunction(() => document.querySelector('#meow-list')?.textContent.includes('Kết quả mới nhất'));
        await page.waitForTimeout(650);
        assert.equal(await page.locator('#meow-list button').first().textContent().then(t => t.includes('Kết quả mới nhất')), true);
        results.push('Stale search result cannot replace latest query');
        await page.locator('#meow-archived-tab').click();
        await page.waitForFunction(() => document.getElementById('meow-archived-tab').getAttribute('aria-pressed') === 'true');
        assert.ok(requests.some(r => r.action === 'list' && r.archived === '1' && r.query === 'nhanh'));
        results.push('Search preserves archived/list request scope');
        check('No JavaScript errors or external network destinations', () => { assert.deepEqual(errors, []); assert.deepEqual(blocked, []); });
        await context.close();
    } finally { await browser.close(); }
    const hashes = Object.fromEntries([jsPath, cssPath, viewPath].map(file => [path.relative(repo, file), crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex')]));
    fs.writeFileSync(path.join(output, 'result.json'), JSON.stringify({ status: 'PASS', groups: results.length, results, hashes,
        databaseCalls: 0, modelCalls: 0, actualNetworkCalls: 0, fixture: 'real JS/CSS and static view DOM, all HTTP mocked', output }, null, 2));
    console.log(JSON.stringify({ status: 'PASS', groups: results.length, output, hashes }, null, 2));
})().catch(error => { console.error(error); console.error('Fixture artifacts:', output); process.exitCode = 1; });
