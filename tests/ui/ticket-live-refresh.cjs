const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { setTimeout: delay } = require('node:timers/promises');
const { after, before, test } = require('node:test');
const { chromium } = require(process.env.VYNX_TEST_PLAYWRIGHT || 'playwright');

const root = path.resolve(__dirname, '../..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const view = read('frontend/pages/support/view.php');
const script = view.match(/<script(?: data-account-script)?>([\s\S]*?)<\/script>/)[1];
const sendButton = view.match(/<button[^>]+id="ticketSendButton"[^>]*>[\s\S]*?<\/button>/)[0];
const origin = 'http://127.0.0.1:1';
const assets = new Map([
    ['/jquery.js', 'frontend/public/assets/js/jquery.min.js'],
    ['/account-navigation.js', 'frontend/public/assets/js/account-navigation.js'],
    ['/customer-message-links.js', 'frontend/public/assets/js/customer-message-links.js'],
    ['/customer-message-links.css', 'frontend/public/assets/css/customer-message-links.css'],
    ['/vynx-shadcn.css', 'frontend/public/assets/css/vynx-shadcn.css'],
    ['/ticket-chat.css', 'frontend/public/assets/css/ticket-chat.css'],
]);
const reply = (id, message = 'Phản hồi mới', isAdmin = 1, ticketId = 91) => ({
    id, ticket_id: ticketId, user_id: isAdmin ? 8 : 7, is_admin: isAdmin, message,
    sender_name: isAdmin ? 'Hỗ trợ' : 'Khách', created_at_label: '10:00',
});
const response = (replies = [], status = 'open') => ({
    status: 'success', replies, ticket_status: status, incoming_notification_id: replies.at(-1)?.id || 0,
});
let browser;

before(async () => {
    browser = await chromium.launch({ channel: 'msedge', headless: true });
});
after(async () => { await browser?.close(); });

function fixtureScript(ticketId) {
    const result = script
        .replace(/<\?=\s*(?:\(int\)\s*)?\$ticket\['id'\]\s*\?>/g, ticketId)
        .replace(/<\?=\s*\(int\)\$data_user\['id'\]\s*\?>/g, '7')
        .replace(/<\?=\s*(?:\(int\)\s*)?\$initialTicketNotificationId\s*\?>/g, '0');
    assert(!result.includes('<?'), 'Replace the template values with synthetic fixture data');
    return result;
}

function fixturePage(ticketId) {
    const scripts = ticketId ? '<script data-account-script>' + fixtureScript(ticketId) + '</script>' : '';
    const messages = Array.from({ length: 16 }, (_, n) =>
        '<div class="ticket-message is-own" data-reply-id="' + (n + 1) + '">' +
        '<div class="ticket-bubble"><div class="ticket-bubble-text">Tin nhắn mẫu ' + (n + 1) +
        '</div></div></div>').join('');
    const content = ticketId ? '<main class="ticket-detail-page">' +
        '<section class="ticket-conversation-card"><span id="ticketStatusBadge">Đang mở</span>' +
        '<div id="ticketThread" class="ticket-chat-panel" data-last-reply-id="16">' + messages +
        '</div><div id="ticketReplyBox" class="ticket-reply-footer">' +
        '<textarea id="tk_reply"></textarea>' + sendButton + '</div></section></main>' :
        '<main><h1>Danh sách ticket</h1></main>';
    return '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" ' +
        'content="width=device-width,initial-scale=1"><meta name="vynx-console-owner" content="7">' +
        '<title>Fixture ticket</title><link rel="stylesheet" href="/vynx-shadcn.css">' +
        '<link rel="stylesheet" href="/ticket-chat.css">' +
        '<link rel="stylesheet" href="/customer-message-links.css"><script src="/jquery.js"></script>' +
        '<script src="/account-navigation.js"></script><script src="/customer-message-links.js"></script>' +
        '<body style="margin:0"><div class="pc-container">' + content + '</div>' + scripts + '</body></html>';
}

async function until(check, message) {
    for (let attempt = 0; attempt < 60; attempt++) {
        if (await check()) return;
        await delay(20);
    }
    assert.fail(message);
}

async function setup(t, width = 1366) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, serviceWorkers: 'block' });
    const errors = [];
    t.after(async () => {
        await context.close();
        assert.deepEqual(errors, [], 'Unexpected browser script errors');
    });
    const requests = [];
    const inbox = [];
    let replyHandler = () => ({ status: 'success', reply: reply(18, 'Tin của khách', 0), ticket_status: 'open' });
    let fetchHandler = request => response(inbox.filter(message => message.id > request.cursor));
    await context.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.origin !== origin) return route.abort();
        if (url.pathname === '/model/ticket/action') {
            const body = new URLSearchParams(route.request().postData());
            assert.equal(route.request().method(), 'POST');
            assert.equal(body.get('csrf_token'), 'fixture-csrf');
            const request = {
                action: body.get('action'), cursor: Number(body.get('last_id')),
                ticketId: Number(body.get('ticket_id')),
            };
            requests.push(request);
            const data = await (request.action === 'reply' ? replyHandler(request) : fetchHandler(request));
            if (data === null) return route.abort();
            return route.fulfill({ json: data });
        }
        if (assets.has(url.pathname)) return route.fulfill({
            contentType: url.pathname.endsWith('.css') ? 'text/css' : 'text/javascript',
            body: read(assets.get(url.pathname)),
        });
        if (url.pathname === '/customer/ticket') {
            return route.fulfill({ contentType: 'text/html; charset=utf-8', body: fixturePage(null) });
        }
        const ticketId = url.pathname.match(/^\/customer\/ticket\/view\/(\d+)$/)?.[1];
        if (ticketId) return route.fulfill({
            contentType: 'text/html; charset=utf-8', body: fixturePage(Number(ticketId)),
        });
        return route.abort();
    });
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => {
        window.csrf_token = 'fixture-csrf';
        window.Swal = { fire() {} };
        window.fixtureHidden = false;
        window.fixtureSounds = [];
        window.VynxSounds = {
            playNotificationOnce: id => window.fixtureSounds.push(id), playSend() {},
        };
        Object.defineProperty(document, 'hidden', { get: () => window.fixtureHidden });
    });
    const now = Date.now();
    await page.clock.install({ time: now });
    await page.clock.pauseAt(now + 60000);
    await page.goto(origin + '/customer/ticket/view/91');
    return {
        page, requests, inbox, setFetch: handler => { fetchHandler = handler; },
        setReply: handler => { replyHandler = handler; },
        tick: milliseconds => page.clock.runFor(milliseconds),
        fetches: () => requests.filter(request => request.action === 'fetch'),
        sends: () => requests.filter(request => request.action === 'reply'),
        async visibility(hidden) {
            await page.evaluate(value => {
                window.fixtureHidden = value;
                document.dispatchEvent(new Event('visibilitychange'));
            }, hidden);
        },
    };
}

