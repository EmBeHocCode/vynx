// Legacy test entrypoint: card top-up is now removed, not temporarily paused.
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const root=path.join(__dirname,'..');
for(const file of ['frontend/layouts/app/header.php','frontend/layouts/app/sidebar.php','frontend/pages/billing/index.php']){
    const source=fs.readFileSync(path.join(root,file),'utf8');
    assert.equal(source.includes('href="/card"'),false,file);
    assert.equal(source.includes('data-card-topup-paused'),false,file);
}
assert.equal(fs.existsSync(path.join(root,'frontend/public/assets/js/card-topup-paused.js')),false);
console.log('PASS: no card-topup controls, paused dialogs or legacy UI script remain');
