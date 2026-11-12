const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const crypto = require('node:crypto');
const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root,file),'utf8').replace(/\r\n/g,'\n');
const source = read('frontend/public/assets/js/landing-letter-glitch.js');
const manifest = JSON.parse(read('tests/fixtures/letter-glitch-upstream.json'));
function algorithm(name) {
    const start=source.indexOf('    const '+name+' =');
    assert(start>=0);
    return source.slice(start,source.indexOf('\n    };',start)+7).trim();
}
for(const [name,hash] of Object.entries(manifest.algorithms))
    assert.equal(crypto.createHash('sha256').update(algorithm(name)).digest('hex'),hash,name+' remains upstream');
assert(source.includes('#version 300 es') && source.includes("getContext('webgl2'"));
console.log('PASS: 12 original algorithm fingerprints unchanged; WebGL2 and local lift shader present');

function setup({absent=false,noContext=false,shaderFailure=false,reduced=false,width=1440,height=760,dpr=1}={}) {
    const listeners=new Map(),frames=new Map(),observers=[],deleted=[],uniforms=new Map();
    let frameId=0,now=100,draws=0,seed=12;
    const math=Object.create(Math);
    math.random=()=>{seed=(Math.imul(seed,1664525)+1013904223)>>>0;return seed/4294967296;};
    const target=scope=>({
        addEventListener:(name,fn)=>{const key=scope+':'+name;listeners.set(key,[...(listeners.get(key)||[]),fn]);},
        removeEventListener:(name,fn)=>{const key=scope+':'+name;listeners.set(key,(listeners.get(key)||[]).filter(item=>item!==fn));}
    });
    const hero={clientWidth:width,clientHeight:height,getBoundingClientRect:()=>({left:0,top:0,width:hero.clientWidth,height:hero.clientHeight})};
    const names=['uState','uAtlas','uCell','uGrid','uAtlasColumns','uResolution','uOrigin','uBase','uBaseOpacity','uColors[0]','uEdge','uCenter','uPointer','uRadius','uPresence','uLift','uReveal','uTime','uFlow','uFlowScale','uBackground'];
    const gl={
        VERTEX_SHADER:1,FRAGMENT_SHADER:2,COMPILE_STATUS:3,LINK_STATUS:4,ACTIVE_UNIFORMS:5,MAX_TEXTURE_SIZE:6,
        createShader:()=>({}),shaderSource(){},compileShader(){},getShaderParameter:()=>!shaderFailure,
        createProgram:()=>({}),attachShader(){},linkProgram(){},getProgramParameter:(_,p)=>p===4?true:names.length,
        getActiveUniform:(_,i)=>({name:names[i]}),getUniformLocation:(_,name)=>name,
        createVertexArray:()=>({}),createTexture:()=>({}),bindTexture(){},texParameteri(){},getParameter:()=>16384,
        texImage2D(){},texSubImage2D(){},viewport(){},disable(){},useProgram(){},bindVertexArray(){},activeTexture(){},
        drawArrays(){draws++;},deleteShader(){deleted.push('shader');},deleteTexture(){deleted.push('texture');},
        deleteVertexArray(){deleted.push('vao');},deleteProgram(){deleted.push('program');}
    };
    for(const name of ['uniform1i','uniform2i','uniform2f','uniform3fv','uniform1f','uniform4f'])gl[name]=(key,...values)=>uniforms.set(key,values);
    const canvas={...target('canvas'),dataset:{},closest:()=>hero,getContext:type=>{assert.equal(type,'webgl2');return noContext?null:gl;}};
    const element={...target('root'),theme:'dark',getAttribute:()=>element.theme};
    const media={...target('media'),matches:reduced};
    const document={...target('document'),hidden:false,documentElement:element,querySelector:()=>absent?null:canvas,fonts:target('fonts'),
        createElement:()=>({getContext:()=>({
            font:'',fillStyle:'#ffffff',clearRect(){},fillRect(){},fillText(){},
            measureText(){return {width:parseFloat(this.font)*.6,actualBoundingBoxAscent:7,actualBoundingBoxDescent:2};},
            getImageData(){const h=this.fillStyle.slice(1);return {data:[parseInt(h.slice(0,2),16),parseInt(h.slice(2,4),16),parseInt(h.slice(4,6),16),255]};}
        })})};
    const window={...target('window'),matchMedia:()=>media,devicePixelRatio:dpr,innerHeight:900};
    const observer=type=>function(callback){this.type=type;this.callback=callback;this.disconnected=false;
        this.observe=()=>{};this.disconnect=()=>{this.disconnected=true;};observers.push(this);};
    // Chỉ chèn mã quan sát vào môi trường thử này, không chèn vào trang production.
    const injected="    globalThis.__inspect=()=>({count,grid:{...grid},view:{...view},pointer:{...pointer},settings:settingsRef.current,activeCount,walkers:walkers.length,data:Array.from(data),heat:Array.from(heat)});\n    globalThis.__exercise={ignite,settle};\n    function dispose() {";
    const sandbox={window,document,Math:math,ResizeObserver:observer('resize'),IntersectionObserver:observer('intersection'),MutationObserver:observer('theme'),
        requestAnimationFrame:fn=>{frames.set(++frameId,fn);return frameId;},cancelAnimationFrame:id=>frames.delete(id)};
    vm.runInNewContext(source.replace('    function dispose() {',injected),sandbox);
    const emit=(scope,name,event={})=>{
        const key=scope+':'+name;
        (listeners.get(key)||[]).slice().forEach(fn=>{if((listeners.get(key)||[]).includes(fn))fn(event);});
    };
    const tick=(step=16)=>{now+=step;const pending=[...frames.values()];frames.clear();pending.forEach(fn=>fn(now));};
    return {canvas,hero,media,document,element,listeners,frames,observers,uniforms,deleted,emit,tick,
        inspect:()=>sandbox.__inspect?.(),exercise:()=>sandbox.__exercise,draws:()=>draws,
        notify:(type,value)=>observers.filter(o=>o.type===type&&!o.disconnected).forEach(o=>o.callback(type==='intersection'?[{isIntersecting:value}]:[]))};
}

