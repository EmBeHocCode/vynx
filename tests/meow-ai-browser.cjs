const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const i=arg.indexOf('='); return [arg.slice(0,i),arg.slice(i+1)]; }));
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url'] || '')) throw new Error('Isolated fixture only');
const { chromium } = require(args['--module'] || 'playwright');
const output = path.join(require('node:os').tmpdir(), 'vynx-meow-ai-browser');
fs.mkdirSync(output, { recursive: true });
(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'msedge' });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
        const errors = []; page.on('pageerror', error => errors.push(error.message));
        await page.goto(args['--url'] + '/login');
        await page.locator('#username').fill('checkout-demo-8');
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL('**/vps?package=900001');
        await page.goto(args['--url'] + '/cpanel/meow-ai');
        await page.locator('#meow-list button').first().waitFor();
        await page.locator('#meow-shift').click();
        await page.locator('#meow-shift span').filter({hasText:'Check-out'}).waitFor();
        assert.match(await page.locator('#meow-duty-status').textContent(), /Nhân viên trực: 1/);
        await page.locator('#meow-shift').click();
        await page.locator('#meow-shift span').filter({hasText:'Check-in'}).waitFor();
        console.log('PASS: Check-in/check-out ca trực trên giao diện');
        await page.getByRole('button', { name: 'Hội thoại kiểm thử giao diện', exact: true }).click();
        await page.locator('#meow-messages article').nth(79).waitFor();
        for (const theme of ['light', 'dark']) {
            await page.evaluate(value => window.VynxTheme.apply(value, false), theme);
            for (const [name, width, height] of [['desktop',1440,1000], ['tablet',768,1024], ['mobile',390,844], ['narrow',320,740]]) {
                await page.setViewportSize({ width, height });
                await page.locator('.meow-workspace').scrollIntoViewIfNeeded();
                await page.screenshot({ path: path.join(output, `${theme}-${name}.png`) });
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
                const sizes = await page.evaluate(() => {
                    const messages=document.getElementById('meow-messages');
                    const list=document.getElementById('meow-list');
                    return { messages:messages.scrollHeight>messages.clientHeight,list:list.scrollHeight>list.clientHeight, workspace:document.querySelector('.meow-workspace').getBoundingClientRect().height };
                });
                assert.ok(sizes.messages && sizes.list);
                assert.ok(sizes.workspace <= height && sizes.workspace >= 360);
                console.log(`PASS: ${theme} ${name}: list/chat scroll nội bộ, không tràn ngang`);
            }
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.locator('#meow-new').click();
        await page.locator('#meow-title').filter({ hasText: 'Hội thoại mới' }).waitFor();
        await page.locator('#meow-rename').click();
        await page.locator('#meow-name').fill('Chat kiểm thử Enter');
        await page.locator('#meow-name').press('Enter');
        await page.locator('#meow-title').filter({ hasText:'Chat kiểm thử Enter' }).waitFor();
        await page.locator('#meow-message').fill('Test trả lời an toàn');
        await page.locator('#meow-send').click();
        await page.locator('.meow-message[data-speaker=assistant]').waitFor();
        assert.equal(await page.locator('#meow-messages img').count(), 0);
        assert.equal(await page.evaluate(() => window.aiXss), undefined);
        assert.match(await page.locator('#meow-messages').textContent(), /<img src=x/);
        assert.ok(await page.locator('#meow-messages time').count() >= 2);
        console.log('PASS: Tạo, đổi tên Enter, chat, thời gian và XSS plaintext');
        await page.reload();
        await page.getByRole('button', { name:'Chat kiểm thử Enter',exact:true }).click();
        await page.locator('.meow-message[data-speaker=assistant]').waitFor();
        console.log('PASS: Reload vẫn còn hội thoại và tin nhắn');
        page.once('dialog', dialog => dialog.accept());
        await page.locator('#meow-archive').click();
        await page.locator('#meow-title').filter({ hasText:'Chọn hội thoại' }).waitFor();
        await page.getByRole('button', {name:'Chat kiểm thử Enter',exact:true}).waitFor({state:'detached'});
        assert.equal(await page.getByRole('button', {name:'Chat kiểm thử Enter',exact:true}).count(), 0);
        await page.locator('.meow-settings summary').click();
        await page.locator('#meow-enabled').uncheck();
        await page.locator('#meow-settings-form button[type=submit]').click();
        await page.locator('#meow-notice').filter({hasText:'Đã lưu'}).waitFor();
        await page.getByRole('button', {name:'Hội thoại kiểm thử giao diện',exact:true}).click();
        assert.equal(await page.locator('#meow-message').isDisabled(), true);
        assert.deepEqual(errors, []);
        console.log('PASS: Lưu trữ, tắt bot, không lỗi JavaScript');
        await page.locator('#meow-enabled').check();
        await page.locator('#meow-settings-form button[type=submit]').click();
        await page.locator('#meow-notice').filter({hasText:'Đã lưu'}).waitFor();
        const botContext = await browser.newContext({viewport:{width:1440,height:1000}});
        const botPage = await botContext.newPage();
        const botErrors=[]; botPage.on('pageerror',error=>botErrors.push(error.message));
        await botPage.goto(args['--url']+'/login');
        await botPage.locator('#username').fill('meow-ai');
        await botPage.locator('#password').fill('Synthetic-Meow-Account-123!');
        await botPage.locator('#btnLoginPage').click();
        await botPage.waitForURL('**/cpanel/meow-ai');
        await botPage.locator('#meow-new').waitFor({state:'visible'});
        assert.equal(await botPage.locator('#meow-settings-form, #meow-shift, #sidebar').count(),0);
        await botPage.locator('#meow-new').click();
        await botPage.locator('#meow-message').waitFor();
        await botPage.locator('#meow-message').fill('Bot test độc lập');
        await botPage.locator('#meow-send').click();
        await botPage.locator('.meow-message[data-speaker=assistant]').waitFor();
        for (const theme of ['light','dark']) {
            await botPage.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for (const [label,width,height] of [['desktop',1440,1000],['mobile',390,844],['narrow',320,740]]) {
                await botPage.setViewportSize({width,height});
                await botPage.screenshot({path:path.join(output,`bot-${theme}-${label}.png`)});
                assert.ok(await botPage.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            }
        }
        const denied=await botPage.goto(args['--url']+'/cpanel/settings'); assert.equal(denied.status(),403);
        await botPage.goto(args['--url']+'/cpanel/meow-ai');
        await botPage.locator('.meow-message[data-speaker=assistant]').waitFor();
        assert.deepEqual(botErrors,[]);
        await botPage.getByRole('link',{name:'Đăng xuất',exact:true}).click();
        await botPage.waitForURL(args['--url']+'/');
        const expired=await botPage.request.get(args['--url']+'/model/admin/meow-ai?action=state'); assert.equal(expired.status(),401);
        await botContext.close();
        console.log('PASS: Bot dashboard login, scoped chat, theme/mobile, forbidden route, history and logout');
        console.log('SCREENSHOTS=' + output);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
