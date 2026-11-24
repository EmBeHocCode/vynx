const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),os=require('node:os');
const args=Object.fromEntries(process.argv.slice(2).map(value=>{const at=value.indexOf('=');return[value.slice(0,at),value.slice(at+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated loopback preview required');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(os.tmpdir(),'vynx-admin-orders-qa');fs.mkdirSync(output,{recursive:true});
let count=0;const check=(name,ok)=>{assert.ok(ok,name);count++;console.log('PASS: '+name);};
(async()=>{
 assert.equal(await(await fetch(base+'/__health')).text(),'checkout-fixture');
 const browser=await chromium.launch({channel:'msedge',headless:true});
 const context=await browser.newContext({viewport:{width:1440,height:1000}}),page=await context.newPage(),errors=[];
 page.on('pageerror',error=>errors.push(error.message));
 try{
  await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-8');await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL(url=>['/home','/vps'].includes(url.pathname));
  await page.goto(base+'/cpanel/orders');await page.locator('.admin-commerce').waitFor();
  check('Cpanel loads dedicated stylesheet',await page.locator('link[href*="/assets/css/admin-commerce.css"]').count()===1);
  check('Admin sidebar is rendered exactly once',await page.locator('#sidebar').count()===1);
  check('Orders and waitlist are separate tabs',await page.getByRole('tab').count()===2);
  check('Orders show named customer and product',await page.locator('[data-admin-order]').count()>0&&await page.locator('[data-admin-order]').first().locator('td').nth(1).locator('strong').innerText()!=='');
  check('Orders page is bounded to 20 rows',await page.locator('[data-admin-order]').count()<=20);
  await page.evaluate(()=>window.__ordersDocument='preserved');
  const documents=[];page.on('request',request=>{if(request.resourceType()==='document')documents.push(request.url());});
  await page.locator('#admin-waitlist-tab').click();await page.locator('#admin-waitlist-panel').waitFor({state:'visible'});
  check('Switching tabs keeps document and avoids request',documents.length===0&&await page.evaluate(()=>window.__ordersDocument==='preserved'));
  check('Waitlist hides orders panel',!await page.locator('#admin-orders-panel').isVisible());
  check('Waitlist shows real catalog name',await page.locator('[data-admin-waitlist] td:nth-child(2) strong').first().innerText()!=='');
  for(const [theme,width] of [['light',1440],['dark',1440],['light',768],['dark',768],['light',390],['dark',390],['light',320]]){
   await page.setViewportSize({width,height:950});await page.evaluate(theme=>window.VynxTheme.apply(theme,true),theme);
   for(const tab of ['orders','waitlist']){
    await page.locator('#admin-'+tab+'-tab').click();
    check('No page overflow '+theme+' '+width+' '+tab,await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    check('Selected tab is accessible '+theme+' '+width+' '+tab,await page.locator('#admin-'+tab+'-tab').getAttribute('aria-selected')==='true');
    await page.screenshot({path:path.join(output,tab+'-'+theme+'-'+width+'.png'),fullPage:true,animations:'disabled'});
   }
  }
  await page.setViewportSize({width:1440,height:1000});await page.goto(base+'/cpanel/orders?tab=waitlist');
  check('Direct waitlist URL selects correct tab',await page.locator('#admin-waitlist-tab').getAttribute('aria-selected')==='true'&&await page.locator('#admin-waitlist-panel').isVisible());
  await page.goto(base+'/cpanel/orders');await page.locator('.admin-order-open').first().click();await page.locator('.admin-order-detail').waitFor();
  check('Order detail keeps admin layout',await page.locator('#sidebar').isVisible()&&await page.locator('.admin-order-detail').isVisible());
  check('Order detail retains snapshots and status',await page.locator('[data-order-payment]').count()===1&&await page.locator('[data-order-fulfillment]').count()===1);
  for(const width of [1440,390]){await page.setViewportSize({width,height:950});check('Detail fits '+width,await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await page.screenshot({path:path.join(output,'detail-'+width+'.png'),fullPage:true,animations:'disabled'});}
  check('No JavaScript errors',errors.length===0);
  console.log('RESULT: '+count+'/'+count+'; '+output);
 }catch(error){console.log(JSON.stringify(await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,overflow:[...document.querySelectorAll('body *')].filter(el=>{const box=el.getBoundingClientRect();return box.width&&box.right>innerWidth+1&&!el.closest('.admin-orders-scroll');}).slice(0,18).map(el=>({tag:el.tagName,cls:el.className,id:el.id,right:el.getBoundingClientRect().right,width:el.getBoundingClientRect().width}))}))));await page.screenshot({path:path.join(output,'failure.png'),fullPage:true}).catch(()=>{});throw error;}finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
