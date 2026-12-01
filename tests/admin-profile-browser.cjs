const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),os=require('node:os');
const args=Object.fromEntries(process.argv.slice(2).map(a=>{const i=a.indexOf('=');return[a.slice(0,i),a.slice(i+1)];}));
if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url']||''))throw Error('Only isolated fixture permitted');
const {chromium}=require(args['--module']||'playwright');
(async()=>{const browser=await chromium.launch({headless:true,channel:'msedge'});try{
 const p=await browser.newPage({viewport:{width:1440,height:1100}}),errors=[];p.on('pageerror',e=>errors.push(e.message));
 await p.goto(args['--url']+'/login');await p.locator('#username').fill('checkout-demo-8');await p.locator('#password').fill('Test-only-login-123!');await p.locator('#btnLoginPage').click();await p.waitForURL('**/vps?package=900001');
 await p.goto(args['--url']+'/cpanel/user/edit/9');const form=p.locator('.admin-profile-form');await form.waitFor();
 assert.equal(await form.locator('[name="name"]').inputValue(),'Nguyễn An Bình');assert.equal(await form.locator('[name="profile_visibility"]').inputValue(),'private');
 await form.locator('[name="name"]').fill('Tên hồ sơ đã chỉnh');await form.locator('[name="profile_reason"]').fill('Kiểm thử lưu hồ sơ bằng trình duyệt');await form.locator('[name="btnSaveProfile"]').click();await p.waitForLoadState('networkidle');assert.equal(await form.locator('[name="name"]').inputValue(),'Tên hồ sơ đã chỉnh');
 assert.equal(await form.locator('[name="password"],[name="money"],[name="token"],[name="secretkey"]').count(),0);
 const out=path.join(os.tmpdir(),'vynx-admin-profile-20261201');fs.mkdirSync(out,{recursive:true});
 for(const theme of ['light','dark']){await p.evaluate(t=>window.VynxTheme.apply(t,false),theme);for(const width of [1440,768,390,320]){await p.setViewportSize({width,height:1100});await form.locator('details').nth(1).evaluate(e=>e.open=true);await form.scrollIntoViewIfNeeded();assert(await p.locator('.admin-user-profile').evaluate(e=>e.scrollWidth<=e.clientWidth+1),'Profile overflow '+theme+' '+width);assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Page overflow '+theme+' '+width);if(width===390)await p.screenshot({path:path.join(out,theme+'.png'),fullPage:true});}}
 assert.deepEqual(errors,[]);console.log('PASS: admin profile save, separated sensitive fields, disclosures, light/dark 320–1440px; screenshots '+out);
}finally{await browser.close();}})().catch(e=>{console.error(e.stack);process.exitCode=1;});
