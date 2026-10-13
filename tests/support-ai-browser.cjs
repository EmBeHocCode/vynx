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
        await widget.locator('.landing-support-message-meta strong').filter({hasText:'Meow-AI'}).waitFor();
        await page.waitForFunction(()=>!document.querySelector('[data-support-chat-composer] textarea').disabled);
        assert.match(await widget.locator('[data-support-chat-description]').textContent(),/Meow-AI/);
        assert.equal(await widget.locator('.landing-support-message-bubble img').count(),0);
        assert.equal(await page.evaluate(()=>window.aiXss),undefined);
        for(const [name,width,height]of [['desktop',1440,1000],['mobile',390,844]]){
            await page.setViewportSize({width,height});
            await page.screenshot({path:path.join(output,name+'.png')});
            assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
            console.log('PASS: customer AI '+name+' same widget, plaintext reply, no overflow');
        }
        await page.keyboard.press('Escape');
        await widget.locator('[data-support-chat-completion]').waitFor({state:'visible'});
        await widget.locator('[data-support-chat-end]').click();
        await widget.waitFor({state:'hidden'});
        assert.deepEqual(errors,[]);
        console.log('PASS: AI chat end uses existing delete/visit mechanism, no JS errors');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