function ids(page) {
    return page.locator('#ticketThread [data-reply-id]').evaluateAll(rows => rows.map(row => Number(row.dataset.replyId)));
}

function deferred() {
    let resolve;
    const promise = new Promise(done => { resolve = done; });
    return { promise, resolve };
}

const ajaxIdle = page => until(() => page.evaluate(() => jQuery.active === 0), 'AJAX did not settle');

test('visible resume fetches a reply saved during background without waiting for the next interval', async t => {
    const f = await setup(t);
    await f.visibility(true);
    f.inbox.push(reply(17));
    await f.tick(5500);
    assert.equal(f.fetches().length, 0);
    await f.visibility(false);
    await f.tick(10);
    await until(() => f.fetches().length === 1, 'Visibility resume did not immediately request saved replies');
    await until(async () => (await ids(f.page)).includes(17), 'Saved reply did not appear after resume');
});

test('send acknowledgment cannot skip an earlier unseen bot reply', async t => {
    const f = await setup(t, 390);
    f.inbox.push(reply(17, 'Tin bot đến trước'), reply(18, 'Tin của khách', 0));
    await f.page.locator('#tk_reply').fill('Tin của khách');
    await f.page.locator('#ticketSendButton').click();
    await until(async () => (await ids(f.page)).includes(18), 'Send acknowledgment was not rendered');
    await f.tick(5001);
    await until(() => f.fetches().length > 0, 'No read was made after sending');
    assert.equal(f.fetches()[0].cursor, 16, 'Send advanced the read cursor past an unseen reply');
    await until(async () => (await ids(f.page)).includes(17), 'The earlier bot reply was lost');
    assert.deepEqual((await ids(f.page)).slice(-2), [17, 18]);
    assert.equal(f.sends().length, 1);
});

