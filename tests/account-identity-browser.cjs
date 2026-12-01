const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {
    const split = arg.indexOf('=');
    return [arg.slice(0, split), arg.slice(split + 1)];
}));
assert.match(args['--url'] || '', /^http:\/\/127\.0\.0\.1:\d+$/);
const { chromium } = require(args['--module'] || 'playwright');

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'msedge' });
    const out = path.join(os.tmpdir(), 'vynx-account-identity-20261201');
    fs.mkdirSync(out, { recursive: true });
    try {
        for (const [username, label, isGoogle] of [
            ['checkout-demo-8', 'checkout-demo-8', false],
            ['103855067105818072617', 'Nguyễn Minh Anh', true],
        ]) {
            const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.goto(args['--url'] + '/login');
            await page.locator('#username').fill(username);
            await page.locator('#password').fill('Test-only-login-123!');
            await page.locator('#btnLoginPage').click();
            await page.waitForURL(url => url.pathname !== '/login');
            await page.goto(args['--url'] + '/customer/profile');
            const sidebar = page.locator('.account-sidebar-name h6');
            const heading = page.locator('.profile-card h5.text-center');
            assert.equal(await sidebar.textContent(), label);
            assert.equal(await heading.textContent(), label);
            await page.goto(args['--url'] + '/customer/security');
            const marker = await page.evaluate(() => window.identityDocumentId = crypto.randomUUID());
            assert.equal(await sidebar.textContent(), label);
            await page.locator('a[href="/customer/profile"]').first().click();
            await heading.waitFor();
            assert.equal(await page.evaluate(() => window.identityDocumentId), marker);
            assert.equal(await sidebar.textContent(), label);
            assert.equal(await heading.textContent(), label);
            if (isGoogle) {
                assert(!(await page.locator('body').innerText()).includes(username));
                assert.equal(await page.locator('#profileAvatar').getAttribute('alt'), 'Ảnh đại diện của ' + label);
            }
            for (const theme of ['light', 'dark']) {
                await page.evaluate(value => window.VynxTheme.apply(value, false), theme);
                for (const width of [1440, 1024, 768, 390, 320]) {
                    await page.setViewportSize({ width, height: 1000 });
                    await page.waitForTimeout(200);
                    const fits = await sidebar.evaluate(el => {
                        const text = el.getBoundingClientRect();
                        const identity = el.closest('.account-sidebar-identity');
                        const avatar = identity.querySelector('.sidebar-avatar-container').getBoundingClientRect();
                        return text.right <= identity.getBoundingClientRect().right + 1
                            && text.left >= avatar.right && avatar.width >= 39
                            && document.documentElement.scrollWidth <= innerWidth + 1;
                    });
                    assert(fits, `Identity fits ${label} ${theme} ${width}`);
                    if (width === 1024 || width === 390) {
                        await page.screenshot({ path: path.join(out, `${isGoogle ? 'google' : 'admin'}-${theme}-${width}.png`), fullPage: true });
                    }
                }
            }
            assert.deepEqual(errors, []);
            await context.close();
        }
        console.log('PASS: admin username, Google name, no raw subject, AJAX navigation, light/dark at 320–1440px; ' + out);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
