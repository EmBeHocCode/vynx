'use strict';
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require('playwright');
const root=path.resolve(__dirname,'../..');
const script=fs.readFileSync(path.join(root,'frontend/public/assets/js/account-navigation.js'),'utf8');
const fixed='.find(s=>!current.contains(s)&&s.href===href)';
assert.equal(script.split(fixed).length,2,'Reviewed navigation fix required');
const baseline=script.replace(fixed,'.find(s=>s.href===href)');
const css=fs.readFileSync(path.join(root,'frontend/public/assets/css/commerce.css'),'utf8');
const link='<link rel="stylesheet" href="/assets/css/commerce.css?v=fixture">';
function html(view){return '<!doctype html><html><head><meta charset="utf-8"><meta name="vynx-console-owner" content="9"><meta name="vynx-console-mode" content="project"><meta name="vynx-csrf-token" content="fixture"><meta name="vynx-console-base" content="/"><style>body{font:14px Arial;margin:0}.pc-container{padding:20px}</style>'+(view==='orders'?link:'')+'</head><body><div class="pc-container">'+(view==='product'?link+'<h1>VPS</h1>':'<main class="commerce"><h1>Đơn hàng</h1>'+[1,2,3].map(i=>'<a class="commerce-order-row" href="/customer/orders/'+String(i).repeat(32)+'"><span>Đơn giả '+i+'</span><span>78.000 đ</span></a>').join('')+'</main>')+'</div></body></html>';}
let checks=0;function check(ok,label){assert.ok(ok,label);checks++;}
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try{
  for(const variant of ['baseline','fixed'])for(const width of variant==='baseline'?[1440]:[1440,390,320]){
   const context=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block'});let invalid=0;
   await context.route('**/*',async r=>{const url=new URL(r.request().url());if(url.origin!=='https://vynx.test'||r.request().method()!=='GET'){invalid++;return r.abort();}if(url.pathname==='/assets/css/commerce.css')return r.fulfill({contentType:'text/css',body:css});if(url.pathname==='/home')return r.fulfill({contentType:'text/html',body:html('product')});if(url.pathname==='/customer/orders')return r.fulfill({contentType:'text/html',body:html('orders')});invalid++;return r.abort();});
   const page=await context.newPage();await page.goto('https://vynx.test/home?tab=vps');await page.addScriptTag({content:variant==='baseline'?baseline:script});
   await page.evaluate(()=>window.VynxAccount.navigate('/customer/orders'));
   const state=await page.evaluate(()=>({display:getComputedStyle(document.querySelector('.commerce-order-row')).display,styles:document.head.querySelectorAll('link[href*="commerce.css"]').length,count:document.querySelectorAll('.commerce-order-row').length,overflow:document.documentElement.scrollWidth>innerWidth}));
   if(variant==='baseline')check(state.display==='inline'&&state.styles===0,'Original lost-stylesheet defect reproduced');
   else{check(state.display==='flex'&&state.styles===1,'Persistent stylesheet after replacing view');check(state.count===3&&!state.overflow,'Rows retained/no overflow');await page.evaluate(()=>window.VynxAccount.navigate('/home?tab=vps'));await page.evaluate(()=>window.VynxAccount.navigate('/customer/orders'));check(await page.evaluate(()=>document.head.querySelectorAll('link[href*="commerce.css"]').length===1&&getComputedStyle(document.querySelector('.commerce-order-row')).display==='flex'),'Roundtrip has no duplicate/lost styles');}
   check(invalid===0,'All requests mocked and read-only');await context.close();
  }
  check(fs.readFileSync(path.join(root,'frontend/pages/account/index.php'),'utf8').includes("<!--email_off--><?= htmlspecialchars($data_user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><!--/email_off-->"),'Only profile email display excludes obfuscation and remains escaped');
  console.log(JSON.stringify({status:'PASS',checks,actualNetworkCalls:0,realDatabaseQueries:0,recipientInboxDelivery:'NOT_VERIFIED'}));
 }finally{await browser.close();}
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
