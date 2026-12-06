'use strict';
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict'),os=require('node:os');
const {spawnSync}=require('node:child_process');
const {chromium}=require('playwright');
const root=path.resolve(__dirname,'../..');
const output=process.env.VYNX_UI_OUTPUT||fs.mkdtempSync(path.join(os.tmpdir(),'vynx-affiliate-ui-'));
fs.mkdirSync(output,{recursive:true});
const css=['vynx-shadcn.css','console-readability.css'].map(name=>fs.readFileSync(path.join(root,'frontend/public/assets/css',name),'utf8')).join('\n');
function render(mode){const r=spawnSync(process.env.VYNX_PHP||'php',['-n',path.join(root,'tests/fixtures/affiliate/render.php'),mode],{encoding:'utf8',windowsHide:true});assert.equal(r.status,0,r.stderr);assert(!r.stdout.includes('Fatal error'));return r.stdout;}
const views=Object.fromEntries(['empty','populated','large'].map(mode=>[mode,render(mode)]));
let checks=0;function check(ok,label){assert.ok(ok,label);checks++;}
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try{
  for(const theme of ['light','dark'])for(const width of [1440,1024,768,390,320]){
   const context=await browser.newContext({viewport:{width,height:1100},serviceWorkers:'block'});
   let requests=0;await context.route('**/*',r=>{requests++;return r.abort();});
   const page=await context.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
   await page.setContent('<!doctype html><html data-theme="'+theme+'"><head><meta charset="utf-8"><style>'+css+'body{margin:0;font:14px Arial;background:var(--background);color:var(--foreground)}.pc-container{max-width:1050px;margin:auto;padding:24px}.small{font-size:13px}*{box-sizing:border-box}</style></head><body>'+views.empty+'</body></html>');
   check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No overflow');
   check(await page.locator('.affiliate-stat').count()===4,'Four metrics');
   check(await page.locator('#affiliate-withdraw').isDisabled(),'Zero balance disabled');
   check(await page.evaluate(()=>![...document.querySelectorAll('.affiliate-page *')].some(e=>getComputedStyle(e).backgroundImage.includes('gradient'))),'No gradients');
   check(await page.locator('.affiliate-empty').isVisible()&&await page.locator('img').count()===0,'Empty state without broken image');
   check(await page.getByRole('heading',{name:'Chính sách hoa hồng'}).isVisible(),'Policy always visible');
   const contrast=await page.evaluate(()=>{
    const ctx=document.createElement('canvas').getContext('2d');
    function luminance(color){ctx.clearRect(0,0,1,1);ctx.fillStyle=color;ctx.fillRect(0,0,1,1);return [...ctx.getImageData(0,0,1,1).data].slice(0,3).map(v=>{v/=255;return v<=.04045?v/12.92:Math.pow((v+.055)/1.055,2.4);}).reduce((sum,v,i)=>sum+v*[.2126,.7152,.0722][i],0);}
    return [...document.querySelectorAll('.affiliate-stat dt,.affiliate-stat dd,.affiliate-policy,.affiliate-copy-status,.affiliate-transfer p')].map(e=>{let p=e,bg='';while(p){bg=getComputedStyle(p).backgroundColor;if(bg!=='rgba(0, 0, 0, 0)'&&bg!=='transparent')break;p=p.parentElement;}const a=luminance(getComputedStyle(e).color),b=luminance(bg);return(Math.max(a,b)+.05)/(Math.min(a,b)+.05);});
   });
   check(contrast.every(v=>v>=4.5),'Key text contrast');
   await page.evaluate(()=>{Object.defineProperty(navigator,'clipboard',{configurable:true,value:{writeText:async text=>{window.copied=text;}}});});
   await page.getByRole('button',{name:'Sao chép',exact:true}).click();await page.waitForFunction(()=>document.querySelector('#affiliate-copy-status').textContent.includes('Đã sao chép'));
   check(await page.evaluate(()=>window.copied===document.querySelector('#refLinkInput').value),'Clipboard success');
   await page.evaluate(()=>{navigator.clipboard.writeText=async()=>{throw new Error('denied');};});
   await page.getByRole('button',{name:'Sao chép',exact:true}).click();await page.waitForFunction(()=>document.querySelector('#affiliate-copy-status').textContent.includes('Chưa sao chép'));
   check(await page.evaluate(()=>document.activeElement.id==='refLinkInput'),'Clipboard failure selects input');
   check(await page.locator('.affiliate-empty').evaluate(e=>getComputedStyle(e).textAlign==='center'),'Empty state centered');
   check(errors.length===0,'No script error');check(requests===0,'No network');
   if([1440,390].includes(width)){await page.evaluate(()=>{document.querySelector('#affiliate-copy-status').textContent='';document.activeElement.blur();getSelection().removeAllRanges();});await page.screenshot({path:path.join(output,theme+'-'+width+'.png'),fullPage:true});}
   await context.close();
  }
  for(const mode of ['populated','large']){
   const context=await browser.newContext({viewport:{width:320,height:1100}});await context.route('**/*',r=>r.abort());const page=await context.newPage();
   await page.setContent('<!doctype html><html data-theme="light"><meta charset="utf-8"><style>'+css+'body{margin:0;font:14px Arial}.pc-container{padding:16px}*{box-sizing:border-box}</style><body>'+views[mode]+'</body></html>');
   check(await page.locator('#affiliate-withdraw').isEnabled(),'Positive balance enabled');check(await page.locator('.affiliate-table tbody tr').count()===3,'All history rows');
   check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Long content wraps');
   check(await page.evaluate(()=>!window.fixtureXss&&document.querySelectorAll('.affiliate-table img').length===0),'History HTML escaped');
   await page.evaluate(()=>{window.fixtureRequests=[];window.Swal={fire:()=>Promise.resolve({isConfirmed:false}),showLoading(){}};window.$={ajax:o=>window.fixtureRequests.push({url:o.url,type:o.type,token:o.data.csrf_token})};});
   await page.locator('#affiliate-withdraw').click();check(await page.evaluate(()=>fixtureRequests.length===0),'Cancel sends nothing');
   await page.evaluate(()=>{Swal.fire=()=>Promise.resolve({isConfirmed:true});});await page.locator('#affiliate-withdraw').click();
   check(await page.evaluate(()=>fixtureRequests.length===1&&fixtureRequests[0].url==='/model/affiliate/withdraw'&&fixtureRequests[0].type==='POST'&&fixtureRequests[0].token==='synthetic-only'),'POST/CSRF unchanged with fake transport');
   await context.close();
  }
  check(fs.readFileSync(path.join(root,'frontend/pages/account/affiliate.php'),'utf8').includes("SELECT * FROM `log_ref` WHERE `user_id` = '{$data_user['id']}' ORDER BY `id` DESC LIMIT 50"),'Owner query unchanged');
  const result={status:'PASS',checks,actualNetworkCalls:0,realDatabaseQueries:0,financialWrites:0,authenticatedProductionE2E:'NOT_RUN'};
  fs.writeFileSync(path.join(output,'result.json'),JSON.stringify(result,null,2));console.log(JSON.stringify(result));
 }finally{await browser.close();}
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
