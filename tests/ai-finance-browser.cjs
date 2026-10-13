const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map((arg) => { const i = arg.indexOf('='); return [arg.slice(0, i), arg.slice(i + 1)]; }));
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url'] || '')) throw new Error('Disposable fixture only');
const { chromium } = require(args['--module'] || 'playwright');
const output = path.join(require('node:os').tmpdir(), 'vynx-meow-finance-browser');
fs.mkdirSync(output, { recursive: true });
(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'msedge' });
    try {
        for (const [role, username, password] of [['admin', 'checkout-demo-8', 'Test-only-login-123!'], ['bot', 'meow-ai', 'Synthetic-Meow-Account-123!']]) {
            const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
            const page = await context.newPage();
            const errors = []; page.on('pageerror', (error) => errors.push(error.message));
            await page.goto(args['--url'] + '/login');
            await page.locator('#username').fill(username); await page.locator('#password').fill(password);
            await page.locator('#btnLoginPage').click();
            await page.waitForURL(role === 'bot' ? '**/home' : '**/vps?package=900001', { timeout: 30000 });
            await page.goto(args['--url'] + '/cpanel/meow-finance');
            await page.locator('#finance-mode').filter({ hasText: 'tắt' }).waitFor();
            assert.equal(await page.locator('#finance-policy-form').count(), role === 'admin' ? 1 : 0);
            assert.equal(await page.locator('#finance-requests tbody tr').count(), 1);
            assert.match(await page.locator('#finance-requests').textContent(), /Đã xử lý/);
            for (const theme of ['light', 'dark']) {
                await page.evaluate((value) => window.VynxTheme.apply(value, false), theme);
                for (const [name, width, height] of [['desktop', 1440, 1000], ['tablet', 768, 1024], ['mobile', 390, 844], ['narrow', 320, 740]]) {
                    await page.setViewportSize({ width, height });
                    if (role === 'admin') await page.locator('.finance-policy').evaluate((el) => { el.open = true; });
                    await page.screenshot({ path: path.join(output, `${role}-${theme}-${name}.png`) });
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
                    assert.ok(await page.locator('#finance-refresh').evaluate((el) => el.getBoundingClientRect().width >= 40));
                    const contrast = await page.evaluate(() => {
                        const canvas = document.createElement('canvas'); canvas.width = 1; canvas.height = 1;
                        const ctx = canvas.getContext('2d');
                        const luminance = (color) => {
                            ctx.fillStyle = color; ctx.fillRect(0, 0, 1, 1);
                            const rgb = [...ctx.getImageData(0, 0, 1, 1).data].slice(0, 3).map((value) => { const c = value / 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
                            return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
                        };
                        const bg = luminance(getComputedStyle(document.querySelector('.meow-finance-page')).backgroundColor);
                        const fg = luminance(getComputedStyle(document.querySelector('.meow-finance-page h1')).color);
                        return { bg, ratio: (Math.max(bg, fg) + 0.05) / (Math.min(bg, fg) + 0.05) };
                    });
                    assert.ok(contrast.ratio >= 4.5, 'Finance heading/background contrast');
                    assert.ok(theme === 'light' ? contrast.bg > 0.7 : contrast.bg < 0.08, 'Finance background follows theme');
                    console.log(`PASS: Finance ${role} ${theme} ${name}: no page overflow, scoped controls`);
                }
            }
            if (role === 'admin') {
                await page.locator('#finance-policy-form button[type=submit]').click();
                await page.locator('#finance-confirm').waitFor({ state: 'visible' });
                await page.getByRole('button', { name: 'Hủy', exact: true }).click();
                await page.locator('#finance-confirm').waitFor({ state: 'hidden' });
                await page.locator('#finance-policy-form button[type=submit]').click();
                await page.getByRole('button', { name: 'Xác nhận', exact: true }).click();
                await page.locator('#finance-notice').filter({ hasText: 'Đã hoàn tất' }).waitFor();
                const response = await page.request.get(args['--url'] + '/model/admin/meow-finance');
                assert.equal(Number((await response.json()).data.policy.auto_enabled), 0);
                console.log('PASS: Human config cancel/confirm preserves automation OFF');
            }
            assert.deepEqual(errors, []);
            await context.close();
        }
        console.log('SCREENSHOTS=' + output);
    } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });
