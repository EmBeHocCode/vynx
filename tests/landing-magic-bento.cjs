const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const read = p => fs.readFileSync(path.join(root, p), 'utf8');
const source = read('frontend/public/assets/js/landing-magic-bento.js');

function setup({missing=false, observer=true, reduced=false, fine=true, width=1200, canvas=true}={}) {
    const events = new Map(), observers = [], resizers = [], frames = new Map();
    let id=0, now=0, paints=0;
    const target = name => ({
        addEventListener(type, fn){events.set(name+':'+type,fn);},
        removeEventListener(type, fn){if(events.get(name+':'+type)===fn)events.delete(name+':'+type);}
    });
    const style = () => {
        const values = new Map();
        return {values,setProperty:(k,v)=>values.set(k,v),removeProperty:k=>values.delete(k)};
    };
    const group = {clientLeft:0,clientTop:0,scrollLeft:0,scrollTop:0,
        getBoundingClientRect:()=>({left:40,top:200})};
    const context = {setTransform(){},clearRect(){},beginPath(){},arc(){},fill(){paints++;}};
    const cards = Array.from({length:3},(_,i)=>({
        dataset:{animatedState:'complete'},style:style(),children:[],parentElement:group,offsetParent:group,
        offsetLeft:i*320,offsetTop:0,offsetWidth:300,offsetHeight:400,
        appendChild(node){node.parent=this;this.children.push(node);},
        setAttribute(k,v){this[k]=v;},removeAttribute(k){delete this[k];}
    }));
    const motion = {...target('motion'),matches:reduced}, pointerMedia={...target('fine'),matches:fine};
    const document = {...target('doc'),hidden:false,
        body:{classList:{contains:()=>true}},documentElement:{...target('html'),getAttribute:()=>null},
        querySelectorAll:()=>missing?[]:cards,
        createElement(tag){return {style:style(),width:300,height:150,setAttribute(){},
            getContext:()=>canvas?context:null,remove(){this.parent.children=this.parent.children.filter(n=>n!==this);}};}
    };
    const window = {...target('win'),innerWidth:width,innerHeight:900,scrollX:0,scrollY:0,devicePixelRatio:4,
        matchMedia:q=>q.includes('reduced-motion')?motion:pointerMedia};
    function IO(callback){this.callback=callback;this.observe=()=>{};this.disconnect=()=>{this.dead=true;};observers.push(this);}
    function RO(callback){this.callback=callback;this.observe=()=>{};this.disconnect=()=>{this.dead=true;};resizers.push(this);}
    if(observer)window.IntersectionObserver=IO;
    window.ResizeObserver=RO;
    const raf = fn=>{frames.set(++id,fn);return id;};
    vm.runInNewContext(source,{document,window,IntersectionObserver:IO,ResizeObserver:RO,
        requestAnimationFrame:raf,cancelAnimationFrame:key=>frames.delete(key)});
    return {cards,events,observers,resizers,frames,window,document,motion,pointerMedia,
        get paints(){return paints;},
        enter(items=cards){observers[0].callback(items.map(target=>({target,isIntersecting:true})));},
        event(name,event={}){events.get(name)?.(event);},
        pointer(i=0,x=270,y=400){
            const card=cards[i];
            return {pointerType:'mouse',clientX:x,clientY:y,button:0,detail:1,
                target:{closest:selector=>selector==='[data-magic-card]'?card:null}};
        },
        tick(count=1){for(let i=0;i<count;i++){now+=1000/60;const batch=[...frames.values()];frames.clear();batch.forEach(fn=>fn(now));}}
    };
}
for(const options of [{missing:true},{observer:false}]) {
    const s=setup(options);assert.equal(s.events.size,0);assert(s.cards.every(c=>c.children.length===0));
}
console.log('PASS: absent scene/observer retains existing cards unchanged');
let s=setup();assert.equal(s.cards[0].children.length,3);s.enter();s.tick(2);
s.event('win:pointermove',s.pointer());s.tick(120);
assert.equal(s.cards[0].dataset.magicState,'active');
assert(+s.cards[0].style.values.get('--mb-hot')>.99);
assert(+s.cards[1].style.values.get('--mb-near')>.99);
assert(Math.abs(parseFloat(s.cards[0].style.values.get('--mb-ry')))<=3.5);
assert(Math.abs(parseFloat(s.cards[0].style.values.get('--mb-tx')))<=2.5);
assert(s.paints>0);assert(s.cards[0].children[1].width*s.cards[0].children[1].height<=1200000);
assert(s.cards[0].children[1].width<=s.cards[0].offsetWidth*1.5);
s.event('win:pointerdown',s.pointer());s.tick(60);
assert(Math.abs(+s.cards[0].style.values.get('--mb-press')-.992)<.001);
s.event('win:pointerup');s.event('doc:click',s.pointer());s.tick(5);
assert(+s.cards[1].style.values.get('--mb-wa')>0);
s.event('html:pointerleave');s.tick(500);
assert.equal(s.frames.size,0);assert.equal(s.cards[0].style.values.get('--mb-press'),'1.0000');
assert.equal(s.cards[0].style.values.get('--mb-hot'),'0.000');
assert.equal(s.cards[0].dataset.magicState,'rest');
console.log('PASS: spring tilt/magnet/press, neighboring glow, bounded canvas, click wave and idle settling');
s=setup();s.enter();s.event('doc:click',{...s.pointer(),detail:0,clientX:0,clientY:0});s.tick(2);
assert.equal(s.cards[0].style.values.get('--mb-wx'),'150.0px');
assert.equal(s.cards[0].style.values.get('--mb-wy'),'200.0px');
s.event('win:pointermove',{...s.pointer(),target:{closest:selector=>selector.includes('data-landing-header')?{}:null}});
s.tick(120);assert.notEqual(s.cards[0].dataset.magicState,'active');
s.event('win:pointermove',{...s.pointer(),pointerType:'touch'});s.tick(120);
assert.notEqual(s.cards[0].dataset.magicState,'active');
assert(!/preventDefault|stopPropagation|innerHTML|textContent|fetch\(|localStorage|tabIndex/.test(source));
console.log('PASS: keyboard-centered click, overlay/touch exclusion, native links/content unmodified');
for(const opts of [{reduced:true},{fine:false},{width:640}]) {
    s=setup(opts);s.enter();s.event('win:pointermove',s.pointer());s.tick(10);
    assert.equal(s.frames.size,0);assert.equal(s.cards[0].dataset.magicState,'static');
}
s=setup();s.enter();s.event('win:pointermove',s.pointer());s.tick(20);
s.motion.matches=true;s.event('motion:change');
assert.equal(s.frames.size,0);assert.equal(s.cards[0].style.values.size,0);
s.motion.matches=false;s.event('motion:change');
s.cards[0].dataset.animatedState='running';s.event('win:pointermove',s.pointer());s.tick(120);
assert(!s.cards[0].style.values.has('--mb-rx'));
s.cards[0].dataset.animatedState='complete';s.event('win:pointermove',s.pointer());s.tick(20);
s.document.hidden=true;s.event('doc:visibilitychange');assert.equal(s.frames.size,0);
s.document.hidden=false;s.event('doc:visibilitychange');
s.event('win:pointermove',s.pointer());s.tick(10);
s.observers[0].callback(s.cards.map(target=>({target,isIntersecting:false})));
assert.equal(s.frames.size,0);assert(s.cards.every(c=>c.style.values.size===0));
console.log('PASS: touch/mobile/reduced, GSAP ownership, hidden/offscreen cancel and clear interaction');
s=setup({canvas:false});s.enter();s.event('win:pointermove',s.pointer());s.tick(30);
assert.equal(s.cards[0].dataset.magicState,'active');
s.event('win:pagehide',{persisted:true});assert.equal(s.frames.size,0);assert(!s.observers[0].dead);
s.event('win:pageshow',{persisted:true});s.event('win:pointermove',s.pointer());s.tick(5);assert(s.frames.size);
s.event('win:vynx:magic-bento-destroy');assert.equal(s.frames.size,0);assert.equal(s.events.size,0);
assert(s.observers[0].dead&&s.resizers[0].dead);
assert(s.cards.every(c=>c.children.length===0&&!('data-magic-card'in c)&&c.style.values.size===0));
console.log('PASS: canvas fallback, bfcache resume, complete destroy removes layers/listeners/observers');
const css=read('frontend/public/assets/css/landing-magic-bento.css');
const atmosphere=read('frontend/public/assets/css/landing-atmosphere.css');
assert(css.includes('pointer-events: none'));assert(css.includes('prefers-reduced-motion:reduce'));
assert(css.includes('160,41,65'));assert(css.includes('199,83,107'));
assert(css.includes('content-box exclude'));assert(!css.includes('var(--mb-wa,0))))'));
assert(!atmosphere.includes('--surface-light'));assert(!atmosphere.includes(':hover::before { opacity: 1; }'));
assert(read('frontend/layouts/landing/header.php').includes('/assets/css/landing-magic-bento.css'));
assert(read('frontend/layouts/landing/footer.php').includes('/assets/js/landing-magic-bento.js'));
assert(fs.existsSync(path.join(root,'frontend/public/assets/licenses/react-bits-LICENSE.md')));
console.log('PASS: scoped wiring, palettes, reduced motion, border CSS and removed legacy hover column');

