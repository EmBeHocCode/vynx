const assert = require('node:assert/strict');
const {createHash} = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const { after, before, test } = require('node:test');
const { chromium } = require(process.env.VYNX_TEST_PLAYWRIGHT || 'playwright');

const root = path.resolve(__dirname, '../..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const origin = 'http://127.0.0.1:1';
const view = read('frontend/pages/admin/meow-ai.php');
const dialogPattern = /<dialog id="meow-review-workflow"[\s\S]*?<\/dialog>/;
const launcherPattern = /<button id="meow-review-open"[\s\S]*?<\/button>/;
const assets = new Map([
    ['/meow.js', 'frontend/public/assets/js/meow-ai-admin.js'],
    ['/meow.css', 'frontend/public/assets/css/meow-ai-admin.css'],
    ['/workflow.css', 'frontend/public/assets/css/meow-ai-tickets.css'],
    ['/bootstrap.css', 'frontend/public/assets/back-end/css/bootstrap.min.css'],
]);
const token = 'a'.repeat(64);
const item = (id = 31, status = 'pending', revision = 4) => ({id, status, revision});
const ok = data => ({status: 'success', ...data});
const captureRoot = process.env.VYNX_REVIEW_UI_SCREENSHOTS;
if (captureRoot) {
    assets.set('/remixicon.css', 'frontend/public/assets/vendor/remixicon-4.6.0/remixicon.css');
    assets.set('/remixicon.woff2', 'frontend/public/assets/vendor/remixicon-4.6.0/remixicon.woff2');
}
const captures = [];
let captureDir;
let browser;

before(async () => {
    browser = await chromium.launch({channel: 'msedge', headless: true});
    if (captureRoot) {
        fs.mkdirSync(captureRoot, {recursive: true});
        captureDir = fs.mkdtempSync(path.join(path.resolve(captureRoot), 'fixture-'));
    }
});
after(async () => {
    await browser?.close();
    if (captureDir && captures.length === 5) {
        const files = [
            'frontend/pages/admin/meow-ai.php',
            'frontend/pages/admin/reviews.php',
            'frontend/public/assets/js/meow-ai-admin.js',
        ];
        const app = Object.fromEntries(files.map(file => [file, sha256(fs.readFileSync(path.join(root, file)))]));
        const receipt = {status: 'GEOMETRY_PASS', fixture: 'intercepted synthetic HTTP', app, captures};
        fs.writeFileSync(path.join(captureDir, 'visual-receipt.json'), JSON.stringify(receipt, null, 2) + '\n', {flag: 'wx'});
        console.log('Visual fixture output: ' + captureDir);
    }
});

function sha256(bytes) { return createHash('sha256').update(bytes).digest('hex'); }

async function capture(f, label, width, height, controls) {
    if (!captureDir) return;
    await f.page.setViewportSize({width, height});
    await f.page.evaluate(() => document.fonts.ready.then(() => undefined));
    await f.field(controls.at(-1)).scrollIntoViewIfNeeded();
    const geometry = await f.dialog.evaluate((dialog, names) => {
        function rect(node) {
            const {x, y, width, height} = node.getBoundingClientRect();
            return {x, y, width, height};
        }
        const targets = names.map(name => {
            const node = dialog.querySelector('[data-review-tool="' + name + '"]');
            const bounds = rect(node);
            const clip = {left: 0, right: innerWidth, top: 0, bottom: innerHeight};
            for (let parent = node.parentElement; parent; parent = parent.parentElement) {
                const style = getComputedStyle(parent);
                const parentRect = parent.getBoundingClientRect();
                if (parent === dialog || style.overflowX !== 'visible') {
                    clip.left = Math.max(clip.left, parentRect.left);
                    clip.right = Math.min(clip.right, parentRect.right);
                }
                if (parent === dialog || style.overflowY !== 'visible') {
                    clip.top = Math.max(clip.top, parentRect.top);
                    clip.bottom = Math.min(clip.bottom, parentRect.bottom);
                }
                if (parent === dialog) break;
            }
            const visible = bounds.width > 0 && bounds.height > 0 && getComputedStyle(node).visibility === 'visible'
                && bounds.x >= clip.left - 1 && bounds.y >= clip.top - 1
                && bounds.x + bounds.width <= clip.right + 1 && bounds.y + bounds.height <= clip.bottom + 1;
            return {name, bounds, visible};
        });
        const noOverlap = targets.every(({bounds: a}, index) => targets.slice(index + 1).every(({bounds: b}) =>
            a.x + a.width <= b.x + 1 || b.x + b.width <= a.x + 1 || a.y + a.height <= b.y + 1 || b.y + b.height <= a.y + 1));
        return {dialog: rect(dialog), viewport: {width: innerWidth, height: innerHeight}, targets, noOverlap,
            noHorizontalOverflow: dialog.scrollWidth <= dialog.clientWidth + 1};
    }, controls);
    assert(geometry.targets.every(target => target.visible), label + ' has a clipped control');
    assert(geometry.noOverlap && geometry.noHorizontalOverflow, label + ' has overlapping controls or overflow');
    const filename = label + '-' + width + 'x' + height + '.png';
    const png = await f.page.screenshot({animations: 'disabled'});
    fs.writeFileSync(path.join(captureDir, filename), png, {flag: 'wx'});
    captures.push({filename, sha256: sha256(png), ...geometry});
}

function html(permitted) {
    let main = view.match(/<main\b[\s\S]*?<\/main>/)[0]
        .replace(/<dialog id="meow-appearance"[\s\S]*?<\/dialog>/, '')
        .replace(/<\?= \$escape\(vynx_url\('\/model\/admin\/meow-ai'\)\) \?>/, '/model/admin/meow-ai')
        .replace(/<\?= \$escape\(vynx_url\('\/cpanel\/reviews'\)\) \?>/, '/cpanel/reviews')
        .replace(/<\?= \$escape\(generate_csrf_token\(\)\) \?>/, 'fixture-csrf');
    if (!permitted) main = main.replace(launcherPattern, '').replace(dialogPattern, '');
    main = main.replace(/<\?[\s\S]*?\?>/g, '');
    return '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" ' +
        'content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/bootstrap.css">' +
        '<link rel="stylesheet" href="/meow.css"><link rel="stylesheet" href="/workflow.css">' +
        (captureRoot ? '<link rel="stylesheet" href="/remixicon.css">' : '') +
        '<body>' + main + '<script src="/meow.js" defer></script></body></html>';
}

async function setup(t, {enabled = true, permitted = true, room = false, width = 1440} = {}) {
    const context = await browser.newContext({viewport: {width, height: 840}, serviceWorkers: 'block'});
    const errors = [];
    t.after(async () => { await context.close(); assert.deepEqual(errors, []); });
    const calls = [];
    let mutation = null;
    const hooks = new Map();
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    page.setDefaultTimeout(4000);
    await context.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.origin !== origin) return route.abort();
        if (assets.has(url.pathname)) return route.fulfill({path: path.join(root, assets.get(url.pathname))});
        if (url.pathname === '/cpanel/meow-ai') {
            return route.fulfill({contentType: 'text/html; charset=utf-8', body: html(permitted)});
        }
        if (url.pathname === '/cpanel/reviews') return route.fulfill({contentType: 'text/html', body: 'Review fixture'});
        if (url.pathname !== '/model/admin/meow-ai') return route.abort();
        const isPost = route.request().method() === 'POST';
        const fields = Object.fromEntries(isPost ? new URLSearchParams(route.request().postData()) : url.searchParams);
        const action = fields.action;
        calls.push(fields);
        if (action.startsWith('review_')) {
            assert(isPost, 'Review actions require POST');
            assert.equal(fields.csrf_token, 'fixture-csrf');
        }
        if (hooks.has(action)) return hooks.get(action)(route, fields);
        if (action === 'state') return route.fulfill({json: ok({
            can_manage: false, settings: {enabled: room, max_message: 2000},
            configured: room, storage_ready: room, review_workflow_enabled: enabled,
        })});
        if (action === 'list') return route.fulfill({json: ok({
            conversations: room ? [{id: '1'.repeat(32), title: 'Hội thoại thử', updated_at: '2026-12-07 05:00:00'}] : [],
        })});
        if (action === 'messages') return route.fulfill({json: ok({
            conversation: {title: 'Hội thoại thử', archived: false}, messages: [],
        })});
        if (action === 'review_list') return route.fulfill({json: ok({
            reviews: [{...item(31, fields.review_status), body: '<img src=x onerror=window.reviewXss=1>'}],
            next_before_id: null,
        })});
        if (action === 'review_preview') {
            mutation = {
                id: Number(fields.review_id), revision: Number(fields.revision), operation: fields.operation,
                from_status: fields.operation === 'approve' ? 'pending' : 'approved',
                to_status: fields.operation === 'approve' ? 'approved' : 'hidden',
                expires_at: Math.floor(Date.now() / 1000) + 90, token,
            };
            return route.fulfill({json: ok({preview: mutation})});
        }
        if (action === 'review_confirm') return route.fulfill({json: ok({receipt: {
            id: mutation.id, revision: mutation.revision + 1, status: mutation.to_status,
            audit_id: '41', url: 'javascript:window.reviewXss=1',
        }})});
        if (action === 'review_cancel') return route.fulfill({json: ok({})});
        return route.fulfill({status: 503, json: {status: 'error', message: 'Unexpected fixture action'}});
    });
    await page.goto(origin + '/cpanel/meow-ai');
    return {
        page, calls, hooks, dialog: page.locator('#meow-review-workflow'),
        field: name => page.locator('[data-review-tool="' + name + '"]'),
        actions: name => calls.filter(call => call.action === name),
        async open() {
            await page.locator('#meow-review-open').click();
            await page.locator('#meow-review-workflow[open]').waitFor();
        },
        async select() {
            await page.locator('[data-review-tool="list"] button').first().click();
            await page.locator('[data-review-tool="selected"]').filter({hasText: '#31'}).waitFor();
        },
        async preview() {
            await page.locator('[data-review-tool="preview"]').click();
            await page.locator('[data-review-tool="approval"]:visible').waitFor();
        },
    };
}

