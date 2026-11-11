const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const args=Object.fromEntries(process.argv.slice(2).map(a=>{const n=a.indexOf('=');return [a.slice(0,n),a.slice(n+1)];}));
const base=args['--url'];
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||'')) throw new Error('Disposable --demo --hosting-demo fixture URL required');
const {chromium}=require(args['--module']||'playwright');
const out=path.resolve(args['--out']||path.join(require('node:os').tmpdir(),'vynx-hosting-demo-browser'));
fs.mkdirSync(out,{recursive:true});
(async()=>{
    const browser=await chromium.launch({headless:true,channel:args['--channel']||'msedge'});
    const context=await browser.newContext({viewport:{width:1440,height:1000}});
    const page=await context.newPage(); page.setDefaultTimeout(20000);
    const errors=[],passed=[],providerRequests=[];
    const pass=s=>{passed.push(s);console.log('PASS: '+s);};
    page.on('pageerror',e=>errors.push(e.message));
    page.on('request',r=>{if(/:208[37]\b|fixture\.invalid/.test(r.url()))providerRequests.push(r.url());});
    const state=async()=>{const r=await context.request.get(base+'/__hosting_demo_state',{headers:{'X-Vynx-Test-Control':'fixture'}});assert.equal(r.status(),200);return r.json();};
    const policies=async()=>{
        if(await page.locator('[data-policy-checkbox]').isVisible()){
            await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
            await page.locator('[data-policy-checkbox]').check();
            await page.locator('[data-policy-submit]').click();
            await page.locator('[data-console-policy-gate]').waitFor({state:'hidden'});
        }
    };
    const login=async id=>{
        await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-'+id);
        await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();
        await page.waitForURL(u=>!u.pathname.endsWith('/login'));await policies();
    };
    const shot=async name=>{await page.evaluate(()=>scrollTo(0,0));return page.screenshot({path:path.join(out,name+'.png'),fullPage:true});};
    const noOverflow=async label=>{
        try { await page.waitForFunction(()=>document.documentElement.scrollWidth<=innerWidth+1,{},{timeout:4000}); }
        catch(error) {
            const boxes=await page.evaluate(()=>Array.from(document.querySelectorAll('body *')).filter(el=>{const r=el.getBoundingClientRect();return r.width>0 && r.right>innerWidth+1 && getComputedStyle(el).visibility!=='hidden';}).slice(0,25).map(el=>({tag:el.tagName,id:el.id,class:el.className,right:el.getBoundingClientRect().right,width:el.getBoundingClientRect().width})));
            fs.writeFileSync(path.join(out,'overflow.json'),JSON.stringify({label,boxes},null,2));throw error;
        }
    };
    const success=()=>page.locator('.swal2-title').filter({hasText:'Thành công'}).waitFor();
    try {
        await login(9);const before=await state();
        await page.goto(base+'/hosting/9001');await policies();
        await page.locator('[data-hosting-demo-notice]').waitFor();
        assert(await page.locator('#coupon').isDisabled());
        for(const width of [1440,768,390]){
            await page.setViewportSize({width,height:width===390?844:1000});
            await noOverflow('Order '+width);
            await shot('order-'+width);
        }
        pass('Order clearly labels demo wallet and fits desktop/tablet/mobile');
        await page.setViewportSize({width:1440,height:1000});
        await page.locator('#domain').fill('browser-demo.example');await page.locator('#acceptPolicies').check();
        await page.getByRole('button',{name:'Tạo Hosting demo',exact:true}).click();
        await page.locator('.swal2-confirm').click();await success();
        await Promise.all([page.waitForURL('**/customer/history/hosting'),page.locator('.swal2-confirm').click()]);
        const bought=await state();
        assert.equal(bought.real_money,before.real_money);assert.equal(bought.real_invoices,before.real_invoices);
        assert.equal(bought.demo_balance,before.demo_balance-20000);assert.equal(bought.receipts,before.receipts+1);
        assert(await page.getByText('Mô phỏng',{exact:true}).first().isVisible());
        assert(await page.getByText('Hoạt động',{exact:true}).first().isVisible());
        pass('Purchase through UI allocates one demo service, preserves real balance and labels history correctly');
        const id=bought.demo_services.at(-1).id;
        await page.goto(base+'/customer/history/hosting/dashboard/'+id);
        await page.locator('#text-disk').filter({hasText:'0.00 MB'}).waitFor();
        await page.locator('#text-bandwidth').filter({hasText:'Không giới hạn'}).waitFor();
        assert.equal(await page.getByRole('link',{name:'Xem website'}).count(),0);
        const popupCount=context.pages().length;
        await page.getByRole('button',{name:'Bảng điều khiển demo',exact:true}).click();
        await page.locator('.swal2-title').filter({hasText:'Bảng điều khiển mô phỏng'}).waitFor();
        assert.equal(context.pages().length,popupCount);await page.locator('.swal2-confirm').click();
        pass('Dashboard shows simulated metrics and an internal panel without external cPanel or website links');
        for(const theme of ['dark','light']){
            const current=await page.locator('body').getAttribute('data-pc-theme');
            if(current!==theme) await page.locator('[data-theme-toggle]').click();
            await page.waitForFunction(t=>document.body.getAttribute('data-pc-theme')===t,theme);
            for(const width of [1440,390]){
                await page.setViewportSize({width,height:width===390?844:1000});
                await noOverflow('Dashboard '+width+' '+theme);
                await shot('dashboard-'+theme+'-'+width);
            }
        }
        pass('Demo dashboard renders Dark/Light on desktop and mobile without horizontal overflow');
        await page.setViewportSize({width:1440,height:1000});
        await page.locator('[data-bs-target="#cronModal"]').click();
        await page.locator('#cronUrl').fill('https://example.invalid/task?demo=1');await page.locator('#cronMinute').fill('5');
        await page.locator('button[onclick="performAction('+id+', 10)"]').click();await success();
        await Promise.all([page.waitForEvent('load'),page.locator('.swal2-confirm').click()]);
        await page.getByRole('button',{name:'Bảng điều khiển demo',exact:true}).click();
        await page.locator('.swal2-html-container').filter({hasText:'Cron:'}).waitFor();await page.locator('.swal2-confirm').click();
        pass('Cron demo persists and can be inspected without executing its URL');
        await page.locator('[data-bs-target="#upgradeModal"]').click();
        await page.locator('#selectedPackage').selectOption('9002');
        await page.locator('button[onclick="performAction('+id+', 5)"]').click();await success();
        await Promise.all([page.waitForEvent('load'),page.locator('.swal2-confirm').click()]);
        const upgraded=await state();assert.equal(upgraded.demo_balance,bought.demo_balance-20000);assert.equal(upgraded.real_money,before.real_money);
        pass('Upgrade changes configuration using only demo balance');
        await page.goto(base+'/logout');await login(8);await page.goto(base+'/cpanel/hosting/history');
        await page.getByText('Doanh thu (không gồm demo)',{exact:true}).waitFor();
        await page.evaluate(id=>Item(id,'suspended'),id);await success();await page.locator('.swal2-confirm').click();
        assert.equal((await state()).demo_services.find(s=>Number(s.id)===Number(id)).status,'suspended');
        pass('Admin suspends demo service through shared guarded API and revenue excludes demo amounts');
        assert.deepEqual(errors,[]);assert.deepEqual(providerRequests,[]);
        pass('No unhandled browser errors or provider requests');
    } catch(e){await shot('failure').catch(()=>{});throw e;}
    finally{fs.writeFileSync(path.join(out,'result.json'),JSON.stringify({passed,errors,providerRequests},null,2));await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
