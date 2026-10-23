const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm'),crypto=require('node:crypto');
const root=path.resolve(__dirname,'..');
const read=file=>fs.readFileSync(path.join(root,file),'utf8').replace(/\r\n/g,'\n');
const source=read('frontend/public/assets/js/landing-particles.js');
const manifest=JSON.parse(read('tests/fixtures/particles-upstream.json'));
for(const [name,hash] of Object.entries(manifest)) {
    const shader=name===name.toUpperCase();
    const a=source.indexOf((shader?'':'    ')+'const '+name+' =');
    const b=shader?source.indexOf(String.fromCharCode(96)+';',a)+2:name==='offsetOf'?source.indexOf(';',a)+1:source.indexOf('\n    };',a)+7;
    assert(a>=0&&b>a);
    assert.equal(crypto.createHash('sha256').update(source.slice(a,b).trim()).digest('hex'),hash,name+' unchanged');
}
console.log('PASS: 4 WebGL2 shaders and 5 original particle/projection/connection algorithms unchanged');
function setup({absent=false,noContext=false,shaderFailure=false,reduced=false,width=1440,height=900,dpr=1,originTop=500}={}) {
    const listeners=new Map(),frames=new Map(),observers=[],deleted=[],uniforms=new Map();
    let id=0,now=0,scissor=[],draws=0;
    const target=scope=>({
        addEventListener:(name,fn)=>{const key=scope+':'+name;listeners.set(key,[...(listeners.get(key)||[]),fn]);},
        removeEventListener:(name,fn)=>{const key=scope+':'+name;listeners.set(key,(listeners.get(key)||[]).filter(x=>x!==fn));}
    });
    const values=new Map();
    const container={clientWidth:width,clientHeight:height,style:{setProperty:(k,v)=>values.set(k,v)},getBoundingClientRect:()=>({left:0,top:0,width:container.clientWidth,height:container.clientHeight})};
    const origin={top:originTop,getBoundingClientRect(){return {top:this.top};}};
    const header={bottom:120,menuBottom:0,getBoundingClientRect(){return {bottom:this.bottom};},querySelector(){return this.menuBottom?{getBoundingClientRect:()=>({bottom:this.menuBottom})}:null;}};
    const names=['uView','uRatio','uWidth','uOpacity','uRotation','uOffset','uSpread','uTime','uCamera','uAspect','uSize','uRandomness','uBlur','uFocus','uGlow','uTwinkle','uShape','uDrift','uTravel','uPointer','uEffect','uStrength','uBursts[0]','uBurstCount','uReveal','uSoft','uShimmer'];
    const gl={
        VERTEX_SHADER:1,FRAGMENT_SHADER:2,COMPILE_STATUS:3,LINK_STATUS:4,ACTIVE_UNIFORMS:5,MAX_RENDERBUFFER_SIZE:6,
        createShader:()=>({}),shaderSource(){},compileShader(){},getShaderParameter:()=>!shaderFailure,
        createProgram:()=>({}),attachShader(){},linkProgram(){},getProgramParameter:(_,p)=>p===4?true:names.length,
        getActiveUniform:(_,i)=>({name:names[i]}),getUniformLocation:(_,name)=>name.replace('[0]',''),
        createBuffer:()=>({}),bindBuffer(){},bufferData(){},bufferSubData(){},createVertexArray:()=>({}),bindVertexArray(){},
        enableVertexAttribArray(){},vertexAttribPointer(){},vertexAttribDivisor(){},
        getParameter:()=>8192,viewport(){},disable(){},clearColor(){},clear(){},enable(){},blendFunc(){},
        scissor(...args){scissor=args;},useProgram(){},drawArraysInstanced(){draws++;},
        deleteShader(){deleted.push('shader');},deleteProgram(){deleted.push('program');},deleteBuffer(){deleted.push('buffer');},deleteVertexArray(){deleted.push('vao');}
    };
    for(const name of ['uniform1i','uniform1f','uniform2f','uniform3f','uniform4f','uniform4fv','uniformMatrix3fv'])gl[name]=(key,...args)=>uniforms.set(key,args);
    const canvas={...target('canvas'),dataset:{},parentElement:container,getContext:()=>noContext?null:gl};
    const media={...target('motion'),matches:reduced},fine={...target('fine'),matches:true};
    const element={...target('root'),theme:'dark',getAttribute(){return this.theme;}};
    const document={...target('document'),documentElement:element,hidden:false,
        querySelector:selector=>selector==='[data-body-particles]'?(absent?null:canvas):header,getElementById:()=>origin,
        createElement:()=>({getContext:()=>({
            fillStyle:'#ffffff',clearRect(){},fillRect(){},getImageData(){const c=this.fillStyle.slice(1);return {data:[parseInt(c.slice(0,2),16),parseInt(c.slice(2,4),16),parseInt(c.slice(4,6),16),255]};}
        })})};
    const window={...target('window'),devicePixelRatio:dpr,matchMedia:q=>q.includes('reduced')?media:fine};
    function Observer(fn){this.callback=fn;this.disconnected=false;this.observe=()=>{};this.disconnect=()=>{this.disconnected=true;};observers.push(this);}
    const inject='    globalThis.__particles=()=>({view:{...view},pointer:{...pointer},clock:state.clock,bursts:bursts.length,settings:settingsRef.current,clipTop,positions:Array.from(cloud.positions)});\n    function dispose() {';
    const sandbox={window,document,ResizeObserver:Observer,MutationObserver:Observer,requestAnimationFrame:fn=>{frames.set(++id,fn);return id;},cancelAnimationFrame:key=>frames.delete(key)};
    vm.runInNewContext(source.replace('    function dispose() {',inject),sandbox);
    const emit=(scope,event,arg={})=>(listeners.get(scope+':'+event)||[]).slice().forEach(fn=>{if((listeners.get(scope+':'+event)||[]).includes(fn))fn(arg);});
    const tick=(step=40)=>{now+=step;const pending=[...frames.values()];frames.clear();pending.forEach(fn=>fn(now));};
    return {canvas,container,origin,header,document,element,media,fine,frames,observers,deleted,uniforms,values,listeners,emit,tick,inspect:()=>sandbox.__particles?.(),scissor:()=>scissor,draws:()=>draws};
}
assert.equal(setup({absent:true}).frames.size,0);
const unavailable=setup({noContext:true});assert.equal(unavailable.canvas.dataset.particlesState,'unavailable');
const failed=setup({shaderFailure:true});assert.equal(failed.canvas.dataset.particlesState,'shader-error');assert(failed.deleted.includes('program'));
console.log('PASS: missing scene/context and failed shader retain noninteractive CSS fallback');

