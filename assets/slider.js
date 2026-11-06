/* Studio Moon galleries: native scrolling, optional inertia and counter-moving columns. */
(()=>{
'use strict';
const instances=new WeakMap(),reduced=matchMedia('(prefers-reduced-motion: reduce)'),mobile=matchMedia('(max-width:767px)');
const clamp=(n,a,b)=>Math.max(a,Math.min(b,n));
// Manual navigation has a defined arrival; continuous playback keeps its own inertia.
function smoothRange(value,start,end){const t=clamp((value-start)/(end-start),0,1);return t*t*(3-2*t);}
function cardTravel(t,mode){return ease(clamp((t-.12)/.76,0,1),mode);}
function ease(t,mode){if(mode==='cinematic')return t<.5?8*t*t*t*t:1-Math.pow(-2*t+2,4)/2;if(mode==='soft')return t*t*t*(t*(t*6-15)+10);return 1-Math.pow(1-t,4);}
function initialize(root){
 if(instances.has(root))return;
 let cfg;try{cfg=JSON.parse(root.dataset.smSlider);}catch{return;}cfg.image_parallax=cfg.image_parallax||(cfg.drift?'horizontal':'off');cfg.image_parallax_amount=clamp(Number(cfg.image_parallax_amount??(cfg.drift?6:16)),0,60);cfg.easing=cfg.easing||'editorial';cfg.transition_duration=clamp(Number(cfg.transition_duration)||900,300,1800);cfg.depth=clamp(Number(cfg.depth??45),0,100);cfg.fit=cfg.fit||getComputedStyle(root).getPropertyValue('--sm-gallery-fit').trim()||'cover';root.classList.toggle('sm-slider--cover',cfg.fit==='cover');root.classList.toggle('sm-slider--contain-parallax',cfg.fit==='contain'&&cfg.image_parallax!=='off');
 const wall=root.querySelector('.sm-gallery-wall'),initial=root.querySelector('.sm-gallery-list');if(!initial)return;
 const originals=[...initial.children];if(!originals.length)return;
 let channels=[],raf=0,last=0,visible=false,paused=false,hover=false,focused=false,drag=null,suppress=false,impulse=0,lastScroll=scrollY,lastScrollTime=performance.now(),lightbox=null,returnFocus=null,pageParallax=0,pageParallaxTarget=0;
 const vertical=cfg.layout==='columns',controls=root.querySelector('.sm-gallery-controls'),status=root.querySelector('[data-sm-gallery-status]');
 const isReduced=()=>reduced.matches;
 const autoplay=()=>!!cfg.autoplay&&!isReduced(),scrollDriven=()=>cfg.scroll_response!=='off'&&!isReduced();
 const position=c=>vertical?c.view.scrollTop:c.view.scrollLeft;
 const write=(c,v)=>{if(vertical)c.view.scrollTop=v;else c.view.scrollLeft=v;c.expected=position(c);};
 const offset=el=>vertical?el.offsetTop:el.offsetLeft;
 const extent=el=>vertical?el.offsetHeight:el.offsetWidth;
 const size=c=>vertical?c.view.clientHeight:c.view.clientWidth;
 const max=c=>Math.max(0,vertical?c.view.scrollHeight-c.view.clientHeight:c.view.scrollWidth-c.view.clientWidth);
 const limit=c=>c.maximum??max(c);
 function clone(item){const el=item.cloneNode(true);el.dataset.smClone='1';el.setAttribute('aria-hidden','true');el.querySelectorAll('[id]').forEach(n=>n.removeAttribute('id'));el.removeAttribute('id');el.querySelectorAll('a,button,input,select,textarea,[tabindex]').forEach(n=>n.tabIndex=-1);el.querySelectorAll('.sm-atmosphere-canvas').forEach(n=>n.remove());el.querySelectorAll('img').forEach(img=>{img.loading='eager';});return el;}
 function looping(c){return !!cfg.loop&&!isReduced()&&(vertical?originals.length>1:c.items.length>1);}
 function normalize(c){if(!c.period||!looping(c))return;const relative=c.target-c.base;const cycles=Math.floor(relative/c.period);if(cycles){const delta=cycles*c.period;c.target-=delta;c.current-=delta;if(drag?.channel===c)drag.startPosition-=delta;}}
 function setStyle(el,key,value){if(el.style.getPropertyValue(key)!==value)el.style.setProperty(key,value);}
 function decorate(c){
  if(isReduced()||!c.geometry)return;
  // All geometry is captured at layout time; no read/write/read layout loop in animation.
  const span=c.viewportSize||1,centre=c.current+span/2-c.padding;
  if(cfg.layout==='cards'||cfg.image_parallax!=='off')for(const g of c.geometry){
   const item=g.item,delta=clamp((g.start+g.length/2-centre)/span,-1.5,1.5);
   if(Math.abs(delta)>1.4)continue;
   if(cfg.layout==='cards'){
    const distance=Math.abs(delta)*span/Math.max(1,g.length),depth=cfg.depth/100;
    const arrival=1-smoothRange(distance,.045,.68),rest=1-depth*.24;
    const peak=cfg.fit==='cover'?Math.max(1,span/Math.max(1,g.width)):1;
    const progress=c.tween?.progress;
    const handover=progress===undefined?1:1-smoothRange(progress,0,.20)*(1-smoothRange(progress,.76,1));
    const focus=arrival*handover,scale=rest+(peak-rest)*focus;
    setStyle(item,'--sm-card-scale',scale.toFixed(5));setStyle(item,'--sm-card-opacity','1');
    setStyle(item,'--sm-card-radius',(c.imageRadius+(Math.max(c.imageRadius,18)-c.imageRadius)*(1-focus)).toFixed(2)+'px');
    setStyle(item,'z-index',String(100-Math.round(clamp(distance,0,1)*100)));
   }
   if(cfg.image_parallax!=='off'&&g.media){
    const x=cfg.image_parallax==='horizontal',amount=cfg.image_parallax_amount,value=clamp(delta*.35+pageParallax,-1,1)*amount;
    g.media.dataset.smImageParallax=cfg.image_parallax;
    setStyle(g.media,'--sm-image-x',x?value.toFixed(2)+'px':'0px');setStyle(g.media,'--sm-image-y',x?'0px':value.toFixed(2)+'px');
    setStyle(g.media,'--sm-image-scale',String(amount>0&&cfg.fit!=='contain'?1+2*(amount+1)/Math.max(1,x?g.width:g.height):1));
   }
  }
 }
 function captureGeometry(c){
  c.viewportSize=size(c);const style=getComputedStyle(c.view);c.padding=parseFloat(vertical?style.paddingTop:style.paddingLeft)||0;
  c.imageRadius=parseFloat(getComputedStyle(root).getPropertyValue('--sm-gallery-radius'))||0;
  c.geometry=[...c.list.children].map(item=>({item,start:offset(item),length:extent(item),width:item.offsetWidth,height:item.offsetHeight,media:item.querySelector('.sm-slide-media')}));
  c.maximum=max(c);
 }
 function measure(c,reset=false){
  c.list.querySelectorAll('[data-sm-clone]').forEach(el=>el.remove());
  c.base=0;c.period=0;
  if(looping(c)){
   // Multiple copies cover viewports wider/taller than one group of originals.
   const rawPeriod=Math.max(1,offset(c.items[c.items.length-1])+extent(c.items[c.items.length-1])-offset(c.items[0])+(parseFloat(getComputedStyle(c.list).gap)||0));
   const repeats=Math.min(8,Math.max(1,Math.ceil(size(c)/rawPeriod)+1));
   const before=document.createDocumentFragment(),after=document.createDocumentFragment();
   for(let n=0;n<repeats;n++)for(const item of c.items){before.append(clone(item));after.append(clone(item));}
   c.list.prepend(before);c.list.append(after);c.base=offset(c.items[0]);
   const next=c.items[c.items.length-1].nextElementSibling;c.period=next?offset(next)-c.base:rawPeriod;
  }
  captureGeometry(c);
  if(reset){c.tween=null;c.current=c.target=c.base;}else{const ratio=c.previousPeriod&&c.period?c.period/c.previousPeriod:1;c.current=clamp(c.base+c.relative*ratio,0,c.maximum);c.target=c.current+c.remaining*ratio;if(c.tween){c.tween.from=c.base+(c.tween.from-c.previousBase)*ratio;c.tween.to=c.base+(c.tween.to-c.previousBase)*ratio;}}
  normalize(c);write(c,c.current);decorate(c);
 }
 function build(){
  cancelAnimationFrame(raf);raf=0;drag=null;channels.forEach(c=>clearTimeout(c.touchTimer));channels=[];
  // Moving original nodes preserves attachment markup and project links.
  originals.forEach(el=>{el.style.removeProperty('z-index');el.style.removeProperty('--sm-card-scale');el.style.removeProperty('--sm-card-opacity');el.style.removeProperty('--sm-card-radius');el.querySelectorAll('[data-sm-drift],[data-sm-image-parallax]').forEach(media=>{media.removeAttribute('data-sm-drift');media.removeAttribute('data-sm-image-parallax');for(const key of ['--sm-slide-drift','--sm-image-x','--sm-image-y','--sm-image-scale'])media.style.removeProperty(key);});});
  const count=vertical?Math.min(originals.length,mobile.matches?cfg.mobile_columns:cfg.columns):1;
  const fragment=document.createDocumentFragment();if(vertical)wall.style.gridTemplateColumns='repeat('+count+',minmax(0,1fr))';
  for(let i=0;i<count;i++){
   const view=document.createElement('div');view.className='sm-gallery-viewport';view.tabIndex=0;view.setAttribute('aria-label',vertical?'Image column '+(i+1):'Gallery images');
   if(!vertical)view.setAttribute('data-lenis-prevent-horizontal','');
   const list=document.createElement('ul');list.className='sm-gallery-list';
   const items=vertical?originals.filter((_,index)=>index%count===i):originals;
   for(const el of items)list.append(el);view.append(list);fragment.append(view);
   const c={view,list,items,direction:vertical&&i%2?-1:1,speedFactor:vertical?[.78,1.14,.94,1.28,.86,1.06][i%6]:1,current:0,target:0,base:0,period:0,relative:0,tween:null,expected:0,touching:false,previousBase:0,remaining:0};channels.push(c);
   view.addEventListener('scroll',()=>{if(drag?.channel===c)return;const actual=position(c);if(c.touching){c.tween=null;c.current=c.target=actual;c.expected=actual;settleTouch(c);decorate(c);return;}if(Math.abs(actual-c.expected)>2){c.tween=null;c.current=c.target=actual;normalize(c);write(c,c.current);decorate(c);}} ,{passive:true});
   view.addEventListener('keydown',event=>{
    if(event.target.matches('a,button,input,select,textarea'))return;
    const next=event.key===(vertical?'ArrowDown':'ArrowRight'),prev=event.key===(vertical?'ArrowUp':'ArrowLeft');
    if(next||prev){event.preventDefault();step(next?1:-1,c);}
    if(event.key==='Home'||event.key==='End'){event.preventDefault();c.target=c.base+(event.key==='End'?(c.period||max(c))-extent(c.items[c.items.length-1]):0);ensure();}
   });
   view.addEventListener('pointerdown',event=>{
    if(!cfg.drag||event.pointerType!=='mouse'||event.button!==0||event.target.closest('button'))return;
    c.tween=null;c.target=c.current;drag={channel:c,start:vertical?event.clientY:event.clientX,startPosition:c.current,pointer:event.pointerId,moved:false,last:performance.now(),lastPosition:c.current,velocity:0};
   });
   if(!vertical){
    view.addEventListener('touchstart',()=>{c.touching=true;c.fingerDown=true;c.tween=null;clearTimeout(c.touchTimer);cancelAnimationFrame(raf);raf=0;},{passive:true});
    const endTouch=()=>{c.fingerDown=false;settleTouch(c);};
    view.addEventListener('touchend',endTouch,{passive:true});view.addEventListener('touchcancel',endTouch,{passive:true});
   }
  }
  wall.replaceChildren(fragment);root.classList.add('sm-gallery-ready');root.classList.toggle('sm-gallery-draggable',!!cfg.drag);root.classList.toggle('sm-gallery-no-drag',!cfg.drag);
  channels.forEach(c=>{measure(c,true);c.layoutSignature=[c.view.clientWidth,c.view.clientHeight,...c.items.flatMap(item=>[item.offsetWidth,item.offsetHeight])].join(':');});last=0;ensure();
 }
 function settleTouch(c){clearTimeout(c.touchTimer);if(c.fingerDown)return;c.touchTimer=setTimeout(()=>{c.touching=false;c.current=c.target=position(c);normalize(c);write(c,c.current);snap(c);if(c.target!==c.current)animateTo(c,c.target);ensure();},140);}
 function allowed(){return !channels.some(c=>c.touching)&&visible&&!document.hidden&&!paused&&!hover&&!focused&&!drag&&!lightbox;}
 function tick(now){
  raf=0;if(!root.isConnected){destroy();return;}
  const dt=last?Math.min(.05,(now-last)/1000):1/60;last=now;let settling=false;
  const moving=allowed()&&!isReduced();
  if(!isReduced()&&cfg.image_parallax!=='off'){
   pageParallax+=(pageParallaxTarget-pageParallax)*(1-Math.exp(-dt*12));
   if(Math.abs(pageParallaxTarget-pageParallax)>.001)settling=true;else pageParallax=pageParallaxTarget;
  }
  impulse*=Math.exp(-dt*5);
  for(const c of channels){
   if(moving&&!c.tween){if(autoplay())c.target+=cfg.speed*dt*c.direction*c.speedFactor;if(scrollDriven())c.target+=impulse*dt*c.direction*c.speedFactor;}
   if(!looping(c))c.target=clamp(c.target,0,limit(c));
   if(drag?.channel!==c&&!c.touching){
    if(c.tween){
     const tween=c.tween;if(tween.start===null)tween.start=now;
     tween.progress=isReduced()?1:clamp((now-tween.start)/cfg.transition_duration,0,1);
     c.current=tween.from+(tween.to-tween.from)*(cfg.layout==='cards'?cardTravel(tween.progress,cfg.easing):ease(tween.progress,cfg.easing));c.target=tween.to;
     if(tween.progress>=1){c.current=c.target=tween.to;c.tween=null;}else settling=true;
    }else{
     const alpha=isReduced()?1:1-Math.pow(1-clamp((100-cfg.smoothness)/100,.04,.55),dt*60);
     c.current+=(c.target-c.current)*alpha;if(Math.abs(c.target-c.current)<.05)c.current=c.target;else settling=true;
    }
    // Shift the animation's endpoints with the visible position at a loop boundary.
    if(looping(c)&&c.period){let shift=0;while(c.current<c.base){c.current+=c.period;shift+=c.period;}while(c.current>=c.base+c.period){c.current-=c.period;shift-=c.period;}if(shift){c.target+=shift;if(c.tween){c.tween.from+=shift;c.tween.to+=shift;}}}
    write(c,c.current);decorate(c);
   }
  }
  if(visible&&(settling||moving&&(autoplay()||scrollDriven()&&Math.abs(impulse)>.1)))ensure();else last=0;
 }
 function ensure(force=false){if(force&&!visible){const r=root.getBoundingClientRect();visible=r.bottom>0&&r.top<innerHeight;}if(!raf&&visible&&!document.hidden)raf=requestAnimationFrame(tick);}
 function snap(c){if(cfg.layout!=='cards'||(autoplay()&&!paused)||scrollDriven())return;const step=extent(c.items[0])+(parseFloat(getComputedStyle(c.list).gap)||0);if(step)c.target=c.base+Math.round((c.target-c.base)/step)*step;}
 function animateTo(c,target){
  if(!looping(c))target=clamp(target,0,limit(c));
  if(isReduced()){c.tween=null;c.current=c.target=target;write(c,target);decorate(c);return;}
  c.tween={from:c.current,to:target,start:null,progress:0};c.target=target;impulse=0;ensure(true);
 }
 function step(direction,only){
  // Use measured slide positions, including natural image proportions and responsive gaps.
  for(const c of only?[only]:channels){
   const dir=direction*(vertical?c.direction:1),anchor=c.tween?c.tween.to:c.current;
   const positions=(c.geometry||[]).map(g=>g.start);
   const candidates=positions.filter(p=>dir>0?p>anchor+2:p<anchor-2);
   const target=candidates.length?(dir>0?Math.min(...candidates):Math.max(...candidates)):(dir>0?limit(c):0);
   animateTo(c,target);
  }
  if(status)status.textContent=direction>0?'Next images':'Previous images';ensure(true);
 }
 const move=event=>{
  if(!drag)return;const c=drag.channel,delta=(vertical?event.clientY:event.clientX)-drag.start;
  if(!drag.moved&&Math.abs(delta)<5)return;
  drag.moved=true;suppress=true;root.classList.add('sm-gallery-dragging');
  if(!c.view.hasPointerCapture(event.pointerId))c.view.setPointerCapture(event.pointerId);
  event.preventDefault();const now=performance.now();c.current=c.target=drag.startPosition-delta;if(!looping(c))c.current=c.target=clamp(c.current,0,max(c));normalize(c);write(c,c.current);
  drag.velocity=clamp((c.current-drag.lastPosition)/Math.max(8,now-drag.last),-2,2);drag.last=now;drag.lastPosition=c.current;decorate(c);
 };
 const up=()=>{if(!drag)return;const d=drag;drag=null;root.classList.remove('sm-gallery-dragging');if(d.moved&&!isReduced()){d.channel.target=d.channel.current+d.velocity*110;}snap(d.channel);if(d.moved&&d.channel.target!==d.channel.current)animateTo(d.channel,d.channel.target);if(d.channel.view.hasPointerCapture(d.pointer))d.channel.view.releasePointerCapture(d.pointer);setTimeout(()=>suppress=false,0);ensure();};
 window.addEventListener('pointermove',move,{passive:false});window.addEventListener('pointerup',up);window.addEventListener('pointercancel',up);window.addEventListener('blur',up);
 root.addEventListener('dragstart',e=>{if(cfg.drag)e.preventDefault();});
 root.addEventListener('click',e=>{if(suppress){e.preventDefault();e.stopPropagation();return;}const link=e.target.closest('[data-sm-full]');if(link&&typeof HTMLDialogElement!=='undefined'){e.preventDefault();openLightbox(link);}},true);
 root.querySelector('[data-sm-prev]')?.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();step(-1);});root.querySelector('[data-sm-next]')?.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();step(1);});
 root.querySelector('[data-sm-pause]')?.addEventListener('click',event=>{paused=!paused;event.currentTarget.setAttribute('aria-pressed',String(paused));event.currentTarget.textContent=paused?'Resume motion':'Pause motion';ensure();});
 root.addEventListener('mouseenter',()=>{if(cfg.pause_hover)hover=true;});root.addEventListener('mouseleave',()=>{hover=false;ensure();});
 root.addEventListener('focusin',()=>{focused=true;});root.addEventListener('focusout',event=>{focused=!!event.relatedTarget&&root.contains(event.relatedTarget);ensure();});
 function updatePageParallax(){
  if(cfg.image_parallax==='off'||isReduced()||!visible)return;
  const rect=root.getBoundingClientRect(),height=innerHeight||document.documentElement.clientHeight||1;
  pageParallaxTarget=clamp((height/2-(rect.top+rect.height/2))/Math.max(1,(height+rect.height)/2),-1,1);
  ensure();
 }
 const pageScroll=()=>{updatePageParallax();const next=scrollY,now=performance.now(),dy=next-lastScroll,dt=Math.max(8,now-lastScrollTime);lastScroll=next;lastScrollTime=now;
  if(!scrollDriven()||!allowed())return;const velocity=dy/dt*1000,acceleration=cfg.scroll_response==='dynamic'?1+Math.min(2,Math.abs(velocity)/1500):1;impulse=clamp(impulse+velocity*cfg.scroll_strength/100*.35*acceleration,-1000,1000);ensure();};
 addEventListener('scroll',pageScroll,{passive:true});
 let resizeTimer;const resize=()=>{clearTimeout(resizeTimer);resizeTimer=setTimeout(()=>{
  for(const c of channels){const signature=[c.view.clientWidth,c.view.clientHeight,...c.items.flatMap(item=>[item.offsetWidth,item.offsetHeight])].join(':');if(signature===c.layoutSignature)continue;c.layoutSignature=signature;c.previousPeriod=c.period;c.previousBase=c.base;c.relative=c.current-c.base;c.remaining=c.target-c.current;measure(c);}ensure();
   updatePageParallax();
 },100);};
 const ro=new ResizeObserver(resize);ro.observe(wall);
 const io=new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;last=0;if(visible){updatePageParallax();ensure();}else{cancelAnimationFrame(raf);raf=0;}});io.observe(root);
 // Loop copies fire load even from cache. Rebuilding for those loads creates an endless reset.
 root.addEventListener('load',event=>{if(!event.target.closest?.('[data-sm-clone]'))resize();},true);
 const visibility=()=>{last=0;if(document.hidden){cancelAnimationFrame(raf);raf=0;}else ensure();};document.addEventListener('visibilitychange',visibility);
 const preference=()=>{impulse=0;build();const pause=root.querySelector('[data-sm-pause]');if(pause)pause.hidden=isReduced();};reduced.addEventListener('change',preference);mobile.addEventListener('change',build);
 function openLightbox(link){
  returnFocus=link;lightbox=document.createElement('dialog');lightbox.className='sm-gallery-lightbox';lightbox.setAttribute('data-lenis-prevent','');lightbox.setAttribute('aria-label','Image viewer');
  const bar=document.createElement('div');bar.className='sm-lightbox-controls';const close=document.createElement('button');close.type='button';close.textContent='Close';bar.append(close);
  const figure=document.createElement('figure'),img=document.createElement('img');img.src=link.dataset.smFull;img.alt=link.querySelector('img')?.alt||'';figure.append(img);lightbox.append(bar,figure);document.body.append(lightbox);
  close.addEventListener('click',()=>lightbox.close());lightbox.addEventListener('click',event=>{if(event.target===lightbox){const r=lightbox.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)lightbox.close();}});
  lightbox.addEventListener('close',()=>{lightbox.remove();lightbox=null;returnFocus?.focus({preventScroll:true});ensure();},{once:true});lightbox.showModal();close.focus();
 }
 function destroy(){channels.forEach(c=>clearTimeout(c.touchTimer));cancelAnimationFrame(raf);clearTimeout(resizeTimer);ro.disconnect();io.disconnect();window.removeEventListener('pointermove',move);window.removeEventListener('pointerup',up);window.removeEventListener('pointercancel',up);window.removeEventListener('blur',up);window.removeEventListener('scroll',pageScroll);document.removeEventListener('visibilitychange',visibility);reduced.removeEventListener('change',preference);mobile.removeEventListener('change',build);lightbox?.close();instances.delete(root);}
 instances.set(root,{destroy});build();if(controls)controls.hidden=false;const pause=root.querySelector('[data-sm-pause]');if(pause)pause.hidden=isReduced();
}
function scan(root=document){if(root instanceof Element&&root.matches('[data-sm-slider]'))initialize(root);root.querySelectorAll?.('[data-sm-slider]').forEach(initialize);}
function start(){scan();const observer=new MutationObserver(records=>{for(const record of records)for(const node of record.addedNodes)if(node.nodeType===1)scan(node);for(const record of records)for(const node of record.removedNodes)if(node.nodeType===1&&!node.isConnected){if(node.matches('[data-sm-slider]'))instances.get(node)?.destroy();node.querySelectorAll('[data-sm-slider]').forEach(root=>instances.get(root)?.destroy());}});observer.observe(document.body,{subtree:true,childList:true});window.StudioMoonSliders={refresh:scan};}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
