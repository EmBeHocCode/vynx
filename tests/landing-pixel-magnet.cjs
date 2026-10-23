const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const read = p => fs.readFileSync(path.join(root, p), 'utf8');
const source = read('frontend/public/assets/js/landing-pixel-magnet.js');

function setup({reduced=false, fine=true, context=true, observer=true, missing=false}={}) {
    const events=new Map(), frames=new Map(), observers=[], resizers=[], draws=[];
    let now=0, serial=0, clears=0;
    const target=name=>({
        addEventListener(type,fn){events.set(name+':'+type,fn);},
        removeEventListener(type,fn){if(events.get(name+':'+type)===fn)events.delete(name+':'+type);}
    });
    const ctx={setTransform(){},clearRect(){clears++;},fillRect(x,y,w,h){draws.push({x,y,w,h,color:this.fillStyle,alpha:this.globalAlpha});}};
    const host={...target('host'),dataset:{},children:[],
        getAttribute:()=>JSON.stringify({count:50,flow:'contract',spread:.5,follow:6,decay:1.2,color:'#852541',hotColor:'#f70052'}),
        getBoundingClientRect:()=>({left:20,top:200,width:1200,height:360}),
        prepend(node){this.children.unshift(node);node.parent=this;}
    };
    const motion={...target('motion'),matches:reduced}, pointerMedia={...target('fine'),matches:fine};
    const document={...target('doc'),hidden:false,documentElement:{getAttribute:()=>null},
        querySelectorAll:()=>missing?[]:[host],
        createElement:()=>({setAttribute(){},getContext:()=>context?ctx:null,
            remove(){host.children=host.children.filter(n=>n!==this);}})
    };
    const window={...target('win'),devicePixelRatio:4,matchMedia:q=>q.includes('reduced')?motion:pointerMedia};
    function IO(callback){this.callback=callback;this.observe=()=>{};this.disconnect=()=>{this.dead=true;};observers.push(this);}
    function RO(callback){this.callback=callback;this.observe=()=>{};this.disconnect=()=>{this.dead=true;};resizers.push(this);}
    if(observer)window.IntersectionObserver=IO;
    window.ResizeObserver=RO;
    vm.runInNewContext(source,{document,window,IntersectionObserver:IO,ResizeObserver:RO,
        performance:{now:()=>now},requestAnimationFrame:fn=>{frames.set(++serial,fn);return serial;},
        cancelAnimationFrame:id=>frames.delete(id)});
    return {window,document,host,frames,events,draws,observers,resizers,motion,pointerMedia,
        get instance(){return window.VynxPixelMagnet.get(host);},
        event(name,event={}){events.get(name)?.(event);},
        enter(){observers[0].callback([{isIntersecting:true}]);},
        move(x=600,y=380,type='mouse'){events.get('host:pointermove')?.({clientX:x,clientY:y,pointerType:type});},
        tick(n=1,ms=1000/60){for(let i=0;i<n;i++){now+=ms;const batch=[...frames.values()];frames.clear();batch.forEach(fn=>fn(now));}},
        get clears(){return clears;}
    };
}
for(const options of [{missing:true},{context:false},{observer:false}]) {
    const s=setup(options);assert.equal(s.host.children.length,0);assert.equal(s.events.size,0);assert.equal(s.frames.size,0);
}
console.log('PASS: absent host/canvas/observer preserves native CTA without listeners');
let s=setup();s.enter();assert.equal(s.host.dataset.pixelMagnetState,'idle');assert.equal(s.frames.size,0);
s.move();s.tick(10);assert(s.draws.length>0);assert.equal(s.instance.pixels.length,50);
assert.equal(s.host.dataset.pixelMagnetState,'active');
assert(s.instance.canvas.width<=2400);assert(s.instance.canvas.width*s.instance.canvas.height<=1400000);
const before=s.instance.pointer.fx;s.move(1100);s.tick();
assert(s.instance.pointer.fx>before&&s.instance.pointer.fx<1080);
for(let i=0;i<60;i++){s.move(i%2?1000:200);s.tick();}
assert(s.instance.heat>.96);assert.equal(s.draws.at(-1).color,'rgb(247,0,82)');
assert(s.draws.every(p=>Number.isFinite(p.x)&&Number.isFinite(p.y)&&p.alpha>=0&&p.alpha<=1));
s.tick(600);assert.equal(s.frames.size,0);assert.equal(s.host.dataset.pixelMagnetState,'idle');
console.log('PASS: 50 pixels, bounded raster, inertial follower, velocity hotColor and complete idle sleep');
s=setup();s.enter();s.move();s.tick(1);
const instance=s.instance;instance.pointer.fx=600;instance.pointer.fy=180;instance.strength=1;
instance.phase=0;instance.pixels=[{angle:0,phase:.3,size:1,rate:.5,turn:0}];
s.draws.length=0;instance.draw();const outer=s.draws.at(-1).x;
instance.phase=.4;instance.draw();const inner=s.draws.at(-1).x;
assert(inner<outer);
for(const x of [20,1219]){s.move(x,201);s.tick(20);assert(instance.pointer.fx>=0&&instance.pointer.fx<=1200);}
s.event('host:pointerleave');s.tick(600);assert.equal(s.frames.size,0);
console.log('PASS: contract moves toward cursor, finite edge motion without reflection and leave decay');
for(const options of [{reduced:true},{fine:false}]) {
    s=setup(options);s.enter();s.move();s.tick(10);assert.equal(s.frames.size,0);assert.equal(s.draws.length,0);
}
s=setup();s.enter();s.move(600,380,'touch');s.tick();assert.equal(s.frames.size,0);
s.move();s.tick(5);s.motion.matches=true;s.event('motion:change');assert.equal(s.frames.size,0);
s.motion.matches=false;s.event('motion:change');s.move();s.tick(5);
s.document.hidden=true;s.event('doc:visibilitychange');assert.equal(s.frames.size,0);
s.document.hidden=false;s.event('doc:visibilitychange');s.move();s.tick(5);
s.observers[0].callback([{isIntersecting:false}]);assert.equal(s.frames.size,0);
s.move();assert.equal(s.frames.size,0);
console.log('PASS: reduced/coarse/touch, dynamic preference, hidden and offscreen cancel immediately');
s=setup();s.enter();s.move();s.tick(5);
s.event('win:scroll');assert.equal(s.frames.size,0);s.move();s.tick(5);
s.resizers[0].callback();assert.equal(s.frames.size,0);
s.event('win:pagehide',{persisted:true});assert.equal(s.frames.size,0);assert(!s.observers[0].dead);
s.event('win:pageshow',{persisted:true});s.move();s.tick(5);assert(s.frames.size>0);
s.event('host:vynx:pixel-magnet-destroy');assert.equal(s.frames.size,0);assert.equal(s.events.size,0);
assert(s.observers[0].dead&&s.resizers[0].dead);assert.equal(s.host.children.length,0);assert(!s.instance);
const remounted=new s.window.VynxPixelMagnet(s.host);
assert.equal(s.host.children.length,1);assert.equal(new s.window.VynxPixelMagnet(s.host),remounted);
remounted.destroy();assert.equal(s.events.size,0);assert.equal(s.host.children.length,0);
console.log('PASS: resize/scroll reset, bfcache resume and full cleanup/remount');
const css=read('frontend/public/assets/css/landing-pixel-magnet.css');
assert(css.includes('pointer-events: none'));assert(css.includes('prefers-reduced-motion'));
assert(css.includes('overflow: clip'));assert(!css.includes('.v2-hero')&&!css.includes('.v2-footer'));
assert(!/preventDefault|stopPropagation|fetch|localStorage|setInterval/.test(source));
assert(read('frontend/layouts/landing/header.php').includes('/assets/css/landing-pixel-magnet.css'));
assert(read('frontend/layouts/landing/footer.php').includes('/assets/js/landing-pixel-magnet.js'));
const markup=read('frontend/pages/landing/sections-v2.php');
assert.equal((markup.match(/data-pixel-magnet=/g)||[]).length,1);
assert(markup.includes("$landingIsAuthenticated ? '/customer/history/vps' : '/register'"));
assert(source.includes('Independent Pixel Magnet-style'));
console.log('PASS: CTA-only wiring, transparent nonblocking layer, native links and honest provenance');
