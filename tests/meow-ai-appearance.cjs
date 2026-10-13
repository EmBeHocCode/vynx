const assert = require('node:assert/strict');
const path = require('node:path');
const {chromium} = require(process.env.VYNX_TEST_PLAYWRIGHT || 'playwright');
(async () => {
    const browser = await chromium.launch({headless:true,channel:'msedge'});
    try {
        const page = await browser.newPage();
        await page.route('http://appearance.test/', route=>route.fulfill({contentType:'text/html',body:`
            <style>:root {--card:oklch(0.185 0.007 285);--foreground:oklch(0.965 0.004 285);--primary:oklch(0.645 0.246 16.439)}
            #meow-admin {--meow-chat-background:var(--card);--meow-chat-foreground:var(--foreground);--meow-accent:var(--primary)}
            .meow-workspace {background:var(--meow-chat-background);color:var(--meow-chat-foreground)}</style>
            <section id="meow-admin" data-preference-owner="42"><div class="meow-workspace"></div></section>
            <dialog id="meow-appearance"></dialog>
            ${['open','close','reset'].map(name=>`<button id="meow-appearance-${name}"></button>`).join('')}
            <select id="meow-appearance-preset">${['system','light','dark','linear','custom'].map(name=>`<option>${name}</option>`).join('')}</select>
            ${['accent','background','foreground'].map(name=>`<input type="color" id="meow-appearance-${name}"><input id="meow-appearance-${name}-hex">`).join('')}
            ${['inset','text','avatar','name','spacing'].map(name=>`<input id="meow-appearance-${name}"><output id="meow-appearance-${name}-value"></output>`).join('')}
            <p id="meow-appearance-status"></p>`}));
        await page.goto('http://appearance.test/');
        const script=path.resolve(__dirname,'../frontend/public/assets/js/meow-ai-appearance.js');
        await page.addScriptTag({path:script});
        assert.equal(await page.locator('#meow-appearance-background').inputValue(),'#121216');
        const foreground=await page.locator('#meow-appearance-foreground').inputValue();
        assert.match(foreground,/^#[0-9a-f]{6}$/);
        assert.ok([1,3,5].every(index=>parseInt(foreground.slice(index,index+2),16)>230));
        console.log('PASS: Browser converts OKLCH system theme into exact sRGB color controls');
        await page.evaluate(()=>window.dispatchEvent(new StorageEvent('storage',{key:'vynx:meow-appearance:v1:42',newValue:JSON.stringify({preset:'custom',background:'url(javascript:bad)',foreground:'#123456',text:999,avatar:-1,inset:'100'})})));
        assert.equal(await page.locator('#meow-appearance-background').inputValue(),'#0f0f11');
        assert.equal(await page.locator('#meow-appearance-text').inputValue(),'22');
        assert.equal(await page.locator('#meow-appearance-avatar').inputValue(),'24');
        assert.equal(await page.locator('#meow-appearance-inset').inputValue(),'24');
        await page.evaluate(()=>window.dispatchEvent(new StorageEvent('storage',{key:'vynx:meow-appearance:v1:99',newValue:JSON.stringify({text:12})})));
        assert.equal(await page.locator('#meow-appearance-text').inputValue(),'22');
        await page.evaluate(()=>window.dispatchEvent(new StorageEvent('storage',{key:'vynx:meow-appearance:v1:42',newValue:'malformed'})));
        assert.equal(await page.locator('#meow-appearance-text').inputValue(),'22');
        console.log('PASS: Corrupt colors/storage, numeric bounds and other account events are isolated');
        await page.evaluate(()=>{Storage.prototype.setItem=()=>{throw new Error('Blocked fixture');};});
        await page.locator('#meow-appearance-reset').click();
        assert.match(await page.locator('#meow-appearance-status').textContent(),/Không lưu được/);
        assert.equal(await page.locator('#meow-appearance-text').inputValue(),'14');
        console.log('PASS: Blocked storage still applies reset without breaking the interface');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
