'use strict';
const fs=require('node:fs'),os=require('node:os'),path=require('node:path'),assert=require('node:assert/strict'),{spawnSync}=require('node:child_process');
const root=path.resolve(__dirname,'..'),out=fs.mkdtempSync(path.join(os.tmpdir(),'vynx-auth-entry-')),php=process.env.VYNX_PHP||'php';
function copy(from,to){fs.mkdirSync(path.dirname(to),{recursive:true});fs.copyFileSync(from,to);}
for(const p of ['backend/controllers/client/google.php','backend/controllers/client/register.php','backend/services/auth_entry.php','backend/services/google_auth_security.php','backend/services/google_link.php','backend/services/profile.php','backend/services/auth_navigation.php'])copy(path.join(root,p),path.join(out,p));
copy(path.join(root,'tests/fixtures/auth-entry/bootstrap.php'),path.join(out,'backend/bootstrap/init.php'));
const sdk=path.join(root,'tests/fixtures/auth-entry/sdk.php');let checks=0,cases=0;
function check(ok,label){assert.ok(ok,label);checks++;}
function run(name,controller='google'){
 cases++;
 const r=spawnSync(php,['-n','-d','extension_dir=C:/xampp/php/ext','-d','extension=mbstring','-d','auto_prepend_file='+sdk,path.join(out,'backend/controllers/client/'+controller+'.php')],{encoding:'utf8',windowsHide:true,env:{...process.env,VYNX_AUTH_ENTRY_SYNTHETIC:'1',AUTH_CASE:name},timeout:5000});
 assert.equal(r.status,0,r.stderr+'\n'+r.stdout);assert(!/Fatal error|Warning:/.test(r.stdout),r.stdout);const parts=r.stdout.split('\nFIXTURE_RESULT=');assert.equal(parts.length,2,r.stdout);return {body:parts[0],...JSON.parse(parts[1])};
}
for(const c of ['get-start','post-missing-consent','post-missing-captcha','post-bad-csrf','bad-captcha']){const r=run(c);check(!r.oauthRedirect&&r.exchanges===0&&r.newUsers.length===0&&r.signedIn===null,c+' cannot enter Google');}
const start=run('post-good');check(start.oauthRedirect&&start.captchaCalls===1&&start.entry&&start.state,'valid POST starts OAuth once');
const link=run('post-link');check(link.oauthRedirect&&link.captchaCalls===0&&!link.entry,'existing verified account-link flow preserved');
for(const c of ['callback-bad-state','callback-no-proof','expired-proof']){const r=run(c);check(r.exchanges===0&&r.newUsers.length===0&&r.signedIn===null,c+' fails before token exchange');}
const created=run('callback-good');check(created.newUsers.length===1&&created.newUsers[0].ref_id===10,'Google new user binds original referral despite session changed');check(created.acceptances.length===1&&created.acceptances[0].context==='register'&&created.signedIn===101,'new Google records consent before login');
const fail=run('consent-failure');check(fail.newUsers.length===0&&fail.acceptances.length===0&&fail.signedIn===null,'consent failure rolls back new user');
const bannedRef=run('ref-banned');check(bannedRef.newUsers[0].ref_id===0,'ref banned during OAuth not assigned');
for(const c of ['existing','existing-2fa']){const r=run(c);check(r.newUsers.length===0&&r.existingRef===20,c+' preserves existing referral');check(c==='existing'?r.signedIn===60:r.pending2fa&&r.signedIn===null,c+' preserves normal session/2FA');}
for(const c of ['existing-banned','email-collision']){const r=run(c);check(r.signedIn===null&&r.newUsers.length===0&&r.existingRef===20,c+' remains denied/no auto merge');}
for(const c of ['register-missing-consent','register-missing-captcha']){const r=run(c,'register');check(r.body.includes('"error"')&&r.newUsers.length===0,c+' fails before account fields');}
const registered=run('register-good','register');check(registered.body.includes('"success"')&&registered.newUsers[0]?.ref_id===10&&registered.signedIn===null,'password registration preserves referral and explicit login: '+JSON.stringify(registered));
console.log(JSON.stringify({status:'PASS',checks,cases,realDatabaseQueries:0,realNetworkCalls:0,fixture:out}));
