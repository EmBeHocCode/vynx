const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url']||'')) throw new Error('Isolated fixture only');
const {chromium}=require(args['--module']||'playwright');
(async()=>{
    const browser=await chromium.launch({headless:true,channel:args['--channel']||'msedge'});
    const output=args['--out']||path.join(require('node:os').tmpdir(),'vynx-console-quick-support');
    fs.mkdirSync(output,{recursive:true});
    try {
        const context=await browser.newContext();
        assert.equal(await (await context.request.get(args['--url']+'/__health')).text(),'support-chat-fixture');
        await context.route('**/*',route=>{
            const url=new URL(route.request().url());
            return url.origin===args['--url']||['data:','blob:'].includes(url.protocol)?route.continue():route.abort();
        });
        const loginPage=await context.request.get(args['--url']+'/login');
        const csrf=(await loginPage.text()).match(/var csrf_token = "([^"]+)"/)[1];
        const result=await context.request.post(args['--url']+'/model/login',{form:{csrf_token:csrf,username:'support-demo-4',password:'Test-only-login-123!'}});
        assert.equal((await result.json()).status,'success');
        const page=await context.newPage();
        const errors=[];page.on('pageerror',error=>errors.push(error.message));
        await page.goto(args['--url']+'/console');
        if(await page.locator('[data-console-policy-gate]').count()) {
            await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
            await page.locator('[data-policy-checkbox]').check();
            const accepted=page.waitForResponse(response=>response.url().endsWith('/model/legal/accept')&&response.request().method()==='POST');
            await page.locator('[data-policy-submit]').click();
            assert.equal((await (await accepted).json()).status,'success');
            await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
        }
        assert.equal(await page.locator('[data-support-chat]').count(),1);
        const trigger=page.locator('.vynx-quick-support').first();
        assert.equal(await trigger.evaluate(el=>el.tagName),'BUTTON');
        await trigger.click();
        await page.locator('[data-support-chat-conversation]').waitFor({state:'visible'});
        assert.equal(new URL(page.url()).pathname,'/console');
        assert.equal(await page.locator('[data-support-chat-identity]').isVisible(),false);
        console.log('PASS: Console quick support opens in place with authenticated identity');
        for(const theme of ['light','dark']) {
            await page.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for(const width of [1440,768,390,320]) {
                await page.setViewportSize({width,height:844});
                await page.waitForTimeout(200);
                const bounds=await page.locator('.landing-support-chat-dialog').boundingBox();
                assert.ok(bounds.width>0&&bounds.x>=-1&&bounds.x+bounds.width<=width+1,JSON.stringify(bounds));
                const overflow=await page.locator('.landing-support-chat-dialog').evaluate(el=>el.scrollWidth>el.clientWidth+1);
                assert.equal(overflow,false);
                await page.locator('.landing-support-chat-dialog').screenshot({path:path.join(output,`quick-support-${theme}-${width}.png`)});
            }
        }
        await page.locator('[data-support-chat-composer] textarea').fill('Tôi cần hỗ trợ kiểm tra dịch vụ trong Console.');
        await page.locator('[data-support-chat-composer] button[type=submit]').click();
        await page.getByText('Tôi cần hỗ trợ kiểm tra dịch vụ trong Console.',{exact:true}).waitFor();
        assert.equal(new URL(page.url()).pathname,'/console');
        await page.locator('.landing-support-chat-header [data-support-chat-close]').click();
        await page.locator('[data-support-chat-end]').click();
        await page.locator('[data-support-chat]').waitFor({state:'hidden'});
        assert.deepEqual(errors,[]);
        console.log('PASS: Chat sends and ends safely without navigating to Ticket or calling a live AI model');
        console.log('PASS: Console chat fits desktop/tablet/mobile in light and dark themes');
        const guest=await browser.newContext();
        await guest.route('**/*',route=>{
            const url=new URL(route.request().url());
            return url.origin===args['--url']||['data:','blob:'].includes(url.protocol)?route.continue():route.abort();
        });
        const guestPage=await guest.newPage();
        await guestPage.goto(args['--url']+'/console');
        assert.equal(await guestPage.locator('[data-support-chat]').count(),1);
        assert.equal(await guestPage.evaluate(()=>window.vynxSupportChatConfig.isAuthenticated),false);
        assert.equal(await guestPage.evaluate(()=>window.vynxSupportChatConfig.userId),null);
        await guestPage.locator('.vynx-quick-support').first().click();
        await guestPage.locator('[data-support-chat-identity]').waitFor({state:'visible'});
        await guestPage.locator('[name="guest_name"]').fill('Console guest fixture');
        await guestPage.locator('[name="guest_email"]').fill('fixture@example.invalid');
        await guestPage.locator('[data-support-chat-identity] button[type="submit"]').click();
        await guestPage.locator('[data-support-chat-conversation]').waitFor({state:'visible'});
        assert.equal(new URL(guestPage.url()).pathname,'/console');
        await guestPage.locator('.landing-support-chat-header [data-support-chat-close]').click();
        await guestPage.locator('[data-support-chat]').waitFor({state:'hidden'});
        await guest.close();
        console.log('PASS: Guest Console also opens quick support without borrowing an authenticated identity');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
