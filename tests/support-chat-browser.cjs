const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

// Chỉ chạy với bộ thử support-chat local đã được khởi động riêng.
// node tests/support-chat-browser.cjs --url=http://127.0.0.1:18999/ --module=C:/path/to/playwright
const args = Object.fromEntries(process.argv.slice(2).map(argument => {
    const index = argument.indexOf('=');
    if (index < 1) throw new Error('Expected --name=value arguments');
    return [argument.slice(0, index), argument.slice(index + 1)];
}));
if (!args['--url']) {
    console.log('Usage: node tests/support-chat-browser.cjs --url=http://127.0.0.1:PORT/fixture-path [--module=PLAYWRIGHT_PATH] [--channel=msedge]');
    process.exit(0);
}
const fixture = new URL(args['--url']);
if (fixture.protocol !== 'http:' || fixture.hostname !== '127.0.0.1' || !fixture.port || fixture.username || fixture.password) {
    throw new Error('Only an explicit isolated http://127.0.0.1:PORT fixture URL is allowed');
}
const { chromium } = require(args['--module'] || 'playwright');
const output = args['--out'] ? path.resolve(args['--out']) : path.join(os.tmpdir(), 'vynx-support-chat-browser');

(async () => {
    fs.mkdirSync(output, { recursive: true });
    const browser = await chromium.launch({ headless: true, channel: args['--channel'] || 'msedge' });
    try {
        const context = await browser.newContext();
        const health = await context.request.get(new URL('/__health', fixture.origin).href);
        assert.equal(await health.text(), 'support-chat-fixture', 'Never send test messages to a non-fixture site');
        const page = await context.newPage();
        page.setDefaultTimeout(60000);
        const errors = [];
        const requests = [];
        page.on('pageerror', error => errors.push(error.message));
        await context.route('**/*', route => {
            const url = new URL(route.request().url());
            return url.origin === fixture.origin || ['data:', 'blob:'].includes(url.protocol)
                ? route.continue() : route.abort();
        });
        let endpoint;
        page.on('request', request => {
            if (endpoint && request.url() === endpoint && request.method() === 'POST') {
                requests.push(new URLSearchParams(request.postData() || ''));
            }
        });
        // Ghi nhận quy trình phiên truy cập mà không gọi thêm endpoint khác.
        await page.addInitScript(() => {
            window.__supportFixtureRequests = [];
            const originalFetch = window.fetch;
            window.fetch = function (url, options) {
                if (options && options.body) {
                    const body = new URLSearchParams(options.body);
                    if (body.has('visit_token')) window.__supportFixtureRequests.push(body.toString());
                }
                return originalFetch.apply(this, arguments);
            };
        });
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.goto(fixture.href);
        const config = await page.evaluate(() => window.vynxSupportChatConfig);
        assert.ok(config?.endpoint && config.csrfToken, 'Fixture must render support chat configuration');
        endpoint = new URL(config.endpoint, fixture.href).href;
        assert.equal(new URL(endpoint).origin, fixture.origin, 'API must use the isolated fixture origin');
        const widget = page.locator('[data-support-chat]');
        const composer = widget.locator('[data-support-chat-composer]');
        const completion = widget.locator('[data-support-chat-completion]');
        assert.equal(await widget.isVisible(), false);
        assert.equal(await page.evaluate(() => window.__supportFixtureRequests.length), 0, 'Idle page does not register a visit');
        await page.locator('[data-support-chat-open]:visible').first().click();
        await widget.waitFor({ state: 'visible' });
        await page.waitForFunction(() => window.__supportFixtureRequests.some(body => new URLSearchParams(body).get('action') === 'bootstrap'));
        const initial = await page.evaluate(() => window.__supportFixtureRequests.map(body => Object.fromEntries(new URLSearchParams(body))));
        const token = initial.find(request => request.action === 'bootstrap').visit_token;
        assert.match(token, /^[a-f0-9]{64}$/i);
        const identity = widget.locator('[data-support-chat-identity]');
        await page.waitForFunction(() => {
            const loading = document.querySelector('[data-support-chat-loading]');
            return loading && loading.hidden;
        });
        if (await identity.isVisible()) {
            await identity.locator('[name="guest_name"]').fill('Browser Fixture Guest');
            await identity.locator('[name="guest_email"]').fill('browser-fixture@example.test');
            await identity.locator('button[type="submit"]').click();
        }
        await composer.waitFor({ state: 'visible' });
        await composer.locator('textarea[name="message"]').fill('Isolated support chat browser fixture');
        const sendResponse = page.waitForResponse(response => response.url() === endpoint &&
            new URLSearchParams(response.request().postData() || '').get('action') === 'send');
        await composer.locator('button[type="submit"]').click();
        const sent = await (await sendResponse).json();
        assert.equal(sent.status, 'success');
        await widget.locator('.landing-support-message').first().waitFor();

        for (const [name, width, height] of [['desktop', 1440, 1000], ['tablet', 768, 1024], ['mobile', 390, 844]]) {
            await page.setViewportSize({ width, height });
            await page.screenshot({ path: path.join(output, name + '-conversation.png') });
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), true);
            const dialog = widget.locator('.landing-support-chat-dialog');
            const box = await dialog.boundingBox();
            assert.ok(box && box.x >= -1 && box.y >= -1 && box.x + box.width <= width + 1 && box.y + box.height <= height + 1,
                'Dialog fits ' + name + ' viewport');
            await widget.locator('.landing-support-chat-dialog [data-support-chat-close]').first().click();
            await completion.waitFor({ state: 'visible' });
            assert.equal(await composer.isVisible(), false);
            assert.equal(requests.some(request => request.get('action') === 'end'), false);
            await page.screenshot({ path: path.join(output, name + '-completion.png') });
            const continueResponse = page.waitForResponse(response => response.url() === endpoint &&
                new URLSearchParams(response.request().postData() || '').get('action') === 'continue');
            await widget.locator('[data-support-chat-continue]').click();
            assert.equal((await (await continueResponse).json()).status, 'success');
            await composer.waitFor({ state: 'visible' });
            assert.equal(await completion.isVisible(), false);
            console.log('PASS: ' + name + ' conversation, completion and continue');
        }
        await page.keyboard.press('Escape');
        await completion.waitFor({ state: 'visible' });
        const endResponse = page.waitForResponse(response => response.url() === endpoint &&
            new URLSearchParams(response.request().postData() || '').get('action') === 'end');
        await widget.locator('[data-support-chat-end]').click();
        assert.equal((await (await endResponse).json()).status, 'success');
        await widget.waitFor({ state: 'hidden' });
        assert.equal(await widget.locator('.landing-support-message').count(), 0);
        assert.equal(await page.evaluate(() => localStorage.getItem('vynx-support-ticket-id')), null);
        requests.forEach(request => assert.equal(request.get('visit_token'), token));
        assert.deepEqual(errors, []);
        console.log('PASS: No ends the visit and clears the conversation; no JavaScript errors');

        async function state() {
            const response = await context.request.get(new URL('/__control', fixture.origin).href, {
                headers: { 'X-Vynx-Test-Control': 'fixture' }
            });
            assert.equal(response.status(), 200);
            return response.json();
        }
        async function waitDeleted(ticketId) {
            for (let attempt = 0; attempt < 8; attempt++) {
                const result = await state();
                if (!result.tickets.some(ticket => Number(ticket.id) === ticketId)) {
                    assert.equal(result.replies.some(reply => Number(reply.ticket_id) === ticketId), false);
                    assert.equal(result.notifications.some(notification => notification.related_type === 'ticket' &&
                        Number(notification.related_id) === ticketId && ['ticket_message', 'ticket_reply'].includes(notification.type)), false);
                    return;
                }
                await new Promise(resolve => setTimeout(resolve, 250));
            }
            throw new Error('The browser exit did not remove its exact fixture conversation');
        }
        await waitDeleted(Number(sent.ticket_id));

        async function startFreshChat() {
            await page.locator('[data-support-chat-open]').first().click();
            await identity.waitFor({ state: 'visible' });
            await identity.locator('[name="guest_name"]').fill('Browser exit fixture');
            await identity.locator('[name="guest_email"]').fill('browser-exit@example.invalid');
            await identity.locator('button[type="submit"]').click();
            await composer.locator('textarea[name="message"]').fill('Only this fixture: exit ' + Date.now());
            const response = page.waitForResponse(response => response.url() === endpoint &&
                new URLSearchParams(response.request().postData() || '').get('action') === 'send');
            await composer.locator('button[type="submit"]').click();
            const result = await (await response).json();
            assert.equal(result.status, 'success');
            await widget.locator('.landing-support-message').first().waitFor();
            return Number(result.ticket_id);
        }

        const freshId = await startFreshChat();
        await page.reload();
        await page.locator('[data-support-chat-open]').first().click();
        await widget.locator('.landing-support-message').first().waitFor();
        assert((await state()).tickets.some(ticket => Number(ticket.id) === freshId));
        console.log('PASS: Reload restores the existing conversation');

        await page.goto(new URL('/login', fixture.origin).href);
        assert((await state()).tickets.some(ticket => Number(ticket.id) === freshId));
        console.log('PASS: Navigation does not delete the conversation');

        await page.goto(fixture.href);
        await page.locator('[data-support-chat-open]').first().click();
        await widget.locator('.landing-support-message').first().waitFor();
        await page.close();
        assert((await state()).tickets.some(ticket => Number(ticket.id) === freshId));
        console.log('PASS: Closing a tab does not silently delete server messages');
        assert.deepEqual(errors, []);
        console.log('Screenshots: ' + output);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
