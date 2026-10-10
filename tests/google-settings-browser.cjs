const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(a => { const i = a.indexOf('='); return [a.slice(0, i), a.slice(i + 1)]; }));
const base = args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw new Error('Only isolated fixture URL allowed');
const { chromium } = require(args['--module'] || 'playwright');
const output = path.join(require('node:os').tmpdir(), 'vynx-google-settings-browser');
fs.mkdirSync(output, { recursive: true });
(async () => {
  const browser = await chromium.launch({ headless: true, channel: 'msedge' });
  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.goto(base + '/login');
    await page.locator('#username').fill('checkout-demo-8');
    await page.locator('#password').fill('Test-only-login-123!');
    await page.locator('#btnLoginPage').click();
    await page.waitForURL('**/vps?package=900001');
    await page.goto(base + '/cpanel/settings?tab=connections');
    const id = page.getByLabel('Google Client ID', { exact: true });
    const secret = page.getByLabel('Google Client Secret', { exact: true });
    assert.equal(await secret.inputValue(), '');
    assert.equal(await secret.getAttribute('type'), 'password');
    assert.equal(await page.getByLabel('Callback URI').getAttribute('readonly'), '');
    for (const [name, width, height] of [['desktop', 1440, 1000], ['tablet', 768, 1024], ['mobile', 390, 844]]) {
      await page.setViewportSize({ width, height });
      await id.scrollIntoViewIfNeeded();
      await page.screenshot({ path: path.join(output, name + '.png') });
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), true);
      assert.equal(await secret.isVisible(), true);
      console.log('PASS: Google Login form fits ' + name + ' viewport');
    }
    await id.fill('browser-fixture.apps.googleusercontent.com');
    await secret.fill('test-only-browser-secret');
    await page.getByRole('button', { name: 'Lưu cấu hình kết nối' }).click();
    await page.waitForURL('**/cpanel/settings?tab=connections');
    await page.locator('.swal2-title').filter({ hasText: 'Lưu thành công!' }).waitFor();
    assert.equal(await id.inputValue(), 'browser-fixture.apps.googleusercontent.com');
    assert.equal(await secret.inputValue(), '');
    assert.equal((await page.content()).includes('test-only-browser-secret'), false);
    await page.screenshot({ path: path.join(output, 'saved-mobile.png') });
    assert.deepEqual(errors, []);
    console.log('PASS: Save shows success, preserves ID, hides secret; no JavaScript errors');
  } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });
