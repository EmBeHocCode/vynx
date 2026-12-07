const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const crypto = require('node:crypto');
const { execFileSync } = require('node:child_process');
const { chromium } = require(process.env.VYNX_PLAYWRIGHT_PATH || 'playwright');
const root = path.resolve(__dirname, '..');
const output = process.env.TICKET_OPS_ARTIFACTS || path.join(os.tmpdir(), 'vynx-ticket-operations', 'artifacts', String(Date.now()));
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const js = read('frontend/public/assets/js/ticket-operations.js');
const css = read('frontend/public/assets/css/ticket-operations.css');
const links = read('frontend/public/assets/js/customer-message-links.js');
const iconCSS = read('frontend/public/assets/vendor/remixicon-4.6.0/remixicon.css');
const iconFont = fs.readFileSync(path.join(root, 'frontend/public/assets/vendor/remixicon-4.6.0/remixicon.woff2'));
const meowJS = read('frontend/public/assets/js/meow-ai-tickets.js');
const meowCSS = read('frontend/public/assets/css/meow-ai-tickets.css');
const normalize = text => text.replace(/\r\n/g, '\n');
const views = { customer: 'frontend/pages/support/view.php', admin: 'frontend/pages/admin/ticket/view.php' };
const scripts = {};
const checks = [];
const screenshots = [];
const capturedBefore = {};
const idle = (page, scope = '[data-ticket-ops]') => page.locator(scope + '[aria-busy="false"]').waitFor();
async function disclose(page, scope = '[data-ticket-ops]') {
    const toggle = page.locator(scope + ' .ticket-ops-toggle');
    if (await toggle.getAttribute('aria-expanded') === 'false') await toggle.click();
}
async function refreshOps(page) {
    await disclose(page); await page.getByRole('button', { name: 'Làm mới trạng thái' }).click(); await idle(page);
}
function check(name, actual, ...expected) { assert.deepEqual(actual, expected.length ? expected[0] : true, name); checks.push(name); }
for (const [role, file] of Object.entries(views)) {
    const source = read(file);
    const before = execFileSync('git', ['show', 'HEAD:' + file], { cwd: root, encoding: 'utf8' });
    const stripped = normalize(source).replace(/^.*<div class="ticket-ops" data-ticket-ops=.*\n/gm, '').replace(/^.*(?:<link|<script).*\/assets\/(?:css|js)\/ticket-operations\.(?:css|js).*\n/gm, '');
    check(role + ': additive page only; entire original source preserved', stripped, normalize(before));
    if (process.env.TICKET_OPS_SOURCE_CAPTURE) {
        const live = fs.readFileSync(path.join(process.env.TICKET_OPS_SOURCE_CAPTURE, file));
        check(role + ': captured LIVE normalized equals unchanged original', stripped, normalize(live.toString('utf8')));
        capturedBefore[file] = crypto.createHash('sha256').update(live).digest('hex');
    }
    const bodies = [...source.matchAll(/<script(?:\s+data-account-script)?>([\s\S]*?)<\/script>/g)].map(match => match[1]);
    const body = bodies.find(body => role === 'customer' ? body.includes('const listenerScope') : body.includes('const ticketId'));
    assert.ok(body);
    scripts[role] = body.replace(/<\?=([\s\S]*?)\?>/g, (_, expression) => expression.includes('json_encode') ? '"Fixture"' : expression.includes('data_user') ? '7' : expression.includes('initialTicketNotificationId') ? '0' : 'FIXTURE_TICKET_ID');
}
const jquery = `
window.csrf_token='synthetic-csrf'; window.Swal={fire:()=>Promise.resolve({isConfirmed:false})};
window.$=selector=>({val(value){const el=document.querySelector(selector);if(value===undefined)return el.value;el.value=value;}});
$.ajax=function(options){const done=[],fail=[],always=[],controller=new AbortController();
const api={done(fn){done.push(fn);return api},fail(fn){fail.push(fn);return api},always(fn){always.push(fn);return api},abort(){controller.abort()}};
fetch(options.url,{method:'POST',body:new URLSearchParams(options.data),signal:controller.signal}).then(async r=>{if(!r.ok)throw Error('http');return r.json()}).then(data=>{options.success?.(data);done.forEach(fn=>fn(data));}).catch(()=>fail.forEach(fn=>fn())).finally(()=>always.forEach(fn=>fn()));return api;};
$.post=(url,data,callback)=>$.ajax({url,data,success:callback});`;
function html(role, dark, ticketId) {
    return `<!doctype html><html lang="vi" data-bs-theme="${dark ? 'dark' : 'light'}"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>${iconCSS}</style><style>*{box-sizing:border-box}body{margin:0;background:${dark ? '#15171c' : '#e9eef4'};color:${dark ? '#edf2f7' : '#202b3d'};font:14px Arial,sans-serif}body>.ticket-conversation-card{margin:16px auto;width:calc(100% - 24px);max-width:900px;border:1px solid #7f8b9c;border-radius:6px;overflow:hidden;background:${dark ? '#252931' : '#fff'}}.ticket-conversation-header{padding:16px;display:flex;flex-wrap:wrap;gap:8px;justify-content:space-between}#ticketThread{min-height:120px;max-height:200px;overflow:auto;padding:16px}.ticket-bubble{padding:12px;border-bottom:1px solid #8995a6}.ticket-reply-footer{padding:16px}.mb-3{margin-bottom:12px}textarea{width:100%;font:inherit;min-height:90px;background:transparent;color:inherit;border:1px solid #8995a6;border-radius:6px;padding:12px}#ticketSendButton{min-height:44px;background:#126f57;color:white;border:0;border-radius:6px;padding:10px 16px}button{font:inherit}</style><style>${css}</style>
<div class="ticket-conversation-card"><header class="ticket-conversation-header"><strong>Ticket #${ticketId} · Hỗ trợ dịch vụ</strong><span id="ticketStatusBadge">Đang mở</span></header>
<div class="ticket-ops" data-ticket-ops="${role}" data-ticket-id="${ticketId}" hidden></div><div id="ticketThread" data-last-reply-id="1"><div data-reply-id="1" class="ticket-message"><div class="ticket-bubble-text">Nội dung ban đầu</div></div></div>
<div id="ticketReplyBox" class="ticket-reply-footer"><div class="mb-3"><label for="tk_reply">Nội dung phản hồi</label><textarea id="tk_reply"></textarea></div><button id="ticketSendButton" type="button" ${role === 'admin' ? 'onclick="adminReplyTicket()"' : ''}>Gửi phản hồi</button></div></div><div class="page-tail"></div>
<script>const FIXTURE_TICKET_ID=${ticketId};${jquery}</script><script>${links}</script><script>${scripts[role]}</script><script>${js}</script></html>`;
}
function initial() {
    return { revision: 0, category: 'other', priority: 'normal', mode: 'bot', assigneeId: null, objectKind: 'none', objectRef: null };
}
(async () => {
    fs.mkdirSync(output, { recursive: true });
    const browser = await chromium.launch({ channel: 'msedge', headless: true });
    const errors = [];
    const externals = [];
    try {
        async function fixture(role = 'customer', { off = false, readError = false, dark = false, width = 390, touch = false, ticketId = 151 } = {}) {
            const context = await browser.newContext({ viewport: { width, height: 950 }, hasTouch: touch });
            const page = await context.newPage();
            page.on('pageerror', error => errors.push(error.message));
            const env = { state: initial(), off, readError, updateFailure: false, malformed: false, deny: false, requests: [], replies: [], next: 2 };
            const objects = [{ kind: 'order', reference: 'a'.repeat(32), label: 'Đơn hàng VPS thử nghiệm' }, { kind: 'hosting', reference: '8', label: 'Hosting thử nghiệm' }, { kind: 'vps', reference: '9', label: '<img src=x onerror="window.pwned=1">' }];
            const result = requestedId => {
                const value = { status: 'success', automationEligible: env.eligibilityOverride ?? Number(requestedId) > 54, ticketOps: env.off ? null : env.malformed ? { revision: -1 } : env.state, objects, assignees: [{ id: 12, label: '<svg onload="window.pwned=2">' }, { id: 13, label: 'Nhân viên hỗ trợ' }] };
                if (env.omitEligibility) delete value.automationEligible;
                return value;
            };
            await page.route('**/*', async route => {
                const request = route.request(), url = new URL(request.url());
                if (url.origin !== 'https://ticket-ui.test') { externals.push(request.url()); return route.abort(); }
                if (url.pathname.endsWith('/remixicon.woff2')) return route.fulfill({ contentType: 'font/woff2', body: iconFont });
                if (request.isNavigationRequest()) return route.fulfill({ contentType: 'text/html; charset=utf-8', body: html(role, dark, ticketId) });
                const data = Object.fromEntries(new URLSearchParams(request.postData() || '')); env.requests.push({ path: url.pathname, query: url.search, ...data });
                const respond = body => route.fulfill({ contentType: 'application/json', body: JSON.stringify(body) });
                if (data.action === 'ops_state') {
                    if (env.readError) return route.fulfill({ status: 503, body: 'unavailable' });
                    return respond(result(data.ticket_id));
                }
                if (data.action === 'ops_update') {
                    if (env.updateFailure) return route.abort();
                    if (env.deny) return route.fulfill({ status: 403, body: '{}' });
                    if (Number(data.revision) !== env.state.revision) return respond({ status: 'error' });
                    if (data.operation === 'select_category' || data.operation === 'triage') { if (data.category) env.state.category = data.category; if (data.priority) env.state.priority = data.priority; }
                    if (data.operation === 'select_object') { env.state.objectKind = data.object_kind; env.state.objectRef = data.object_ref; }
                    if (data.operation === 'request_human') env.state.mode = 'waiting_human';
                    if (data.operation === 'return_bot' && !result(data.ticket_id).automationEligible) return respond({ status: 'error' });
                    if (data.operation === 'return_bot' || data.operation === 'release') { env.state.mode = result(data.ticket_id).automationEligible ? 'bot' : 'waiting_human'; env.state.assigneeId = null; }
                    if (data.operation === 'take' || data.operation === 'assign') { env.state.mode = 'human'; env.state.assigneeId = data.operation === 'take' ? 7 : Number(data.assignee_id); }
                    env.state.revision++; return respond(result(data.ticket_id));
                }
                if (data.action === 'reply') {
                    const reply = { id: env.next++, ticket_id: Number(data.ticket_id), is_admin: role === 'admin' ? 1 : 0, user_id: 7, message: data.message, sender_name: 'Synthetic', created_at: '12:00' };
                    env.replies.push(reply); return respond({ status: 'success', reply, ticket_status: 'open' });
                }
                if (data.action === 'fetch') return respond({ status: 'success', replies: env.replies.filter(reply => reply.id > Number(data.last_id)), ticket_status: 'open' });
                return respond({ status: 'error' });
            });
            await page.goto('https://ticket-ui.test/' + role);
            await page.waitForFunction(() => document.querySelector('[data-ticket-ops]').getAttribute('aria-busy') === 'false');
            return { page, context, env, updates: () => env.requests.filter(request => request.action === 'ops_update') };
        }
        const f = await fixture(); const { page, env } = f;
        const rootOps = page.locator('[data-ticket-ops]'), strip = page.locator('.ticket-ops-suggestions');
        check('customer default has no visible selects', await rootOps.locator('select:visible').count(), 0);
        check('customer default compact disclosure closed', await rootOps.locator('.ticket-ops-toggle').getAttribute('aria-expanded'), 'false');
        check('initial read exactly once', env.requests.filter(r => r.action === 'ops_state').length, 1);
        check('five suggestions', await strip.locator('button').count(), 5);
        check('no customer assignee disclosure', await page.getByLabel('Nhân viên phụ trách', { exact: true }).count(), 0);
        check('all suggestion labels same row', await strip.locator('button').evaluateAll(items => new Set(items.map(el => el.offsetTop)).size), 1);
        check('touch pan remains native', await strip.evaluate(el => getComputedStyle(el).touchAction), 'pan-x pan-y');
        await page.locator('#tk_reply').fill('Nội dung đang soạn');
        await strip.locator('[data-category="billing"]').click();
        await page.waitForFunction(() => document.querySelector('[data-category="billing"]').getAttribute('aria-pressed') === 'true');
        check('chip selects category, never sends text', env.requests.filter(r => r.action === 'reply').length, 0);
        check('chip retains typed draft', await page.locator('#tk_reply').inputValue(), 'Nội dung đang soạn');
        check('category request exact operation', f.updates().at(-1).operation, 'select_category');
        check('request has revision string and 32hex id', /^\d+$/.test(f.updates()[0].revision) && /^[a-f0-9]{32}$/.test(f.updates()[0].request_id));
        check('csrf and scoped endpoint', env.requests.every(r => r.csrf_token === 'synthetic-csrf' && r.ticket_id === '151' && r.path === '/model/ticket/action'));
        const beforeObject = f.updates().length;
        await disclose(page);
        check('customer expanding never mutates', f.updates().length, beforeObject);
        await page.getByLabel('Đơn hàng hoặc dịch vụ', { exact: true }).selectOption('0');
        check('object preview not committed', f.updates().length, beforeObject);
        check('object preview visible', (await page.locator('.ticket-ops-preview').textContent()).includes('Sẽ liên kết:'));
        await page.getByRole('button', { name: 'Liên kết', exact: true }).click();
        await page.waitForFunction(() => document.querySelector('[data-ticket-ops]').getAttribute('aria-busy') === 'false');
        check('object scoped fields only', [f.updates().at(-1).object_kind, f.updates().at(-1).object_ref], ['order', 'a'.repeat(32)]);
        check('successful object selection collapses controls', await rootOps.locator('.ticket-ops-toggle').getAttribute('aria-expanded'), 'false');
        await page.getByRole('button', { name: 'Gặp nhân viên', exact: true }).click();
        await page.getByRole('button', { name: 'Tiếp tục với bot', exact: true }).waitFor();
        check('human request shows waiting state', await rootOps.locator('strong').textContent(), 'Chờ nhân viên');
        check('repeat human request replaced by return bot', await page.getByRole('button', { name: 'Gặp nhân viên', exact: true }).count(), 0);
        await page.getByRole('button', { name: 'Tiếp tục với bot', exact: true }).click();
        await page.waitForFunction(() => document.querySelector('[data-ticket-ops]').dataset.mode === 'bot');
        check('return bot explicit operation', f.updates().at(-1).operation, 'return_bot');
        env.updateFailure = true;
        await strip.locator('[data-category="account"]').click();
        await page.getByText(/Chưa xác nhận được cập nhật/).waitFor();
        const count = f.updates().length;
        check('unknown locks mutation only', await strip.locator('button:disabled').count(), 5);
        check('unknown leaves sending enabled', await page.locator('#ticketSendButton').isEnabled());
        await page.locator('#ticketSendButton').click();
        await page.waitForFunction(() => document.querySelector('#tk_reply').value === '');
        check('legacy send works despite unknown ops', env.replies.length, 1);
        await page.waitForTimeout(100);
        check('no automatic update retry', f.updates().length, count);
        env.updateFailure = false;
        await refreshOps(page);
        await page.waitForFunction(() => !document.querySelector('[data-category="billing"]').disabled);
        check('explicit read unlocks unknown', await strip.locator('button:disabled').count(), 0);
        check('read does not resend unknown', f.updates().length, count);
        await page.addScriptTag({ content: js });
        check('duplicate load no duplicate panel or mount read', await page.locator('.ticket-ops-suggestions').count(), 1);
        const beforeDrag = f.updates().length;
        await strip.evaluate(el => el.scrollLeft = 0);
        const box = await strip.boundingBox();
        await page.mouse.move(box.x + 180, box.y + 22); await page.mouse.down(); await page.mouse.move(box.x + 30, box.y + 22, { steps: 10 }); await page.mouse.up();
        check('mouse drag scrolls strip', await strip.evaluate(el => el.scrollLeft > 30));
        check('drag suppresses category click', f.updates().length, beforeDrag);
        await strip.locator('button').first().focus(); await page.keyboard.press('End');
        check('keyboard end focuses last chip', await strip.locator('button').last().evaluate(el => el === document.activeElement));
        await page.keyboard.press('Home');
        check('keyboard home focuses first chip', await strip.locator('button').first().evaluate(el => el === document.activeElement));
        const wheel = async (edge, deltaY) => strip.evaluate((el, args) => { el.scrollLeft = args[0] === 'end' ? el.scrollWidth : 0; const event = new WheelEvent('wheel', { deltaY: args[1], bubbles: true, cancelable: true }); el.dispatchEvent(event); return event.defaultPrevented; }, [edge, deltaY]);
        check('wheel forwards at leading end', await wheel('start', -80), false);
        check('wheel forwards at trailing end', await wheel('end', 80), false);
        check('wheel scroll consumed only inside strip', await wheel('start', 80));
        await strip.evaluate(el => el.scrollLeft = 0);
        await strip.hover(); await page.mouse.wheel(100, 0);
        await page.waitForTimeout(100);
        check('native horizontal trackpad scroll', await strip.evaluate(el => el.scrollLeft > 0));
        const reads = env.requests.filter(r => r.action === 'ops_state').length;
        await page.evaluate(() => { for (let i = 0; i < 5; i++) document.dispatchEvent(new Event('visibilitychange')); });
        check('visibility events do not add rapid DB reads', env.requests.filter(r => r.action === 'ops_state').length, reads);
        env.state.mode = 'waiting_human'; env.state.assigneeId = 13;
        await refreshOps(page); await page.waitForFunction(() => document.querySelector('[data-ticket-ops]').dataset.mode === 'waiting_human');
        check('no customer return bot when assigned', await page.getByRole('button', { name: 'Tiếp tục với bot', exact: true }).count(), 0);
        await f.context.close();

        for (const options of [{ off: true }, { readError: true }]) {
            const test = await fixture('customer', options);
            check(options.off ? 'OFF hides panel' : 'initial error offers read recovery', await test.page.locator('[data-ticket-ops]').isVisible(), !options.off);
            check('OFF/error hides suggestion strip', await test.page.locator('.ticket-ops-suggestions').isVisible(), false);
            await test.page.locator('#tk_reply').fill('[Đơn hàng](https://vynxcloud.me/customer/orders)'); await test.page.locator('#ticketSendButton').click();
            await test.page.waitForFunction(() => document.querySelector('#tk_reply').value === '');
            check('OFF/error preserves original send', test.env.replies.length, 1);
            check('original renderer keeps safe links', await test.page.locator('.ticket-bubble-text a').count(), 1);
            check('OFF/error never update ops', test.updates().length, 0);
            await test.context.close();
        }
        const a = await fixture('admin', { width: 1440 }); const admin = a.page;
        check('admin no duplicate category chips', await admin.locator('.ticket-ops-suggestions').count(), 0);
        check('admin default selectors hidden', await admin.locator('.ticket-ops select:visible').count(), 0);
        await disclose(admin);
        check('admin expand no mutation', a.updates().length, 0);
        check('admin priority only backend two values', await admin.getByLabel('Mức ưu tiên', { exact: true }).locator('option').evaluateAll(items => items.map(el => el.value)), ['normal', 'high']);
        await admin.getByLabel('Nhóm vấn đề', { exact: true }).selectOption('technical'); await admin.getByLabel('Mức ưu tiên', { exact: true }).selectOption('high');
        check('triage preview does not write', a.updates().length, 0);
        await admin.getByRole('button', { name: 'Lưu phân loại', exact: true }).click(); await idle(admin);
        check('admin triage fields', [a.updates().at(-1).operation, a.updates().at(-1).category, a.updates().at(-1).priority], ['triage', 'technical', 'high']);
        check('admin accepted mutation collapses', await admin.locator('.ticket-ops-toggle').getAttribute('aria-expanded'), 'false');
        await disclose(admin);
        await admin.getByLabel('Đơn hàng hoặc dịch vụ', { exact: true }).selectOption('1'); await admin.getByRole('button', { name: 'Liên kết', exact: true }).click(); await idle(admin);
        check('admin object operation not triage', a.updates().at(-1).operation, 'select_object');
        await disclose(admin);
        await admin.getByLabel('Nhân viên phụ trách', { exact: true }).selectOption('13'); await admin.getByRole('button', { name: 'Giao nhân viên', exact: true }).click(); await admin.waitForFunction(() => document.querySelector('[data-ticket-ops]').dataset.mode === 'human');
        check('assign uses only ID', a.updates().at(-1).assignee_id, '13');
        await disclose(admin);
        await admin.getByRole('button', { name: 'Tôi tiếp nhận', exact: true }).click(); await idle(admin);
        check('take never client-authorizes actor id', a.updates().at(-1).assignee_id, undefined);
        await disclose(admin);
        await admin.getByRole('button', { name: 'Trả về bot', exact: true }).click(); await admin.waitForFunction(() => document.querySelector('[data-ticket-ops]').dataset.mode === 'bot');
        check('release explicit state command', a.updates().at(-1).operation, 'release');
        check('collapsed mutation returns keyboard focus to disclosure', await admin.locator('.ticket-ops-toggle').evaluate(el => document.activeElement === el));
        check('XSS labels remain text', await admin.locator('.ticket-ops img, .ticket-ops svg, .ticket-ops a').count(), 0);
        check('XSS not executed', await admin.evaluate(() => window.pwned), undefined);
        await disclose(admin);
        a.env.deny = true; await admin.getByRole('button', { name: 'Tôi tiếp nhận', exact: true }).click(); await admin.getByText(/Chưa xác nhận được cập nhật/).waitFor();
        check('403 does not infer client authorization', await admin.getByRole('button', { name: 'Tôi tiếp nhận', exact: true }).isDisabled());
        a.env.deny = false; a.env.malformed = true; await admin.getByRole('button', { name: 'Làm mới trạng thái' }).click(); await admin.getByText(/Chưa đọc được trạng thái/).waitFor();
        check('malformed read cannot unlock unknown', await admin.getByRole('button', { name: 'Tôi tiếp nhận', exact: true }).isDisabled());
        await a.context.close();
        for (const role of ['customer','admin']) {
            const legacy = await fixture(role, { ticketId: 51 });
            check(`legacy/${role}: no false bot label`, await legacy.page.locator('[data-ticket-ops] strong').textContent(), 'Nhân viên hỗ trợ');
            legacy.env.state.mode = 'waiting_human'; await refreshOps(legacy.page);
            check(`legacy/${role}: customer return bot absent`, await legacy.page.getByRole('button', { name: 'Tiếp tục với bot', exact: true }).count(), 0);
            if (role === 'admin') {
                check('legacy/admin: no return-to-bot release label', await legacy.page.getByRole('button', { name: 'Trả về bot', exact: true }).count(), 0);
                await legacy.page.getByRole('button', { name: 'Bỏ phân công', exact: true }).click(); await idle(legacy.page);
                check('legacy/admin: release keeps original operation', legacy.updates().at(-1).operation, 'release');
                check('legacy/admin: release leaves human queue', legacy.env.state.mode, 'waiting_human');
            }
            await legacy.context.close();
        }
        const missingFlag = await fixture('customer', { ticketId: 55 });
        missingFlag.env.omitEligibility = true; missingFlag.env.state.mode = 'waiting_human'; await refreshOps(missingFlag.page);
        check('missing automation flag fails closed', await missingFlag.page.getByRole('button', { name: 'Tiếp tục với bot', exact: true }).count(), 0);
        missingFlag.env.omitEligibility = false; missingFlag.env.eligibilityOverride = 'true'; await refreshOps(missingFlag.page);
        check('nonboolean automation flag fails closed', await missingFlag.page.getByRole('button', { name: 'Tiếp tục với bot', exact: true }).count(), 0);
        missingFlag.env.eligibilityOverride = true; await refreshOps(missingFlag.page);
        check('eligible ticket55 allows explicit return bot', await missingFlag.page.getByRole('button', { name: 'Tiếp tục với bot', exact: true }).isVisible());
        await missingFlag.context.close();
        const touchFixture = await fixture('customer', { width: 390, touch: true });
        const touchStrip = touchFixture.page.locator('.ticket-ops-suggestions');
        await touchStrip.scrollIntoViewIfNeeded();
        const touchBox = await touchStrip.boundingBox();
        const cdp = await touchFixture.context.newCDPSession(touchFixture.page);
        const x = touchBox.x + touchBox.width - 20, y = touchBox.y + 20;
        await cdp.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x, y }] });
        for (let i = 1; i <= 10; i++) { await cdp.send('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [{ x: x - i * 22, y }] }); await touchFixture.page.waitForTimeout(16); }
        await cdp.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
        await touchFixture.page.waitForTimeout(200);
        check('native touch swipe actually scrolls strip', await touchStrip.evaluate(el => el.scrollLeft > 30));
        check('touch swipe never selects/sends', touchFixture.updates().length, 0);
        await touchFixture.context.close();
        // Real original polling runs unmodified; a send response must not create duplicate rows.
        const p = await fixture('customer');
        await p.page.locator('#tk_reply').fill('Tin gửi và polling'); await p.page.locator('#ticketSendButton').click(); await p.page.waitForFunction(() => document.querySelector('#tk_reply').value === '');
        await p.page.waitForFunction(() => document.querySelector('#ticketThread').dataset.lastReplyId === '2', null, { timeout: 8000 });
        check('legacy polling dedupe', await p.page.locator('[data-reply-id="2"]').count(), 1);
        check('ops never changes fetch cursor', p.env.requests.filter(r => r.action === 'fetch')[0].last_id, '1');
        check('no heavy ops timer alongside polling', p.env.requests.filter(r => r.action === 'ops_state').length, 1);
        await p.page.evaluate(() => document.dispatchEvent(new Event('vynx:account-leaving')));
        const afterLeave = p.env.requests.length; await p.page.evaluate(() => document.dispatchEvent(new Event('visibilitychange'))); await p.page.waitForTimeout(100);
        check('SPA teardown removes strip and new listeners', await p.page.locator('.ticket-ops-suggestions').count(), 0);
        check('SPA teardown no new requests', p.env.requests.length, afterLeave);
        await p.context.close();
        const ended = await fixture();
        await ended.page.evaluate(() => document.querySelector('#ticketReplyBox').remove());
        await ended.page.waitForFunction(() => document.querySelector('[data-ticket-ops]').hidden);
        check('closed/deleted composer removes ops mutations', await ended.page.locator('.ticket-ops-suggestions').count(), 0);
        await ended.context.close();
        const meow = await fixture('admin');
        const meowPage = meow.page;
        const meowMount = (ticketId, withCard = false) => meowPage.evaluate(({ ticketId, withCard }) => {
            window.meowOps?.dispose();
            document.querySelector('#meow-ops-host')?.remove();
            const wrapper = document.createElement('div'); wrapper.id = 'meow-ops-host';
            if (withCard) wrapper.className = 'ticket-conversation-card';
            const opsRoot = document.createElement('div'); opsRoot.className = 'ticket-ops'; opsRoot.dataset.ticketOps = 'admin'; opsRoot.dataset.ticketId = String(ticketId); opsRoot.dataset.csrf = 'meow-private-csrf'; opsRoot.hidden = true;
            const composer = document.createElement('textarea'); composer.id = 'meow-ticket-body'; composer.value = 'Bản nháp Meow giữ nguyên';
            wrapper.append(opsRoot, composer); document.body.append(wrapper);
            window.meowOpsRoot = opsRoot;
            window.meowOps = window.VynxTicketOperations.mount(opsRoot, { csrfToken: opsRoot.dataset.csrf, endpoint: '/model/admin/ticket/action?fixture=meow', composer });
            return { dispose: typeof window.meowOps?.dispose, refresh: typeof window.meowOps?.refresh };
        }, { ticketId, withCard });
        check('Meow explicit composer mounts without native card', await meowMount(71), { dispose: 'function', refresh: 'function' });
        await meowPage.locator('#meow-ops-host [data-ticket-ops][aria-busy="false"]').waitFor();
        check('Meow mount uses provided csrf and selected ticket', meow.env.requests.filter(r => r.ticket_id === '71').map(r => [r.csrf_token, r.action]), [['meow-private-csrf', 'ops_state']]);
        check('Meow uses explicit same-origin endpoint', meow.env.requests.find(r => r.ticket_id === '71').query, '?fixture=meow');
        check('Meow admin has no duplicate suggestion strip', await meowPage.locator('#meow-ops-host .ticket-ops-suggestions').count(), 0);
        check('Meow repeated mount returns same instance with no request', await meowPage.evaluate(() => window.VynxTicketOperations.mount(window.meowOpsRoot) === window.meowOps));
        const meowRequest = meow.env.requests.length;
        await disclose(meowPage, '#meow-ops-host [data-ticket-ops]');
        await meowPage.locator('#meow-ops-host').getByLabel('Nhóm vấn đề', { exact: true }).selectOption('technical');
        await meowPage.locator('#meow-ops-host').getByRole('button', { name: 'Lưu phân loại', exact: true }).click();
        await idle(meowPage, '#meow-ops-host [data-ticket-ops]');
        check('Meow triage operates only selected ticket with scoped token', [meow.updates().at(-1).ticket_id, meow.updates().at(-1).csrf_token, meow.updates().at(-1).operation], ['71', 'meow-private-csrf', 'triage']);
        check('Meow category does not send or modify draft', await meowPage.locator('#meow-ticket-body').inputValue(), 'Bản nháp Meow giữ nguyên');
        check('Meow only mount read and explicit mutation', meow.env.requests.length, meowRequest + 1);
        await meowPage.evaluate(async () => { delete window.csrf_token; await window.meowOps.refresh(); window.csrf_token = 'synthetic-csrf'; });
        check('Meow public refresh reads once', meow.env.requests.filter(r => r.ticket_id === '71' && r.action === 'ops_state').length, 2);
        check('Meow data-derived token works without global csrf', meow.env.requests.filter(r => r.ticket_id === '71').at(-1).csrf_token, 'meow-private-csrf');
        await meowPage.evaluate(() => { window.meowOps.dispose(); window.meowOps.dispose(); });
        const afterMeowDispose = meow.env.requests.length;
        await meowPage.evaluate(() => window.meowOps.refresh());
        check('Meow disposed instance cannot refresh', meow.env.requests.length, afterMeowDispose);
        check('Meow dispose hides owned panel and removes only owned strip', await meowPage.locator('#meow-ops-host .ticket-ops-suggestions').count(), 0);
        check('Meow disposal leaves native component intact', await meowPage.locator('.ticket-conversation-card > [data-ticket-ops]:visible').count(), 1);
        check('Meow draft survives disposal', await meowPage.locator('#meow-ticket-body').inputValue(), 'Bản nháp Meow giữ nguyên');
        await meowMount(72, true);
        await meowPage.locator('#meow-ops-host [data-ticket-ops][aria-busy="false"]').waitFor();
        check('Meow selected-ticket switch reads new ticket only once', meow.env.requests.filter(r => r.ticket_id === '72').length, 1);
        check('Meow no extra old-ticket reads on switch', meow.env.requests.filter(r => r.ticket_id === '71' && r.action === 'ops_state').length, 2);
        await meowPage.evaluate(() => window.meowOps.dispose());
        const beforeInvalidEndpoint = meow.env.requests.length;
        check('Meow foreign endpoint rejected before token leaves origin', await meowPage.evaluate(() => window.VynxTicketOperations.mount(window.meowOpsRoot, { csrfToken: 'not-for-external', endpoint: 'https://external.invalid/collect', composer: document.querySelector('#meow-ticket-body') }) === undefined));
        check('invalid override creates no requests', meow.env.requests.length, beforeInvalidEndpoint);
        await meow.context.close();
        for (const role of ['customer', 'admin']) for (const width of [320, 390, 1440]) for (const dark of [false, true]) {
            const visual = await fixture(role, { width, dark });
            check(`${role}/${width}/${dark}: default panel under 80px`, await visual.page.locator('[data-ticket-ops]').evaluate(el => el.getBoundingClientRect().height <= 80));
            check(`${role}/${width}/${dark}: default collapsed no select`, await visual.page.locator('.ticket-ops select:visible').count(), 0);
            check(`${role}/${width}/${dark}: no page overflow`, await visual.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
            check(`${role}/${width}/${dark}: visible button targets at least 44px`, await visual.page.locator('.ticket-ops button:visible, .ticket-ops-suggestions button').evaluateAll(items => items.every(el => el.getBoundingClientRect().height >= 44)));
            if (role === 'customer') check(`${role}/${width}/${dark}: strip above textarea`, await visual.page.evaluate(() => document.querySelector('.ticket-ops-suggestions').getBoundingClientRect().bottom <= document.querySelector('#tk_reply').getBoundingClientRect().top));
            else check(`${role}/${width}/${dark}: no admin chips`, await visual.page.locator('.ticket-ops-suggestions').count(), 0);
            check(`${role}/${width}/${dark}: refresh icon font rendered`, await visual.page.evaluate(() => document.fonts.check('20px remixicon') && getComputedStyle(document.querySelector('.ri-refresh-line'), '::before').content !== 'none'));
            const file = `${role}-${width}-${dark ? 'dark' : 'light'}-collapsed.png`;
            await visual.page.screenshot({ path: path.join(output, file), fullPage: true }); screenshots.push(file);
            const beforeExpand = visual.updates().length;
            await disclose(visual.page);
            check(`${role}/${width}/${dark}: expand no mutation`, visual.updates().length, beforeExpand);
            check(`${role}/${width}/${dark}: expanded no page overflow`, await visual.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
            check(`${role}/${width}/${dark}: expanded select visible`, await visual.page.getByLabel('Đơn hàng hoặc dịch vụ', { exact: true }).isVisible());
            check(`${role}/${width}/${dark}: expanded 44px controls`, await visual.page.locator('.ticket-ops button:visible, .ticket-ops select:visible').evaluateAll(items => items.every(el => el.getBoundingClientRect().height >= 44)));
            const expandedFile = `${role}-${width}-${dark ? 'dark' : 'light'}-expanded.png`;
            await visual.page.screenshot({ path: path.join(output, expandedFile), fullPage: true }); screenshots.push(expandedFile);
            await visual.context.close();
        }
        for (const width of [320, 390, 1440]) for (const dark of [false, true]) {
            const dialogFixture = await fixture('admin', { width, dark });
            const dialogPage = dialogFixture.page;
            await dialogPage.addStyleTag({ content: meowCSS + '\nhtml[data-bs-theme="dark"]{--card:#252931;--foreground:#edf2f7;--surface:#20242b;--meow-border:#505a68;--muted-foreground:#b8c2d0}' });
            await dialogPage.addScriptTag({ content: meowJS });
            await dialogPage.evaluate(async () => {
                const shell = document.createElement('section'); shell.dataset.csrf = 'actual-meow-synthetic-csrf';
                shell.innerHTML = '<div class="meow-chat-toolbar"><div></div></div>'; document.body.append(shell);
                window.actualMeowCalls = [];
                window.actualMeow = VynxMeowTickets.create(shell, {
                    isRoomReady: () => true, getRoom: () => 11,
                    async request(action, fields) {
                        window.actualMeowCalls.push({ action, fields });
                        if (action === 'ticket_status') return { approvalState: 'NONE' };
                        if (action === 'ticket_list') return { tickets: [{ id: 81, subject: 'Hỗ trợ VPS thử nghiệm', status: 'open' }] };
                        if (action === 'ticket_read') return { ticket: { id: Number(fields.ticket_id), subject: 'Hỗ trợ VPS thử nghiệm' }, snapshot: 'a'.repeat(64), canReply: true, messages: [{ sender: 'customer', message: 'Mình cần hỗ trợ thông tin dịch vụ.' }] };
                        throw new Error('Unexpected synthetic dialog action');
                    }
                });
                window.actualMeow.setEnabled(true); await window.actualMeow.handleMessage('Xem ticket #81');
            });
            const dialog = dialogPage.locator('.meow-ticket-workflow');
            await idle(dialogPage, '.meow-ticket-workflow [data-ticket-ops]');
            await dialog.locator('#meow-ticket-body').fill('Bản nháp thực tế chưa gửi.');
            check(`Meow/${width}/${dark}: actual parent mounted compact component`, await dialog.locator('[data-ticket-ops]').evaluate(el => el.getBoundingClientRect().height <= 80));
            check(`Meow/${width}/${dark}: no duplicate category strip`, await dialog.locator('.ticket-ops-suggestions').count(), 0);
            check(`Meow/${width}/${dark}: actual draft composer writable`, await dialog.locator('#meow-ticket-body').isEnabled());
            check(`Meow/${width}/${dark}: actual modal contains focus`, await dialog.evaluate(el => el.contains(document.activeElement)));
            const collapsedFile = `meow-${width}-${dark ? 'dark' : 'light'}-collapsed.png`;
            await dialog.screenshot({ path: path.join(output, collapsedFile) }); screenshots.push(collapsedFile);
            const beforeDisclosure = dialogFixture.env.requests.length;
            await disclose(dialogPage, '.meow-ticket-workflow [data-ticket-ops]');
            check(`Meow/${width}/${dark}: expanding creates no API reads or writes`, dialogFixture.env.requests.length, beforeDisclosure);
            check(`Meow/${width}/${dark}: actual modal no horizontal overflow`, await dialog.evaluate(el => el.scrollWidth <= el.clientWidth));
            check(`Meow/${width}/${dark}: own controls keep 44px despite parent CSS`, await dialog.locator('.ticket-ops button:visible, .ticket-ops select:visible').evaluateAll(items => items.every(el => el.getBoundingClientRect().height >= 44)));
            check(`Meow/${width}/${dark}: draft unchanged by disclosure`, await dialog.locator('#meow-ticket-body').inputValue(), 'Bản nháp thực tế chưa gửi.');
            const expandedFile = `meow-${width}-${dark ? 'dark' : 'light'}-expanded.png`;
            await dialog.screenshot({ path: path.join(output, expandedFile) }); screenshots.push(expandedFile);
            await dialog.getByRole('button', { name: 'Tôi tiếp nhận', exact: true }).click();
            await idle(dialogPage, '.meow-ticket-workflow [data-ticket-ops]');
            check(`Meow/${width}/${dark}: accepted mutation collapses`, await dialog.locator('.ticket-ops-toggle').getAttribute('aria-expanded'), 'false');
            check(`Meow/${width}/${dark}: raw draft survives actual parent mutation`, await dialog.locator('#meow-ticket-body').inputValue(), 'Bản nháp thực tế chưa gửi.');
            check(`Meow/${width}/${dark}: no draft/confirm/model action`, await dialogPage.evaluate(() => window.actualMeowCalls.every(call => ['ticket_status', 'ticket_list', 'ticket_read'].includes(call.action))));
            await dialog.getByRole('button', { name: 'Đóng', exact: true }).click();
            await dialogFixture.page.waitForFunction(() => !document.querySelector('.meow-ticket-workflow [data-ticket-ops]'));
            check(`Meow/${width}/${dark}: actual parent close disposes component`, await dialog.locator('[data-ticket-ops]').count(), 0);
            await dialogFixture.context.close();
        }
        check('zero unexpected network requests', externals, []); check('zero page JS errors', errors, []);
        const sources = Object.fromEntries([...Object.values(views), 'frontend/public/assets/js/ticket-operations.js', 'frontend/public/assets/css/ticket-operations.css', 'tests/ticket-operations-ui.cjs'].map(file => [file, crypto.createHash('sha256').update(fs.readFileSync(path.join(root, file))).digest('hex')]));
        const componentDependencies = Object.fromEntries([['frontend/public/assets/js/meow-ai-tickets.js', meowJS], ['frontend/public/assets/css/meow-ai-tickets.css', meowCSS]].map(([file, source]) => [file, crypto.createHash('sha256').update(source).digest('hex')]));
        fs.writeFileSync(path.join(output, 'result.json'), JSON.stringify({ status: 'PASS', checks: checks.length, assertions: checks, screenshots, sources, capturedBefore, componentDependencies, scope: 'Synthetic intercepted API; original page scripts, actual Meow dialog component and link renderer; no DB, backend authorization or live HTTP acceptance claimed.' }, null, 2));
        console.log(JSON.stringify({ status: 'PASS', checks: checks.length, screenshots: screenshots.length, output }));
    } catch (error) {
        fs.writeFileSync(path.join(output, 'failure.json'), JSON.stringify({ status: 'FAIL', checks, error: error.stack, errors }, null, 2)); throw error;
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