test('capability gates the launcher and the default-off composer command sends no model request', async t => {
    const f = await setup(t, {enabled: false, room: true});
    assert.equal(await f.page.locator('#meow-review-open').isVisible(), false);
    await f.page.locator('#meow-message').fill('Duyệt đánh giá #31');
    await f.page.locator('#meow-send').click();
    await f.page.locator('#meow-notice').filter({hasText: 'chưa khả dụng'}).waitFor();
    assert.equal(f.actions('send').length, 0);
    assert.equal(f.actions('review_list').length, 0);
});

test('the server-rendered permission gate omits the launcher and dialog', async t => {
    const f = await setup(t, {permitted: false});
    assert.equal(await f.page.locator('#meow-review-open').count(), 0);
    assert.equal(await f.dialog.count(), 0);
    assert.equal(f.actions('review_list').length, 0);
});

test('standalone approval works without a room or model, and only explicit confirm creates a receipt', async t => {
    const f = await setup(t);
    assert(await f.page.locator('#meow-message').isDisabled());
    await f.open();
    await f.select();
    assert.equal(await f.dialog.locator('img').count(), 0);
    await f.preview();
    assert.match(await f.field('approval-detail').textContent(), /Chờ duyệt → Đã duyệt · Bản 4/);
    assert.match(await f.field('approval-detail').textContent(), /vẫn kiểm tra điều kiện hiển thị/);
    assert.deepEqual(f.actions('review_preview'), [{
        action: 'review_preview', review_id: '31', revision: '4', operation: 'approve', reason: '', csrf_token: 'fixture-csrf',
    }]);
    assert.equal(f.actions('review_confirm').length, 0);
    await capture(f, 'approve-preview', 1440, 900, ['close', 'cancel', 'confirm']);
    await f.field('confirm').evaluate(button => {
        button.dispatchEvent(new MouseEvent('click', {bubbles: true}));
        button.dispatchEvent(new MouseEvent('click', {bubbles: true}));
    });
    await f.field('notice').filter({hasText: 'Nhật ký #41'}).waitFor();
    assert.deepEqual(f.actions('review_confirm'), [{action: 'review_confirm', token, confirmed: '1', csrf_token: 'fixture-csrf'}]);
    assert.equal(await f.field('link').getAttribute('href'), origin + '/cpanel/reviews?review_id=31#review-31');
    assert.equal(await f.field('link').getAttribute('rel'), 'noopener noreferrer');
    assert.equal(f.actions('send').length, 0);
});