const app=setup({dpr:3});app.tick();
assert.equal(app.inspect().settings.count,760);assert.equal(app.inspect().settings.drift,3);
assert.equal(app.inspect().settings.depthOfField,0);
assert.equal(app.inspect().clipTop,500);
assert.equal(app.scissor()[3],Math.floor((900-500)*app.inspect().view.ratio));
assert(app.canvas.width*app.canvas.height<=4000000);
app.origin.top=-100;app.emit('window','scroll');app.tick();app.tick();
assert.equal(app.inspect().clipTop,126);
app.header.menuBottom=380;app.emit('window','scroll');app.tick();app.tick();assert.equal(app.inspect().clipTop,386);
const event=(x,y,target)=>({clientX:x,clientY:y,pointerType:'mouse',target:{closest:()=>target}});
app.emit('window','pointerdown',event(100,80,true));assert.equal(app.inspect().bursts,0);
app.emit('window','pointermove',event(600,500,false));app.tick();assert(app.inspect().pointer.active>0);
for(let i=0;i<8;i++)app.emit('window','pointerdown',event(600,500,false));
assert.equal(app.inspect().bursts,4);
app.origin.top=1200;app.emit('window','scroll');app.tick();assert.equal(app.frames.size,0);assert.equal(app.canvas.dataset.particlesState,'paused');
app.origin.top=-100;app.emit('window','scroll');app.tick();app.tick();assert.equal(app.canvas.dataset.particlesState,'running');
console.log('PASS: Console/header/menu clip, GPU scissor, pointer exclusion, bounded bursts and offscreen pause/resume');

app.container.clientWidth=390;app.emit('window','resize');app.tick();assert.equal(app.inspect().settings.count,260);
app.element.theme='light';app.observers[2].callback();app.tick();assert.equal(app.inspect().settings.lightMode,true);
assert.equal(app.uniforms.get('uShimmer')[0],0);
app.media.matches=true;app.emit('motion','change');app.tick();assert.equal(app.frames.size,0);
assert.equal(app.canvas.dataset.particlesState,'static');
assert.equal(app.inspect().bursts,0);
const clock=app.inspect().clock;
app.emit('window','pointermove',event(200,500,false));app.tick();assert.equal(app.frames.size,0);assert.equal(app.inspect().clock,clock);
app.media.matches=false;app.emit('motion','change');app.tick();assert.equal(app.frames.size,1);
app.document.hidden=true;app.emit('document','visibilitychange');assert.equal(app.frames.size,0);
app.document.hidden=false;app.emit('document','visibilitychange');app.tick();assert.equal(app.frames.size,1);
app.emit('window','pagehide',{persisted:true});assert.equal(app.frames.size,0);
app.emit('window','pageshow',{persisted:true});app.tick();assert.equal(app.frames.size,1);
console.log('PASS: responsive counts/light ink, dynamic reduced motion, hidden and bfcache lifecycle');

let prevented=false;app.emit('canvas','webglcontextlost',{preventDefault(){prevented=true;}});
assert(prevented);assert.equal(app.canvas.dataset.particlesState,'context-lost');assert.equal(app.frames.size,0);
app.emit('canvas','webglcontextrestored');app.tick();assert.equal(app.canvas.dataset.particlesState,'running');
app.emit('canvas','vynx:particles-destroy');assert.equal(app.canvas.dataset.particlesState,'disposed');
assert.equal(app.frames.size,0);assert(app.observers.every(o=>o.disconnected));
assert([...app.listeners.values()].every(list=>list.length===0));
assert.equal(app.deleted.filter(x=>x==='buffer').length,10);assert.equal(app.deleted.filter(x=>x==='vao').length,4);
const staticApp=setup({reduced:true});staticApp.tick();assert.equal(staticApp.frames.size,0);
const huge=setup({width:7680,height:2160,dpr:3});assert(huge.canvas.width*huge.canvas.height<=4000000);
console.log('PASS: context restoration, full observer/event/GPU cleanup, initial reduce and huge display cap');

const partial=read('frontend/layouts/landing/atmosphere.php');
assert(partial.includes('data-body-particles')&&!partial.includes('<i style='));
const css=read('frontend/public/assets/css/landing-particles.css');
assert(css.includes('pointer-events: none')&&css.includes('clip-path: inset('));
const atmosphere=read('frontend/public/assets/css/landing-atmosphere.css');
assert(atmosphere.includes('#101012')&&atmosphere.includes('#6126321a')&&!atmosphere.includes('#100e16')&&!atmosphere.includes('#641b3042'));
assert(read('frontend/layouts/landing/footer.php').includes('landing-particles.js'));
assert(read('frontend/layouts/landing/header.php').includes('landing-particles.css'));
console.log('PASS: single particle layer behind content, charcoal palette with restrained wine accents and scoped landing wiring');
