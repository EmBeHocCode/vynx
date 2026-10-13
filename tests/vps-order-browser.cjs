const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(value => {
  const split = value.indexOf('=');
  return [value.slice(0, split), value.slice(split + 1)];
}));
const base = args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw new Error('Disposable loopback fixture only');
const { chromium } = require(args['--module']);
const output = path.resolve(args['--out']);
fs.mkdirSync(output, { recursive: true });
(async () => {
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(base + '/login');
    const csrf = await page.evaluate(() => window.csrf_token);
    const response = await page.request.post(base + '/model/login', { form: {
      csrf_token: csrf, username: 'checkout-demo-8', password: 'Test-only-login-123!'
    } });
    assert.equal((await response.json()).status, 'success');
    for (const theme of ['dark', 'light']) {
      for (const width of [1440, 390, 320]) {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto(base + '/cpanel/vps/config');
        await page.evaluate(value => {
          window.localStorage.setItem('vynx-theme', value);
        }, theme);
        await page.reload();
        assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
        const manual = page.locator('#vps-manual-approval');
        await assert.equal(await manual.isChecked(), true);
        await manual.uncheck(); assert.equal(await manual.isChecked(), false);
        await manual.check(); assert.equal(await manual.isChecked(), true);
        assert.equal(await page.locator('#vps-provider-mode').isChecked(), false);
        assert.equal(await page.locator('#vps-auto-approve').isChecked(), false);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1), false);
        assert.equal(await page.locator('form:has(input[name="vps_settings_action"][value="save"])').count(), 1);
        assert.equal(await page.locator('form form').count(), 0);
        assert.equal(await page.locator('form:has(input[name="vps_settings_action"][value="approve"])').count(), 1);
        await page.locator('input[name="confirmed"]').check();
        assert.equal(await page.locator('input[name="confirmed"]').isChecked(), true);
        await page.evaluate(() => {
          document.querySelectorAll('.table-responsive').forEach(table => { table.scrollLeft = 0; });
          window.scrollTo(0, 0);
        });
        await page.waitForFunction(() => window.scrollY === 0);
        await page.screenshot({ path: path.join(output, `config-${theme}-${width}.png`), fullPage: true });
        console.log(`PASS: ${theme} ${width}px, toggles and no horizontal overflow`);
      }
    }
    assert.deepEqual(errors, []);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
