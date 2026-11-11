const assert = require('node:assert/strict');
const args = Object.fromEntries(process.argv.slice(2).map(value => {
  const at = value.indexOf('='); return [value.slice(0,at),value.slice(at+1)];
}));
const base = args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw new Error('Isolated fixture URL required');
const {chromium} = require(args['--module']);
let phase = 'setup';
(async () => {
  const browser = await chromium.launch({headless:true,channel:'msedge'});
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    page.setDefaultTimeout(20000);
    const pageErrors = [];
    page.on('pageerror', error => pageErrors.push(error.message));
    await page.goto(base+'/login',{waitUntil:'domcontentloaded'});
    const csrf = await page.evaluate(() => window.csrf_token);
    const login = await page.request.post(base+'/model/login',{form:{csrf_token:csrf,username:'checkout-demo-9',password:'Test-only-login-123!'}});
    assert.equal((await login.json()).status,'success','Isolated audit login must succeed');
    await page.goto(base+'/vps?package=1',{waitUntil:'domcontentloaded'});
    const checkbox = page.locator('[data-policy-checkbox]');
    if (await checkbox.isVisible()) {
      await page.waitForFunction(() => !document.querySelector('[data-policy-checkbox]')?.disabled);
      await checkbox.check(); await page.locator('[data-policy-submit]').click();
      await page.locator('[data-console-policy-gate]').waitFor({state:'hidden'});
    }
    await page.locator('#acceptPolicies').check();
    const keys = [];
    let dropped = false;
    let firstResponseError = null;
    await page.route('**/model/order/vps',async route => {
      const form = new URLSearchParams(route.request().postData());
      if (form.get('action')==='quote') return route.continue();
      keys.push(form.get('idempotency_key'));
      if (dropped) return route.continue();
      const cookies = await context.cookies(base);
      const response = await route.fetch({headers:{...(await route.request().allHeaders()),cookie:cookies.map(item=>item.name+'='+item.value).join('; ')}});
      const body = await response.json();
      if (body.status!=='success') {
        firstResponseError = body.msg;
        return route.fulfill({response});
      }
      dropped = true;
      await route.abort('failed');
    });
    await page.evaluate(() => { createOrder(1,1); });
    await page.locator('.swal2-title').filter({hasText:/Lỗi hệ thống|Thất bại/}).waitFor();
    assert.equal(firstResponseError,null,'First fixture purchase rejected: '+firstResponseError);
    phase = 'audit';
    await page.locator('.swal2-confirm').click();
    await page.evaluate(() => { createOrder(1,1); });
    await page.getByRole('heading',{name:'Đăng ký VPS thành công!',exact:true}).waitFor();
    const response = await context.request.get(base+'/__control',{headers:{'X-Vynx-Test-Control':'fixture'}});
    const state = await response.json();
    console.log('AUDIT_EVIDENCE: '+JSON.stringify({case:'lost-success-response',requests:keys.length,keyChanged:keys[0]!==keys[1],providerCalls:state.calls,services:state.services.length,paidInvoices:state.invoices.filter(row=>row.status==='paid').length,money:state.money,pageErrors}));
    assert.equal(state.services.length,1,'A network retry must not buy a second VPS');
    assert.equal(state.calls,1,'A network retry must not call the provider twice');
  } finally { await browser.close(); }
})().catch(error => { console.error((phase==='setup'?'AUDIT_SETUP_INCONCLUSIVE: ':'')+error.message); process.exitCode=phase==='setup'?2:1; });
