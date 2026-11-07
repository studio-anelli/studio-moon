/* Studio Moon motion. Lenis is optional; parallax also works with native scrolling. */
(() => {
'use strict';
const cfg=window.SMMotionConfig||{}, reduced=matchMedia('(prefers-reduced-motion: reduce)');
const states=new Map();let lenis=null, raf=0, last=0, reason='Disabled', observer, smoothRaf=0;
const clamp=(v,a,b)=>Math.max(a,Math.min(b,v));
function number(v,f,a,b){return Number.isFinite(Number(v))?clamp(Number(v),a,b):f;}
function blocked(el){return !!el.closest('.sm-no-parallax,[data-sm-slider],header,#wpadminbar,.vc_editor,.vc_inline,[data-vc-full-width-init="false"]');}
function prepare(el){
 if(states.has(el)||blocked(el)||el.querySelector('.sm-atmosphere-canvas'))return;
 const mode=el.classList.contains('sm-bg-parallax')?'background':el.classList.contains('sm-section-parallax')?'section':'image';
 let target,targets,frame=el;
 if(mode==='image'){
  if(el.querySelector('[data-sm-slider]'))return;
  const img=el.matches('img')?el:el.querySelector('img');if(!img||img.closest('.sm-motion-image'))return;
  const media=img.closest('picture')||img, parent=media.parentElement;if(!parent)return;
  // Keep the image and its atmospheric canvas in one moving coordinate system.
  const fixed=!!el.closest('.w-image.has_aspect_ratio,.w-image.has_ratio,.w-image.has_height');
  target=document.createElement('span');target.className='sm-motion-image';
  if(fixed){
   frame=parent;frame.classList.add('sm-motion-frame');if(getComputedStyle(parent).position==='static')frame.classList.add('sm-motion-positioned');target.classList.add('sm-motion-fill');parent.insertBefore(target,media);target.append(media);
  }else{
   frame=document.createElement('span');frame.className='sm-motion-frame';const radius=getComputedStyle(img).borderRadius;if(radius&&radius!=='0px')frame.style.borderRadius=radius;
   parent.insertBefore(frame,media);frame.append(target);target.append(media);
  }
 }else if(mode==='section'){
  targets=Array.from(el.children).filter(c=>c.matches('.l-section-h,.vc_column-inner,.vc_row,.wpb_wrapper,.vc_column_container,.wpb_column'));target=targets[0];
  if(!target)return; // Never translate the row or guess which content to move.
 }else{
  target=el.matches('.l-section-img,.vc_parallax-inner')?el:Array.from(el.children).find(c=>c.matches('.l-section-img,.vc_parallax-inner'));
  if(!target){
   const css=getComputedStyle(el);if(!/url\(/.test(css.backgroundImage)||css.backgroundImage.includes('data:image/svg+xml'))return;
   target=document.createElement('span');target.className='sm-motion-background';target.setAttribute('aria-hidden','true');
   for(const prop of ['image','size','position','repeat','origin','clip','blend-mode','attachment'])target.style.setProperty('background-'+prop,css.getPropertyValue('background-'+prop));
   for(const key of ['smBgPalette','smBgUrl','smBgRevealed'])if(el.dataset[key])target.dataset[key]=el.dataset[key];
   const saved=[el.style.getPropertyValue('background-image'),el.style.getPropertyPriority('background-image')];
   el.style.setProperty('background-image','none','important');el.prepend(target);
   target._smRestore=()=>{if(saved[0])el.style.setProperty('background-image',...saved);else el.style.removeProperty('background-image');target.remove();};
   for(const child of el.children)if(child!==target&&getComputedStyle(child).position==='static')child.classList.add('sm-motion-content');
  }
  el.classList.add('sm-motion-bg-frame');
 }
 if(getComputedStyle(target).translate!=='none'||getComputedStyle(target).scale!=='none'){if(target._smRestore)target._smRestore();return;}
 targets=targets||[target];if(targets.some(t=>getComputedStyle(t).translate!=='none'||getComputedStyle(t).scale!=='none'))return;
 const state={el,mode,target,targets,frame,axis:mode==='image'&&el.dataset.smParallaxAxis==='horizontal'?'x':'y',y:0,initialized:false};states.set(el,state);targets.forEach(t=>t.classList.add('sm-motion-target'));schedule();
}
function scan(root=document){if(!cfg.parallax_enabled||reduced.matches)return;const selector='.sm-image-parallax,.sm-bg-parallax,.sm-section-parallax';if(root instanceof Element&&root.matches(selector))prepare(root);root.querySelectorAll?.(selector).forEach(prepare);}
function tick(now){
 raf=0;const delta=Math.min(64,last?now-last:16.67);last=now;let settling=false;
 for(const [el,s] of states){
  if(!el.isConnected){states.delete(el);continue;}
  const r=s.frame.getBoundingClientRect(),h=innerHeight;if(!r.height||r.bottom<0||r.top>h)continue;
  const travel=number(el.dataset.smParallax,cfg[s.mode+'_parallax'],0,s.mode==='section'?80:150);
  const p=clamp((h-r.top)/(h+r.height),0,1),goal=(p-.5)*travel*(s.mode==='section'?Math.sin(Math.PI*p):1)*(el.dataset.smParallaxInvert==='1'?-1:1);
  const easing=el.dataset.smEasing||cfg.parallax_easing,alpha=easing==='direct'?1:1-Math.pow(1-(easing==='cinematic'?.085:.2),delta/16.67);
  if(!s.initialized){s.y=goal;s.initialized=true;}else s.y+= (goal-s.y)*alpha;if(Math.abs(goal-s.y)<.05)s.y=goal;else settling=true;
  s.targets.forEach(t=>{t.style.translate=s.axis==='x'?s.y.toFixed(3)+'px 0':'0 '+s.y.toFixed(3)+'px';});
  if(s.mode==='image')s.target.style.scale=String(travel>0?1+(travel+2)/Math.max(1,s.axis==='x'?r.width:r.height):1);
  if(s.mode==='background'){
   // Enough extra image area for the full travel even when overscan is zero.
   const pad=Math.max(travel/2+1,r.height*number(cfg.background_overscan,8,0,30)/100/2);
   s.target.style.setProperty('--sm-motion-pad',pad+'px');
   if(!s.target.classList.contains('sm-motion-background'))s.target.style.scale=String(1+2*pad/r.height);
  }
 }
 if(settling)schedule();else last=0;
}
function schedule(){if(!raf&&!reduced.matches)raf=requestAnimationFrame(tick);}
function smooth(){
 cancelAnimationFrame(smoothRaf);smoothRaf=0;
 if(lenis){lenis.destroy();if(window.__studioMoonLenis===lenis)delete window.__studioMoonLenis;if(window.lenis===lenis)delete window.lenis;lenis=null;}
 if(!cfg.scroll_enabled){reason='Disabled';return;}
 if(reduced.matches){reason='Native scrolling: reduced motion preference';return;}
 if(window.lenis||window.__durfLenis||document.documentElement.classList.contains('lenis')){reason='Existing smooth scrolling';return;}
 if(typeof window.Lenis!=='function'){reason='Lenis unavailable; native scrolling';return;}
 try{
  lenis=new window.Lenis({lerp:number(cfg.scroll_smoothing,10,4,22)/100,wheelMultiplier:number(cfg.scroll_wheel,85,50,140)/100,smoothWheel:true,syncTouch:false,autoRaf:false,allowNestedScroll:true,anchors:true,prevent:node=>!!node.closest?.('[data-lenis-prevent],.sm-no-smooth,.modal,[role="dialog"],#wpadminbar')});
  window.__studioMoonLenis=lenis;window.lenis=lenis;lenis.on('scroll',schedule);reason='Active';
  const instance=lenis;function frame(time){if(lenis!==instance)return;instance.raf(time);smoothRaf=requestAnimationFrame(frame);}smoothRaf=requestAnimationFrame(frame);
 }catch(e){reason='Lenis unavailable; native scrolling';}
}
function preference(){
 smooth();if(reduced.matches){cancelAnimationFrame(raf);raf=0;for(const s of states.values()){s.targets.forEach(t=>{t.style.removeProperty('translate');t.style.removeProperty('scale');});s.y=0;}}
 else{scan();schedule();}
}
function start(){
 if(document.body.matches('.vc_editor,.vc_inline')||document.documentElement.classList.contains('vc_editor'))return;
 scan();smooth();
 observer=new MutationObserver(records=>{for(const record of records){for(const node of record.addedNodes)if(node.nodeType===1)scan(node);if(record.removedNodes.length){scan(record.target);const marked=record.target.closest?.('.sm-image-parallax,.sm-bg-parallax');if(marked&&!states.has(marked))prepare(marked);}if(record.type==='attributes'){const marked=record.target.closest('.sm-bg-parallax,.sm-image-parallax');if(marked&&!states.has(marked))prepare(marked);}}});
 observer.observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['style']});
 addEventListener('scroll',schedule,{passive:true});addEventListener('resize',()=>{lenis?.resize();schedule();},{passive:true});
 reduced.addEventListener('change',preference);
 addEventListener('pagehide',()=>{lenis?.stop();});addEventListener('pageshow',()=>{lenis?.start();lenis?.resize();schedule();});
 window.StudioMoonMotion={refresh:()=>{scan();lenis?.resize();schedule();},diagnostics:()=>({version:'0.10.6',smoothScroll:!!lenis,reason,parallax:states.size,reducedMotion:reduced.matches})};
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
