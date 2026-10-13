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
        page.setDefaultTimeout(30000);
        page.setDefaultNavigationTimeout(30000);
        const errors = []; page.on('pageerror', error => errors.push(error.message));
        await page.goto(args['--url'] + '/login');
        await page.locator('#username').fill('checkout-demo-8');
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL('**/vps?package=900001');
        await page.goto(args['--url'] + '/cpanel/home');
        await page.waitForFunction(()=>document.querySelector('#meow-shift')?.disabled===false);
        await page.locator('#meow-shift').click();
        await page.locator('#meow-shift span').filter({hasText:'Check-out'}).waitFor();
        assert.match(await page.locator('#meow-duty-status').textContent(), /Nhân viên trực: 1/);
        await page.locator('#meow-shift').click();
        await page.locator('#meow-shift span').filter({hasText:'Check-in'}).waitFor();
        console.log('PASS: Check-in/check-out ca trực tại Dashboard home');
        let failedPosts = 0;
        const dutyRoute = /\/model\/admin\/meow-ai(?:\?|$)/;
        await page.route(dutyRoute, async route => {
            if (route.request().method() !== 'POST') return route.continue();
            ++failedPosts;
            await route.fulfill({status:500,contentType:'application/json',body:JSON.stringify({status:'error',message:'Lỗi ca trực giả lập'})});
        });
        await page.locator('#meow-shift').evaluate(el=>{el.click();el.click();});
        await page.locator('#support-duty-error').filter({hasText:'Lỗi ca trực giả lập'}).waitFor();
        assert.equal(failedPosts,1,'Không gửi trùng check-in khi bấm hai lần');
        assert.equal(await page.locator('#meow-shift').isDisabled(),true,'Không cho đổi ca với trạng thái chưa xác nhận');
        await page.unroute(dutyRoute);
        await page.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));
        await page.waitForFunction(()=>document.querySelector('#meow-shift')?.disabled===false);
        assert.equal(await page.locator('#support-duty-error').isVisible(),false);
        assert.equal(await page.locator('#meow-shift span').textContent(),'Check-in');
        console.log('PASS: Ca trực chặn bấm trùng, báo lỗi và kiểm tra lại trạng thái');
        for (const [label,width,height] of [['desktop',1440,1000],['mobile',390,844],['narrow',320,740]]) {
            await page.setViewportSize({width,height});
            await page.locator('#support-duty').scrollIntoViewIfNeeded();
            await page.screenshot({path:path.join(output,`dashboard-duty-${label}.png`)});
            assert.ok(await page.locator('#support-duty').evaluate(el=>{
                const box=el.getBoundingClientRect(); return box.left>=0 && box.right<=innerWidth;
            }));
        }
        await page.setViewportSize({width:1440,height:1000});
        await page.goto(args['--url'] + '/cpanel/meow-ai');
        await page.locator('#meow-list button').first().waitFor();
        assert.equal(await page.locator('#meow-shift').count(),0);
        await page.getByRole('button', { name: 'Hội thoại kiểm thử giao diện', exact: true }).click();
        await page.locator('#meow-messages article').nth(79).waitFor();
        await page.locator('#meow-search').fill('Hội thoại kiểm thử giao diện');
        assert.equal(await page.locator('#meow-list button').count(),1);
        await page.locator('#meow-search').fill('không có hội thoại này');
        assert.equal(await page.locator('#meow-list button').count(),0);
        assert.match(await page.locator('#meow-list').textContent(),/Không tìm thấy/);
        await page.locator('#meow-search').fill('');
        assert.ok(await page.locator('#meow-list button').count()>20);
        assert.ok(await page.locator('#meow-search').evaluate(el=>parseFloat(getComputedStyle(el).paddingLeft)>=30));
        console.log('PASS: Tìm hội thoại, kết quả rỗng và khôi phục danh sách');
        const headerColor = await page.locator('.meow-page').evaluate(node=>getComputedStyle(node).backgroundColor);
        await page.getByRole('button',{name:'Giao diện chat',exact:true}).click();
        await page.locator('#meow-appearance-preset').selectOption('linear');
        await page.locator('#meow-appearance-accent-hex').fill('#25816F');
        await page.locator('#meow-appearance-accent-hex').press('Tab');
        assert.equal(await page.locator('#meow-appearance-preset').inputValue(),'custom');
        await page.locator('#meow-appearance-foreground-hex').fill('invalid');
        await page.locator('#meow-appearance-foreground-hex').press('Tab');
        assert.equal(await page.locator('#meow-appearance-foreground-hex').getAttribute('aria-invalid'),'true');
        assert.equal(await page.locator('.meow-workspace').evaluate(node=>node.style.getPropertyValue('--meow-chat-foreground')),'#E3E4E6');
        await page.locator('#meow-appearance-foreground-hex').fill('#E3E4E6');
        await page.locator('#meow-appearance-foreground-hex').press('Tab');
        for (const [key,value] of [['inset',8],['text',22],['avatar',64],['name',20],['spacing',48]]) {
            await page.locator('#meow-appearance-'+key).evaluate((node,value)=>{node.value=value;node.dispatchEvent(new Event('input',{bubbles:true}));},value);
        }
        await page.screenshot({path:path.join(output,'appearance-desktop.png')});
        await page.getByRole('button',{name:'Đóng',exact:true}).click();
        const visual=await page.locator('.meow-workspace').evaluate(node=>({
            background:getComputedStyle(node).backgroundColor,
            text:getComputedStyle(node.querySelector('.meow-message p')).fontSize,
            name:getComputedStyle(node.querySelector('.meow-message strong')).fontSize,
            avatar:node.querySelector('.meow-message-avatar').getBoundingClientRect().width,
            inset:getComputedStyle(node.querySelector('.meow-messages')).paddingLeft
        }));
        assert.deepEqual(visual,{background:'rgb(15, 15, 17)',text:'22px',name:'20px',avatar:64,inset:'8px'});
        assert.equal(await page.locator('.meow-page').evaluate(node=>getComputedStyle(node).backgroundColor),headerColor);
        await page.reload();
        await page.getByRole('button',{name:'Hội thoại kiểm thử giao diện',exact:true}).click();
        await page.locator('#meow-messages article').nth(79).waitFor();
        assert.equal(await page.locator('.meow-workspace').evaluate(node=>node.style.getPropertyValue('--meow-text')),'22px');
        assert.equal(await page.evaluate(()=>JSON.parse(localStorage.getItem('vynx:meow-appearance:v1:8')).preset),'custom');
        assert.equal(await page.evaluate(()=>localStorage.getItem('vynx:meow-appearance:v1:9')),null);
        for(const width of [1440,768,390,320]) {
            await page.setViewportSize({width,height:1000});
            assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
            await page.getByRole('button',{name:'Giao diện chat',exact:true}).click();
            assert.ok(await page.locator('#meow-appearance').evaluate(node=>{const box=node.getBoundingClientRect();return box.left>=0&&box.right<=innerWidth&&node.scrollWidth<=node.clientWidth;}));
            await page.screenshot({path:path.join(output,`appearance-${width}.png`)});
            await page.locator('#meow-appearance-close').click();
        }
        await page.setViewportSize({width:1440,height:1000});
        await page.getByRole('button',{name:'Giao diện chat',exact:true}).click();
        await page.getByRole('button',{name:'Khôi phục mặc định',exact:true}).click();
        await page.locator('#meow-appearance-close').click();
        assert.equal(await page.locator('#meow-messages').evaluate(node=>getComputedStyle(node).paddingLeft),'24px');
        console.log('PASS: Appearance colors/sizes/inset, invalid hex, account storage, reload/reset and responsive dialog');
        for (const theme of ['light', 'dark']) {
            await page.evaluate(value => window.VynxTheme.apply(value, false), theme);
            for (const [name, width, height] of [['desktop',1440,1000], ['tablet',768,1024], ['mobile',390,844], ['narrow',320,740]]) {
                await page.setViewportSize({ width, height });
                await page.locator('.meow-workspace').scrollIntoViewIfNeeded();
                await page.screenshot({ path: path.join(output, `${theme}-${name}.png`) });
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
                assert.equal(await page.locator('#meow-history-toggle').isVisible(),width<768);
                assert.ok(await page.locator('#meow-composer').evaluate(el=>{
                    const box=el.getBoundingClientRect(); const messages=document.getElementById('meow-messages').getBoundingClientRect();
                    return box.top>=messages.bottom && box.left>=0 && box.right<=innerWidth;
                }));
                if(width<768) {
                    assert.equal(await page.locator('#meow-history').isVisible(),false);
                    await page.locator('#meow-history-toggle').click();
                    assert.equal(await page.locator('#meow-history-toggle').getAttribute('aria-expanded'),'true');
                    assert.equal(await page.locator('#meow-history').getAttribute('aria-modal'),'true');
                    assert.equal(await page.locator('.meow-chat').evaluate(el=>el.inert),true);
                    await page.screenshot({path:path.join(output,`${theme}-${name}-history.png`)});
                }
                const sizes = await page.evaluate(() => {
                    const messages=document.getElementById('meow-messages');
                    const list=document.getElementById('meow-list');
                    return { messages:messages.scrollHeight>messages.clientHeight,list:list.scrollHeight>list.clientHeight, workspace:document.querySelector('.meow-workspace').getBoundingClientRect().height };
                });
                assert.ok(sizes.messages && sizes.list);
                assert.ok(sizes.workspace <= height && sizes.workspace >= 360);
                if(width<768) {
                    await page.locator('#meow-search').press('Escape');
                    assert.equal(await page.locator('#meow-history').isVisible(),false);
                    assert.equal(await page.locator('#meow-history-toggle').getAttribute('aria-expanded'),'false');
                    assert.equal(await page.locator('.meow-chat').evaluate(el=>el.inert),false);
                }
                console.log(`PASS: ${theme} ${name}: list/chat scroll nội bộ, không tràn ngang`);
            }
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.locator('#meow-new').click();
        await page.locator('#meow-title').filter({ hasText: 'Hội thoại mới' }).waitFor();
        await page.locator('.meow-chat-empty').waitFor();
        assert.equal(await page.locator('#meow-send').isDisabled(),true);
        await page.locator('#meow-rename').click();
        await page.locator('#meow-name').fill('Chat kiểm thử Enter');
        await page.locator('#meow-name').press('Enter');
        await page.locator('#meow-title').filter({ hasText:'Chat kiểm thử Enter' }).waitFor();
        await page.locator('#meow-message').fill('Test trả lời an toàn');
        await page.locator('#meow-message').press('Shift+Enter');
        await page.locator('#meow-message').pressSequentially('Dòng thứ hai');
        assert.equal(await page.locator('#meow-message').inputValue(),'Test trả lời an toàn\nDòng thứ hai');
        assert.match(await page.locator('#meow-characters').textContent(),/^\d+ \/ 2000$/);
        let sendCount=0;
        await page.route(dutyRoute,async route=>{
            const fields=new URLSearchParams(route.request().postData()||'');
            if(fields.get('action')!=='send') return route.continue();
            ++sendCount; await new Promise(resolve=>setTimeout(resolve,700)); await route.continue();
        });
        await page.locator('#meow-message').press('Enter');
        await page.locator('.meow-typing').waitFor();
        assert.equal(await page.locator('#meow-message').inputValue(),'','Clear composer before request completes');
        assert.equal(await page.locator('.meow-message[data-delivery=pending]').count(),1);
        assert.match(await page.locator('.meow-message[data-delivery=pending]').textContent(),/Đang gửi/);
        assert.equal(await page.locator('#meow-send').getAttribute('aria-busy'),'true');
        assert.equal(await page.locator('#meow-message').isDisabled(),true);
        await page.locator('.meow-message[data-speaker=assistant]').waitFor();
        await page.locator('.meow-typing').waitFor({state:'detached'});
        await page.waitForFunction(()=>document.getElementById('meow-message').disabled===false);
        await page.unroute(dutyRoute);
        assert.equal(sendCount,1);
        assert.equal(await page.locator('.meow-message[data-speaker=user]').count(),1);
        assert.equal(await page.locator('#meow-message').inputValue(),'');
        assert.equal(await page.locator('#meow-characters').textContent(),'0 / 2000');
        await page.context().grantPermissions(['clipboard-read','clipboard-write'],{origin:args['--url']});
        await page.getByRole('button',{name:'Sao chép câu trả lời',exact:true}).click();
        await page.getByRole('button',{name:'Đã sao chép',exact:true}).waitFor();
        const normalizeLines=value=>value.replace(/\r\n/g,'\n');
        assert.equal(normalizeLines(await page.evaluate(()=>navigator.clipboard.readText())),normalizeLines(await page.locator('.meow-message[data-speaker=assistant] p').textContent()));
        assert.equal(await page.locator('#meow-messages p img').count(), 0);
        assert.ok(await page.locator('.meow-message[data-speaker=user] .meow-message-avatar img').count() >= 1);
        assert.ok(await page.locator('.meow-message[data-speaker=assistant] .meow-message-avatar img').count() >= 1);
        assert.equal(await page.locator('.meow-message[data-speaker=user] strong a').textContent(), 'Fixture User');
        assert.equal(await page.locator('.meow-message[data-speaker=user] strong a').getAttribute('href'), args['--url'] + '/customer/profile');
        assert.equal(await page.evaluate(() => window.aiXss), undefined);
        assert.match(await page.locator('#meow-messages').textContent(), /<img src=x/);
        assert.ok(await page.locator('#meow-messages time').count() >= 2);
        assert.ok(await page.locator('.meow-day').count()>=1);
        await page.evaluate(()=>window.VynxTheme.apply('light',false));
        await page.screenshot({path:path.join(output,'chat-short-light.png')});
        await page.evaluate(()=>window.VynxTheme.apply('dark',false));
        await page.screenshot({path:path.join(output,'chat-short-dark.png')});
        for(const width of [390,320]) {
            await page.setViewportSize({width,height:844});
            await page.screenshot({path:path.join(output,`chat-short-dark-${width}.png`)});
            assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            await page.locator('#meow-history-toggle').click();
            await page.getByRole('button',{name:'Chat kiểm thử Enter',exact:true}).click();
            assert.equal(await page.locator('#meow-history').isVisible(),false);
        }
        await page.setViewportSize({width:1440,height:1000});
        await page.evaluate(()=>window.VynxTheme.apply('light',false));
        console.log('PASS: Enter/Shift+Enter, chờ phản hồi, không gửi trùng, clipboard, ngày/giờ và XSS plaintext');
        await page.reload();
        await page.getByRole('button', { name:'Chat kiểm thử Enter',exact:true }).click();
        await page.locator('.meow-message[data-speaker=assistant]').waitFor();
        console.log('PASS: Reload vẫn còn hội thoại và tin nhắn');
        await page.route(dutyRoute,async route=>{
            const fields=new URLSearchParams(route.request().postData()||'');
            if(fields.get('action')!=='send') return route.continue();
            await route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({status:'error',message:'Bot tạm thời không khả dụng'})});
        });
        await page.locator('#meow-message').fill('Bản nháp giữ lại khi gửi lỗi');
        await page.locator('#meow-message').press('Enter');
        await page.locator('#meow-notice').filter({hasText:'Bot tạm thời không khả dụng'}).waitFor();
        await page.waitForFunction(()=>document.getElementById('meow-message').disabled===false);
        assert.equal(await page.locator('#meow-message').inputValue(),'Bản nháp giữ lại khi gửi lỗi');
        assert.equal(await page.locator('#meow-message').isDisabled(),false);
        assert.equal(await page.locator('.meow-typing').count(),0);
        assert.equal(await page.locator('.meow-message[data-speaker=user]').count(),1);
        await page.unroute(dutyRoute);
        await page.locator('#meow-message').fill('');
        console.log('PASS: Gửi lỗi giữ bản nháp, gỡ chờ phản hồi và không giữ tin nhắn giả');
        page.once('dialog', dialog => dialog.accept());
        await page.locator('#meow-archive').click();
        await page.locator('#meow-title').filter({ hasText:'Chọn hội thoại' }).waitFor();
        await page.getByRole('button', {name:'Chat kiểm thử Enter',exact:true}).waitFor({state:'detached'});
        assert.equal(await page.getByRole('button', {name:'Chat kiểm thử Enter',exact:true}).count(), 0);
        await page.locator('#meow-archived-tab').click();
        await page.getByRole('button', {name:'Chat kiểm thử Enter',exact:true}).click();
        await page.locator('#meow-memory').filter({hasText:'Đã đồng bộ'}).waitFor();
        assert.equal(await page.locator('#meow-message').isDisabled(),true);
        page.once('dialog', dialog => dialog.accept());
        await page.getByRole('button',{name:'Khôi phục',exact:true}).click();
        await page.locator('#meow-title').filter({hasText:'Chọn hội thoại'}).waitFor();
        await page.locator('#meow-active-tab').click();
        await page.getByRole('button', {name:'Chat kiểm thử Enter',exact:true}).click();
        await page.locator('#meow-title').filter({hasText:'Chat kiểm thử Enter'}).waitFor();
        page.once('dialog', dialog => dialog.dismiss());
        await page.locator('#meow-delete').click();
        assert.equal(await page.locator('#meow-title').textContent(),'Chat kiểm thử Enter');
        page.once('dialog', dialog => dialog.accept());
        await page.locator('#meow-delete').click();
        await page.locator('#meow-title').filter({hasText:'Chọn hội thoại'}).waitFor();
        assert.equal(await page.getByRole('button', {name:'Chat kiểm thử Enter',exact:true}).count(),0);
        console.log('PASS: Lưu trữ, khôi phục, bộ nhớ riêng, xóa có xác nhận và danh tính thật');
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
        botPage.setDefaultTimeout(30000);
        botPage.setDefaultNavigationTimeout(30000);
        const botErrors=[]; botPage.on('pageerror',error=>botErrors.push(error.message));
        await botPage.goto(args['--url']+'/login');
        await botPage.locator('#username').fill('meow-ai');
        await botPage.locator('#password').fill('Synthetic-Meow-Account-123!');
        await botPage.locator('#btnLoginPage').click();
        await botPage.waitForURL('**/home');
        await botPage.locator('.vynx-home').waitFor();
        assert.equal(await botPage.locator('#meow-console').count(),0);
        if (await botPage.locator('[data-console-policy-gate]').count()) {
            await botPage.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
            await botPage.locator('[data-policy-checkbox]').check();
            const accepted=botPage.waitForResponse(response=>response.url().endsWith('/model/legal/accept') && response.request().method()==='POST');
            await botPage.locator('[data-policy-submit]').click();
            assert.equal((await (await accepted).json()).status,'success');
            await botPage.locator('[data-console-policy-gate]').waitFor({state:'detached'});
        }
        assert.equal(await botPage.locator('.pc-sidebar .pc-hasmenu').count(),1);
        assert.equal(await botPage.locator('.pc-sidebar a[href="/deposit"], .pc-sidebar a[href="/hosting"], .pc-sidebar a[href="/cpanel/home"]').count(),0);
        assert.equal(await botPage.locator('.vynx-home .btn-vps-buy, .vynx-home a[href^="/hosting/"]').count(),0);
        for (const theme of ['light','dark']) {
            await botPage.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for (const [label,width,height] of [['desktop',1440,1000],['tablet',768,1024],['mobile',390,844],['narrow',320,740]]) {
                await botPage.setViewportSize({width,height});
                await botPage.screenshot({path:path.join(output,`bot-console-${theme}-${label}.png`)});
                assert.ok(await botPage.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            }
        }
        await botPage.goto(args['--url']+'/cpanel/meow-ai');
        await botPage.waitForURL('**/home');
        assert.equal(await botPage.locator('#meow-admin, a[href="/cpanel/meow-ai"]').count(),0);
        assert.equal((await botPage.request.get(args['--url']+'/model/admin/meow-ai?action=list')).status(),403);
        await botPage.setViewportSize({width:1440,height:1000});
        await botPage.getByRole('link',{name:'Vynx - Landing page',exact:true}).click();
        await botPage.waitForURL(args['--url']+'/');
        await botPage.locator('.landing-hero').waitFor();
        assert.equal(await botPage.locator('[data-support-chat], [data-support-chat-open]').count(),0);
        await botPage.screenshot({path:path.join(output,'bot-landing.png')});
        await botPage.goto(args['--url']+'/home');
        await botPage.locator('.vynx-home').waitFor();
        if (await botPage.locator('[data-console-policy-gate]').count()) {
            await botPage.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
            await botPage.locator('[data-policy-checkbox]').check();
            const accepted=botPage.waitForResponse(response=>response.url().endsWith('/model/legal/accept') && response.request().method()==='POST');
            await botPage.locator('[data-policy-submit]').click();
            assert.equal((await (await accepted).json()).status,'success');
            await botPage.locator('[data-console-policy-gate]').waitFor({state:'detached'});
        }
        assert.equal(await botPage.locator('.pc-sidebar a[href="/deposit"], .pc-sidebar a[href="/hosting"], .pc-sidebar a[href="/cpanel/home"]').count(),0);
        await botPage.locator('.pc-header').getByRole('link',{name:'Mở menu tài khoản'}).click();
        await botPage.getByRole('link',{name:'Chi tiết tài khoản',exact:true}).click();
        await botPage.locator('#formChangeMail').waitFor();
        assert.equal(await botPage.locator('#input_new_email, #input_phone, #input_cccd').count(),0);
        assert.equal(await botPage.locator('.account-sidebar').count(),1);
        assert.equal(await botPage.locator('.account-menu a[href="/customer/profile"]').count(),1);
        assert.match(await botPage.locator('#formChangePassword').innerText(),/20–128 byte/);
        for (const theme of ['light','dark']) {
            await botPage.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for (const [label,width,height] of [['desktop',1440,1000],['tablet',768,1024],['mobile',390,844],['narrow',320,740]]) {
                await botPage.setViewportSize({width,height});
                await botPage.screenshot({path:path.join(output,`bot-profile-${theme}-${label}.png`)});
                assert.ok(await botPage.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
                assert.ok(await botPage.evaluate(()=>{
                    const card=document.querySelector('.profile-card').getBoundingClientRect();
                    const sidebar=document.querySelector('.pc-sidebar')?.getBoundingClientRect();
                    return card.left>=0 && card.right<=innerWidth && (innerWidth<1024 || !sidebar || card.left>=sidebar.right);
                }));
                assert.ok(await botPage.evaluate(()=>{
                    const account=document.querySelector('.account-sidebar').getBoundingClientRect();
                    const sidebar=document.querySelector('.pc-sidebar')?.getBoundingClientRect();
                    return account.left>=0 && account.right<=innerWidth && (innerWidth<1024 || !sidebar || account.left>=sidebar.right);
                }));
            }
        }
        await botPage.setViewportSize({width:1440,height:1000});
        await botPage.locator('#input_real_name').fill('Meow browser test');
        const nameSaved=botPage.waitForResponse(response=>response.url().endsWith('/model/update/info') && response.request().method()==='POST');
        await botPage.locator('#btnChangeMail').click();
        assert.equal((await (await nameSaved).json()).status,'success');
        await botPage.waitForFunction(()=>document.querySelector('#btnChangeMail')?.disabled===false);
        await botPage.reload();
        await botPage.locator('#input_real_name').waitFor();
        assert.equal(await botPage.locator('#input_real_name').inputValue(),'Meow browser test');
        const imageData=await botPage.evaluate(()=>{
            const canvas=document.createElement('canvas'); canvas.width=128;canvas.height=128;
            const ctx=canvas.getContext('2d');ctx.fillStyle='#269c80';ctx.fillRect(0,0,128,128);
            return canvas.toDataURL('image/png').split(',')[1];
        });
        await botPage.locator('#avatarInput').setInputFiles({name:'test-avatar.png',mimeType:'image/png',buffer:Buffer.from(imageData,'base64')});
        await botPage.locator('#avatarEditorModal').waitFor({state:'visible'});
        const avatarSaved=botPage.waitForResponse(response=>response.url().endsWith('/model/update/avatar') && response.request().method()==='POST');
        await botPage.locator('#avatarEditorSave').click();
        const avatarResult=await (await avatarSaved).json();assert.equal(avatarResult.status,'success');
        await botPage.locator('#avatarEditorModal').waitFor({state:'hidden'});
        assert.match(await botPage.locator('#profileAvatar').getAttribute('src'),/\/upload\/avatars\/avatar-/);
        await botPage.reload();
        assert.match(await botPage.locator('#profileAvatar').getAttribute('src'),/\/upload\/avatars\/avatar-/);
        console.log('PASS: Bot Console/profile, responsive themes, own name and avatar save/reload');
        const denied=await botPage.goto(args['--url']+'/cpanel/settings'); assert.equal(denied.status(),403);
        await botPage.goto(args['--url']+'/home');
        await botPage.locator('.vynx-home').waitFor();
        assert.deepEqual(botErrors,[]);
        await botPage.locator('.pc-header').getByRole('link',{name:'Mở menu tài khoản'}).click();
        await botPage.locator('.pc-header').getByRole('link',{name:/Đăng xuất/}).click();
        await botPage.waitForURL(args['--url']+'/');
        const expired=await botPage.request.get(args['--url']+'/model/admin/meow-ai?action=state'); assert.equal(expired.status(),401);
        await botContext.close();
        console.log('PASS: Bot Console, logo về Landing, chặn tự chat và đăng xuất');
        console.log('SCREENSHOTS=' + output);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
