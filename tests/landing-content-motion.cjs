const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const crypto = require('node:crypto');
const root = path.resolve(__dirname, '..');
const read = name => fs.readFileSync(path.join(root, name), 'utf8');
const source = read('frontend/public/assets/js/landing-content-motion.js');

function setup({reduced=false, supported=true, library=true, intro=false}={}) {
    const handlers = new Map(), frames = new Map(), observers = [], timelines = [], triggers = [], contexts = [];
    let id=0, time=0;
    const target = name => ({
        addEventListener(event, fn) { const key=name+':'+event; handlers.set(key,[...(handlers.get(key)||[]),fn]); },
        removeEventListener(event, fn) { const key=name+':'+event; handlers.set(key,(handlers.get(key)||[]).filter(x=>x!==fn)); }
    });
    const element = text => ({
        textContent:text, dataset:{}, style:{removeProperty(key){delete this[key];}}, children:[], attributes:{},
        classList:{add(){},remove(){}},
        appendChild(child){this.children.push(child);}, setAttribute(key,value){this.attributes[key]=value;},
        removeAttribute(key){delete this.attributes[key];},remove(){this.removed=true;}
    });
    const lines=[element('Cloud VPS mạnh mẽ.'),element('Vận hành thật nhẹ.')];
    const cards=[element('A'),element('B'),element('C')];
    const parent={children:cards};
    cards.forEach(card=>{card.parentElement=parent;card.offsetTop=200;});
    const media={...target('motion'),matches:reduced},compact={...target('compact'),matches:false};
    const document={...target('document'),hidden:false,body:{classList:{contains:()=>true}},
        documentElement:{theme:'dark',getAttribute(){return this.theme;}},
        getElementById:()=>element('heading'),querySelectorAll:selector=>selector==='[data-shiny-text]'?lines:cards,
        createElement:()=>element('')};
    const gsap={
        registerPlugin(){},
        set(card,props){card.cleared=props.clearProps;},
        context(fn){const ctx={reverted:false,revert(){this.reverted=true;}};contexts.push(ctx);fn();return ctx;},
        timeline(options){
            const tl={options,killed:false,progressValue:0,
                fromTo(card,from,to,delay){Object.assign(this,{card,from,to,delay});return this;},
                play(){this.played=true;options.onStart();return this;},pause(){this.paused=true;},
                kill(){this.killed=true;},
                progress(value){this.progressValue=value;if(value===1)options.onComplete();return this;}
            };timelines.push(tl);return tl;
        }
    };
    const ScrollTrigger={create(options){const trigger={...options,isActive:false,killed:false,kill(){this.killed=true;}};triggers.push(trigger);return trigger;},refresh(){}};
    const window={...target('window'),matchMedia:q=>q.includes('reduced')?media:compact,CSS:{}};
    if(intro)window.VynxEntrance={active:true,pending:[],defer(fn){this.pending.push(fn);}};
    if(library){window.gsap=gsap;window.ScrollTrigger=ScrollTrigger;}
    const observer=type=>function(fn){this.type=type;this.fn=fn;this.disconnected=false;this.observe=()=>{};this.disconnect=()=>{this.disconnected=true;};observers.push(this);};
    const sandbox={window,document,CSS:{supports:()=>supported},IntersectionObserver:observer('intersection'),MutationObserver:observer('mutation'),
        requestAnimationFrame:fn=>{frames.set(++id,fn);return id;},cancelAnimationFrame:key=>frames.delete(key)};
    window.IntersectionObserver=sandbox.IntersectionObserver;
    vm.runInNewContext(source,sandbox);
    const emit=(scope,event,arg={})=>(handlers.get(scope+':'+event)||[]).slice().forEach(fn=>fn(arg));
    const tick=delta=>{time+=delta;const pending=[...frames.values()];frames.clear();pending.forEach(fn=>fn(time));};
    return {window,lines,cards,media,compact,document,frames,observers,timelines,triggers,contexts,handlers,emit,tick};
}
const app=setup();
assert.equal(app.lines[0].children[0].attributes['aria-hidden'],'true');
assert.equal(app.lines[0].children[0].textContent,'Cloud VPS mạnh mẽ.');
app.tick(16);const first=app.lines[0].style.backgroundImage;app.tick(550);
assert.notEqual(app.lines[0].style.backgroundImage,first);
assert(app.lines[0].style.backgroundImage.startsWith('linear-gradient(115deg'));
assert.equal(app.frames.size,1);
app.tick(550);app.tick(550);
assert.notEqual(app.lines[0].style.backgroundImage,first);
app.document.documentElement.theme='light';
app.observers.find(o=>o.type==='mutation').fn();
assert(app.lines[0].style.backgroundImage.includes('74, 65, 75'));
console.log('PASS: source-based gradient, soft sweep/yoyo, single RAF, theme palettes and accessible glow');

