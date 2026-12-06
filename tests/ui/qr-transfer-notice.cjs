'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { chromium } = require('playwright');
const root = path.resolve(__dirname, '../..');
const output = process.env.VYNX_QR_NOTICE_OUTPUT;
assert(output, 'Set VYNX_QR_NOTICE_OUTPUT to a private fixture output folder');
fs.mkdirSync(output, { recursive: true });
const php = process.env.VYNX_PHP || 'C:/xampp/php/php.exe';
const component = root.replaceAll('\\', '/') + '/frontend/components/commerce-payment.php';
const render = kind => {
  const result = spawnSync(php, ['-n', '-r', `function vynx_payment_new_enabled($db,$method){return true;} function vynx_payment_sepay_enabled($db){return true;} function vynx_url($path){return '/preview'.$path;} $db=null; $order=['public_id'=>str_repeat('a',32),'total'=>78000,'kind'=>'${kind}']; $e=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); require ${JSON.stringify(component)};`], { encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  return result.stdout;
};
const walletSource = fs.readFileSync(path.join(root, 'frontend/pages/billing/index.php'), 'utf8');
const walletFragment = walletSource.match(/<div class="small" data-transfer-wait-notice>[\s\S]*?<\/div>/)[0];
const expectedUrl = "<?= htmlspecialchars(vynx_url('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>";
assert(walletFragment.includes(expectedUrl));
// Only the static notice is extracted; the wallet bootstrap and database are never run.
const wallet = '<div class="alert alert-warning p-3">' + walletFragment.replace(expectedUrl, '/preview/customer/ticket') + '</div>';
assert(!wallet.includes('<?'));
const variants = { wallet, order: render('purchase'), preorder: render('preorder') };
const commerceOrder = fs.readFileSync(path.join(root, 'frontend/components/commerce-order.php'), 'utf8');
assert(commerceOrder.includes("require __DIR__.'/commerce-payment.php'"));
assert(commerceOrder.includes("require __DIR__.'/commerce-preorder-order.php'"));
const css = ['frontend/public/assets/back-end/css/bootstrap.min.css', 'frontend/public/assets/css/commerce.css'].map(file => fs.readFileSync(path.join(root, file), 'utf8')).join('\n');
let checks = 0;
function check(value) { assert(value); checks++; }
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.VYNX_BROWSER || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const [kind, markup] of Object.entries(variants)) {
      const page = await browser.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      await page.route('**/*', route => route.fulfill({ status: 200, contentType: 'text/html', body: '<p>Fixture ticket destination</p>' }));
      for (const theme of ['light', 'dark']) for (const width of [1440, 390, 320]) {
        await page.setViewportSize({ width, height: 960 });
        await page.setContent(`<html data-bs-theme="${theme}"><head><base href="https://qr-notice.invalid/"><style>${css}</style><style>body{padding:16px;background:${theme === 'dark' ? '#18181b' : '#fff'};color:${theme === 'dark' ? '#f4f4f5' : '#25252c'};--foreground:inherit;--muted-foreground:${theme === 'dark' ? '#d4d4d8' : '#52525b'};--border:#888}main{max-width:900px;margin:auto}</style></head><body><main class="commerce">${markup}</main></body></html>`);
        if (kind !== 'wallet') await page.locator('[data-payment-qr]').evaluate(node => node.hidden = false);
        const notice = page.locator('[data-transfer-wait-notice]');
        const text = await notice.innerText();
        check(await notice.isVisible());
        check(text.includes('5–10 phút') && text.includes('15 phút'));
        check(text.includes('kể từ khi chuyển khoản thành công'));
        check(text.includes(kind === 'wallet' ? 'không chuyển khoản lại' : 'không thanh toán lại'));
        check(await notice.locator('a').getAttribute('href') === '/preview/customer/ticket');
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        check(await notice.locator('b,strong').evaluateAll(nodes => nodes.every(node => getComputedStyle(node).display === 'inline')));
        if ((width === 320 && theme === 'light') || (width === 390 && theme === 'dark')) await page.screenshot({ path: path.join(output, `${kind}-${theme}-${width}.png`), fullPage: true });
      }
      await page.locator('[data-transfer-wait-notice] a').click();
      await page.waitForURL('**/preview/customer/ticket');
      check(errors.length === 0);
      await page.close();
    }
    const result = { status: 'PASS', checks, contexts: 3, viewports: [1440, 390, 320], themes: ['light', 'dark'], realDatabaseQueries: 0, paymentRequests: 0, modelCalls: 0, scope: 'isolated component and source-extracted wallet notice; not authenticated production E2E' };
    fs.writeFileSync(path.join(output, 'result.json'), JSON.stringify(result, null, 2));
    console.log(JSON.stringify(result));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
