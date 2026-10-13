const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {
  const at = arg.indexOf('='); return [arg.slice(0, at), arg.slice(at + 1)];
}));
const base = args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw new Error('Disposable fixture only');
const { chromium } = require(args['--module']);
const output = path.resolve(args['--out']);
fs.mkdirSync(output, { recursive: true });
(async () => {
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(base + '/login');
    const csrf = await page.evaluate(() => window.csrf_token);
    assert.equal((await (await page.request.post(base + '/model/login', { form: {
      csrf_token: csrf, username: 'checkout-demo-9', password: 'Test-only-login-123!'
    }})).json()).status, 'success');
    for (const width of [1440, 390, 320]) {
      await page.setViewportSize({width, height: 1000});
      await page.goto(base + '/vps?package=900004');
      if (await page.locator('[data-console-policy-gate]').count()) {
        await page.waitForFunction(() => !document.querySelector('[data-policy-checkbox]')?.disabled);
        await page.locator('[data-policy-checkbox]').check();
        const accepted = page.waitForResponse(response => response.url().endsWith('/model/legal/accept') && response.request().method() === 'POST');
        await page.locator('[data-policy-submit]').click();
        assert.equal((await (await accepted).json()).status, 'success');
        await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
      }
      await page.locator('#vpsCoupon').fill('BROWSER10');
      await page.locator('#applyVpsCouponButton, #applyVpsCoupon').click();
      await page.waitForFunction(() => document.getElementById('vpsCouponStatus').textContent.includes('Đã áp dụng'));
      assert.equal((await page.locator('#summarySubtotal').innerText()).includes('198.000'), true);
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1), false);
      await page.screenshot({path:path.join(output, 'checkout-' + width + '.png'), fullPage:true});
      await page.locator('#vpsCoupon').fill('NOT-A-COUPON');
      await page.locator('#applyVpsCouponButton, #applyVpsCoupon').click();
      await page.waitForFunction(() => document.getElementById('vpsCouponStatus').textContent.includes('không tồn tại'));
      assert.equal((await page.locator('#summarySubtotal').innerText()).includes('220.000'), true);
      console.log('PASS: coupon success/error/reset and no overflow at ' + width + 'px');
    }
    await page.locator('#vpsCoupon').fill('BROWSER10');
    await page.locator('#applyVpsCouponButton, #applyVpsCoupon').click();
    await page.waitForFunction(() => document.getElementById('vpsCouponStatus').textContent.includes('Đã áp dụng'));
    await page.locator('#acceptPolicies').check();
    await page.locator('#acceptDemo').check();
    await page.locator('button[onclick^="confirmAction"]').click();
    await page.getByRole('button', {name:'Đồng ý', exact:true}).click();
    await page.waitForFunction(() => document.body.innerText.includes('Đã khởi tạo dịch vụ thành công'));
    console.log('PASS: browser checkout applies code and fulfills service');
    assert.deepEqual(errors, []);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
