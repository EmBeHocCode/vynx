const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const i=arg.indexOf('='); return [arg.slice(0,i),arg.slice(i+1)]; }));
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url'] || '')) throw new Error('Isolated fixture only');
const {chromium} = require(args['--module'] || 'playwright');
(async () => {
    const browser=await chromium.launch({headless:true,channel:'msedge'});
    try {
        const page=await browser.newPage({viewport:{width:1440,height:1000}});
        const errors=[];
        page.on('pageerror',error=>errors.push(error.message));
        await page.goto(args['--url']+'/login');
        await page.locator('#username').fill('checkout-demo-9');
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL('**/vps?package=900001');
        if(await page.locator('[data-console-policy-gate]').count()) {
            await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
            await page.locator('[data-policy-checkbox]').check();
            const accepted=page.waitForResponse(response=>response.url().endsWith('/model/legal/accept') && response.request().method()==='POST');
            await page.locator('[data-policy-submit]').click();
            assert.equal((await (await accepted).json()).status,'success');
            await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
        }
        await page.goto(args['--url']+'/user/1');
        await page.locator('.public-profile-shell').waitFor();
        const output=path.join(require('node:os').tmpdir(),'vynx-profile-browser');
        fs.mkdirSync(output,{recursive:true});
        for(const theme of ['light','dark']) {
            await page.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for(const width of [1440,390,320]) {
                await page.setViewportSize({width,height:width===1440?1000:844});
                await page.waitForTimeout(600);
                const measure=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,bg:getComputedStyle(document.querySelector('.public-profile-page')).backgroundColor}));
                await page.screenshot({path:path.join(output,`${theme}-${width}.png`),fullPage:true});
                if(measure.scroll>measure.width+1) {
                    console.log(await page.evaluate(()=>[...document.querySelectorAll('body *')].filter(el=>el.getBoundingClientRect().right>innerWidth+1).slice(0,12).map(el=>({tag:el.tagName,class:el.className,width:el.getBoundingClientRect().width,right:el.getBoundingClientRect().right}))));
                }
                assert.ok(measure.scroll<=measure.width+1,JSON.stringify(measure));
                if(theme==='dark') assert.notEqual(measure.bg,'rgb(246, 247, 251)');
                await page.screenshot({path:path.join(output,`${theme}-${width}.png`),fullPage:true});
                console.log(`PASS: Profile ${theme} ${width}px has no overflow`);
            }
        }
        await page.goto(args['--url']+'/user/9');
        await page.waitForURL('**/customer/profile');
        await page.locator('#input_profile_visibility').waitFor();
        assert.deepEqual(errors,[]);
        console.log('PASS: Own profile redirects and visibility control exists without JS errors');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
