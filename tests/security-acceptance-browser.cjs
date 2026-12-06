const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {
  const at = arg.indexOf('=');
  return [arg.slice(0, at), arg.slice(at + 1)];
}));
assert.match(args['--url'] || '', /^http:\/\/127\.0\.0\.1:\d+$/);
assert.ok(args['--output'] && path.isAbsolute(args['--output']));
const { chromium } = require(args['--module'] || 'playwright');

(async () => {
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  try {
    const context = await browser.newContext();
    const origin = args['--url'];
    await context.route('**/*', route => {
      const url = new URL(route.request().url());
      return url.origin === origin ? route.continue() : route.abort('blockedbyclient');
    });
    const login = await context.request.get(origin + '/login');
    const match = (await login.text()).match(/var csrf_token = "([^"]+)"/);
    assert.ok(match);
    const response = await context.request.post(origin + '/model/login', {
      form: { csrf_token: match[1], username: 'checkout-demo-8', password: 'Test-only-login-123!' },
    });
    assert.equal((await response.json()).status, 'success');
    const page = await context.newPage();
    let dialogs = 0;
    page.on('dialog', async dialog => { dialogs++; await dialog.dismiss(); });
    fs.mkdirSync(args['--output'], { recursive: true });
    for (const width of [1440, 390]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(origin + '/user/1', { waitUntil: 'domcontentloaded' });
      await page.locator('.public-profile-shell').waitFor();
      const state = await page.evaluate(() => ({
        marker: window.syntheticXss,
        payloadNodes: document.querySelectorAll('[onerror*="syntheticXss"]').length,
        literalVisible: document.body.textContent.includes('<img src=x onerror="window.syntheticXss=1">'),
      }));
      assert.equal(state.marker, undefined);
      assert.equal(state.payloadNodes, 0);
      assert.equal(state.literalVisible, true);
      assert.equal(dialogs, 0);
      await page.screenshot({ path: path.join(args['--output'], `xss-profile-${width}.png`), fullPage: true });
      console.log(`PASS: Actual synthetic profile DOM escapes stored markup at ${width}px`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