test('mobile hide validates the reason, invalidates changed previews, and renders the exact reason as text', async t => {
    const f = await setup(t, {width: 320});
    await f.open();
    await f.field('filter').selectOption('approved');
    await f.field('list').getByText('Đã duyệt · Bản 4').waitFor();
    await f.select();
    assert(await f.field('preview').isDisabled());
    await f.field('reason').fill('Sai');
    assert(await f.field('preview').isDisabled());
    await f.field('reason').fill('Lý do trước khi sửa');
    await f.preview();
    await f.field('cancel').click();
    await f.field('notice').filter({hasText: 'Đã hủy'}).waitFor();
    assert.equal(f.actions('review_cancel').length, 1);
    await f.preview();
    const exactReason = '<img src=x onerror="window.reviewXss=1"> cần kiểm tra';
    await f.field('reason').fill(exactReason);
    assert.equal(await f.field('approval').isVisible(), false);
    await f.preview();
    assert((await f.field('approval-detail').textContent()).endsWith(exactReason));
    assert.equal(await f.field('approval-detail').locator('img').count(), 0);
    for (const width of [320, 390, 768, 1440]) {
        await f.page.setViewportSize({width, height: 840});
        assert(await f.dialog.evaluate(node => node.scrollWidth <= node.clientWidth + 1));
    }
    let confirmedReason = exactReason;
    if (captureDir) {
        confirmedReason = 'Nội dung cần đối chiếu với chính sách đánh giá. Đã ghi nhận lý do để người quản trị kiểm tra lại trước khi công khai.';
        await f.field('reason').fill(confirmedReason);
        await f.preview();
        await capture(f, 'hide-preview', 390, 844, ['close', 'cancel', 'confirm']);
        await capture(f, 'hide-preview', 320, 844, ['close', 'cancel', 'confirm']);
    }
    await f.field('confirm').click();
    await f.field('notice').filter({hasText: 'Đã ẩn'}).waitFor();
    assert.equal(f.actions('review_preview').at(-1).reason, confirmedReason);
    assert.equal(f.actions('review_confirm').length, 1);
    assert.equal(await f.field('link').getAttribute('href'), origin + '/cpanel/reviews?review_id=31#review-31');
    await capture(f, 'hide-receipt', 390, 844, ['close', 'link']);
    await capture(f, 'hide-receipt', 320, 844, ['close', 'link']);
});