assert.equal(setup({absent:true}).frames.size,0);
const unavailable=setup({noContext:true});
assert.equal(unavailable.canvas.dataset.glitchState,'unavailable');assert.equal(unavailable.frames.size,0);
const failed=setup({shaderFailure:true});
assert.equal(failed.canvas.dataset.glitchState,'shader-error');assert(failed.deleted.includes('program'));
console.log('PASS: missing scene/WebGL2 and shader failure have static fallback without RAF');

const app=setup({dpr:3});app.tick();
assert(app.canvas.width<=2880 && app.canvas.width*app.canvas.height<4010000);assert.equal(app.canvas.dataset.glitchFont,'10');
assert.equal(app.inspect().settings.interactive,true);assert.equal(app.inspect().settings.smooth,true);
assert.equal(app.inspect().settings.cursorRadius,160);assert(app.draws()>0);
app.emit('window','pointermove',{clientX:600,clientY:260});
for(let i=0;i<90;i++)app.tick();
assert(app.inspect().pointer.presence>.99);
assert.equal(app.uniforms.get('uLift')[0],1.6*app.inspect().view.ratio);
app.emit('window','pointerdown',{clientX:600,clientY:260});assert(app.inspect().walkers>0);
assert.equal(app.frames.size,1);
app.element.theme='light';app.notify('theme');app.tick();assert.equal(app.inspect().settings.baseColor,'#71646b');
app.hero.clientWidth=390;app.hero.clientHeight=630;app.notify('resize');app.tick();
assert.equal(app.canvas.width,780);assert.equal(app.inspect().settings.fontSize,10);assert(app.inspect().grid.cols<100);
const huge=setup({width:7680,height:2160,dpr:3});assert(huge.canvas.width*huge.canvas.height<4010000);
console.log('PASS: bounded backing/grid, native pointer, glyph lift, click tear, theme and responsive sizing');

app.notify('intersection',false);assert.equal(app.frames.size,0);
app.notify('intersection',true);assert.equal(app.frames.size,1);
app.document.hidden=true;app.emit('document','visibilitychange');assert.equal(app.frames.size,0);
app.document.hidden=false;app.emit('document','visibilitychange');app.tick();
app.emit('window','pagehide',{persisted:true});assert.equal(app.frames.size,0);
app.emit('window','pageshow',{persisted:true});app.tick();assert.equal(app.frames.size,1);
app.media.matches=true;app.emit('media','change');app.tick();
assert.equal(app.canvas.dataset.glitchState,'static');assert.equal(app.frames.size,0);assert.equal(app.inspect().activeCount,0);
assert(app.inspect().data.every((value,index)=>index%4!==2 || value===0));
for(const name of ['pointermove','pointerdown'])app.emit('window',name,{clientX:100,clientY:100});
app.tick();assert.equal(app.frames.size,0);assert.equal(app.inspect().walkers,0);
app.media.matches=false;app.emit('media','change');app.tick();assert.equal(app.frames.size,1);
console.log('PASS: offscreen/hidden/bfcache and dynamic reduced motion stop/resume; pointer cannot restart reduced-motion RAF');

