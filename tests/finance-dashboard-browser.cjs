const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const args=Object.fromEntries(process.argv.slice(2).map(a=>{const i=a.indexOf('=');return [a.slice(0,i),a.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Only isolated loopback fixture allowed');
const {chromium}=require(args['--module']||'playwright');const out=path.join(require('node:os').tmpdir(),'vynx-finance-dashboard-20261201');fs.mkdirSync(out,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'});
 try{
  const p=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];p.on('pageerror',e=>errors.push(e.message));
  await p.route('**/model/admin/server-metrics',r=>r.fulfill({status:503,contentType:'application/json',body:'{"status":"unavailable"}'}));
  await p.goto(base+'/login');await p.locator('#username').fill('checkout-demo-8');await p.locator('#password').fill('Test-only-login-123!');await p.locator('#btnLoginPage').click();await p.waitForURL('**/vps?package=900001');
  await p.goto(base+'/cpanel/home');const root=p.locator('[data-finance-dashboard]');await root.waitFor();
  const metric=root.locator('[data-finance-metric="flows.month.direct_qr.amount"]');await metric.waitFor();
  let calls=0,mode='success',baseline=null;
  await p.route('**/model/admin/finance-stats**',async route=>{try{
   calls++;if(mode==='error'){await route.fulfill({status:503,contentType:'application/json',body:'{"status":"error"}'});return;}
   const response=await route.fetch();const data=await response.json();if(!baseline)baseline=data;
   if(mode==='changed'){data.finance.flows.month.direct_qr.amount+=1234;data.finance.recent[0].name='<img src=x onerror=alert(1)>';}await route.fulfill({response,json:data});
   }catch(error){await route.abort().catch(()=>{});}
  });
  const original=await metric.innerText();await root.locator('[data-finance-refresh]').click();await p.waitForFunction(()=>document.querySelector('[data-finance-status]').dataset.stale==='false');assert.equal(await metric.innerText(),original);
  mode='changed';await root.locator('[data-finance-refresh]').click();await p.waitForFunction(old=>document.querySelector('[data-finance-metric="flows.month.direct_qr.amount"]').textContent!==old,original);
  const changed=await metric.innerText();assert(await root.locator('[data-finance-receipts]').textContent().then(s=>s.includes('<img src=x onerror=alert(1)>')));assert.equal(await root.locator('[data-finance-receipts] img').count(),0);
  mode='error';await root.locator('[data-finance-refresh]').click();await p.waitForFunction(()=>document.querySelector('[data-finance-status]').dataset.stale==='true');assert.equal(await metric.innerText(),changed);
  console.log('PASS: fetched updates replace numbers without reload; failure preserves last values; names rendered as text');
  mode='success';await root.locator('[data-finance-refresh]').click();await p.waitForFunction(()=>document.querySelector('[data-finance-status]').dataset.stale==='false');
  // replaceState emits Playwright framenavigated without replacing the document.
  let navigations=0;p.on('request',r=>{if(r.isNavigationRequest()&&r.frame()===p.mainFrame())navigations++;});
  const documentId=await p.evaluate(()=>window.financeTestDocumentId=crypto.randomUUID());
  await root.locator('#finance-month').fill('2026-11');await root.locator('[data-finance-filter] button').click();await p.waitForFunction(()=>!document.querySelector('[data-finance-refresh]').disabled);assert.equal(navigations,0);assert.equal(await p.evaluate(()=>window.financeTestDocumentId),documentId);assert(new URL(p.url()).searchParams.get('sales_month')==='2026-11');assert.equal(await root.getAttribute('data-month'),'2026-11');
  await root.locator('#finance-month').fill(new Date().toLocaleDateString('sv-SE',{timeZone:'Asia/Ho_Chi_Minh'}).slice(0,7));await root.locator('[data-finance-filter] button').click();await p.waitForFunction(()=>document.querySelector('[data-finance-refresh]').disabled===false);
  const before=calls;await p.waitForTimeout(15500);assert(calls>before,'Automatic polling did not refresh');
  const details=root.locator('details').last();await details.evaluate(el=>el.open=true);await root.locator('[data-finance-refresh]').click();await p.waitForFunction(()=>!document.querySelector('[data-finance-refresh]').disabled);assert(await details.evaluate(el=>el.open));
  console.log('PASS: month filter does not navigate; automatic 15-second refresh runs; open sections preserved');
  for(const theme of ['light','dark']){await p.evaluate(t=>window.VynxTheme.apply(t,false),theme);for(const width of [1440,768,390,320]){await p.setViewportSize({width,height:1000});await p.waitForTimeout(150);await root.scrollIntoViewIfNeeded();assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Overflow '+theme+' '+width);if(width===390)await p.screenshot({path:path.join(out,'finance-'+theme+'.png'),fullPage:true});}}
  assert.deepEqual(errors,[]);console.log('PASS: light/dark at 320/390/768/1440px; no page errors; screenshots '+out);
 }finally{await browser.close();}
})().catch(e=>{console.error(e.stack||e.message);process.exitCode=1;});