test('an unavailable commit response blocks replay and provides only the official cPanel check link', async t => {
    const f = await setup(t);
    f.hooks.set('review_confirm', route => route.abort());
    await f.open();
    await f.select();
    await f.preview();
    await f.field('confirm').click();
    await f.field('notice').filter({hasText: 'Chưa xác định được kết quả'}).waitFor();
    assert.equal(await f.field('link').getAttribute('href'), origin + '/cpanel/reviews?review_id=31#review-31');
    await f.field('close').click();
    await f.open();
    assert(await f.field('refresh').isDisabled());
    assert.equal(await f.field('approval').isVisible(), false);
    assert.equal(f.actions('review_confirm').length, 1);
    assert.equal(f.actions('review_list').length, 1);
});

test('a stale confirmation clears its preview and requires a fresh manual read', async t => {
    const f = await setup(t);
    f.hooks.set('review_confirm', route => route.fulfill({
        status: 409, json: {status: 'error', message: 'Đánh giá đã thay đổi.'},
    }));
    await f.open();
    await f.select();
    await f.preview();
    await f.field('confirm').click();
    await f.field('notice').filter({hasText: 'Hãy tải lại danh sách'}).waitFor();
    assert.equal(await f.field('approval').isVisible(), false);
    assert(await f.field('preview').isDisabled());
    await f.field('refresh').click();
    await f.field('list').getByText('#31').waitFor();
    assert.equal(f.actions('review_list').length, 2);
    assert.equal(f.actions('review_confirm').length, 1);
});

