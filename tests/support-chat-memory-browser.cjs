const assert = require('node:assert/strict');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const at=arg.indexOf('='); return [arg.slice(0,at),arg.slice(at+1)]; }));
assert.match(args['--url'] || '', /^http:\/\/127\.0\.0\.1:\d+$/);
const {chromium} = require(args['--module'] || 'playwright');
(async () => {
    const browser = await chromium.launch({headless:true,channel:'msedge'});
    try {
        const admin = await browser.newContext();
        const login = async (context,id) => {
            const html=await (await context.request.get(args['--url']+'/login')).text();
            const csrf=html.match(/var csrf_token = "([^"]+)"/)[1];
            const response=await context.request.post(args['--url']+'/model/login',{form:{csrf_token:csrf,username:'support-demo-'+id,password:'Test-only-login-123!'}});
            assert.equal((await response.json()).status,'success');
            const home=await (await context.request.get(args['--url']+'/')).text();
            return JSON.parse(home.match(/window\.vynxSupportChatConfig\s*=\s*(\{[^\n]+\});/)[1]).csrfToken;
        };
        const adminCsrf=await login(admin,8);
        for (const authenticated of [false,true]) {
            const context=await browser.newContext();
            await context.route('**/*',route=>{
                const url=new URL(route.request().url());
                return url.origin===args['--url'] || ['data:','blob:'].includes(url.protocol) ? route.continue() : route.abort();
            });
            if(authenticated) await login(context,6);
            const page=await context.newPage(),errors=[],ends=[];
            page.on('pageerror',e=>errors.push(e.message));
            page.on('request',r=>{if(r.url().endsWith('/model/support-chat')&&new URLSearchParams(r.postData()||'').get('action')==='end')ends.push(r);});
            const open=async()=>{
                await page.locator('[data-support-chat-open]').first().click();
                await page.locator('[data-support-chat-conversation]').waitFor({state:'visible'});
            };
            await page.goto(args['--url']+'/');
            await page.locator('[data-support-chat-open]').first().click();
            if(!authenticated){
                const identity=page.locator('[data-support-chat-identity]');await identity.waitFor({state:'visible'});
                await identity.locator('[name="guest_name"]').fill('Temporary Guest');
                await identity.locator('[name="guest_email"]').fill('temporary@example.invalid');
                await identity.locator('button').click();
            }
            const message=(authenticated?'Member':'Guest')+' persistent message';
            await page.locator('[data-support-chat-composer] textarea').fill(message);
            const sent=page.waitForResponse(r=>r.url().endsWith('/model/support-chat')&&new URLSearchParams(r.request().postData()||'').get('action')==='send');
            await page.locator('[data-support-chat-composer] button').click();
            const result=await (await sent).json(); assert.equal(result.status,'success');
            const ticket=result.ticket_id;
            await page.getByText(message,{exact:true}).waitFor();
            const original=await page.evaluate(()=>JSON.parse(Object.keys(sessionStorage).filter(key=>key.startsWith('vynx-support-session-v2:')).map(key=>sessionStorage.getItem(key))[0]));
            for(const target of ['reload','/home','/console']){
                if(target==='reload')await page.reload();else await page.goto(args['--url']+target);
                await open();await page.getByText(message,{exact:true}).waitFor();
                const saved=await page.evaluate(()=>JSON.parse(Object.keys(sessionStorage).filter(key=>key.startsWith('vynx-support-session-v2:')).map(key=>sessionStorage.getItem(key))[0]));
                assert.equal(saved.visitToken,original.visitToken);assert.equal(saved.owner,original.owner);
                assert(!JSON.stringify(saved).includes(message)&&!JSON.stringify(saved).includes('temporary@example.invalid'));
            }
            // Cache-bypassing reload also must not be interpreted as consent to delete.
            const cdp=await context.newCDPSession(page);await cdp.send('Network.setCacheDisabled',{cacheDisabled:true});await page.reload();
            await open();await page.getByText(message,{exact:true}).waitFor();
            assert.equal(ends.length,0);
            const closed=await (await admin.request.post(args['--url']+'/model/admin/ticket/action',{form:{action:'close',ticket_id:String(ticket),csrf_token:adminCsrf}})).json();assert.equal(closed.status,'success');
            await page.locator('[data-support-chat-completion]').waitFor({state:'visible'});
            await page.reload();await open();
            await page.locator('[data-support-chat-completion]').waitFor({state:'visible'});
            const continued=page.waitForResponse(r=>r.url().endsWith('/model/support-chat')&&new URLSearchParams(r.request().postData()||'').get('action')==='continue');
            await page.locator('[data-support-chat-continue]').click();
            const reopened=await (await continued).json();assert.equal(reopened.ticket_id,ticket);assert.equal(reopened.ticket_status,'open');
            await page.locator('[data-support-chat-completion]').waitFor({state:'hidden'});
            await page.getByText(message,{exact:true}).waitFor();
            await page.locator('[data-support-chat-composer] textarea').fill('Follow-up in the same ticket');
            const followup=page.waitForResponse(r=>r.url().endsWith('/model/support-chat')&&new URLSearchParams(r.request().postData()||'').get('action')==='send');
            await page.locator('[data-support-chat-composer] button').click();
            const sentAgain=await (await followup).json();assert.equal(sentAgain.status,'success');assert.equal(sentAgain.ticket_id,ticket);
            await page.locator('[data-support-chat-close]').last().click();
            await page.locator('[data-support-chat-end]').click();
            await page.locator('[data-support-chat]').waitFor({state:'hidden'});
            assert.equal(ends.length,1);
            assert.equal(await page.evaluate(()=>Object.keys(sessionStorage).filter(key=>key.startsWith('vynx-support-session-v2:')).length),0);
            await page.reload();await page.locator('[data-support-chat-open]').first().click();
            if(authenticated)await page.locator('[data-support-chat-conversation]').waitFor({state:'visible'});else await page.locator('[data-support-chat-identity]').waitFor({state:'visible'});
            assert.equal(await page.locator('.landing-support-message').count(),0);
            assert.deepEqual(errors,[]);
            await context.close();
        }
        console.log('PASS: guest/member keep the same conversation across F5, cache bypass, landing/home/console, closed-state reload, continue and follow-up; only explicit end clears it; no contacts/messages in storage');
    }finally{await browser.close();}
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
