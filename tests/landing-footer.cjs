const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const read = p => fs.readFileSync(path.join(root, p), 'utf8');
const source = read('frontend/public/assets/js/landing-footer.js');

function setup({reduced=false, missing=false, observer=true, waapi=true}={}) {
    const events = new Map(), observers = [], animations = [];
    const eventTarget = name => ({
        addEventListener(type, fn) { events.set(name+':'+type, fn); },
        removeEventListener(type, fn) { if (events.get(name+':'+type)===fn) events.delete(name+':'+type); }
    });
    const targets = Array.from({length:7}, () => ({
        dataset:{},
        animate(frames, options) {
            const run = {frames, options, cancelled:false, cancel(){this.cancelled=true;}};
            animations.push(run); return run;
        }
    }));
    const footer = {...eventTarget('footer'), querySelectorAll:()=>targets, animate:waapi?()=>{}:undefined};
    const motion = {...eventTarget('motion'), matches:reduced};
    const document = {...eventTarget('document'), hidden:false, querySelector:()=>missing?null:footer};
    const window = {...eventTarget('window'), matchMedia:()=>motion};
    function IO(callback, options) {
        this.callback=callback; this.options=options; this.unobserved=[]; this.disconnected=false;
        this.observe=()=>{}; this.unobserve=el=>this.unobserved.push(el);
        this.disconnect=()=>{this.disconnected=true;}; observers.push(this);
    }
    if(observer) window.IntersectionObserver=IO;
    vm.runInNewContext(source,{window,document,IntersectionObserver:IO,Set,Map,Array,Math});
    return {events, observers, animations, motion, targets, document,
        enter(items=targets){observers[0].callback(items.map(target=>({target,isIntersecting:true})));}};
}
for(const options of [{missing:true},{observer:false},{waapi:false}]) assert.equal(setup(options).events.size,0);
console.log('PASS: missing footer, observer or animation API retains visible static content');
let s=setup(); s.enter(); assert.equal(s.animations.length,7);
assert.deepEqual(s.animations.map(x=>x.options.delay),[0,65,130,195,195,195,195]);
assert.equal(s.animations[0].options.fill,'backwards'); assert.equal(s.animations[0].options.duration,640);
s.animations[0].onfinish(); assert(s.animations[0].cancelled);
s.enter(); assert.equal(s.animations.length,7);
console.log('PASS: bounded stagger, one reveal per group, completed animations cleaned');
s=setup({reduced:true}); s.enter(); assert.equal(s.animations.length,0);
s=setup(); s.enter(); s.motion.matches=true; s.events.get('motion:change')();
assert(s.animations.every(x=>x.cancelled));
console.log('PASS: initial and dynamically enabled reduced motion never hides footer content');
s=setup(); s.enter([s.targets[0]]); s.events.get('footer:focusin')({target:{closest:()=>s.targets[0]}});
assert(s.animations[0].cancelled); assert.equal(s.targets[0].dataset.footerState,'complete');
s.document.hidden=true; s.enter([s.targets[1]]); assert.equal(s.animations.length,1);
s.document.hidden=false; s.enter([s.targets[2]]); s.events.get('window:pagehide')({persisted:true});
assert(s.animations.every(x=>x.cancelled)); assert(!s.observers[0].disconnected);
s.events.get('window:vynx:footer-destroy')(); assert(s.observers[0].disconnected); assert.equal(s.events.size,0);
console.log('PASS: focus/hidden/bfcache settle; final cleanup removes listeners and observer');

const shared=read('frontend/public/assets/js/landing.js');
const modalSource=shared.slice(shared.indexOf('    function setZaloModalOpen'),shared.indexOf('    function initCustomCursor'));
const events=new Map(); const first={focus(){document.activeElement=this;}},last={focus(){document.activeElement=this;}};
const modal={hidden:true,querySelector:()=>first,querySelectorAll:()=>[first,last]};
const opener={focus(){document.activeElement=this;},addEventListener(type,fn){events.set('open:'+type,fn);}};
const close={addEventListener(type,fn){events.set('close:'+type,fn);}};
const document={body:{classList:{toggle(){}}},activeElement:null,addEventListener(type,fn){events.set('doc:'+type,fn);}};
vm.runInNewContext(modalSource,{document,zaloModal:modal,zaloOpenButtons:[opener],zaloCloseButtons:[close],zaloReturnFocus:null});
events.get('open:click')(); assert(!modal.hidden); assert.equal(document.activeElement,first);
let prevented=0; document.activeElement=last; events.get('doc:keydown')({key:'Tab',preventDefault(){prevented++;}});
assert.equal(document.activeElement,first);
events.get('doc:keydown')({key:'Tab',shiftKey:true,preventDefault(){prevented++;}});
assert.equal(document.activeElement,last);
events.get('doc:keydown')({key:'Escape',preventDefault(){prevented++;}});
assert(modal.hidden); assert.equal(document.activeElement,opener); assert.equal(prevented,3);
console.log('PASS: Zalo dialog focuses close, traps keyboard Tab and returns focus on Escape');

const css=read('frontend/public/assets/css/landing-footer.css'),markup=read('frontend/layouts/landing/footer-v2.php');
assert(css.includes('@media (max-width:640px)')); assert(css.includes('@media (max-width:374px)'));
assert(css.includes('min-height: 44px')); assert(css.includes('@media (prefers-reduced-motion:reduce)'));
assert(!css.includes('overflow-x: auto')); assert(!css.includes('letter-spacing: -'));
assert(markup.includes('data-zalo-open')); assert(markup.includes('aria-controls="landing-zalo-modal"'));
assert.equal((markup.match(/data-footer-reveal/g)||[]).length,7);
assert(read('frontend/layouts/landing/footer.php').includes("require __DIR__ . '/footer-v2.php'"));
assert(read('frontend/layouts/landing/header.php').includes('/assets/css/landing-footer.css'));
console.log('PASS: isolated responsive footer, accessible controls and scoped loading contracts');
