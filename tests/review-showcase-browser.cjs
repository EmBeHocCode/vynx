const assert=require('node:assert/strict'),path=require('node:path'),fs=require('node:fs');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated fixture only');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(require('node:os').tmpdir(),'vynx-review-showcase');fs.mkdirSync(output,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  const context=await browser.newContext({viewport:{width:1440,height:1000},extraHTTPHeaders:{'X-VYNX-TEST-CONTROL':'fixture'}}),page=await context.newPage();page.on('pageerror',e=>errors.push(e.message));
  await page.goto(base+'/');const rail=page.locator('[data-review-rail]');await rail.scrollIntoViewIfNeeded();await page.mouse.move(1,1);
  await page.evaluate(()=>document.fonts.load('16px VynxReviewIcons'));assert.ok(await page.evaluate(()=>document.fonts.check('16px VynxReviewIcons')),'Icon font must render locally');
  await page.waitForFunction(()=>document.querySelector('[data-review-track]').getAnimations().some(a=>a.playState==='running'));
  assert.equal(await page.locator('[data-review-controls], [data-review-motion], [data-review-prev], [data-review-next]').count(),0);
  assert.equal(await rail.evaluate(el=>getComputedStyle(el).overflowX),'hidden');
  const cards=rail.locator('.review-card:not([data-review-copy])');
  assert.equal(await cards.count(),8);assert.equal(await page.locator('[data-review-more]').count(),1);
  assert.equal(await cards.locator('.review-person[href]').count(),8);
  await page.waitForFunction(()=>Array.from(document.querySelectorAll('[data-review-rail] .review-card:not([data-review-copy]) img')).every(img=>img.complete&&img.naturalWidth>0));
  const position=()=>rail.locator('[data-review-track]').evaluate(el=>el.getBoundingClientRect().left);
  const start=await position();await page.waitForTimeout(1500);
  if(await position()>=start-15){
   console.log(await rail.evaluate(el=>JSON.stringify({reduced:matchMedia('(prefers-reduced-motion: reduce)').matches,hidden:document.hidden,hover:el.parentElement.matches(':hover'),focused:el.parentElement.contains(document.activeElement),rect:el.getBoundingClientRect().toJSON(),width:el.clientWidth,content:el.scrollWidth,position:el.scrollLeft})));
   await page.screenshot({path:path.join(output,'failure.png'),fullPage:true});console.log('Page errors: '+JSON.stringify(errors));
  }
  assert.ok(await position()<start-15,'Rail must move left automatically');
  await rail.hover();const paused=await position();await page.waitForTimeout(500);assert.ok(Math.abs(await position()-paused)<2,'Hover must pause motion');
  await page.mouse.move(1,1);await rail.locator('.review-person').first().focus();const focused=await position();await page.waitForTimeout(500);assert.ok(Math.abs(await position()-focused)<2,'Keyboard focus must pause motion');
  await page.evaluate(()=>document.activeElement.blur());await page.mouse.move(1,1);
  const ids=await cards.evaluateAll(cards=>cards.map(card=>card.id).sort());
  await rail.locator('[data-review-track]').evaluate(el=>{const animation=el.getAnimations()[0];animation.currentTime=Number(animation.effect.getTiming().duration)-50;});
  await page.waitForTimeout(250);assert.deepEqual(await cards.evaluateAll(cards=>cards.map(card=>card.id).sort()),ids,'Loop must not lose original cards');
  assert.equal(await rail.locator('[data-review-copy]').count(),8);assert.equal(await rail.locator('[data-review-copy] [tabindex="-1"]').count(),8);
  assert.equal(await rail.locator('[data-review-copy][id]').count(),0);
  console.log('PASS: eight original cards, twelve total with more link, current avatars, automatic leftward motion, hover/focus pause and no scrollbar/buttons');
  for(const theme of ['light','dark']){
   await page.evaluate(t=>localStorage.setItem('vynx-theme',t),theme);await page.reload();await rail.scrollIntoViewIfNeeded();
   for(const width of [1440,768,390,320]){
    await page.setViewportSize({width,height:1000});await page.waitForTimeout(100);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Body overflow '+theme+' '+width);
    assert.ok(await rail.evaluate(el=>el.getBoundingClientRect().height<390),'Review section should stay one compact row');
    if(width===1440||width===390)await page.locator('.review-landing').screenshot({path:path.join(output,'landing-'+theme+'-'+width+'.png')});
   }
  }
  await page.emulateMedia({reducedMotion:'reduce'});await page.mouse.move(1,1);await page.waitForTimeout(100);const reduced=await position();await page.waitForTimeout(600);assert.ok(Math.abs(await position()-reduced)<2,'Reduced motion must stop automatic scrolling');
  await page.locator('[data-review-more]').click();await page.waitForURL('**/reviews');
  assert.equal(await page.locator('.review-card').count(),12);assert.equal(await page.locator('.review-summary').count(),1);
  assert.equal(await page.locator('.review-example-label').count(),0);assert.match(await page.locator('.review-summary').innerText(),/12 bài đánh giá/);
  assert.equal(await page.locator('#review-example-1 .review-avatar-image').getAttribute('src'),'/upload/avatars/avatar-20-layer-a1-'+ 'a'.repeat(32)+'.png');
  assert.equal(await page.locator('#review-example-1 .review-avatar-frame').getAttribute('src'),'/assets/images/frame/a1.png');
  const profile=await page.locator('.review-person[href]').first().getAttribute('href');assert.match(profile,/^\/user\/[0-9]+$/);
  const response=await page.request.get(base+profile,{maxRedirects:0});assert.equal(response.status(),302);assert.match(response.headers().location,/\/login$/);
  assert.deepEqual(errors,[]);console.log('PASS: light/dark 320/390/768/1440px, one-row height, reduced motion, unified summary, account avatar/frame, profile login/privacy, no JavaScript exceptions');
 }finally{await browser.close();}
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
