const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
const base=args['--url'];
if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||'')) throw new Error('Isolated fixture only');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(require('node:os').tmpdir(),'vynx-support-ai-browser'); fs.mkdirSync(output,{recursive:true});
(async()=>{
    const browser=await chromium.launch({headless:true,channel:'msedge'});
    try {
        const context=await browser.newContext(); const page=await context.newPage();
        const profile = async preset => {
            const result = await context.request.post(base+'/__control', {headers:{'X-Vynx-Test-Control':'fixture'},form:{action:'bot-profile',preset}});
            assert.equal(result.ok(),true);
        };
        await profile('custom');
        const errors=[];page.on('pageerror',error=>errors.push(error.message));
        await page.goto(base+'/');
        await page.locator('[data-support-chat-open]').click();
        const widget=page.locator('[data-support-chat]');
        const identity=widget.locator('[data-support-chat-identity]'); await identity.waitFor({state:'visible'});
        await identity.locator('[name=guest_name]').fill('AI fixture guest');
        await identity.locator('[name=guest_email]').fill('ai-fixture@example.invalid');
        await identity.locator('button[type=submit]').click();
        const composer=widget.locator('[data-support-chat-composer]'); await composer.waitFor({state:'visible'});
        await composer.locator('textarea').fill('Tư vấn Hosting trong cùng khung hỗ trợ');
        await composer.locator('button').click();
        const sender=widget.locator('.is-peer .landing-support-message-meta strong');
        await sender.filter({hasText:'Mây hỗ trợ Vynx'}).waitFor();
        await page.waitForFunction(()=>!document.querySelector('[data-support-chat-composer] textarea').disabled);
        assert.equal(await widget.locator('[data-support-chat-title]').textContent(),'Mây hỗ trợ Vynx');
        assert.equal(await widget.locator('[data-support-chat-description]').textContent(),'Meow-AI hỗ trợ');
        assert.equal(await widget.locator('[data-support-chat-avatar] img').count(),2);
        assert.equal(await widget.locator('.is-peer .landing-support-message-avatar img').count(),2);
        assert.equal(await widget.locator('img').evaluateAll(images=>images.every(img=>img.complete&&img.naturalWidth>0)),true);
        assert.equal(await widget.locator('.landing-support-message-frame').first().evaluate(el=>getComputedStyle(el).pointerEvents),'none');
        const frameResponse=await context.request.get(base+'/assets/images/frame/a1.png');
        assert.ok((await frameResponse.body()).includes(Buffer.from('acTL')),'Frame stays APNG, not a flattened image');
        await page.waitForTimeout(700);
        const header=widget.locator('.landing-support-chat-header');
        const before=await header.screenshot();
        await page.waitForTimeout(1100);
        assert.notDeepEqual(await header.screenshot(),before,'Animated avatar frame visibly advances');
        await widget.locator('[data-support-chat-avatar] .landing-support-message-frame').evaluate(el=>window.fixtureFrame=el);
        await profile('renamed');
        await page.waitForFunction(()=>document.querySelector('[data-support-chat-title]').textContent==='Mây & Vynx <test>');
        assert.equal(await sender.textContent(),'Mây & Vynx <test>');
        assert.equal(await widget.locator('[data-support-chat-title] img').count(),0,'Names render as text');
        assert.equal(await page.evaluate(()=>window.fixtureFrame===document.querySelector('[data-support-chat-avatar] .landing-support-message-frame')),true,'Unchanged APNG survives polling');
        assert.equal(await widget.locator('.landing-support-message-bubble img').count(),0);
        assert.equal(await page.evaluate(()=>window.aiXss),undefined);
        for(const [name,width,height]of [['desktop',1440,1000],['tablet',768,1024],['mobile',390,844]]){
            await page.setViewportSize({width,height});
            for(const theme of ['light','dark']){
                await page.evaluate(theme=>document.documentElement.dataset.landingTheme=theme,theme);
                await page.screenshot({path:path.join(output,name+'-'+theme+'.png')});
                assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
                assert.equal(await widget.locator('.landing-support-chat-close').evaluate(el=>el.getBoundingClientRect().width>=35),true);
                console.log('PASS: customer AI '+name+' '+theme+' profile name/avatar/frame, plaintext reply, no overflow');
            }
        }
        await profile('default');
        await page.waitForFunction(()=>document.querySelector('[data-support-chat-title]').textContent==='Meow-AI');
        assert.equal(await widget.locator('[data-support-chat-avatar] img').count(),1);
        assert.equal(await widget.locator('.landing-support-message-frame').count(),0);
        assert.equal(await sender.textContent(),'Meow-AI');
        await page.keyboard.press('Escape');
        await widget.locator('[data-support-chat-completion]').waitFor({state:'visible'});
        await widget.locator('[data-support-chat-end]').click();
        await widget.waitFor({state:'hidden'});
        assert.deepEqual(errors,[]);
        console.log('PASS: AI chat end uses existing delete/visit mechanism, no JS errors');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
