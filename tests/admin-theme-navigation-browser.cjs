const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {
    const at = arg.indexOf('=');
    return [arg.slice(0, at), arg.slice(at + 1)];
}));
assert.match(args['--url'] || '', /^http:\/\/127\.0\.0\.1:\d+$/);
const { chromium } = require(args['--module'] || 'playwright');

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'msedge' });
    const out = path.join(os.tmpdir(), 'vynx-admin-theme-navigation-20261201');
    fs.mkdirSync(out, { recursive: true });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(args['--url'] + '/login');
        await page.locator('#username').fill('checkout-demo-8');
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL(url => url.pathname !== '/login');
        await page.goto(args['--url'] + '/cpanel/user/edit/9');
        const active = page.locator('#sidebar [aria-current="page"]');
        assert.equal(await active.count(), 1);
        assert.equal(await active.getAttribute('href'), '/cpanel/users/list');
        await page.reload();
        assert.equal(await active.getAttribute('href'), '/cpanel/users/list');

        // This matrix tests only the shared navigation against URLs; no handler is called.
        const matrix = [
            ['/cpanel/home', '/cpanel/home'],
            ['/cpanel/user/edit/9?tab=profile', '/cpanel/users/list'],
            ['/cpanel/users/list/?page=2', '/cpanel/users/list'],
            ['/cpanel/hosting/package/edit/9001', '/cpanel/hosting/package'],
            ['/cpanel/hosting/server/edit/1', '/cpanel/hosting/server'],
            ['/cpanel/hosting/history/edit/9001', '/cpanel/hosting/history'],
            ['/cpanel/vps/plan/add', '/cpanel/vps/plan'],
            ['/cpanel/vps/plan/edit/1', '/cpanel/vps/plan'],
            ['/cpanel/vps/history/edit/1', '/cpanel/vps/history'],
            ['/cpanel/vps/config', '/cpanel/vps/config'],
            ['/cpanel/ticket/view/35', '/cpanel/ticket'],
            ['/cpanel/recharge/bank/edit/1', '/cpanel/recharge'],
            ['/cpanel/affiliate/withdraw', '/cpanel/affiliate/withdraw'],
            ['/cpanel/blog/add', '/cpanel/blog/add'],
            ['/cpanel/blog/list', '/cpanel/forum/posts'],
            ['/cpanel/coupon/edit/1', '/cpanel/coupons'],
            ['/cpanel/cloudvps/plans', '/cpanel/vps/plan'],
            ['/local-install/cpanel/user/edit/9', '/cpanel/users/list'],
        ];
        for (const [url, expected] of matrix) {
            await page.evaluate(url => { history.replaceState(null, '', url); window.dispatchEvent(new PopStateEvent('popstate')); }, url);
            assert.equal(await active.count(), 1, url);
            assert.equal(await active.getAttribute('href'), expected, url);
            const expanded = await active.evaluate(el => {
                let item = el.closest('.nav-main-item');
                while (item) {
                    const toggle = item.querySelector(':scope > .nav-main-link-submenu');
                    if (toggle && (!item.classList.contains('open') || toggle.getAttribute('aria-expanded') !== 'true')) return false;
                    item = item.parentElement?.closest('.nav-main-item');
                }
                return true;
            });
            assert(expanded, 'Current ancestors open: ' + url);
        }
        const menuPaths = await page.locator('#sidebar a.nav-main-link:not([data-toggle="submenu"])').evaluateAll(links => links.map(link => link.getAttribute('href')).filter(href => href?.startsWith('/cpanel/')));
        for (const href of menuPaths) {
            await page.evaluate(url => { history.replaceState(null, '', url); window.dispatchEvent(new PopStateEvent('popstate')); }, href);
            assert.equal(await active.count(), 1, href);
            assert.equal(await active.getAttribute('href'), href, href);
        }
        await page.evaluate(() => { history.replaceState(null, '', '/cpanel/users/listing'); window.dispatchEvent(new PopStateEvent('popstate')); });
        assert.equal(await active.count(), 0, 'No partial-segment false match');
        await page.evaluate(() => { history.replaceState(null, '', '/cpanel/user/edit/9'); window.dispatchEvent(new PopStateEvent('popstate')); });
        await page.reload();
        assert.equal(await active.getAttribute('href'), '/cpanel/users/list');

        const contrastChecks = async () => page.evaluate(() => {
            const canvas = document.createElement('canvas'); canvas.width = canvas.height = 1;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            const rgb = color => { ctx.clearRect(0, 0, 1, 1); ctx.fillStyle = color; ctx.fillRect(0, 0, 1, 1); return [...ctx.getImageData(0, 0, 1, 1).data]; };
            const lum = color => rgb(color).slice(0, 3).map(c => c / 255).map(c => c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4).reduce((sum, c, i) => sum + c * [.2126, .7152, .0722][i], 0);
            const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
            const tests = [];
            for (const el of document.querySelectorAll('.financial-info-box .text-muted, .financial-info-box h4, .financial-info-box h5, .user-card-header, .form-group-custom label, .admin-profile-form label, #sidebar [aria-current="page"], #sidebar .nav-main-link-name')) {
                let ancestor = el;
                while (ancestor && rgb(getComputedStyle(ancestor).backgroundColor)[3] === 0) ancestor = ancestor.parentElement;
                if (!ancestor) continue;
                const style = getComputedStyle(el);
                tests.push({ selector: el.className + ' ' + el.textContent.trim().slice(0, 30), ratio: ratio(style.color, getComputedStyle(ancestor).backgroundColor) });
            }
            const box = document.querySelector('.financial-info-box');
            const token = document.createElement('div'); token.style.background = 'var(--surface)'; document.body.append(token);
            const surfaceMatches = rgb(getComputedStyle(box).backgroundColor).join() === rgb(getComputedStyle(token).backgroundColor).join(); token.remove();
            const current = document.querySelector('#sidebar [aria-current="page"]');
            return { tests, surfaceMatches, activeBackground: getComputedStyle(current).backgroundColor, sidebarBackground: getComputedStyle(document.querySelector('#sidebar')).backgroundColor, shadow: getComputedStyle(current).boxShadow };
        });
        const contrastFailures = new Map();
        for (const theme of ['light', 'dark']) {
            await page.evaluate(t => window.VynxTheme.apply(t, false), theme);
            for (const width of [1440, 1024, 768, 390, 320]) {
                await page.setViewportSize({ width, height: 1000 });
                await page.waitForTimeout(350);
                const colors = await contrastChecks();
                assert(colors.surfaceMatches, 'Wallet background follows theme: ' + theme);
                for (const color of colors.tests) {
                    if (color.ratio < 4.5) contrastFailures.set(theme + ' ' + color.selector, color.ratio);
                }
                assert.notEqual(colors.activeBackground, colors.sidebarBackground);
                assert.notEqual(colors.shadow, 'none');
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Page overflow ' + width);
                if (width === 1024 || width === 390) {
                    await page.locator('.financial-info-box').first().scrollIntoViewIfNeeded();
                    await page.screenshot({ path: path.join(out, `${theme}-${width}-wallet.png`), fullPage: false });
                }
            }
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.locator('#sidebar a[href="/cpanel/users/list"]').click();
        await page.waitForURL('**/cpanel/users/list');
        assert.equal(await active.getAttribute('href'), '/cpanel/users/list');
        await page.goto(args['--url'] + '/cpanel/vps/config');
        assert.equal(await active.getAttribute('href'), '/cpanel/vps/config');
        assert.equal(await page.locator('#sidebar [data-admin-current-branch]').count(), 2);
        assert.deepEqual(errors, []);
        if (process.env.VYNX_THEME_DIAGNOSE === '1') console.log('CONTRAST_DIAGNOSIS: ' + JSON.stringify([...contrastFailures]));
        else assert.equal(contrastFailures.size, 0, JSON.stringify([...contrastFailures]));
        console.log(`PASS: ${matrix.length} detail/alias cases and ${menuPaths.length} menu destinations, no false prefix, actual list/config navigation, selected ancestors, ${process.env.VYNX_THEME_DIAGNOSE === '1' ? 'contrast diagnostic only' : 'WCAG text contrast'}, themed wallet, 320–1440px light/dark; ${out}`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
