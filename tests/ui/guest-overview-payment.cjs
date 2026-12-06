// Kiểm thử local: trạng thái thanh toán dùng phản hồi giả, không bật ví/SePay hoặc tạo đơn.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { chromium } = require('playwright');

const base = process.env.VYNX_UI_BASE || 'http://localhost/vynx_v1.1.0';
assert(['localhost', '127.0.0.1'].includes(new URL(base).hostname), 'Chỉ chạy trên local');
const root = path.resolve(__dirname, '../..');
const output = process.env.VYNX_UI_OUTPUT;
assert(output && process.env.VYNX_UI_CREDENTIAL, 'Cần thư mục kết quả và file tài khoản local');
fs.mkdirSync(output, { recursive: true });
const report = { checks: [], errors: [], assets: [] };
const check = (name, value) => { report.checks.push({ name, pass: !!value }); assert(value, name); };
const php = spawnSync(process.env.VYNX_PHP || 'C:/xampp/php/php.exe', ['-r', `
function vynx_payment_new_enabled($db,$method){return true;}
function vynx_payment_sepay_enabled($db){return true;}
function vynx_url($path){return $path;}
$db=null;$order=['public_id'=>str_repeat('a',32),'total'=>78000];
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
require ${JSON.stringify(root.replaceAll('\\', '/') + '/frontend/components/commerce-payment.php')};
`], { encoding: 'utf8' });
assert.equal(php.status, 0, 'Render payment component');
const paymentMarkup = php.stdout;