let prevented=false;app.emit('canvas','webglcontextlost',{preventDefault:()=>{prevented=true;}});
assert(prevented);assert.equal(app.canvas.dataset.glitchState,'context-lost');assert.equal(app.frames.size,0);
assert.equal((app.listeners.get('window:pointermove')||[]).length,0);
app.emit('canvas','webglcontextrestored');app.tick();
assert.equal((app.listeners.get('window:pointermove')||[]).length,1);assert.equal(app.frames.size,1);
app.emit('window','pagehide',{persisted:false});
assert.equal(app.canvas.dataset.glitchState,'disposed');assert.equal(app.frames.size,0);
assert(app.observers.every(o=>o.disconnected));assert([...app.listeners.values()].every(list=>list.length===0));
assert.equal(app.deleted.filter(item=>item==='texture').length,4);
const staticApp=setup({reduced:true});staticApp.tick();assert.equal(staticApp.frames.size,0);
console.log('PASS: context restoration, final cleanup, event/observer removal and GPU resource deletion');

let seed=42;const math=Object.create(Math);
math.random=()=>{seed=(Math.imul(seed,1664525)+1013904223)>>>0;return seed/4294967296;};
const pulses=[];
const ambientSandbox={Math:math,settingsRef:{current:{speed:.9,glitchAmount:.54}},reduce:false,count:12000,
    restCarry:0,glitchCarry:0,REST_RATE:.2,GLITCH_RATE:.1,slot:new Int32Array(12000).fill(-1),
    data:new Uint8Array(48000),dirty:false,grid:{cols:160},randomGlyph:()=>0,randomColor:()=>0,ignite:(...args)=>pulses.push(args)};
vm.runInNewContext(algorithm('ambient')+'\nthis.run=ambient;',ambientSandbox);ambientSandbox.run(1);
const delayed=pulses.filter(p=>p[5]>0);
assert(delayed.some(p=>Math.abs(p[5]-.028/.9)<1e-8));
assert(delayed.some(p=>Math.abs(p[5]-.012/.9)<1e-8));assert(delayed.some(p=>p[5]>.25));
const probe=setup({reduced:true});probe.tick();
probe.exercise().ignite(0,.9,.1,1,0);probe.exercise().settle(.02);
assert(probe.inspect().heat[0]>0 && probe.inspect().heat[0]<.9);
probe.exercise().settle(.12);probe.exercise().settle(.02);
assert(probe.inspect().heat[0]>0 && probe.inspect().heat[0]<.9);
console.log('PASS: original ambient produces long/short sequential horizontal sweeps and soft per-glyph attack/fade');

const markup=read('frontend/pages/landing/sections-v2.php'),hero=markup.indexOf('<section class="landing-hero');
const partial=markup.indexOf("'/frontend/layouts/landing/hero-glitch.php'");
assert(hero<partial && partial<markup.indexOf('</section>',hero) && partial<markup.indexOf('<section class="v2-console'));
const css=read('frontend/public/assets/css/landing-letter-glitch.css');
assert(css.includes('overflow: hidden')&&css.includes('pointer-events: none')&&!css.includes('transform'));
const integration=['frontend/layouts/landing/header.php','frontend/layouts/landing/footer.php','frontend/pages/landing/sections-v2.php',
    'frontend/public/assets/js/landing-v2.js','frontend/public/assets/css/landing-v2.css','frontend/public/assets/css/landing-atmosphere.css'].map(read).join('\n');
assert(!/spotlight|data-hero-light|v2-hero-light|hero-primary|hero-energy|renderLight|cancelLight/.test(integration));
assert(!fs.existsSync(path.join(root,'frontend/public/assets/js/landing-spotlight.js')));
assert(read('frontend/public/assets/licenses/react-bits-LICENSE.md').includes('Copyright (c) 2026 David Haz'));
assert(!read('frontend/public/assets/js/landing-atmosphere.js').includes('pointermove'));
console.log('PASS: Hero boundary, no obsolete spotlight wiring, single interactive engine and license');

