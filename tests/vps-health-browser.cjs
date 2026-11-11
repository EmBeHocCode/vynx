const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const i=arg.indexOf('='); return [arg.slice(0,i),arg.slice(i+1)]; }));
const base=args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||'')) throw Error('Disposable loopback fixture only');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(require('node:os').tmpdir(),'vynx-vps-health-browser');
fs.mkdirSync(output,{recursive:true});
(async()=>{
    const browser=await chromium.launch({headless:true,channel:'msedge'});
    try {
        const page=await browser.newPage({viewport:{width:1440,height:1000}});
        const errors=[]; page.on('pageerror',error=>errors.push(error.message));
        await page.goto(base+'/login');
        await page.locator('#username').fill('checkout-demo-8');
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL('**/vps?package=900001');
        await page.goto(base+'/cpanel/home');
        const section=page.locator('.vynx-vps-health');
        assert.deepEqual(await section.locator('strong').allTextContents(),['25','24','1','1']);
        for(const theme of ['dark','light']) {
            await page.evaluate(value=>window.VynxTheme.apply(value,false),theme);
            for(const [name,width,height] of [['desktop',1440,1000],['tablet',768,1024],['mobile',390,844],['narrow',320,740]]) {
                await page.setViewportSize({width,height});
                const issues=await section.evaluate(el=>{
                    const b=el.getBoundingClientRect(); const issues=[];
                    if(el.scrollWidth>el.clientWidth+1) issues.push('horizontal overflow');
                    for(const item of el.querySelectorAll('a,strong,small')) {
                        const r=item.getBoundingClientRect();
                        if(r.left<b.left-1||r.right>b.right+1) issues.push('clipped '+item.tagName);
                    }
                    const foreground=getComputedStyle(el).color;
                    for(const strong of el.querySelectorAll('.vynx-health-metric strong')) {
                        if(getComputedStyle(strong).color!==foreground) {
                            issues.push('metric='+getComputedStyle(strong).color+' link='+getComputedStyle(strong.parentElement).color+' section='+foreground+' variable='+getComputedStyle(strong).getPropertyValue('--foreground'));
                        }
                    }
                    return issues;
                });
                assert.deepEqual(issues,[],theme+' '+name);
                await page.evaluate(()=>window.scrollTo(0,0));
                await page.screenshot({path:path.join(output,theme+'-'+name+'.png'),fullPage:true});
                console.log('PASS: health '+theme+' '+name);
            }
        }
        for(const group of ['active','expiring','expired','attention']) {
            await page.goto(base+'/cpanel/home');
            await page.locator('.vynx-health-metric.is-'+group).click();
            await page.waitForURL('**/cpanel/vps/history?health='+group);
            assert.equal(await page.locator('#vps-health-filter').inputValue(),group);
            assert.equal(await page.locator('tbody').getByText(/fixture-demo-/).count(),0);
        }
        await page.locator('#vps-health-filter').selectOption('expiring');
        await page.locator('form:has(#vps-health-filter) button[type="submit"]').click();
        await page.waitForURL(url=>url.searchParams.get('health')==='expiring');
        assert.equal(await page.locator('tbody tr').count(),20);
        await page.goto(base+'/cpanel/vps/history?health=expiring&page=2');
        assert.equal(await page.locator('tbody tr').count(),4);
        assert.deepEqual(errors,[]);
        console.log('PASS: operational card navigation, filter form, pagination; no page errors. '+output);
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
