const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');
const source=read('frontend/public/assets/js/landing-entrance.js');
function setup({seen=false,reduced=false,internal=false,nav='navigate',hash='',hidden=false,font=true,animate=true,position='fixed'}={}) {
    const events=new Map(),frames=new Map(),timers=new Map(),runs=[],classes=new Set();
    let id=0,now=0;
    const target=name=>({
        addEventListener(type,fn){events.set(name+':'+type,fn);},
        removeEventListener(type,fn){if(events.get(name+':'+type)===fn)events.delete(name+':'+type);}
    });
    function element(name) {
        return {name,style:{},animate:animate?function(frames,options){
            const callbacks=[],rejections=[];
            const run={element:this,frames,options,startTime:null,cancelled:false,
                finished:{catch(fn){rejections.push(fn);return this;},then(fn){callbacks.push(fn);return this;}},
                cancel(){this.cancelled=true;rejections.forEach(fn=>fn());},
                complete(){callbacks.forEach(fn=>fn());}
            };runs.push(run);return run;
        }:null};
    }
    const word=element('word'), layer={...element('layer'),hidden:true,
        querySelector:selector=>selector==='.v2-entrance-word'?word:element(selector),
        querySelectorAll:selector=>Array.from({length:selector==='circle'?8:4},(_,i)=>element(selector+i))};
    const motion={...target('motion'),matches:reduced};
    const document={...target('doc'),hidden,referrer:internal?'http://local.test/home':'',
        timeline:{get currentTime(){return now;}},
        fonts:{check:()=>font},body:{classList:{add:n=>classes.add(n),remove:n=>classes.delete(n)}},
        querySelector:selector=>selector==='[data-vynx-entrance]'?layer:element(selector),
        querySelectorAll:()=>[element('line0'),element('line1')]};
    const window={...target('win'),scrollY:0,matchMedia:()=>motion};
    const storage=new Map(seen?[['vynx:entrance:v1','1']]:[]);
    vm.runInNewContext(source,{window,document,location:{origin:'http://local.test',hash},
        sessionStorage:{getItem:k=>storage.get(k),setItem:(k,v)=>storage.set(k,v)},
        performance:{getEntriesByType:()=>[{type:nav}]},getComputedStyle:()=>({position}),URL,
        requestAnimationFrame:fn=>{frames.set(++id,fn);return id;},cancelAnimationFrame:n=>frames.delete(n),
        setTimeout:(fn,delay)=>{timers.set(++id,{fn,delay});return id;},clearTimeout:n=>timers.delete(n)});
    return {window,document,layer,word,events,frames,timers,runs,classes,motion,
        tick(){now+=1000/60;const batch=[...frames.values()];frames.clear();batch.forEach(fn=>fn(now));},
        event(name,event={}){events.get(name)?.(event);},
        start(){window.VynxEntrance.start();},
        drain(){const batch=[...timers.values()];timers.clear();batch.sort((a,b)=>a.delay-b.delay).forEach(t=>t.fn());}
    };
}
for(const options of [{seen:true},{reduced:true},{internal:true},{nav:'reload'},{nav:'back_forward'},{hash:'#faq'},{hidden:true},{animate:false},{position:'static'}]) {
    const s=setup(options);assert(!s.window.VynxEntrance.claimed);assert(s.layer.hidden);assert.equal(s.events.size,0);
    let called=0;s.window.VynxEntrance.defer(()=>called++);assert.equal(called,1);
}
console.log('PASS: first-visit policy, reload/back/hash/reduced/hidden/fallback skips and immediate work when inactive');
let s=setup();assert(s.window.VynxEntrance.active);s.start();s.start();
assert(!s.layer.hidden);assert.equal(s.frames.size,1);assert.equal(s.runs.length,0);
s.tick();assert.equal(s.runs.length,0);s.tick();assert(s.runs.length>10);
assert(s.runs.every(r=>r.startTime===1000/30));assert(s.runs.every(r=>r.options.fill==='both'));
console.log('PASS: single start, two preparation frames and synchronized fresh WAAPI epoch');
let order=[];s.window.VynxEntrance.defer(()=>order.push('shine'));s.window.VynxEntrance.defer(()=>order.push('hero'));s.window.VynxEntrance.defer(()=>order.push('body'));
assert.equal(order.length,0);s.runs.find(r=>r.element.name==='#console-preview').complete();
assert(!s.window.VynxEntrance.active&&s.layer.hidden);assert(!s.classes.has('v2-entrance-active'));
assert(s.runs.every(r=>r.cancelled));assert.equal(s.events.size,0);
assert.deepEqual([...s.timers.values()].map(t=>t.delay),[80,200,320]);s.drain();assert.deepEqual(order,['shine','hero','body']);
console.log('PASS: final state visible before staged GPU/shine startup, all animation/listener cleanup');
for(const event of ['win:pointerdown','win:touchstart','win:wheel','win:keydown','win:focusin','win:scroll','win:pagehide','motion:change']){
    s=setup();s.start();s.event(event);assert(s.layer.hidden);assert.equal(s.frames.size,0);assert.equal(s.events.size,0);
    s.tick();assert.equal(s.runs.length,0);
}
s=setup();s.start();s.document.hidden=true;s.event('doc:visibilitychange');assert(s.layer.hidden);assert.equal(s.frames.size,0);
s=setup();s.start();s.drain();assert(s.layer.hidden);assert.equal(s.frames.size,0);
s=setup();s.start();s.tick();s.tick();s.runs[0].cancel();assert(s.layer.hidden);
console.log('PASS: intent/reduced/hidden/pagehide/watchdog/cancel expose UI and cancel preparation');
s=setup({font:false});s.start();assert.equal(s.word.style.fontFamily,'"Segoe UI", sans-serif');
s=setup();s.start();assert(!s.word.style.fontFamily);
console.log('PASS: moving wordmark freezes fallback if webfont is not yet loaded');
for(const file of ['landing-letter-glitch.js','landing-particles.js']){
    const queued=[];let reads=0;
    const entrance={active:true,defer:fn=>queued.push(fn)};
    vm.runInNewContext(read('frontend/public/assets/js/'+file),{window:{VynxEntrance:entrance},
        document:{querySelector(){reads++;return null;},getElementById:()=>null}});
    assert.equal(reads,0);assert.equal(queued.length,1);
    entrance.active=false;queued[0]();assert(reads>0);
}
const css=read('frontend/public/assets/css/landing-v2.css');
assert(css.includes('Temporary compositor hints'));assert(css.includes('will-change: transform,opacity'));
assert(!/preventDefault|stopPropagation|overflow\s*:\s*hidden/.test(source));
console.log('PASS: both GPU bootstraps defer before DOM/context work; compositor hints are intro-scoped, input stays native');
