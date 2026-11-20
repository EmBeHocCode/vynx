/* VYNX-FEATURE: AUTH_CAPTCHA | Theo dõi ID widget hiện tại; đổi theme không được gửi nhầm token của widget cũ. */
(function(){
    'use strict';
    let widget=null,signature='',ready=false,timer;
    function render(){
        const shell=document.querySelector('[data-auth-captcha]');if(!ready||!shell||!window.grecaptcha)return;
        const theme=document.documentElement.dataset.theme==='light'?'light':'dark',size=shell.clientWidth-28<304?'compact':'normal',next=theme+':'+size;
        if(next===signature)return;
        if(widget!==null)grecaptcha.reset(widget);
        const slot=shell.querySelector('[data-auth-captcha-widget]'),container=document.createElement('div');slot.replaceChildren(container);
        const error=shell.querySelector('[data-auth-captcha-error]');error.hidden=true;
        widget=grecaptcha.render(container,{sitekey:shell.dataset.sitekey,theme,size,'expired-callback':function(){if(typeof window.onCaptchaExpired==='function')window.onCaptchaExpired();},'error-callback':function(){error.hidden=false;}});
        signature=next;
    }
    window.VynxAuthCaptcha={getResponse:function(){return widget!==null&&window.grecaptcha?grecaptcha.getResponse(widget):'';},reset:function(){if(widget!==null&&window.grecaptcha)grecaptcha.reset(widget);}};
    window.vynxAuthCaptchaReady=function(){ready=true;if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',render,{once:true});else render();};
    document.addEventListener('DOMContentLoaded',function(){render();new MutationObserver(render).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});});
    window.addEventListener('resize',function(){clearTimeout(timer);timer=setTimeout(render,200);});
})();
