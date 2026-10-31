const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {
  const index = arg.indexOf('=');
  return [arg.slice(0, index), arg.slice(index + 1)];
}));
const base = args['--url'];
const demo = args['--demo'] === 'true';
const packageId = demo ? 900001 : 1;
const price = demo ? 33000 : 11000;
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw new Error('Use only the isolated loopback test URL');
const { chromium } = require(args['--module'] || 'playwright');
const output = path.resolve(args['--out'] || path.join(require('node:os').tmpdir(), 'vynx-checkout-browser'));
fs.mkdirSync(output, { recursive: true });

(async () => {
  const browser = await chromium.launch({ headless: true, ...(args['--channel'] ? { channel: args['--channel'] } : {}) });
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const page = await context.newPage();
  const errors = [];
  const navigation = [];
  page.on('response', async response => {
    const url = new URL(response.url());
    if (url.origin !== base || !/login|logout|\/home$|\/vps$/.test(url.pathname)) return;
    const headers = await response.allHeaders();
    navigation.push({ path: url.pathname, status: response.status(), setsCookie: Boolean(headers['set-cookie']) });
  });
  page.on('pageerror', error => errors.push(error.message));
  page.setDefaultTimeout(20000);
  const report = [];
  const pass = label => { report.push(label); console.log('PASS: ' + label); };
  const control = async scenario => {
    const options = { headers: { 'X-Vynx-Test-Control': 'fixture' } };
    const response = scenario
      ? await context.request.post(base + '/__control', { ...options, form: { scenario } })
      : await context.request.get(base + '/__control', options);
    assert.equal(response.status(), 200);
    return response.json();
  };
  const shot = async name => page.screenshot({ path: path.join(output, name + '.png'), fullPage: true });
  const title = text => page.locator('.swal2-title').filter({ hasText: text }).waitFor({ state: 'visible' });
  const acceptFixturePolicies = async () => {
    const checkbox = page.locator('[data-policy-checkbox]');
    if (await checkbox.isVisible()) {
      await page.waitForFunction(() => !document.querySelector('[data-policy-checkbox]')?.disabled);
      await checkbox.check();
      await page.locator('[data-policy-submit]').click();
      await page.locator('[data-console-policy-gate]').waitFor({ state: 'hidden' });
    }
  };
  const buyFromUI = async () => {
    await page.goto(base + '/vps?package=' + packageId, { waitUntil: 'domcontentloaded' });
    await acceptFixturePolicies();
    await page.locator('#acceptPolicies').check();
    if (demo) await page.locator('#acceptDemo').check();
    await page.locator('button[onclick^="confirmAction("]').click();
    await title('Xác Nhận Mua VPS!');
    await page.locator('.swal2-confirm').click();
  };
  try {
    await page.goto(base + '/login', { waitUntil: 'domcontentloaded' });
    await page.locator('#username').fill('checkout-demo-9');
    await page.locator('#password').fill('Test-only-login-123!');
    const loginResponse = page.waitForResponse(response => response.url() === base + '/model/login');
    await page.locator('#btnLoginPage').click();
    assert.equal((await (await loginResponse).json()).status, 'success');
    await page.waitForURL('**/vps?package=' + packageId);
    await acceptFixturePolicies();
    pass('Trình duyệt đăng nhập bằng tài khoản giả, phiên và CSRF hoạt động');
    const initial = await control();
    assert.equal(initial.services.length, 0, 'Use a fixture without existing VPS');
    await shot('01-order-desktop');
    await buyFromUI();
    await title('Đăng ký VPS thành công!');
    await shot('02-buy-success');
    let state = await control();
    assert.equal(state.money, initial.money - price); assert.equal(state.calls, initial.calls + (demo ? 0 : 1)); assert.equal(state.services.length, 1);
    assert.equal(state.invoices[0].status, 'paid');
    pass('Bấm mua qua giao diện: popup thành công, số dư và hóa đơn đúng');
    await page.getByRole('button', { name: 'Xem lịch sử', exact: true }).click();
    await page.waitForURL('**/customer/history/vps');
    await page.getByText(state.services[0].ip_address, { exact: true }).waitFor();
    await shot('03-history-desktop');
    pass('Nút xem lịch sử dẫn đúng trang, hiển thị VPS vừa mua');
    await page.goto(base + '/customer/history/vps/dashboard/' + state.services[0].id, { waitUntil: 'domcontentloaded' });
    await page.locator('[data-bs-target="#renewModal"]').click();
    await page.locator('#renew_cycle').selectOption('1');
    const oldEnd = Number(state.services[0].end_date);
    await page.getByRole('button', { name: 'Gia hạn ngay', exact: true }).click();
    await title('Xác nhận gia hạn'); await page.locator('.swal2-confirm').click();
    await title('Thành công');
    state = await control(); assert.equal(state.money, initial.money - price * 2); assert.equal(Number(state.services[0].end_date), oldEnd + 30 * 86400);
    await shot('04-renew-success');
    pass('Gia hạn qua modal: đúng số tiền, thời hạn và popup thành công');
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('domcontentloaded');
    await page.locator('[data-bs-target="#upgradeModal"]').click();
    await page.locator('#up_cpu').fill('1'); await page.locator('#up_ram').fill('1'); await page.locator('#up_disk').fill('10');
    await page.getByRole('button', { name: 'Thanh toán & Nâng cấp', exact: true }).click();
    await title('Xác nhận nâng cấp'); await page.locator('.swal2-confirm').click();
    await title('Thành công');
    state = await control(); assert.equal(Number(state.services[0].cpu), 1); assert.equal(Number(state.services[0].ram), 1); assert.equal(Number(state.services[0].disk), 10);
    const paid = state.invoices.filter(invoice => invoice.status === 'paid').reduce((total, invoice) => total + Number(invoice.amount), 0);
    assert.equal(state.money, initial.money - paid);
    await shot('05-upgrade-success');
    pass('Nâng cấp qua modal: tài nguyên và tổng số dư khớp hóa đơn');
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('domcontentloaded');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(base + '/vps?package=' + packageId, { waitUntil: 'domcontentloaded' });
    await shot('06-order-mobile');
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
    assert.equal(overflow, false, 'Order page has horizontal overflow');
    pass('Trang đặt VPS trên màn hình 390px không tràn ngang');
    if (!demo) {
    await control('rejected');
    const beforeRejected = await control();
    await buyFromUI(); await title('Thất bại');
    state = await control(); assert.equal(state.money, beforeRejected.money); assert.equal(state.services.length, 1);
    assert.equal(state.invoices.at(-1).status, 'cancelled');
    await shot('07-provider-rejected-mobile');
    pass('API từ chối: giao diện báo lỗi, hoàn tiền, không tạo VPS');
    await page.locator('.swal2-confirm').click();
    await control('timeout');
    const beforeTimeout = await control();
    await buyFromUI(); await title('Thất bại');
    state = await control(); assert.equal(state.money, beforeTimeout.money - 11000); assert.equal(state.services.length, 1);
    assert.equal(state.invoices.at(-1).status, 'unpaid'); assert(state.operations.some(operation => operation.status === 'review'));
    await shot('08-timeout-review-mobile');
    pass('Timeout: giao diện báo chờ đối soát, giữ tiền và không báo thành công giả');
    await page.locator('.swal2-confirm').click();
    await control('success');
    const beforeRetry = await control();
    await buyFromUI(); await title('Thất bại');
    state = await control(); assert.equal(state.money, beforeRetry.money); assert.equal(state.calls, beforeRetry.calls);
    pass('Bấm mua lại sau timeout không trừ tiền hay gọi nhà cung cấp lần hai');
    } else {
      assert(await page.locator('#acceptDemo').isVisible());
      await page.goto(base + '/customer/history/vps/dashboard/' + state.services[0].id, { waitUntil: 'domcontentloaded' });
      await shot('07-demo-dashboard-mobile');
      assert(await page.getByText('chưa có máy chủ hoặc kết nối SSH/RDP thật', { exact: false }).count() > 0);
      pass('Cảnh báo mô phỏng hiển thị rõ trên giao diện mobile');
    }
    assert.deepEqual(errors, []);
    pass('Không có lỗi JavaScript chưa xử lý trong các luồng đã chạy');
  } catch (error) {
    await shot('failure').catch(() => {});
    throw error;
  } finally {
    fs.writeFileSync(path.join(output, 'result.json'), JSON.stringify({ passed: report, pageErrors: errors, navigation }, null, 2));
    await browser.close();
  }
  console.log('Ảnh kiểm tra: ' + output);
})().catch(error => { console.error(error); process.exitCode = 1; });