assert.equal(app.timelines.length,3);
assert.deepEqual(app.timelines.map(x=>x.delay),[0,.13,.26]);
assert.equal(app.timelines[0].from.y,96);
assert.equal(app.timelines[0].to.duration,1.3);
assert.equal(app.triggers[0].start,'top 80%');
assert(app.triggers.every(x=>x.once));
app.triggers[0].onEnter();assert(app.timelines[0].played);
app.document.hidden=true;app.triggers[2].onEnter();
assert.equal(app.cards[2].dataset.animatedState,'deferred');
app.document.hidden=false;app.emit('document','visibilitychange');
assert(app.timelines[2].played);
app.timelines[0].progress(1);assert.equal(app.cards[0].dataset.animatedState,'complete');
assert.equal(app.cards[0].cleared,'filter,transform,opacity,willChange');
app.emit('document','focusin',{target:{closest:()=>app.cards[1]}});
assert.equal(app.cards[1].dataset.animatedState,'complete');
app.compact.matches=true;app.emit('compact','change');
assert.equal(app.timelines.at(-1).from.y,40);
assert.equal(app.timelines.at(-1).from.filter,'blur(4px)');
assert.equal(app.timelines.length,4); // Không phát lại hiệu ứng cho thẻ đã chạy xong
console.log('PASS: GSAP fromTo/ScrollTrigger, row stagger, focused card reveal, responsive strength and once semantics');

app.media.matches=true;app.emit('motion','change');
assert.equal(app.frames.size,0);assert.equal(app.lines[0].dataset.shinyState,'static');
assert(app.cards.every(x=>x.dataset.animatedState==='static'));
assert(app.triggers.every(x=>x.killed));
app.media.matches=false;app.emit('motion','change');assert.equal(app.frames.size,1);
app.observers.find(o=>o.type==='intersection').fn([{isIntersecting:false}]);assert.equal(app.frames.size,0);
app.observers.find(o=>o.type==='intersection').fn([{isIntersecting:true}]);assert.equal(app.frames.size,1);
app.document.hidden=true;app.emit('document','visibilitychange');assert.equal(app.frames.size,0);
app.document.hidden=false;app.emit('document','visibilitychange');assert.equal(app.frames.size,1);
app.emit('window','pagehide',{persisted:true});assert.equal(app.frames.size,0);
app.emit('window','pageshow',{persisted:true});assert.equal(app.frames.size,1);
app.emit('window','vynx:content-motion-destroy');
assert.equal(app.frames.size,0);
assert(app.observers.every(x=>x.disconnected));
assert([...app.handlers.values()].every(x=>x.length===0));
assert(app.lines.every(x=>x.children[0].removed && x.dataset.shinyState==='disposed'));
assert(app.cards.every(x=>!Object.hasOwn(x.attributes,'data-animated-content')));
console.log('PASS: dynamic reduced motion, offscreen, hidden/bfcache, listener/observer/timeline cleanup');

const fallback=setup({library:false,supported:false});
assert.equal(fallback.frames.size,0);
assert(fallback.cards.every(x=>!Object.hasOwn(x.attributes,'data-animated-content')));
assert(fallback.lines.every(x=>x.children.length===0));
const staticApp=setup({reduced:true});
assert.equal(staticApp.frames.size,0);
assert.equal(staticApp.timelines.length,0);
assert(staticApp.cards.every(x=>x.dataset.animatedState==='static'));
console.log('PASS: no GSAP/no text-clip fallbacks and initial reduced motion keep content visible');

const wiring=read('frontend/layouts/landing/footer.php');
assert(wiring.indexOf('gsap.min.js')<wiring.indexOf('ScrollTrigger.min.js'));
assert(wiring.indexOf('landing-content-motion.js')<wiring.indexOf('landing-v2.js'));
assert(read('frontend/public/assets/js/landing-v2.js').includes("if (element.hasAttribute('data-animated-content')) return;"));
assert.equal((read('frontend/pages/landing/sections-v2.php').match(/data-shiny-text/g)||[]).length,2);
for(const [file,hash] of Object.entries({
    'gsap.min.js':'96c01b81f44a3290e2b4532f55e2c9534b2adc43273a19f3756b2cb41f0fd0b6',
    'ScrollTrigger.min.js':'308219390e5e3b84cda0c481e70caa9820883ae10bda44e6e9a149a81aac4b3f'
})) {
    // Git trên Windows có thể chuyển xuống dòng thành CRLF; kiểm lại byte phân phối chuẩn LF đã ghim.
    const bytes=fs.readFileSync(path.join(root,'frontend/public/assets/vendor/gsap-3.13.0',file),'utf8').replace(/\r\n/g,'\n');
    assert.equal(crypto.createHash('sha256').update(bytes).digest('hex'),hash);
}
assert(!source.includes('pointermove'));
console.log('PASS: pinned dependencies, scoped wiring, no duplicate card reveal or Hero pointer engine');

const entering=setup({intro:true});
assert.equal(entering.frames.size,0);
assert(entering.lines.every(line=>line.dataset.shinyState==='paused'));
assert.equal(entering.timelines.length,3);
entering.window.VynxEntrance.active=false;
entering.window.VynxEntrance.pending.forEach(fn=>fn());
assert.equal(entering.frames.size,1);
assert(entering.lines.every(line=>line.dataset.shinyState==='running'));
console.log('PASS: shine waits for entrance while card ownership is established immediately');
