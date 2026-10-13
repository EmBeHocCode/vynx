const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const index = arg.indexOf('='); return [arg.slice(0, index), arg.slice(index + 1)]; }));
const base = args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw new Error('Only isolated fixture allowed');
const { chromium } = require(args['--module'] || 'playwright');
const output = path.join(require('node:os').tmpdir(), 'vynx-server-metrics-browser');
fs.mkdirSync(output, { recursive: true });
(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'msedge' });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
        const errors = []; page.on('pageerror', error => errors.push(error.message));
        await page.goto(base + '/login');
        await page.locator('#username').fill('checkout-demo-8');
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL('**/vps?package=900001');
        await page.goto(base + '/cpanel/home');
        const totalRevenue = page.locator('.vynx-admin-metric').filter({has:page.getByText('Tổng tiền khách nạp', {exact:true})}).locator('strong');
        const todayRevenue = page.locator('.vynx-admin-metric').filter({has:page.getByText('Tiền nạp hôm nay', {exact:true})}).locator('strong');
        assert.equal(await totalRevenue.textContent(), '590.000đ');
        assert.equal(await todayRevenue.textContent(), '550.000đ');
        const panel = page.locator('#server-metrics');
        await panel.locator('[data-status]').filter({ hasText: /Đã cập nhật|Một số chỉ số/ }).waitFor();
        assert.notEqual(await panel.locator('[data-metric="memory"]').textContent(), '—');
        for (const theme of ['light', 'dark']) {
            await page.evaluate(value => window.VynxTheme.apply(value, false), theme);
            for (const [name, width, height] of [['desktop', 1440, 1000], ['tablet', 768, 1024], ['mobile', 390, 844], ['narrow', 320, 740]]) {
                await page.setViewportSize({ width, height });
                await page.evaluate(() => window.Dashmix.layout('sidebar_open'));
                await page.locator('#sidebar .vynx-admin-sidebar-header').scrollIntoViewIfNeeded();
                await page.waitForTimeout(350);
                const headerIssues = await page.locator('.vynx-admin-sidebar-header').evaluate(header => {
                    const bounds = header.getBoundingClientRect();
                    const visible = node => node.getClientRects().length > 0 && getComputedStyle(node).visibility !== 'hidden';
                    const items = [...header.querySelectorAll('.vynx-admin-logo-box, .vynx-admin-role, button')].filter(visible);
                    const issues = [];
                    const logo = header.querySelector('.vynx-admin-logo-box').getBoundingClientRect();
                    const role = header.querySelector('.vynx-admin-role');
                    if (visible(role)) {
                        const label = role.getBoundingClientRect();
                        if (Math.abs(label.top + label.height / 2 - logo.top - logo.height / 2) > 1) issues.push('Admin label must align with logo');
                    }
                    for (const [index, item] of items.entries()) {
                        const box = item.getBoundingClientRect();
                        if (box.left < bounds.left || box.right > bounds.right || box.top < bounds.top || box.bottom > bounds.bottom) issues.push('Outside header: ' + item.className);
                        if (item.scrollWidth > item.clientWidth + 1) issues.push('Clipped content: ' + item.className);
                        for (const other of items.slice(index + 1)) {
                            const next = other.getBoundingClientRect();
                            if (box.left < next.right && box.right > next.left && box.top < next.bottom && box.bottom > next.top) issues.push('Overlapping header controls');
                        }
                    }
                    return issues;
                });
                assert.deepEqual(headerIssues, [], `${theme} ${name}: logo, Admin label and controls fit`);
                await page.screenshot({ path: path.join(output, `sidebar-${theme}-${name}.png`) });
                if (width < 992) {
                    await page.locator('#sidebar [data-action="sidebar_close"]').click();
                    await page.waitForFunction(() => !document.querySelector('#page-container').classList.contains('sidebar-o-xs'));
                }
                assert.equal(await page.locator('[data-vynx-sound-toggle]').count(), 1);
                assert.equal(await page.locator('#sidebar [data-theme-toggle], #sidebar [data-vynx-sound-toggle]').count(), 0);
                const sound = page.locator('#page-header [data-vynx-sound-toggle]');
                const pressed = await sound.getAttribute('aria-pressed');
                await sound.click();
                assert.notEqual(await sound.getAttribute('aria-pressed'), pressed);
                await sound.click();
                const toggle = page.locator('#page-header [data-theme-toggle]');
                const previousTheme = await page.locator('html').getAttribute('data-theme');
                await toggle.click();
                assert.notEqual(await page.locator('html').getAttribute('data-theme'), previousTheme);
                await toggle.click();
                const toolbarIssues = await page.locator('#page-header > .content-header').evaluate(header => {
                    const items = [...header.querySelectorAll('button, a.btn')].filter(node => node.offsetWidth > 0);
                    return items.flatMap((item, index) => {
                        const box = item.getBoundingClientRect();
                        const issues = box.left < 0 || box.right > innerWidth ? ['Outside toolbar'] : [];
                        for (const other of items.slice(index + 1)) {
                            const next = other.getBoundingClientRect();
                            if (box.left < next.right && box.right > next.left && box.top < next.bottom && box.bottom > next.top) issues.push('Overlapping toolbar controls');
                        }
                        return issues;
                    });
                });
                assert.deepEqual(toolbarIssues, [], `${theme} ${name}: toolbar fits`);
                await panel.scrollIntoViewIfNeeded();
                await page.screenshot({ path: path.join(output, `${theme}-${name}.png`) });
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), true);
                const moneyOverflow = await totalRevenue.evaluate(node => node.scrollWidth > node.clientWidth + 1);
                assert.equal(moneyOverflow, false, 'Full currency amount fits the metric');
                const overflows = await panel.evaluate(node => [...node.querySelectorAll('strong, span, label, button')].filter(child => child.scrollWidth > child.clientWidth + 1 && getComputedStyle(child).display !== 'inline').map(child => child.textContent));
                assert.deepEqual(overflows, []);
                console.log(`PASS: ${theme} ${name} không tràn chữ/ngang`);
            }
        }
        await panel.locator('[data-auto-refresh]').uncheck();
        let requests = 0;
        const sample = { status:'ok', os:'Windows', cpu_percent:92, cpu_cores:4, cpu_threads:8, memory_total_bytes:1073741824, memory_used_bytes:536870912, memory_percent:50, processes:100, uptime_seconds:123456, sampled_at:Math.floor(Date.now()/1000), stale:false };
        await page.route('**/model/admin/server-metrics', async route => { requests++; await route.fulfill({ json: sample }); });
        await panel.locator('[data-refresh]').click();
        await panel.locator('[data-metric="cpu"]').filter({ hasText:'92%' }).waitFor();
        assert.equal(await panel.locator('[data-meter="cpu"]').getAttribute('data-high'), 'true');
        await page.clock.install();
        await page.clock.runFor(31000);
        assert.equal(requests, 1);
        await panel.locator('[data-auto-refresh]').check();
        await page.waitForFunction(() => !document.querySelector('[data-refresh]').disabled);
        const before = requests;
        await page.clock.runFor(31000);
        await page.waitForFunction(() => !document.querySelector('[data-refresh]').disabled);
        assert.ok(requests > before);
        console.log('PASS: Cập nhật tay, cảnh báo CPU cao, tắt/bật polling 30 giây');
        await page.evaluate(() => { Object.defineProperty(document, 'hidden', { configurable:true, value:true }); document.dispatchEvent(new Event('visibilitychange')); });
        const hiddenRequests = requests;
        await page.clock.runFor(31000);
        assert.equal(requests, hiddenRequests);
        sample.sampled_at = await page.evaluate(() => Math.floor(Date.now()/1000));
        await page.evaluate(() => { Object.defineProperty(document, 'hidden', { configurable:true, value:false }); document.dispatchEvent(new Event('visibilitychange')); });
        await page.waitForFunction(() => !document.querySelector('[data-refresh]').disabled);
        assert.ok(requests > hiddenRequests);
        console.log('PASS: Tab ẩn dừng đo định kỳ, quay lại cập nhật ngay');
        await panel.locator('[data-auto-refresh]').uncheck();
        sample.cpu_percent = 0; sample.cpu_cores = null; sample.status = 'partial';
        await panel.locator('[data-refresh]').click();
        await panel.locator('[data-status]').filter({ hasText:'Một số chỉ số' }).waitFor();
        assert.equal(await panel.locator('[data-metric="cpu"]').textContent(), '0%');
        assert.equal(await panel.locator('[data-metric="cores"]').textContent(), 'Không đọc được số nhân');
        sample.stale = true;
        await panel.locator('[data-refresh]').click();
        await panel.locator('[data-status]').filter({ hasText:'Dữ liệu cũ' }).waitFor();
        sample.sampled_at -= 121;
        await panel.locator('[data-refresh]').click();
        await panel.locator('[data-status]').filter({ hasText:'Không lấy được thống kê' }).waitFor();
        assert.equal(await panel.locator('[data-metric="cpu"]').textContent(), '—');
        console.log('PASS: CPU 0% thật, dữ liệu thiếu/stale/quá hạn có trạng thái rõ ràng');
        await page.unroute('**/model/admin/server-metrics');
        await page.route('**/model/admin/server-metrics', route => route.fulfill({ status:503, json:{status:'error'} }));
        await panel.locator('[data-refresh]').click();
        await panel.locator('[data-status]').filter({ hasText:'Không lấy được thống kê' }).waitFor();
        assert.equal(await panel.locator('[data-metric="cpu"]').textContent(), '—');
        assert.equal(await panel.locator('[data-meter="cpu"]').isVisible(), false);
        await page.screenshot({ path:path.join(output, 'error-mobile.png') });
        await page.unroute('**/model/admin/server-metrics');
        await page.route('**/model/admin/server-metrics', route => route.fulfill({ status:401, json:{status:'error'} }));
        await panel.locator('[data-refresh]').click();
        await panel.locator('[data-status]').filter({ hasText:'Phiên đăng nhập' }).waitFor();
        assert.equal(await panel.locator('[data-auto-refresh]').isDisabled(), true);
        assert.equal(await panel.locator('[data-refresh]').isDisabled(), true);
        assert.deepEqual(errors, []);
        console.log('PASS: API lỗi không hiện 0% giả; hết quyền dừng polling; không lỗi JavaScript');
        console.log('Ảnh kiểm tra: ' + output);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
