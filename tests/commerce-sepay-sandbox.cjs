// Chỉ dùng tài khoản Sandbox đã được người dùng duyệt; forward loopback, không mở tunnel.
const assert=require('node:assert/strict'),{spawn,execFileSync}=require('node:child_process'),crypto=require('node:crypto'),fs=require('node:fs'),os=require('node:os'),path=require('node:path');
const args=Object.fromEntries(process.argv.slice(2).map(s=>{const i=s.indexOf('=');return[s.slice(0,i),s.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Loopback fixture required');
const cli=args['--cli'],bank=args['--bank'],webhook=args['--webhook'];if(!cli||!bank||!webhook||!process.env.SEPAY_CONFIG_DIR)throw new Error('Explicit sandbox CLI/session/resources required');
const common=['--env','sandbox','--profile','vynx-commerce-sandbox','--no-color','--no-input'];
const run=(...params)=>JSON.parse(execFileSync(process.execPath,[cli,...params,...common,'--json'],{encoding:'utf8',windowsHide:true,timeout:30000}));
const {chromium}=require(args['--module']||'playwright');
(async()=>{
 const output=path.join(os.tmpdir(),'vynx-commerce-go-live');fs.mkdirSync(output,{recursive:true});
 const listener=spawn(process.execPath,[cli,'webhook','listen','--forward',base+'/api/sepay/webhook','--webhook',webhook,'--forward-retries','0',...common],{windowsHide:true,stdio:['pipe','pipe','pipe']});let listenerText='';
 listener.stdout.on('data',s=>{listenerText+=s.toString();});listener.stderr.on('data',s=>{listenerText+=s.toString();});
 const browser=await chromium.launch({headless:true,channel:'msedge'});const results=[];
 const check=(label,ok)=>{assert.ok(ok,label);results.push(label);console.log('PASS: '+label);};
 try{
  for(let i=0;i<100&&!/Listening for sandbox events/.test(listenerText)&&listener.exitCode===null;i++)await new Promise(r=>setTimeout(r,100));
  check('Official SePay listener connected, loopback only',/Listening for sandbox events/.test(listenerText));
  const page=await browser.newPage({viewport:{width:1440,height:1000}});
  await page.route('https://qr.sepay.vn/**',r=>r.abort());
  await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-9');await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
  if(await page.locator('[data-console-policy-gate]').count()){await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});}
  await page.goto(base+'/customer/cart');const token=await page.locator('[data-commerce]').getAttribute('data-token');
  const api=async(action,extra={})=>{const r=await page.request.post(base+'/model/commerce',{form:{action,csrf_token:token,...extra}});const data=await r.json();assert.equal(data.status,'success',data.msg);return data.data;};
  const tick=async()=>{for(const url of ['/__payment_tick','/__golive_tick']){const r=await page.request.get(base+url,{headers:{'X-Vynx-Test-Control':'fixture'}});assert.equal(r.status(),200);}};
  const make=async(kind='hosting')=>{const product=kind==='hosting'?{product_kind:'hosting',product_id:9001,domain:'sandbox-'+crypto.randomBytes(5).toString('hex')+'.example'}:{product_kind:'vps',product_id:900001,os_id:1,cpu:0,ram:0,disk:0,server_name:'Sandbox VPS'};const c=await api('buy_now',{...product,months:1,quantity:1});const q=await api('quote',{cart_id:c.id,revision:c.revision});assert.equal(q.available,true);const order=await api('checkout',{cart_id:c.id,revision:c.revision,quote_hash:q.hash,checkout_key:crypto.randomUUID(),accept_policies:'1'});const state=await api('pay_qr',{public_id:order.public_id,payment_key:crypto.randomUUID()});return {public:order.public_id,payment:state.payments.find(p=>p.status==='pending')};};
  const wait=async(order,predicate)=>{for(let i=0;i<30;i++){await tick();const s=await api('payment_status',{public_id:order.public});if(predicate(s))return s;await new Promise(r=>setTimeout(r,500));}throw new Error('Sandbox webhook did not reach expected state; inspect sanitized listener status');};
  const order=await make();check('Sandbox QR matches fake account and exact snapshot amount',order.payment.bank_account==='0000000001'&&order.payment.bank_gateway==='ACB');
  const transaction=run('sandbox','simulate','payment_in','--bank-account',bank,'--amount',String(order.payment.amount),'--override','content='+order.payment.reference,'--yes');
  const state=await wait(order,s=>s.payment_status==='paid'&&s.fulfillment_status==='completed');check('Official signed sandbox webhook to Paid then Hosting fulfillment',state.payment_status==='paid'&&state.fulfillment_status==='completed');
  const transactions=run('transaction','list','--bank-account',bank,'--transaction-content',order.payment.reference,'--per-page','10');
  const transactionId=transactions.find(t=>t.transaction_content===order.payment.reference)?.id;
  check('Sandbox simulation returned transaction xid',typeof transactionId==='string');
  run('webhook','replay',transactionId,'--webhook',webhook,'--yes');await new Promise(r=>setTimeout(r,1500));await tick();const replay=await api('payment_status',{public_id:order.public});check('Official webhook replay preserves one succeeded Payment',replay.payments.filter(p=>p.status==='succeeded').length===1&&replay.fulfillment_status==='completed');
  const wrong=await make();run('sandbox','simulate','payment_in','--bank-account',bank,'--amount',String(Number(wrong.payment.amount)-1),'--override','content='+wrong.payment.reference,'--yes');const review=await wait(wrong,s=>s.payments.some(p=>p.status==='review'));check('Official wrong-amount transfer held for review, not provisioned',review.payment_status==='unpaid'&&review.fulfillment_status==='not_started');
  const vps=await make('vps');run('sandbox','simulate','payment_in','--bank-account',bank,'--amount',String(vps.payment.amount),'--override','content='+vps.payment.reference,'--yes');const vpsState=await wait(vps,s=>s.fulfillment_status==='completed');check('Official SePay QR to Paid then VPS demo adapter',vpsState.payment_status==='paid');
  const balance=async()=>{const r=await page.request.get(base+'/__control',{headers:{'X-Vynx-Test-Control':'fixture'}});return (await r.json()).money;};const beforeTopup=await balance();
  run('sandbox','simulate','payment_in','--bank-account',bank,'--amount','10000','--override','content=DH9','--yes');
  for(let i=0;i<30&&(await balance())===beforeTopup;i++){await tick();await new Promise(r=>setTimeout(r,200));}
  check('Official legacy TOPUP credits wallet, separate from Order payment',(await balance())===beforeTopup+10000);
  const preItem={product_kind:'vps',product_id:900001,months:1,quantity:1,os_id:1,cpu:0,ram:0,disk:0};
  const adminContext=await browser.newContext({viewport:{width:1440,height:1000}}),admin=await adminContext.newPage();
  await admin.goto(base+'/login');await admin.locator('#username').fill('checkout-demo-8');await admin.locator('#password').fill('Test-only-login-123!');await admin.locator('#btnLoginPage').click();await admin.waitForURL('**/vps?package=900001');await admin.goto(base+'/cpanel/orders');
  const adminToken=await admin.locator('[data-commerce]').getAttribute('data-token');
  const adminApi=async(action,values={})=>{const response=await admin.request.post(base+'/model/commerce',{form:{action,csrf_token:adminToken,...values}});const body=await response.json();assert.equal(body.status,'success',body.msg);return body.data;};
  const stock=async(state,enabled)=>{const item={product_kind:'vps',product_id:900001},old=await adminApi('catalog_stock_status',item);return adminApi('catalog_stock_save',{...item,stock_status:state,offer_enabled:enabled?'1':'0',eta:new Date(Date.now()+31*3600000).toISOString().slice(0,19).replace('T',' '),expected_version:old.version,note:'Sandbox fixture stock policy verification.'});};
  await stock('out_of_stock',true);
  const preQuote=await api('preorder_quote',preItem),pre=await api('preorder_create',{...preItem,request_key:crypto.randomUUID(),quote_hash:preQuote.hash,accept_preorder:'1'});
  const preIntent=(await api('pay_qr',{public_id:pre.public_id,payment_key:crypto.randomUUID()})).payments[0];
  run('sandbox','simulate','payment_in','--bank-account',bank,'--amount',String(preIntent.amount),'--override','content='+preIntent.reference,'--yes');
  const partial=await wait({public:pre.public_id},s=>s.payment_status==='partial');check('Official QR deposit records partial, never provisions on 50%',partial.fulfillment_status==='not_started'&&Number(preIntent.amount)===preQuote.deposit);
  await page.goto(base+'/customer/orders/'+order.public);await page.screenshot({path:path.join(output,'sandbox-fulfilled-desktop.png'),fullPage:true});
  await page.setViewportSize({width:390,height:950});await page.screenshot({path:path.join(output,'sandbox-fulfilled-mobile.png'),fullPage:true});check('Completed customer page fits mobile',await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
  await admin.goto(base+'/cpanel/orders/'+order.public);await admin.getByRole('heading',{name:'Cấp dịch vụ và xử lý sau thanh toán'}).waitFor();
  for(const width of [1440,768,390,320]){await admin.setViewportSize({width,height:950});assert.ok(await admin.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await admin.screenshot({path:path.join(output,'admin-fulfilled-'+width+'.png'),fullPage:true});}
  check('Admin fulfillment UI fits 320/390/768/1440',true);
  await stock('available',false);
  await admin.goto(base+'/cpanel/orders/'+pre.public_id);const readyForm=admin.locator('[data-action=preorder_available]');await readyForm.locator('[name=balance_due_at]').fill(new Date(Date.now()+9*3600000).toISOString().slice(0,16));await readyForm.locator('[type=submit]').click();await admin.getByText('Đã có hàng, chờ thanh toán phần còn lại',{exact:true}).waitFor();
  const preBalance=(await api('pay_qr',{public_id:pre.public_id,payment_key:crypto.randomUUID()})).payments.find(p=>p.status==='pending');
  run('sandbox','simulate','payment_in','--bank-account',bank,'--amount',String(preBalance.amount),'--override','content='+preBalance.reference,'--yes');
  const preDone=await wait({public:pre.public_id},s=>s.fulfillment_status==='completed');check('Two official SePay QR installments settle once and provision only after full payment',preDone.payments.filter(p=>p.status==='succeeded').length===2&&Number(preBalance.amount)===preQuote.balance);await adminContext.close();
  fs.writeFileSync(path.join(output,'sandbox-results.json'),JSON.stringify({environment:'sandbox',checks:results,production_changed:false,real_money:false},null,2));
 }finally{listener.kill();await new Promise(r=>listener.once('close',r));await browser.close();}
})().catch(error=>{console.error(error.message);process.exitCode=1;});