test('a natural hide command presets metadata only; it neither previews nor confirms', async t => {
    const f = await setup(t, {room: true, width: 390});
    await f.page.locator('#meow-message').fill('Ẩn đánh giá #31');
    await f.page.locator('#meow-send').click();
    await f.field('selected').filter({hasText: '#31'}).waitFor();
    assert.deepEqual(f.actions('review_list'), [{action: 'review_list', review_status: 'approved', before_id: '32', csrf_token: 'fixture-csrf'}]);
    for (const action of ['send', 'review_preview', 'review_confirm']) assert.equal(f.actions(action).length, 0);
});

test('a malformed receipt is not shown as success or rendered as HTML', async t => {
    const f = await setup(t);
    f.hooks.set('review_confirm', route => route.fulfill({json: ok({
        receipt: {id: 31, revision: 5, status: 'approved', audit_id: '<svg onload=window.reviewXss=1>'},
    })}));
    await f.open();
    await f.select();
    await f.preview();
    await f.field('confirm').click();
    await f.field('notice').filter({hasText: 'Chưa xác định được kết quả'}).waitFor();
    assert.equal(await f.field('notice').locator('svg').count(), 0);
    assert.equal(await f.page.evaluate(() => Boolean(window.reviewXss)), false);
});

test('an expired preview requires a fresh list and never dispatches confirmation', async t => {
    const f = await setup(t);
    await f.page.clock.install({time: Date.now()});
    f.hooks.set('review_preview', route => route.fulfill({json: ok({
        preview: {id: 31, revision: 4, operation: 'approve', from_status: 'pending', to_status: 'approved',
            expires_at: Math.floor(Date.now() / 1000) + 123, token},
    })}));
    await f.open();
    await f.select();
    await f.preview();
    await f.page.clock.fastForward(121000);
    await f.field('notice').filter({hasText: 'Bản xem trước đã hết hạn'}).waitFor();
    assert(await f.field('preview').isDisabled());
    assert.equal(await f.field('list').locator('button').count(), 0);
    assert.equal(f.actions('review_confirm').length, 0);
    await f.field('refresh').click();
    await f.field('list').getByText('#31').waitFor();
});

test('list pagination uses the last validated descending ID as its cursor', async t => {
    const f = await setup(t);
    f.hooks.set('review_list', (route, fields) => route.fulfill({json: fields.before_id
        ? ok({reviews: [item(30)], next_before_id: null})
        : ok({reviews: Array.from({length: 20}, (_, index) => item(50 - index)), next_before_id: 31})}));
    await f.open();
    await f.field('more').click();
    await f.field('list').getByText('#30').waitFor();
    assert.equal(await f.field('list').locator('button').count(), 21);
    assert.equal(await f.field('more').isVisible(), false);
    assert.equal(f.actions('review_list').at(-1).before_id, '31');
});
