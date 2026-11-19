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
        await page.waitForURL('**/customer/profile?complete=1');
        if(await page.locator('[data-console-policy-gate]').count()) {
            await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
            await page.locator('[data-policy-checkbox]').check();
            const accepted=page.waitForResponse(response=>response.url().endsWith('/model/legal/accept') && response.request().method()==='POST');
            await page.locator('[data-policy-submit]').click();
            assert.equal((await (await accepted).json()).status,'success');
            await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
        }
        await page.locator('.profile-completion-notice').waitFor();
        const onboardingOutput=path.join(require('node:os').tmpdir(),'vynx-profile-browser');
        fs.mkdirSync(onboardingOutput,{recursive:true});
        for(const theme of ['light','dark']) {
            await page.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for(const width of [1440,768,390,320]) {
                await page.setViewportSize({width,height:width===1440?1000:844});
                await page.waitForTimeout(200);
                const size=await page.locator('.profile-completion-notice').evaluate(el=>{
                    const style=getComputedStyle(el);
                    const lum=color=>{
                        const canvas=document.createElement('canvas');canvas.width=canvas.height=1;
                        const ctx=canvas.getContext('2d');ctx.fillStyle=color;ctx.fillRect(0,0,1,1);
                        const rgb=[...ctx.getImageData(0,0,1,1).data].slice(0,3).map(v=>{v/=255;return v<=0.04045?v/12.92:((v+0.055)/1.055)**2.4;});
                        return rgb[0]*0.2126+rgb[1]*0.7152+rgb[2]*0.0722;
                    };
                    const bg=lum(style.backgroundColor);
                    const contrast=color=>{const fg=lum(color);return (Math.max(fg,bg)+0.05)/(Math.min(fg,bg)+0.05);};
                    return {width:el.clientWidth,scroll:el.scrollWidth,right:el.getBoundingClientRect().right,viewport:innerWidth,textContrast:contrast(style.color),linkContrast:contrast(getComputedStyle(el.querySelector('a')).color)};
                });
                assert.ok(size.scroll<=size.width+1 && size.right<=size.viewport+1,JSON.stringify(size));
                assert.ok(size.textContrast>=4.5 && size.linkContrast>=4.5,JSON.stringify(size));
                await page.locator('.profile-completion-notice').screenshot({path:path.join(onboardingOutput,`onboarding-${theme}-${width}.png`)});
                console.log(`PASS: Onboarding reminder ${theme} ${width}px fits without overflow`);
            }
        }
        await page.getByRole('link',{name:'Để sau, vào Console'}).click();
        await page.waitForURL('**/vps?package=900001');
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
        await page.goto(args['--url']+'/customer/security');
        await page.locator('#security-events-title').waitFor();
        await page.locator('.security-events-list').waitFor();
        for(const width of [1440,390,320]) {
            await page.setViewportSize({width,height:844});
            const widthOK=await page.locator('.security-events-list').evaluate(el=>el.scrollWidth<=el.clientWidth+1);
            assert.ok(widthOK);
            await page.locator('.security-events-list').screenshot({path:path.join(output,`security-events-${width}.png`)});
        }
        console.log('PASS: Own security event history renders and fits desktop/mobile');
        const adminPage=await browser.newPage({viewport:{width:1440,height:1000}});
        await adminPage.goto(args['--url']+'/login');
        await adminPage.locator('#username').fill('checkout-demo-8');
        await adminPage.locator('#password').fill('Test-only-login-123!');
        await adminPage.locator('#btnLoginPage').click();
        await adminPage.waitForURL('**/vps?package=900001');
        await adminPage.goto(args['--url']+'/cpanel/users/list');
        await adminPage.locator('[data-bs-target="#exampleModalScrollable2"]').click();
        await adminPage.locator('#exampleModalScrollable2').waitFor({state:'visible'});
        assert.equal(await adminPage.locator('#new-member-password').getAttribute('type'),'password');
        for(const width of [1440,390,320]) {
            await adminPage.setViewportSize({width,height:844});
            await adminPage.waitForTimeout(200);
            const box=await adminPage.locator('#exampleModalScrollable2 .modal-content').boundingBox();
            assert.ok(box.x>=0 && box.x+box.width<=width+1);
            await adminPage.locator('#exampleModalScrollable2 .modal-content').screenshot({path:path.join(output,`admin-create-${width}.png`)});
        }
        console.log('PASS: Quick-create modal opens, masks password and fits desktop/mobile');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