test('focus while fetching coalesces into one follow-up with the new cursor', async t => {
    const f = await setup(t);
    const first = deferred();
    f.setFetch(() => f.fetches().length === 1 ? first.promise : response([reply(17), reply(18)]));
    try {
        await f.tick(5001);
        await until(() => f.fetches().length === 1, 'First visible poll did not start');
        await f.page.evaluate(() => {
            window.dispatchEvent(new Event('focus'));
            window.dispatchEvent(new Event('online'));
            window.dispatchEvent(new Event('focus'));
        });
        await f.tick(6000);
        assert.equal(f.fetches().length, 1);
        first.resolve(response([reply(17)]));
        await ajaxIdle(f.page);
        await f.tick(1);
        await until(async () => (await ids(f.page)).includes(18), 'Coalesced follow-up did not render the next reply');
        assert.deepEqual(f.fetches().map(request => request.cursor), [16, 17]);
        assert.deepEqual((await ids(f.page)).slice(-2), [17, 18]);
        assert.deepEqual(await f.page.evaluate(() => fixtureSounds.filter(Boolean)), [17, 18]);
    } finally {
        first.resolve(response());
    }
});

test('timeout and bad responses retry with a bounded backoff and preserve the cursor', async t => {
    const f = await setup(t);
    const hung = deferred();
    const outcomes = [
        hung.promise,
        null,
        { status: 'error' },
        response([reply(80, 'Tin không thuộc cuộc hội thoại', 1, 92)], 'closed'),
        response([reply(17)]),
        response(),
    ];
    f.setFetch(() => outcomes[f.fetches().length - 1]);
    try {
        await f.tick(5001);
        await until(() => f.fetches().length === 1, 'Slow read did not start');
        await f.tick(9998);
        assert.equal(f.fetches().length, 1);
        await f.tick(1);
        await ajaxIdle(f.page);
        hung.resolve(response([reply(70)], 'closed'));
        for (const [index, wait] of [5000, 10000, 20000, 30000].entries()) {
            await f.tick(wait - 1);
            assert.equal(f.fetches().length, index + 1, 'Retry ran before its backoff');
            await f.tick(1);
            await until(() => f.fetches().length === index + 2, 'Bounded retry did not run');
            await ajaxIdle(f.page);
        }
        await until(async () => (await ids(f.page)).includes(17), 'Read did not recover after transient errors');
        assert.deepEqual(f.fetches().map(request => request.cursor), [16, 16, 16, 16, 16]);
        assert.deepEqual((await ids(f.page)).slice(-2), [16, 17]);
        assert.equal(await f.page.locator('#ticketStatusBadge').textContent(), 'Đang mở');
        await f.tick(5000);
        await until(() => f.fetches().length === 6, 'Normal cadence did not resume after a success');
        assert.equal(f.fetches()[5].cursor, 17);
    } finally {
        hung.resolve(response());
    }
});

test('console navigation disposes the old request and a new ticket mounts once', async t => {
    const f = await setup(t);
    const oldRead = deferred();
    try {
        f.setFetch(request => request.ticketId === 91
            ? oldRead.promise : response([reply(19, 'Phản hồi ở ticket mới', 1, 92)]));
        await f.tick(5001);
        await until(() => f.fetches().length === 1, 'Initial ticket did not start polling');
        await f.page.evaluate(() => VynxAccount.navigate('/customer/ticket'));
        assert.equal(await f.page.locator('#ticketThread').count(), 0);
        oldRead.resolve(response([reply(90)], 'closed'));
        await f.tick(20000);
        assert.equal(f.fetches().length, 1, 'Old ticket polled after navigating away');
        await f.page.evaluate(() => VynxAccount.navigate('/customer/ticket/view/92'));
        assert.equal(await f.page.locator('#ticketThread').count(), 1);
        await f.page.evaluate(() => {
            const duplicate = document.createElement('script');
            duplicate.textContent = document.querySelector('.pc-container script[data-account-script]').textContent;
            document.body.append(duplicate);
            window.dispatchEvent(new Event('focus'));
        });
        await f.tick(10);
        await until(async () => (await ids(f.page)).includes(19), 'New ticket did not resume polling');
        assert.deepEqual(f.fetches().map(request => request.ticketId), [91, 92]);
        assert.equal(await f.page.locator('#ticketStatusBadge').textContent(), 'Đang mở');
        f.setReply(() => ({ status: 'success', reply: reply(20, 'Tin mới', 0, 92), ticket_status: 'open' }));
        await f.page.locator('#tk_reply').fill('Tin mới');
        await f.page.locator('#ticketSendButton').click();
        await until(async () => (await ids(f.page)).includes(20), 'Remounted composer did not send');
        assert.deepEqual(f.sends().map(request => request.ticketId), [92]);
    } finally {
        oldRead.resolve(response());
    }
});

