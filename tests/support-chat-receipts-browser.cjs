const assert = require('node:assert/strict'), fs = require('node:fs'), path = require('node:path'), os = require('node:os');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const at = arg.indexOf('='); return [arg.slice(0, at), arg.slice(at + 1)]; }));
assert.match(args['--url'] || '', /^http:\/\/127\.0\.0\.1:\d+$/);
const {chromium} = require(args['--module'] || 'playwright');
(async () => {
    const browser = await chromium.launch({headless: true, channel: 'msedge'});
    const out = path.join(os.tmpdir(), 'vynx-support-receipts-20261201'); fs.mkdirSync(out, {recursive: true});
    try {
        const customer = await browser.newContext(), staff = await browser.newContext();
        for (const context of [customer, staff]) await context.route('**/*', route => {
            const url = new URL(route.request().url());
            return url.origin === args['--url'] || ['data:', 'blob:'].includes(url.protocol) ? route.continue() : route.abort();
        });
        const login = async (context, id) => {
            const html = await (await context.request.get(args['--url'] + '/login')).text();
            const csrf = html.match(/var csrf_token = "([^"]+)"/)[1];
            const result = await (await context.request.post(args['--url'] + '/model/login', {form: {csrf_token: csrf, username: 'support-demo-' + id, password: 'Test-only-login-123!'}})).json();
            assert.equal(result.status, 'success');
        };
        await login(customer, 3); await login(staff, 8);
        const page = await customer.newPage(), admin = await staff.newPage(), errors = [];
        for (const p of [page, admin]) p.on('pageerror', error => errors.push(error.message));
        await page.goto(args['--url'] + '/console');
        await page.locator('[data-support-chat-open]').first().click();
        await page.locator('[data-support-chat-composer] textarea').fill('Kiểm thử trạng thái tin nhắn');
        await page.locator('[data-support-chat-composer] button').click();
        const receipt = page.locator('.landing-support-message-receipt').first();
        await receipt.waitFor(); assert.equal(await receipt.textContent(), 'Đã gửi');
        const control = await (await customer.request.get(args['--url'] + '/__control', {headers: {'X-Vynx-Test-Control': 'fixture'}})).json();
        const ticket = control.tickets.find(ticket => Number(ticket.user_id) === 3 && ticket.channel === 'landing_chat');
        assert(ticket);
        // A deliberately unfocused staff page may receive but must not claim a read.
        await admin.addInitScript(() => { document.hasFocus = () => false; });
        await admin.goto(args['--url'] + '/cpanel/ticket/view/' + ticket.id);
        await page.bringToFront();
        await assertEventually(async () => (await receipt.textContent()) === 'Đã nhận');
        await admin.evaluate(() => { document.hasFocus = () => true; window.dispatchEvent(new Event('focus')); });
        await admin.bringToFront();
        await admin.locator('.ticket-message.is-peer').last().scrollIntoViewIfNeeded();
        await assertEventually(async () => (await receipt.textContent()) === 'Đã xem');
        await admin.locator('#tk_reply').fill('Nhân viên đang nhập phản hồi');
        await page.bringToFront();
        await assertEventually(async () => await page.locator('[data-support-chat-typing] > span').isVisible());
        assert.equal(await page.locator('[data-support-chat-notice]').isVisible(), false);

        for (const theme of ['light', 'dark']) {
            await page.evaluate(theme => window.VynxTheme.apply(theme, false), theme);
            for (const width of [1440, 768, 390, 320]) {
                await page.setViewportSize({width, height: 844});
                await page.waitForTimeout(250);
                const fits = await page.locator('.landing-support-chat-dialog').evaluate(el => {
                    const box = el.getBoundingClientRect();
                    const typing = el.querySelector('[data-support-chat-typing]').getBoundingClientRect();
                    const input = el.querySelector('[data-support-chat-composer]').getBoundingClientRect();
                    return box.left >= -1 && box.right <= innerWidth + 1 && el.scrollWidth <= el.clientWidth + 1 && typing.bottom <= input.top + 1;
                });
                assert(fits, theme + ' ' + width);
                if (width === 390 || width === 1440) await page.locator('.landing-support-chat-dialog').screenshot({path: path.join(out, `${theme}-${width}.png`)});
            }
        }
        await admin.bringToFront();
        await admin.locator('#tk_reply').fill('Nhân viên đã trả lời');
        await admin.locator('#ticketSendButton').click();
        await admin.locator('.ticket-message.is-own .ticket-message-receipt').last().waitFor();
        await page.bringToFront();
        await assertEventually(async () => (await admin.locator('.ticket-message.is-own .ticket-message-receipt').last().textContent()) === 'Đã xem');
        await page.locator('[data-support-chat-close]').last().click();
        await page.locator('[data-support-chat-end]').click();
        await assertEventually(async () => (await page.locator('[data-support-chat]').getAttribute('hidden')) !== null);
        assert.deepEqual(errors, []);
        console.log('PASS: separate browsers confirm sent/received/seen, human typing, reply acknowledgements, 320–1440px light/dark; ' + out);
    } finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });

async function assertEventually(predicate) {
    const until = Date.now() + 20000;
    do { if (await predicate()) return; await new Promise(resolve => setTimeout(resolve, 200)); } while (Date.now() < until);
    assert.fail('Timed out waiting for chat state');
}
