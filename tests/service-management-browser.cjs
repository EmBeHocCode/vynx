const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {
  const split = arg.indexOf('=');
  return [arg.slice(0, split), arg.slice(split + 1)];
}));
const base = args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw new Error('Use only the disposable --demo --services fixture URL');
const { chromium } = require(args['--module'] || 'playwright');
const output = path.resolve(args['--out'] || path.join(require('node:os').tmpdir(), 'vynx-services-browser'));
fs.mkdirSync(output, { recursive: true });

(async () => {
  const browser = await chromium.launch({ headless: true, channel: args['--channel'] || 'msedge' });
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  await context.route('https://fixture.invalid:2083/**', route => route.fulfill({ body: 'Fixture cPanel session' }));
  const page = await context.newPage();
  page.setDefaultTimeout(20000);
  const errors = [];
  const passed = [];
  const pass = label => { passed.push(label); console.log('PASS: ' + label); };
  page.on('pageerror', error => errors.push(error.message));
  const state = async () => {
    const response = await context.request.get(base + '/__control', { headers: { 'X-Vynx-Test-Control': 'fixture' } });
    assert.equal(response.status(), 200);
    return response.json();
  };
  const shot = name => page.screenshot({ path: path.join(output, name + '.png'), fullPage: true });
  const acceptPolicies = async () => {
    if (await page.locator('[data-policy-checkbox]').isVisible()) {
      await page.waitForFunction(() => !document.querySelector('[data-policy-checkbox]')?.disabled);
      await page.locator('[data-policy-checkbox]').check();
      await page.locator('[data-policy-submit]').click();
      await page.locator('[data-console-policy-gate]').waitFor({ state: 'hidden' });
    }
  };
  const login = async id => {
    await page.goto(base + '/login');
    await page.locator('#username').fill('checkout-demo-' + id);
    await page.locator('#password').fill('Test-only-login-123!');
    await page.locator('#btnLoginPage').click();
    await page.waitForURL(url => !url.pathname.endsWith('/login'));
    await acceptPolicies();
  };
  const success = () => page.locator('.swal2-title').filter({ hasText: 'Thành công' }).waitFor({ state: 'visible' });
  try {
    await login(9);
    const before = await state();
    await page.goto(base + '/customer/history/hosting/dashboard/9001');
    await acceptPolicies();
    await page.locator('#text-disk').filter({ hasText: '12.00 MB' }).waitFor();
    assert.match(await page.locator('#text-bandwidth').innerText(), /Chưa có dữ liệu/);
    assert.equal((await state()).calls, before.calls, 'Loading Hosting page must not create a cPanel session');
    assert.doesNotMatch(await page.locator('body').innerText(), /Warning:|Fatal error:|NaN/);
    pass('Hosting renders partial metrics cleanly and does not create cPanel sessions on load');
    for (const width of [1440, 768, 390]) {
      await page.setViewportSize({ width, height: width === 390 ? 844 : 1000 });
      await shot('hosting-' + width);
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1), false, 'Hosting overflow at ' + width);
    }
    pass('Hosting has no horizontal overflow on desktop, tablet and mobile');
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.locator('[data-bs-target="#cronModal"]').click();
    await page.locator('#cronUrl').fill('https://example.invalid/task?name=a&value=b');
    await page.locator('#cronMinute').fill('5');
    const cronRequest = page.waitForRequest(request => request.url().endsWith('/model/action/hosting') && request.postData()?.includes('action=10'));
    await page.locator('button[onclick="performAction(9001, 10)"]').click();
    const sentCron = new URLSearchParams((await cronRequest).postData());
    assert.equal(sentCron.get('cronLink'), 'https://example.invalid/task?name=a&value=b');
    assert.equal(sentCron.get('cronTime'), '5');
    assert(sentCron.get('csrf_token')); assert(sentCron.get('idempotency_key'));
    await success();
    assert.equal((await state()).calls, before.calls + 1);
    pass('Cron modal sends the correct fields, CSRF and persistent idempotency key');
    await Promise.all([page.waitForEvent('load'), page.locator('.swal2-confirm').click()]);
    await page.locator('[data-bs-target="#upgradeModal"]').click();
    await page.locator('#selectedPackage').selectOption('9002');
    await page.locator('button[onclick="performAction(9001, 5)"]').click();
    await success();
    const upgraded = await state();
    assert.equal(upgraded.money, before.money - 20000);
    assert.equal(upgraded.calls, before.calls + 2);
    await shot('hosting-upgrade-success');
    pass('Hosting upgrade completes through UI with exactly one provider call and correct debit');
    await Promise.all([page.waitForEvent('load'), page.locator('.swal2-confirm').click()]);
    const popupEvent = page.waitForEvent('popup');
    await page.locator('button[onclick="openHostingPanel()"]').click();
    const popup = await popupEvent;
    await popup.waitForURL('https://fixture.invalid:2083/session');
    assert.equal((await state()).calls, before.calls + 3);
    await popup.close();
    pass('Explicit cPanel button opens the returned HTTPS session without automatic requests');
    await page.goto(base + '/logout');
    await login(8);
    await page.goto(base + '/cpanel/hosting/history');
    await page.getByText('fixture.invalid', { exact: true }).first().waitFor();
    const adminRequest = page.waitForRequest(request => request.url().endsWith('/model/admin/hosting') && request.postData()?.includes('action=suspended'));
    await page.evaluate(() => Item(9001, 'suspended'));
    const sentAdmin = new URLSearchParams((await adminRequest).postData());
    assert(sentAdmin.get('csrf_token')); assert(sentAdmin.get('idempotency_key'));
    await success();
    await shot('hosting-admin-suspended');
    pass('Admin Hosting action includes CSRF and reaches the shared guarded service');
    await page.locator('.swal2-confirm').click();
    await page.goto(base + '/logout');
    await login(9);
    await page.goto(base + '/customer/history/hosting/dashboard/9001');
    assert(await page.locator('button[onclick="openHostingPanel()"]').isDisabled());
    assert.equal(await page.locator('[data-bs-target="#upgradeModal"]').count(), 0);
    pass('Suspended Hosting cannot open cPanel or upgrade modal');
    assert.deepEqual(errors, []);
    pass('No unhandled JavaScript errors');
  } catch (error) {
    await shot('failure').catch(() => {});
    throw error;
  } finally {
    fs.writeFileSync(path.join(output, 'result.json'), JSON.stringify({ passed, pageErrors: errors }, null, 2));
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