(async () => {
    const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
    try {
        const guest = await browser.newContext({ viewport: { width: 1440, height: 960 } });
        const page = await guest.newPage();
        page.on('pageerror', error => report.errors.push(error.message));
        page.on('response', response => {
            if (response.url().startsWith(base + '/assets/') && response.status() >= 400) report.assets.push(response.url());
        });
        await page.goto(base + '/home?tab=hosting', { waitUntil: 'domcontentloaded' });
        check('Khách mở Console không bị buộc đăng nhập', !page.url().includes('/login'));
        check('Console khách không có popup hoặc bộ đếm chính sách', !/data-console-policy-gate|console-legal-consent\.(?:js|css)/.test(await page.content()));
        const hosting = await page.locator('a[href*="/hosting/"]').first().getAttribute('href');
        const vps = await page.locator('a[href*="/vps?package="]').first().getAttribute('href');
        check('Catalog có Hosting và VPS', hosting && vps);
        check('Không hiện số dư riêng cho khách', !(await page.locator('.pc-header').innerText()).includes('Ví của bạn'));
        check('Sidebar phân biệt khu vực cần đăng nhập', await page.locator('.pc-sidebar [aria-label="Cần đăng nhập"]').count() >= 4);
        for (const link of [hosting, vps]) {
            await page.goto(new URL(link, base).href, { waitUntil: 'domcontentloaded' });
            check('Khách xem cấu hình ' + link, !page.url().includes('/login') && await page.locator('[data-guest-purchase]').count() === 1);
            check('Không mở hộp thanh toán cho khách ' + link, await page.locator('[data-commerce-product]').count() === 0);
            check('Không có lỗi PHP trang cấu hình ' + link, !/Warning:|Fatal error|Parse error/.test(await page.content()));
            const subtotal = await page.locator('#summarySubtotal').innerText();
            await page.locator('.payment-cycle').last().click();
            check('Khách đổi chu kỳ xem giá ' + link, await page.locator('#summarySubtotal').innerText() !== subtotal);
            await page.addStyleTag({ content: '* { transition: none !important; animation: none !important; }' });
            for (const theme of ['light', 'dark']) {
                await page.evaluate(theme => window.VynxTheme.apply(theme, true), theme);
                await page.emulateMedia({ reducedMotion: 'reduce' });
                await page.waitForFunction(() => {
                    const swatch=document.createElement('span');swatch.style.background='var(--card)';document.body.append(swatch);
                    const stable=getComputedStyle(document.querySelector('.payment-cycle')).backgroundColor===getComputedStyle(swatch).backgroundColor;
                    swatch.remove();return stable;
                }, null, { timeout:5000 });
                const contrast = await page.locator('.payment-cycle').first().evaluate(node => {
                    const title = node.querySelector('.cycle-title,h6');
                    const rgb = text => {
                        const context = document.createElement('canvas').getContext('2d');
                        context.fillStyle = text; context.fillRect(0,0,1,1);
                        return [...context.getImageData(0,0,1,1).data].slice(0,3);
                    };
                    const luminance = text => rgb(text).map(v => v / 255).map(v => v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4).reduce((sum, v, i) => sum + v * [.2126, .7152, .0722][i], 0);
                    let surface=node;
                    while(surface.parentElement && getComputedStyle(surface).backgroundColor === 'rgba(0, 0, 0, 0)')surface=surface.parentElement;
                    const color=getComputedStyle(title).color, background=getComputedStyle(surface).backgroundColor;
                    const a = luminance(color), b = luminance(background);
                    return { ratio:(Math.max(a, b) + .05) / (Math.min(a, b) + .05), color, background };
                });
                (report.contrast ||= []).push({ link, theme, ...contrast });
                check(`Nhãn chu kỳ ${theme} đủ tương phản ` + link, contrast.ratio >= 4.5);
            }
            await page.setViewportSize({ width: 390, height: 844 });
            await page.screenshot({ path: path.join(output, link.includes('/hosting/') ? 'guest-hosting-mobile.png' : 'guest-vps-mobile.png'), fullPage: true, animations: 'disabled' });
            check('Cấu hình khách không tràn ngang ' + link, await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2));
            await page.setViewportSize({ width: 1440, height: 960 });
        }
        const privateRoutes = ['/forum', '/forum/post/1', '/deposit', '/deposit-bank', '/customer/payments', '/customer/orders', '/customer/orders/' + 'a'.repeat(32), '/customer/affiliate', '/customer/profile', '/customer/balance', '/customer/invoice', '/customer/history/vps', '/customer/history/hosting', '/customer/history/cronjob', '/customer/history/vps/dashboard/1', '/customer/history/hosting/dashboard/1', '/customer/history/cronjob/dashboard/1'];
        for (const route of privateRoutes) {
            const response = await guest.request.get(base + route);
            const body = await response.text();
            const legacyRedirect = body.trim() === '<script>location.href="' + new URL(base).pathname + '/login";</script>';
            check('Chặn khách: ' + route, new URL(response.url()).pathname.endsWith('/login') || legacyRedirect);
        }
        for (const action of ['purchase_checkout', 'pay_wallet', 'pay_qr', 'payment_status', 'preorder_create']) {
            const response = await guest.request.post(base + '/model/commerce', { form: { action, user_id: '333', public_id: 'a'.repeat(32), csrf_token: 'forged' } });
            check('API yêu cầu phiên thật: ' + action, response.status() === 401 && (await response.json()).status === 'error');
        }
        for (const endpoint of ['/model/order/vps', '/model/order/hosting']) {
            const response = await guest.request.post(base + endpoint, { form: { id: '1', action: 'buy', csrf_token: 'forged' } });
            check('Luồng cũ không cho khách mua: ' + endpoint, (await response.json()).status === 'error');
        }
        await guest.close();

        const admin = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
        const loginHtml = await (await admin.request.get(base + '/login')).text();
        const token = JSON.parse(loginHtml.match(/\bvar\s+csrf_token\s*=\s*("(?:[^"\\]|\\.)*")/)[1]);
        let password = fs.readFileSync(process.env.VYNX_UI_CREDENTIAL, 'utf8').match(/^Password:\s*(.+)$/m)[1].trim();
        const login = await admin.request.post(base + '/model/login', { form: { username: 'meowadmin', password, csrf_token: token }, headers: { Origin: new URL(base).origin, Referer: base + '/login' } });
        password = null;
        check('Đăng nhập admin local', (await login.json()).status === 'success');
        const dashboard = await admin.newPage();
        dashboard.on('pageerror', error => report.errors.push(error.message));
        await dashboard.goto(base + '/cpanel/home', { waitUntil: 'domcontentloaded' });
        await dashboard.locator('.presentation-dashboard').waitFor();
        await dashboard.evaluate(() => document.fonts.ready);
        await dashboard.waitForFunction(() => ['ready','error'].includes(document.querySelector('#server-metrics').dataset.state), null, { timeout: 15000 });
        report.serverMetrics = await dashboard.locator('#server-metrics').getAttribute('data-state');
        const originalMetrics = await dashboard.locator('[data-demo-metric]').allTextContents();
        for (const theme of ['light', 'dark']) {
            await dashboard.evaluate(theme => window.VynxTheme.apply(theme, true), theme);
            check(`Biểu đồ ${theme} dùng màu chủ đạo Vynx`, await dashboard.evaluate(() => {
                const swatch=document.createElement('span');swatch.style.background='var(--primary)';document.body.append(swatch);
                const matches=getComputedStyle(document.querySelector('.vynx-sales-bars span')).backgroundColor===getComputedStyle(swatch).backgroundColor;
                swatch.remove();return matches;
            }));
            for (const [name, width, height] of [['desktop', 1440, 1000], ['tablet', 900, 1100], ['mobile', 390, 844]]) {
                await dashboard.setViewportSize({ width, height });
                await dashboard.screenshot({ path: path.join(output, `overview-${theme}-${name}.png`), fullPage: true, animations: 'disabled' });
                check(`Dashboard ${theme} ${name} không tràn ngang`, await dashboard.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2));
                check(`Dashboard ${theme} ${name} giữ số liệu`, JSON.stringify(await dashboard.locator('[data-demo-metric]').allTextContents()) === JSON.stringify(originalMetrics));
                check(`Biểu đồ ${theme} ${name} có cột dữ liệu`, await dashboard.locator('.vynx-sales-bars span').evaluateAll(bars => bars.some(bar => bar.getBoundingClientRect().height > 0)));
            }
        }
        report.dashboardMetrics = originalMetrics.length;
        for (const route of ['/home', hosting.replace(new URL(base).pathname, ''), vps.replace(new URL(base).pathname, ''), '/customer/orders', '/customer/payments', '/customer/affiliate', '/cpanel/orders']) {
            const response = await admin.request.get(base + route);
            const html=await response.text();
            check('Giữ truy cập đã đăng nhập: ' + route, response.status() === 200 && !response.url().includes('/login') && !/Warning:|Fatal error|Parse error/.test(html));
            check('Không khôi phục popup chính sách: ' + route, !/data-console-policy-gate|console-legal-consent\.(?:js|css)/.test(html));
        }
        await dashboard.goto(base+'/customer/profile', { waitUntil:'domcontentloaded' });
        await dashboard.evaluate(() => { window.consolePolicyNavigationSentinel='no-reload'; });
        await dashboard.evaluate(() => window.VynxAccount.navigate(window.vynxUrl('/customer/security')));
        await dashboard.waitForURL('**/customer/security');
        check('Chuyển trang tài khoản không tải lại khung Console', await dashboard.evaluate(() => window.consolePolicyNavigationSentinel==='no-reload'));
        check('Chuyển trang không dựng lại popup chính sách', await dashboard.locator('[data-console-policy-gate]').count()===0);
        const orderPage = await admin.newPage();
        orderPage.on('pageerror', error => report.errors.push(error.message));
        await orderPage.goto(base + '/customer/orders', { waitUntil: 'domcontentloaded' });
        const orderLink = await orderPage.locator('a.commerce-order-row').first().getAttribute('href');
        await admin.route(base + '/model/commerce', route => {
            const input = new URLSearchParams(route.request().postData());
            assert.equal(input.get('action'), 'payment_status', 'Không gửi yêu cầu thu tiền từ khung trang thật');
            return route.fulfill({ json: { status: 'success', data: {
                public_id: orderLink.split('/').at(-1), order_status: 'pending', payment_status: 'unpaid', fulfillment_status: 'not_started', total: 78000, due_amount: 78000, can_pay: true,
                accepting_methods: { wallet: true, sepay: true }, expires_at: '2099-01-01 00:00:00', preorder: null,
                payments: [{ method: 'sepay', status: 'pending', amount: 78000, reference: 'ORDERTESTLOCALONLY', bank_gateway: 'TEST', bank_account: '0000000000', expires_at: '2099-01-01 00:00:00', qr_url: base + '/assets/images/qr-scan.png' }],
            } } });
        });
        await orderPage.goto(new URL(orderLink, base).href, { waitUntil: 'domcontentloaded' });
        await orderPage.waitForFunction(() => document.querySelector('[data-payment]')?.dataset.paymentView === 'qr');
        check('Khung Order thật chỉ hiện QR đang chờ', await orderPage.locator('[data-payment-form]').isHidden() && await orderPage.locator('[data-payment-qr]').isVisible());
        for (const theme of ['light', 'dark']) {
            await orderPage.evaluate(theme => window.VynxTheme.apply(theme, true), theme);
            for (const [name, width, height] of [['desktop',1440,1000],['mobile',390,844]]) {
                await orderPage.setViewportSize({ width, height });
                await orderPage.screenshot({ path: path.join(output, `console-payment-fixture-${theme}-${name}.png`), fullPage: true, animations: 'disabled' });
                check(`Khung Order ${theme} ${name} không tràn ngang`, await orderPage.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2));
            }
        }
        await admin.close();

        const fixture = await browser.newContext({ viewport: { width: 1180, height: 900 } });
        const fixturePage = await fixture.newPage();
        fixturePage.on('pageerror', error => report.errors.push(error.message));
        const initial = { public_id: 'a'.repeat(32), order_status: 'pending', payment_status: 'unpaid', fulfillment_status: 'not_started', total: 78000, due_amount: 78000, can_pay: true, accepting_methods: { wallet: true, sepay: true }, expires_at: '2099-01-01 00:00:00', payments: [], preorder: null };
        let state = structuredClone(initial), failStatus = false, failPayment = false;
        const calls = [];
        const qrPayment = { method: 'sepay', status: 'pending', qr_url: base + '/assets/images/qr-scan.png', reference: 'ORDERTESTLOCALONLY', bank_gateway: 'TEST', bank_account: '0000000000', amount: 78000, expires_at: '2099-01-01 00:00:00' };
        await fixture.route(base + '/__payment-test-api', async route => {
            const input = Object.fromEntries(new URLSearchParams(route.request().postData())); calls.push(input);
            if (input.action === 'payment_status' && failStatus || input.action !== 'payment_status' && failPayment) return route.abort('failed');
            if (input.action === 'pay_qr') state.payments = [qrPayment];
            if (input.action === 'pay_wallet') state = { ...state, payment_status: 'paid' };
            return route.fulfill({ json: { status: 'success', data: state } });
        });
        await fixture.route(base + '/__payment-fixture**', route => route.fulfill({ contentType: 'text/html', body: `<!doctype html><html data-theme="light"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="${base}/assets/css/vynx-shadcn.css"><link rel="stylesheet" href="${base}/assets/css/commerce.css"><body style="margin:0;padding:20px"><main class="commerce" style="max-width:900px;margin:auto" data-commerce data-token="fixture-only" data-endpoint="${base}/__payment-test-api"><span data-order-payment></span><span data-order-fulfillment></span>${paymentMarkup}</main><script src="${base}/assets/js/commerce-payment.js"></script></body></html>` }));
        const load = async (changes = {}, query = '') => {
            state = { ...structuredClone(initial), ...changes }; failStatus = false; failPayment = false;
            await fixturePage.goto(base + '/__payment-fixture' + query);
            await fixturePage.waitForFunction(() => document.querySelector('[data-payment]').dataset.paymentView);
        };
        await load({}, '?method=sepay');
        check('Phương thức URL chỉ chọn radio, không tự thu tiền', await fixturePage.locator('[value="sepay"]').isChecked() && calls.every(c => c.action === 'payment_status'));
        await fixturePage.locator('[name="payment_confirm"]').check();
        await fixturePage.locator('[data-payment-form] button').click();
        await fixturePage.locator('[data-payment-qr]').waitFor({ state: 'visible' });
        check('Tạo QR xong không lặp form chọn phương thức', await fixturePage.locator('[data-payment-form]').isHidden());
        check('Một yêu cầu tạo QR', calls.filter(c => c.action === 'pay_qr').length === 1);
        await fixturePage.locator('[data-payment-refresh]').click();
        check('Kiểm tra lại không tạo giao dịch mới', calls.filter(c => c.action === 'pay_qr').length === 1);
        await fixturePage.locator('[data-payment-form]').dispatchEvent('submit');
        check('Form ẩn không gửi thêm phương thức thanh toán', calls.filter(c => c.action !== 'payment_status').length === 1);
        await fixturePage.evaluate(() => Object.defineProperty(navigator, 'clipboard', { value: { writeText: async value => { window.copiedReference = value; } }, configurable: true }));
        await fixturePage.locator('[data-copy-reference]').click();
        check('Sao chép đúng nội dung chuyển khoản', await fixturePage.evaluate(() => window.copiedReference === 'ORDERTESTLOCALONLY'));
        for (const theme of ['light', 'dark']) {
            await fixturePage.locator('html').evaluate((node, theme) => node.dataset.theme = theme, theme);
            for (const [name, width, height] of [['desktop', 1180, 900], ['mobile', 390, 844]]) {
                await fixturePage.setViewportSize({ width, height });
                await fixturePage.screenshot({ path: path.join(output, `payment-${theme}-${name}.png`), fullPage: true });
                check(`QR ${theme} ${name} không tràn ngang`, await fixturePage.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2));
            }
        }
        const cases = [
            ['QR đang chờ', { payments: [qrPayment] }, 'qr'],
            ['QR đang chờ dù tạm dừng giao dịch mới', { payments: [qrPayment], accepting_methods: { wallet: false, sepay: false } }, 'qr'],
            ['Đã trả đủ', { payment_status: 'paid', payments: [qrPayment] }, 'paid'],
            ['Cần đối soát', { payments: [{ ...qrPayment, status: 'review' }] }, 'review'],
            ['Đã hủy', { order_status: 'cancelled', payments: [qrPayment] }, 'closed'],
            ['Đơn hết hạn', { expires_at: '2020-01-01 00:00:00', payments: [qrPayment] }, 'closed'],
            ['Đã cọc, chờ hàng', { payment_status: 'partial', can_pay: false, preorder: { status: 'waiting_stock' } }, 'waiting'],
            ['Đủ hàng, trả phần còn lại', { payment_status: 'partial', due_amount: 39000, preorder: { status: 'ready' } }, 'choose'],
            ['Đã cọc, đang chuyển khoản phần còn lại', { payment_status: 'partial', due_amount: 39000, preorder: { status: 'ready' }, payments: [qrPayment] }, 'qr'],
            ['Tạm ngưng thanh toán', { accepting_methods: { wallet: false, sepay: false } }, 'waiting'],
            ['Thiếu trạng thái cho phép thanh toán', { accepting_methods: undefined }, 'waiting'],
        ];
        for (const [name, changes, expected] of cases) {
            await load(changes);
            check(name, await fixturePage.locator('[data-payment]').getAttribute('data-payment-view') === expected);
            check(name + ': form không hiện sai', await fixturePage.locator('[data-payment-form]').isVisible() === (expected === 'choose'));
        }
        await load({ accepting_methods: { wallet: false, sepay: true } });
        check('Không chọn ví khi backend khóa ví', await fixturePage.locator('[value="wallet"]').isDisabled() && await fixturePage.locator('[value="sepay"]').isChecked());
        failStatus = true;
        await fixturePage.locator('[data-payment-refresh]').click();
        await fixturePage.waitForFunction(() => document.querySelector('[data-payment-result]').textContent.includes('Chưa kiểm tra được'));
        check('Mất kết nối không cho thu tiền khi chưa rõ trạng thái', await fixturePage.locator('[data-payment-form]').isHidden());
        await load();
        failPayment = true;
        await fixturePage.locator('[name="payment_confirm"]').check();
        await fixturePage.locator('[data-payment-form] button').click();
        await fixturePage.waitForFunction(() => document.querySelector('[data-payment-result]').textContent.includes('Kiểm tra trạng thái trước'));
        check('Lỗi gửi thanh toán yêu cầu kiểm tra lại trước', await fixturePage.locator('[data-payment-form]').isHidden());
        const key = calls.filter(c => c.action === 'pay_wallet').at(-1).payment_key;
        failStatus = false; failPayment = false;
        await fixturePage.locator('[data-payment-refresh]').click();
        await fixturePage.locator('[data-payment-form]').waitFor({ state: 'visible' });
        await fixturePage.locator('[data-payment-form] button').click();
        await fixturePage.waitForFunction(() => document.querySelector('[data-payment]').dataset.paymentView === 'paid');
        check('Retry giữ idempotency key, không tạo lần trả mới', calls.filter(c => c.action === 'pay_wallet').at(-1).payment_key === key);
        await fixture.close();
        check('Không lỗi JavaScript trên trang thật hoặc fixture', report.errors.length === 0);
        check('Không thiếu asset nội bộ', report.assets.length === 0);
        report.passed = true;
    } catch (error) {
        report.failure = error.message; process.exitCode = 1;
    } finally {
        await browser.close();
        fs.writeFileSync(path.join(output, 'verification.json'), JSON.stringify(report, null, 2));
        console.log(JSON.stringify({ passed: !!report.passed, checks: report.checks.length, failure: report.failure, errors: report.errors, assets: report.assets }));
    }
})();
