const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const i = arg.indexOf('='); return [arg.slice(0,i),arg.slice(i+1)]; }));
const base = args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base || '')) throw Error('Disposable loopback fixture only');
const { chromium } = require(args['--module'] || 'playwright');
const output = path.join(require('node:os').tmpdir(),'vynx-monthly-sales-browser');
fs.mkdirSync(output,{recursive:true});
(async () => {
    const browser = await chromium.launch({headless:true,channel:'msedge'});
    try {
        const page = await browser.newPage({viewport:{width:1440,height:1000}});
        const errors = []; page.on('pageerror',error=>errors.push(error.message));
        await page.goto(base+'/login');
        await page.locator('#username').fill('checkout-demo-8');
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL('**/vps?package=900001');
        await page.goto(base+'/cpanel/home?sales_month=2026-10');
        const section = page.locator('.vynx-monthly-sales');
        assert.match(await section.textContent(),/330\.000/);
        assert.equal(await section.locator('.vynx-sales-bars > div').count(),31);
        await section.locator('summary').click();
        assert.equal(await section.locator('.vynx-sales-daily tbody tr').count(),31);
        await section.locator('summary').click();
        for (const theme of ['dark','light']) {
            await page.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for (const [name,width,height] of [['desktop',1440,1000],['tablet',768,1024],['mobile',390,844],['narrow',320,740]]) {
                await page.setViewportSize({width,height});
                await section.scrollIntoViewIfNeeded();
                const issues = await section.evaluate(el=> {
                    const b=el.getBoundingClientRect(); const problems=[];
                    if(el.scrollWidth>el.clientWidth+1) {
                        problems.push('section overflow: '+el.scrollWidth+'/'+el.clientWidth);
                        for(const child of el.querySelectorAll('*')) {
                            const r=child.getBoundingClientRect();
                            if(r.width && r.right>b.right+1) problems.push(child.tagName+'.'+child.className+' right='+Math.round(r.right)+' bound='+Math.round(b.right));
                        }
                    }
                    for(const item of el.querySelectorAll('input,button,strong,table,.vynx-sales-kpis > div')) {
                        const r=item.getBoundingClientRect();
                        if(r.left<b.left-1||r.right>b.right+1) problems.push('outside section: '+item.tagName);
                    }
                    const style=getComputedStyle(el); if(style.color===style.backgroundColor) problems.push('invisible text');
                    return problems;
                });
                assert.deepEqual(issues,[],theme+' '+name);
                await page.evaluate(()=>window.scrollTo(0,0));
                await page.screenshot({path:path.join(output,theme+'-'+name+'.png'),fullPage:true});
                console.log('PASS: monthly sales '+theme+' '+name);
            }
        }
        await page.locator('#sales-month').fill('2026-09');
        await page.getByRole('button',{name:'Áp dụng',exact:true}).click();
        await page.waitForURL('**/cpanel/home?sales_month=2026-09');
        assert.match(await section.textContent(),/Không phát sinh/);
        assert.match(await section.locator('.vynx-sales-kpis').textContent(),/0 ₫/);
        assert.equal(await section.locator('.vynx-sales-bars > div').count(),30);
        assert.deepEqual(errors,[]);
        console.log('PASS: month filter, empty state, daily table; no page errors. Screenshots: '+output);
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
