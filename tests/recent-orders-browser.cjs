const assert=require('node:assert/strict');
const path=require('node:path');
const {pathToFileURL}=require('node:url');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
if(!/^vynx-orders-layout-[a-f0-9]{16}\.html$/.test(path.basename(args['--file']||'')))throw new Error('Isolated orders layout only');
const {chromium}=require(args['--module']||'playwright');
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  const page=await browser.newPage();page.on('pageerror',e=>errors.push(e.message));await page.goto(pathToFileURL(args['--file']).href);
  const orders=page.locator('.presentation-orders'),scroll=orders.locator('.presentation-orders-scroll');
  assert.equal(await orders.locator('.presentation-order').count(),10);
  for(const width of [1440,768,390,320]){
   await page.setViewportSize({width,height:900});
   let size=await scroll.evaluate(el=>({height:el.clientHeight,content:el.scrollHeight,width:el.clientWidth,scrollWidth:el.scrollWidth}));
   assert.ok(size.height<=400&&size.content>size.height,'Orders should have bounded vertical scrolling');
   assert.ok(size.scrollWidth<=size.width+1,'Orders horizontal overflow at '+width);
   await orders.locator('summary').focus();await page.keyboard.press('Enter');assert.equal(await scroll.isVisible(),false);
   await page.keyboard.press('Enter');assert.equal(await scroll.isVisible(),true);
  }
  await scroll.focus();await page.keyboard.press('End');
  await page.waitForFunction(()=>document.querySelector('.presentation-orders-scroll').scrollTop>0);
  await orders.locator('ol').evaluate(el=>{for(let i=0;i<30;i++)el.append(el.firstElementChild.cloneNode(true));});
  assert.ok(await scroll.evaluate(el=>el.clientHeight<=400&&el.scrollHeight>el.clientHeight));
  await page.setViewportSize({width:390,height:900});
  await orders.screenshot({path:path.join(require('node:os').tmpdir(),'vynx-recent-orders-390.png')});
  assert.deepEqual(errors,[]);console.log('PASS: ten saved orders, 400px maximum with extra rows, keyboard collapse/expand/scroll at 320/390/768/1440px');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