test('page restoration and mobile updates preserve scroll, safe links, and full copy', async t => {
    const f = await setup(t, 320);
    const thread = f.page.locator('#ticketThread');
    const message = 'Xem https://vynxcloud.me/customer/orders\nBỏ qua https://example.invalid/path và <b>HTML</b>.';
    const scrollTop = await thread.evaluate(element => {
        element.scrollTo({ top: 30, behavior: 'instant' });
        return element.scrollTop;
    });
    assert.equal(scrollTop, 30, 'Mobile fixture needs room to scroll');
    await f.page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pagehide', { persisted: true })));
    f.inbox.push(reply(17, message));
    await f.tick(10000);
    assert.equal(f.fetches().length, 0, 'Suspended page kept polling');
    await f.page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));
    await f.tick(10);
    const bubble = f.page.locator('[data-reply-id="17"] .ticket-bubble-text');
    await until(() => bubble.count(), 'Page restoration did not render the new reply');
    assert.equal(await thread.evaluate(element => element.scrollTop), scrollTop);
    assert.equal(await bubble.locator('a').count(), 1);
    assert.equal(await bubble.locator('a').getAttribute('href'), 'https://vynxcloud.me/customer/orders');
    assert.equal(await bubble.locator('a').getAttribute('rel'), 'noopener noreferrer');
    assert.equal(await bubble.locator('b').count(), 0);
    const copied = await bubble.evaluate(element => {
        const selection = getSelection();
        selection.selectAllChildren(element);
        const clipboardData = new DataTransfer();
        element.dispatchEvent(new ClipboardEvent('copy', { bubbles: true, cancelable: true, clipboardData }));
        selection.removeAllRanges();
        return clipboardData.getData('text/plain');
    });
    assert.equal(copied, message);
    for (const width of [320, 390, 768, 1366]) {
        await f.page.setViewportSize({ width, height: 900 });
        assert(await f.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
            'Unexpected horizontal overflow at width ' + width);
    }
    await f.page.setViewportSize({ width: 320, height: 900 });

    await thread.evaluate(element => element.scrollTo({ top: element.scrollHeight, behavior: 'instant' }));
    f.inbox.push(reply(18));
    await f.tick(5001);
    await until(async () => (await ids(f.page)).includes(18), 'Next reply did not arrive');
    assert(await thread.evaluate(element => element.scrollHeight - element.clientHeight - element.scrollTop <= 2));
});

test('failed send reconciles through polling without resubmitting; deleted ticket stops work', async t => {
    const f = await setup(t);
    f.setReply(() => null);
    f.inbox.push(reply(17, 'Tin đã được lưu', 0));
    await f.page.locator('#tk_reply').fill('Tin đã được lưu');
    await f.page.locator('#ticketSendButton').click();
    await until(() => f.sends().length === 1, 'Reply mutation was not attempted');
    await ajaxIdle(f.page);
    await f.tick(10);
    await until(async () => (await ids(f.page)).includes(17), 'Failed acknowledgment did not reconcile saved reply');
    assert.equal(f.sends().length, 1);
    f.setFetch(() => ({ ...response(), deleted: true }));
    await f.tick(5001);
    await until(async () => (await f.page.locator('#ticketStatusBadge').textContent()) === 'Đã xóa', 'Deletion was not displayed');
    const reads = f.fetches().length;
    assert.equal(await f.page.locator('#ticketReplyBox').count(), 0);
    await f.page.evaluate(() => window.dispatchEvent(new Event('focus')));
    await f.tick(20000);
    assert.equal(f.fetches().length, reads);
    assert.equal(f.sends().length, 1);
});
