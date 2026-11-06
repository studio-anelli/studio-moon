/* Studio Moon: static atmosphere, then snap or a configurable fade. */
(() => {
'use strict';
const config=window.SMAtmosphere;
if(!config||!window.ResizeObserver||!document.createElement('canvas').getContext('2d'))return;
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
const seed=Number(config.seed)||3;
const viewportMode=true;
const holdMs=reduced.matches?0:([1,2,3].includes(Number(config.hold))?Number(config.hold):1)*1000;
const fadeMs=Math.max(0,Math.min(3,Number(config.duration ?? 0.2)))*1000;
function viewportHold(element,onHeld=()=>{}){
 let visible=false,held=false,cancelled=false,timer,observer;const waiting=[];
 function notify(){if(!cancelled&&visible&&held){onHeld();while(waiting.length)waiting.shift()(true);}}
 function update(value){if(cancelled||value===visible)return;visible=value;held=false;clearTimeout(timer);if(value)timer=setTimeout(()=>{held=true;notify();},holdMs);}
 if(window.IntersectionObserver){observer=new IntersectionObserver(entries=>{for(const entry of entries)update(entry.isIntersecting&&entry.intersectionRatio>0);},{threshold:0.01});observer.observe(element);}else queueMicrotask(()=>update(true));
 return {canReveal:()=>!cancelled&&visible&&held,wait:()=>!cancelled&&visible&&held?Promise.resolve(true):new Promise(resolve=>{if(cancelled)resolve(false);else waiting.push(resolve);}),cancel:()=>{if(cancelled)return;cancelled=true;clearTimeout(timer);observer?.disconnect();while(waiting.length)waiting.shift()(false);}};
}
const exclusions='.sm-no-atmosphere,[data-sm-atmosphere="off"],header,nav,[role="banner"],[role="navigation"],.l-header,.w-nav,.custom-logo-link,.site-logo,.site-icon,.w-icon,.icon';
const imageEntries=new WeakMap(),backgroundEntries=new WeakMap(),pendingImages=new Set();
let scheduled=0;
const lazyReady=new WeakSet();const lazyObserver=window.IntersectionObserver?new IntersectionObserver(entries=>{for(const entry of entries){if(entry.isIntersecting){lazyReady.add(entry.target);lazyObserver.unobserve(entry.target);observeImage(entry.target).catch(()=>{});}}},{rootMargin:'4000px'}):null;
function allowed(element,type){return !!element.closest('[data-sm-atmosphere="on"]')||(config.pageEnabled!==false&&!!config[type]);}
function excluded(element){return !!element.closest(exclusions);}
function rand(n){const x=Math.sin(n*127.1+seed*311.7)*43758.5453;return x-Math.floor(x);}
function validColors(value){return Array.isArray(value)&&value.length>0&&value.length<=8&&value.every(c=>Array.isArray(c)&&c.length===3&&c.every(n=>Number.isFinite(n)&&n>=0&&n<=255));}
function parsed(value){try{const colors=JSON.parse(value);return validColors(colors)?colors:null;}catch{return null;}}
function renderAtmosphere(source,w,h,settings=config){
const fieldCanvas=document.createElement("canvas"),fieldCtx=fieldCanvas.getContext("2d"),atmosphereCanvas=document.createElement("canvas"),atmosphereCtx=atmosphereCanvas.getContext("2d",{willReadFrequently:true});const fw=320,fh=Math.max(2,Math.min(640,Math.round(fw*h/w)));fieldCanvas.width=fw;fieldCanvas.height=fh;const data=fieldCtx.createImageData(fw,fh),colors=source.colors;
// A softly interpolated colour mesh has no central hub or radial spokes.
// Jitter the mesh balance and orientation, keeping broad, calm areas of colour.
const random=n=>rand(n+(Number(source.key)||1)*19.37);
const order=colors.map((color,i)=>({color,sort:random(60+i)})).sort((a,b)=>a.sort-b.sort).map(item=>item.color);
const corners=Array.from({length:4},(_,i)=>order[i%order.length]);
// Fold additional palette accents gently into the corners rather than adding blobs.
for(let i=4;i<order.length;i++){const j=i%4;corners[j]=corners[j].map((value,c)=>value*.65+order[i][c]*.35);}
const flipX=random(71)>.5,flipY=random(72)>.5,crossX=.35+random(73)*.3,crossY=.35+random(74)*.3;
const softness=Math.max(0,Math.min(1,Number(settings.diffusion)||0)),strength=Math.max(0,Math.min(1,Number(settings.strength)||0));
const spread=.65+softness*.65,contrast=1+strength*.6,phaseX=random(75)*Math.PI*2,phaseY=random(76)*Math.PI*2;
function blendCoordinate(value,center){const t=Math.max(0,Math.min(1,.5+(value-center)/spread));const smooth=t*t*(3-2*t);const a=Math.pow(smooth,contrast),b=Math.pow(1-smooth,contrast);return a/(a+b);}
for(let y=0;y<fh;y++)for(let x=0;x<fw;x++){
 let u=fw>1?x/(fw-1):.5,v=fh>1?y/(fh-1):.5;if(flipX)u=1-u;if(flipY)v=1-v;
 // Slow bends give each composition a different balance, without pointed shapes.
 const bx=blendCoordinate(u+Math.sin(v*Math.PI+phaseX)*.08,crossX);
 const by=blendCoordinate(v+Math.sin(u*Math.PI+phaseY)*.08,crossY);
 const weights=[(1-bx)*(1-by),bx*(1-by),(1-bx)*by,bx*by],idx=(y*fw+x)*4;
 for(let c=0;c<3;c++)data.data[idx+c]=corners.reduce((sum,color,i)=>sum+color[c]*weights[i],0);
 data.data[idx+3]=255;
}
fieldCtx.putImageData(data,0,0);atmosphereCanvas.width=w;atmosphereCanvas.height=h;atmosphereCtx.imageSmoothingEnabled=true;atmosphereCtx.imageSmoothingQuality='high';atmosphereCtx.drawImage(fieldCanvas,0,0,w,h);
if(settings.grain>0&&settings.grainTile){
 const tile=document.createElement('canvas');tile.width=256;tile.height=256;const context=tile.getContext('2d'),noise=context.createImageData(256,256);let random=(seed*2654435761+source.key*1013904223)>>>0;
 for(let i=0;i<noise.data.length;i+=4){random^=random<<13;random^=random>>>17;random^=random<<5;const value=(random>>>0)%256;noise.data[i]=noise.data[i+1]=noise.data[i+2]=value;noise.data[i+3]=255;}
 context.putImageData(noise,0,0);atmosphereCtx.save();atmosphereCtx.globalCompositeOperation='soft-light';atmosphereCtx.globalAlpha=settings.grain*.9;atmosphereCtx.fillStyle=atmosphereCtx.createPattern(tile,'repeat');atmosphereCtx.fillRect(0,0,w,h);atmosphereCtx.restore();
}else if(settings.grain>0){const image=atmosphereCtx.getImageData(0,0,w,h),pixels=image.data;let random=(seed*2654435761+source.key*1013904223)>>>0;function noise(){random^=random<<13;random^=random>>>17;random^=random<<5;return (random>>>0)/4294967296;}
for(let i=0;i<pixels.length;i+=4){const lum=(noise()+noise()-1)*settings.grain*46,chrom=(noise()-.5)*settings.grain*6;pixels[i]+=lum+chrom;pixels[i+1]+=lum;pixels[i+2]+=lum-chrom;}atmosphereCtx.putImageData(image,0,0);}return atmosphereCanvas;}

const heroEntries=new WeakMap();
async function observeHero(element){
 const key=element.getAttribute('data-sm-hero');if(!key)return;const previous=heroEntries.get(element);if(previous?.key===key)return;previous?.cleanup?.();
 let options;try{options=JSON.parse(key);}catch{return;}
 if(!Array.isArray(options.sources)||options.sources.length>4)return;
 const state={key,active:true,cleanup:()=>{state.active=false;}};heroEntries.set(element,state);
 const groups=(await Promise.all(options.sources.map(async source=>{if(validColors(source.colors))return source.colors;if(typeof source.url!=='string')return [];const data=await lookup(source.url);return data?.colors||[];}))).filter(validColors);
 if(!state.active||!element.isConnected||!groups.length)return;
 const combined=[];for(let i=0;i<8&&combined.length<8;i++){let found=false;for(const group of groups){if(group[i]){found=true;if(!combined.some(c=>c.every((v,j)=>v===group[i][j])))combined.push(group[i]);if(combined.length===8)break;}}if(!found)break;}
 const scenes=options.sequence==='cycle'?groups:[combined];
 const layer=document.createElement('div'),canvas=document.createElement('canvas'),next=document.createElement('canvas'),tint=document.createElement('span');layer.className='sm-hero-layer';layer.setAttribute('aria-hidden','true');canvas.className='sm-hero-field';next.className='sm-hero-field sm-hero-next';next.style.opacity='0';tint.className='sm-hero-tint';layer.append(canvas,next,tint);
 const marked=[];for(const child of element.children){if(child.matches('script,style,link,meta,.l-section-img,.l-section-overlay,.vc_parallax-inner,.sm-hero-layer'))continue;const css=getComputedStyle(child);if(css.position==='static'){child.classList.add('sm-hero-content');marked.push([child,'sm-hero-content']);}else if(css.zIndex==='auto'){child.classList.add('sm-hero-stacked');marked.push([child,'sm-hero-stacked']);}}
 const positioned=getComputedStyle(element).position==='static';element.classList.add('sm-hero-host');if(positioned)element.classList.add('sm-hero-positioned');layer.classList.toggle('sm-hero-drift',options.movement==='drift');
 if(options.contrast==='light'||options.contrast==='dark'){tint.style.backgroundColor=options.contrast==='light'?'#fff':'#000';tint.style.opacity=String(Math.max(0,Math.min(80,Number(options.tint)||0))/100);}
 element.append(layer);let width=0,height=0,pending=0,visible=true,index=0,timer=0,fadeFrame=0,lastFade=0,elapsed=0,holding=true,deadline=0,idle=0,prepared=-1;
 const holdMs=Math.max(2,Math.min(30,Number(options.hold)||8))*1000,fadeDuration=Math.max(2,Math.min(20,Number(options.fade)||6))*1000;let remaining=holdMs;
 const fields=new Map(),settings={...config,grain:Math.max(0,Math.min(50,Number(options.grain??12)))/100,grainTile:true};
 function field(n){if(fields.has(n))return fields.get(n);const rendered=renderAtmosphere({colors:scenes[n],key:100000+(Number(options.seed)||3)+n*101},width,height,settings);fields.set(n,rendered);if(fields.size>2){const victim=[...fields.keys()].find(k=>k!==index&&k!==n);if(victim!==undefined)fields.delete(victim);}return rendered;}
 function paint(target,n){const image=field(n);target.width=width;target.height=height;target.getContext('2d').drawImage(image,0,0);}
 function canPlay(){return state.active&&visible&&!document.hidden&&!reduced.matches;}
 function prepare(){if(!canPlay()||scenes.length<2||!width||!height)return;const following=(index+1)%scenes.length;if(prepared===following)return;paint(next,following);prepared=following;}
 function cancelIdle(){if(!idle)return;if(window.cancelIdleCallback)cancelIdleCallback(idle);else clearTimeout(idle);idle=0;}
 function warm(){cancelIdle();if(scenes.length<2||!canPlay())return;const callback=()=>{idle=0;prepare();};idle=window.requestIdleCallback?requestIdleCallback(callback,{timeout:1200}):setTimeout(callback,120);}
 function draw(){pending=0;if(!state.active)return;const ratio=Math.min(2,window.devicePixelRatio||1),rw=element.clientWidth*ratio,rh=element.clientHeight*ratio,scale=Math.min(1,3840/Math.max(1,rw),Math.sqrt(6000000/Math.max(1,rw*rh))),w=Math.round(rw*scale),h=Math.round(rh*scale);if(w<2||h<2||w===width&&h===height)return;width=w;height=h;fields.clear();prepared=-1;paint(canvas,index);if(!holding){prepare();const progress=elapsed/fadeDuration;next.style.opacity=String(progress*progress*(3-2*progress));}else{next.width=w;next.height=h;next.style.opacity='0';warm();}}
 function frame(now){fadeFrame=0;if(!canPlay())return;if(lastFade)elapsed+=Math.min(80,now-lastFade);lastFade=now;const progress=Math.min(1,elapsed/fadeDuration);next.style.opacity=String(progress*progress*(3-2*progress));if(progress<1){fadeFrame=requestAnimationFrame(frame);return;}index=(index+1)%scenes.length;canvas.getContext('2d').clearRect(0,0,width,height);canvas.getContext('2d').drawImage(next,0,0);next.style.opacity='0';prepared=-1;holding=true;remaining=holdMs;elapsed=0;lastFade=0;warm();resume();}
 function startFade(){timer=0;if(!canPlay())return;holding=false;remaining=0;elapsed=0;lastFade=0;prepare();fadeFrame=requestAnimationFrame(frame);}
 function resume(){if(!canPlay()||scenes.length<2||timer||fadeFrame)return;if(holding){deadline=performance.now()+remaining;timer=setTimeout(startFade,remaining);}else{lastFade=0;fadeFrame=requestAnimationFrame(frame);}}
 function pause(){if(timer){remaining=Math.max(0,deadline-performance.now());clearTimeout(timer);timer=0;}cancelAnimationFrame(fadeFrame);fadeFrame=0;lastFade=0;cancelIdle();}
 function playback(){const active=canPlay();layer.classList.toggle('sm-hero-playing',active);if(active){if(holding)warm();else prepare();resume();}else pause();}
 const scheduleDraw=()=>{if(!pending)pending=requestAnimationFrame(draw);};const resize=new ResizeObserver(scheduleDraw);resize.observe(element);window.addEventListener('resize',scheduleDraw,{passive:true});draw();
 const viewport=window.IntersectionObserver?new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;playback();}):null;viewport?.observe(element);document.addEventListener('visibilitychange',playback);reduced.addEventListener('change',playback);playback();
 state.cleanup=()=>{if(!state.active)return;state.active=false;pause();cancelAnimationFrame(pending);fields.clear();resize.disconnect();window.removeEventListener('resize',scheduleDraw);viewport?.disconnect();document.removeEventListener('visibilitychange',playback);reduced.removeEventListener('change',playback);layer.remove();for(const [child,name] of marked)child.classList.remove(name);element.classList.remove('sm-hero-host');if(positioned)element.classList.remove('sm-hero-positioned');};
}

const palettes=new Map(),queue=[];let batchTimer=0;
function lookup(url){if(palettes.has(url))return palettes.get(url);const promise=new Promise(resolve=>{queue.push({url,resolve});if(!batchTimer)batchTimer=setTimeout(flush,15);});palettes.set(url,promise);return promise;}
async function flush(){batchTimer=0;const batch=queue.splice(0,20);try{const response=await fetch(config.endpoint,{method:'POST',credentials:'omit',headers:{'Content-Type':'application/json'},body:JSON.stringify({urls:batch.map(x=>x.url)})});if(!response.ok)throw Error('Palette unavailable');const result=await response.json();for(const item of batch){const data=result[item.url];item.resolve(data&&validColors(data.colors)?data:null);}}catch{for(const item of batch)item.resolve(null);}if(queue.length)batchTimer=setTimeout(flush,15);}
function dimensions(element){const r=element.getBoundingClientRect();return {width:r.width,height:r.height};}
function raster(colors,key,width,height){const scale=Math.min(1,960/Math.max(width,height),Math.sqrt(700000/Math.max(1,width*height))),w=Math.max(1,Math.round(width*scale)),h=Math.max(1,Math.round(height*scale)),cacheKey=JSON.stringify([colors,key,w,h]);if(rasterCache.has(cacheKey)){const field=rasterCache.get(cacheKey);rasterCache.delete(cacheKey);rasterCache.set(cacheKey,field);return field;}const field=renderAtmosphere({colors,key},w,h);rasterCache.set(cacheKey,field);if(rasterCache.size>12)rasterCache.delete(rasterCache.keys().next().value);return field;}
const rasterCache=new Map();
const parentPositions=new WeakMap();
function positionParent(parent){if(parentPositions.has(parent)){parentPositions.get(parent).count++;return;}const style=getComputedStyle(parent);if(style.position==='static'){const old=parent.style.getPropertyValue('position'),priority=parent.style.getPropertyPriority('position');parent.style.setProperty('position','relative');parentPositions.set(parent,{count:1,old,priority});}}
function releaseParent(parent){const record=parentPositions.get(parent);if(!record)return;record.count--;if(record.count>0)return;if(parent.style.position==='relative'){if(record.old)parent.style.setProperty('position',record.old,record.priority);else parent.style.removeProperty('position');}parentPositions.delete(parent);}
function imageKey(img){return [img.getAttribute('src'),img.getAttribute('srcset'),img.getAttribute('data-src'),img.getAttribute('data-srcset')].join('|');}
async function observeImage(img){if(!allowed(img,'images')||excluded(img)||img.matches('.custom-logo,.avatar,[width="1"],[height="1"]'))return;if(img.loading==='lazy'&&(!img.complete||viewportMode)&&!lazyReady.has(img)&&lazyObserver){lazyObserver.observe(img);return;}const key=imageKey(img);if(img.dataset.smRevealed===key)return;const previous=imageEntries.get(img);if(previous?.key===key)return;if(previous?.cleanup)previous.cleanup(true);const entry={key,cleanup:null};imageEntries.set(img,entry);
if(!viewportMode&&img.complete&&img.naturalWidth>0)return;let colors=parsed(img.dataset.smPalette);if(!colors){const url=img.dataset.src||img.currentSrc||img.src;if(!url||/^(data:|blob:)/.test(url)||/\.svg(?:[?#]|$)/i.test(url))return;const data=await lookup(url);colors=data?.colors;}if(imageEntries.get(img)!==entry||!img.isConnected||!colors||excluded(img)||!viewportMode&&img.complete&&img.naturalWidth>0)return;
const parent=img.parentElement;if(!parent||getComputedStyle(parent).display==='contents')return;const canvas=document.createElement('canvas');canvas.className='sm-atmosphere-canvas';canvas.setAttribute('aria-hidden','true');canvas.dataset.smReveal=config.reveal;canvas.style.transitionDuration=(fadeMs/1000)+'s';let finished=false,timer,observer,holdGate,loading=false,decoded=false;positionParent(parent);
function place(){if(finished||!img.isConnected)return;const rect=img.getBoundingClientRect(),box=parent.getBoundingClientRect();if(rect.width<2||rect.height<2)return;const scaleX=parent.offsetWidth?box.width/parent.offsetWidth:1,scaleY=parent.offsetHeight?box.height/parent.offsetHeight:1;const managed=parent.matches('.sm-slide-media[data-sm-image-parallax]'),width=managed?img.offsetWidth:rect.width/(scaleX||1),height=managed?img.offsetHeight:rect.height/(scaleY||1);canvas.style.left=(managed?img.offsetLeft:(rect.left-box.left)/(scaleX||1)+parent.scrollLeft-parent.clientLeft)+'px';canvas.style.top=(managed?img.offsetTop:(rect.top-box.top)/(scaleY||1)+parent.scrollTop-parent.clientTop)+'px';canvas.style.width=width+'px';canvas.style.height=height+'px';canvas.style.borderRadius=getComputedStyle(img).borderRadius;const field=raster(colors,Number(img.dataset.smImage)||1,width,height);canvas.width=field.width;canvas.height=field.height;canvas.getContext('2d').drawImage(field,0,0);}
function cleanup(immediate=false){if(finished)return;finished=true;img.dataset.smRevealed=key;clearTimeout(timer);observer?.disconnect();holdGate?.cancel();img.removeEventListener('load',ready);img.removeEventListener('error',failed);pendingImages.delete(cleanup);const remove=()=>{canvas.remove();releaseParent(parent);};if(immediate||reduced.matches||config.reveal==='snap'||fadeMs===0){remove();}else{canvas.style.opacity='0';setTimeout(remove,fadeMs+40);}}
function revealWhenReady(){if(decoded&&holdGate?.canReveal())cleanup();}
async function ready(){if(loading||finished)return;loading=true;try{if(img.decode)await img.decode();}catch{}if(img.complete&&img.naturalWidth>0){decoded=true;clearTimeout(timer);revealWhenReady();}else cleanup(true);}
function failed(){cleanup(true);}
entry.cleanup=cleanup;pendingImages.add(cleanup);place();parent.append(canvas);observer=new ResizeObserver(place);observer.observe(img);holdGate=viewportHold(img,revealWhenReady);img.addEventListener('load',ready);img.addEventListener('error',failed);timer=setTimeout(()=>cleanup(true),20000);if(img.complete){if(img.naturalWidth>0)ready();else failed();}}
function splitLayers(value){const result=[];let start=0,depth=0,quote='';for(let i=0;i<value.length;i++){const c=value[i];if(quote){if(c===quote&&value[i-1]!=='\\')quote='';continue;}if(c==='"'||c==="'"){quote=c;continue;}if(c==='(')depth++;else if(c===')')depth--;else if(c===','&&depth===0){result.push(value.slice(start,i).trim());start=i+1;}}result.push(value.slice(start).trim());return result;}
function imageURLs(value){return [...value.matchAll(/url\(\s*(?:"([^"]*)"|'([^']*)'|([^)]*))\s*\)/g)].map(m=>m[1]||m[2]||m[3].trim()).filter(Boolean);}
function loadImage(url){const image=new Image();let cached=false;const done=new Promise((resolve,reject)=>{image.onload=async()=>{try{await image.decode();}catch{}resolve(image);};image.onerror=reject;image.src=url;cached=image.complete&&image.naturalWidth>0;if(cached)resolve(image);});return {image,done,cached};}
function svgLayer(jpeg,alpha){const svg='<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none"><image width="100" height="100" preserveAspectRatio="none" opacity="'+alpha.toFixed(3)+'" xlink:href="'+jpeg+'"/></svg>';return 'url("data:image/svg+xml,'+encodeURIComponent(svg)+'")';}
async function observeBackground(element){if(element.hasAttribute('data-sm-hero')||element.matches('.l-section-img,.vc_parallax-inner')&&element.parentElement?.hasAttribute('data-sm-hero'))return;if(!allowed(element,'backgrounds')||excluded(element)||element instanceof HTMLImageElement||element instanceof HTMLCanvasElement)return;const previous=backgroundEntries.get(element);if(previous?.active){const inline=element.style.getPropertyValue('background-image');if(previous.writtenImage===inline||!previous.writtenImage&&getComputedStyle(element).backgroundImage===previous.key)return;if(previous.restore)previous.restore();else previous.active=false;backgroundEntries.delete(element);}const css=getComputedStyle(element),original=css.backgroundImage;if(element.dataset.smBgRevealed===original)return;if(!original||original==='none'||/image-set\(/i.test(original))return;const layers=splitLayers(original),index=layers.findIndex(layer=>/url\(/.test(layer));if(index<0)return;const urls=imageURLs(layers[index]);if(!urls.length||/^(data:|blob:)/.test(urls[0])||/\.svg(?:[?#]|$)/i.test(urls[0]))return;if(previous?.key===original)return;const size=dimensions(element);if(size.width<2||size.height<2)return;const entry={key:original,active:true};backgroundEntries.set(element,entry);const asset=loadImage(urls[0]);let failed=false;asset.done.catch(()=>{failed=true;});if(asset.cached&&!viewportMode){entry.active=false;return;}
let colors=element.dataset.smBgUrl===urls[0]?parsed(element.dataset.smBgPalette):null;if(!colors){const data=await lookup(urls[0]);colors=data?.colors;}if(!entry.active||!element.isConnected||!colors||failed||excluded(element)||!viewportMode&&asset.image.complete){entry.active=false;return;}const field=raster(colors,1,size.width,size.height),jpeg=field.toDataURL('image/jpeg',.88),saved={},written={};const properties=['background-image','background-size','background-position','background-repeat','background-attachment','background-origin','background-clip','background-blend-mode'];for(const property of properties)saved[property]=[element.style.getPropertyValue(property),element.style.getPropertyPriority(property)];
function set(property,value){element.style.setProperty(property,value);written[property]=element.style.getPropertyValue(property);if(property==='background-image')entry.writtenImage=written[property];}
function restore(){if(!entry.active)return;entry.active=false;element.dataset.smBgRevealed=original;for(const property of properties){if(element.style.getPropertyValue(property)===written[property]){if(saved[property][0])element.style.setProperty(property,...saved[property]);else element.style.removeProperty(property);}}}
entry.restore=restore;
function composite(alpha){const next=layers.slice();next.splice(index,0,svgLayer(jpeg,alpha));set('background-image',next.join(', '));}
for(const property of properties.slice(1)){const values=splitLayers(css.getPropertyValue(property));const expanded=layers.map((_,i)=>values[i%values.length]);const defaults={'background-size':'100% 100%','background-position':'0% 0%','background-repeat':'no-repeat','background-attachment':'scroll','background-origin':'padding-box','background-clip':'border-box','background-blend-mode':'normal'};expanded.splice(index,0,defaults[property]);set(property,expanded.join(', '));}composite(1);
let holdGate;const timeout=setTimeout(()=>entry.restore(),20000);const originalRestore=entry.restore;
entry.restore=()=>{holdGate?.cancel();originalRestore();};holdGate=viewportHold(element);
try{await asset.done;clearTimeout(timeout);if(!entry.active||!await holdGate.wait())return;if(!entry.active)return;if(reduced.matches||config.reveal==='snap'||fadeMs===0){entry.restore();}else{await new Promise(resolve=>{const start=performance.now();function frame(now){if(!entry.active){resolve();return;}const progress=Math.min(1,(now-start)/Math.max(1,fadeMs));composite(1-progress);if(progress<1)requestAnimationFrame(frame);else{entry.restore();resolve();}}requestAnimationFrame(frame);});}}catch{entry.restore();}finally{clearTimeout(timeout);}}

function scan(root){if(!(root instanceof Element||root instanceof Document))return;if(root instanceof Element&&root.hasAttribute('data-sm-hero'))observeHero(root).catch(()=>{});for(const hero of root.querySelectorAll('[data-sm-hero]'))observeHero(hero).catch(()=>{});const images=[];if(root instanceof HTMLImageElement)images.push(root);images.push(...root.querySelectorAll('img'));for(const img of images)observeImage(img).catch(()=>{});{const selector='[data-sm-bg-palette],[style*="background"],section,.vc_row,.vc_column-inner,.wpb_column,.l-section-img,.wp-block-cover,.sm-atmosphere-background';const backgrounds=[...root.querySelectorAll(selector)];if(root instanceof Element&&root.matches(selector))backgrounds.unshift(root);for(const element of backgrounds)observeBackground(element).catch(()=>{});}}
const roots=new Set();function schedule(root){roots.add(root);if(scheduled)return;scheduled=requestAnimationFrame(()=>{scheduled=0;const current=[...roots];roots.clear();for(const node of current)if(node.isConnected&&!current.some(parent=>parent!==node&&parent.contains(node)))scan(node);});}
function backgroundSignature(style){const properties=['background','background-image'];const values=properties.map(key=>style.getPropertyValue(key));for(let i=0;i<style.length;i++){const key=style[i];if(key.startsWith('--')&&!key.startsWith('--sm-'))values.push(key+':'+style.getPropertyValue(key));}return values.join('|');}
const previousStyle=document.createElement('span').style;
const backgroundStylePattern=/(?:^|;)\s*(?:background(?:-[\w-]+)?\s*:|--(?!sm-)[\w-]+\s*:)/i;
const mutation=new MutationObserver(records=>{for(const record of records){
 if(record.type==='childList'){
  for(const node of record.addedNodes)if(node.nodeType===1&&!node.classList.contains('sm-atmosphere-canvas'))schedule(node);
  for(const node of record.removedNodes)if(node.nodeType===1&&!node.isConnected){
   for(const el of [node,...node.querySelectorAll('img,[style*="background"],section,.vc_row,.l-section-img,[data-sm-bg-palette],[data-sm-hero]')]){
    if(el instanceof HTMLImageElement){imageEntries.get(el)?.cleanup?.(true);imageEntries.delete(el);lazyObserver?.unobserve(el);}
    backgroundEntries.get(el)?.restore?.();heroEntries.get(el)?.cleanup?.();
   }
  }continue;
 }
 if(record.attributeName==='style'){
  if(record.target instanceof HTMLCanvasElement)continue;
  if(!backgroundStylePattern.test(record.oldValue||'')&&!backgroundStylePattern.test(record.target.getAttribute('style')||''))continue;
  previousStyle.cssText=record.oldValue||'';if(backgroundSignature(previousStyle)===backgroundSignature(record.target.style))continue;
 }
 if(record.target instanceof HTMLImageElement){schedule(record.target);continue;}
 const entry=backgroundEntries.get(record.target);if(!entry?.active||entry.writtenImage&&record.target.style.getPropertyValue('background-image')!==entry.writtenImage)schedule(record.target);
}});
mutation.observe(document.documentElement,{childList:true,subtree:true,attributes:true,attributeOldValue:true,attributeFilter:['src','srcset','data-src','data-srcset','style','class','data-sm-palette','data-sm-atmosphere','data-sm-hero']});
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>schedule(document),{once:true});else schedule(document);
window.addEventListener('resize',()=>schedule(document),{passive:true});window.addEventListener('pagehide',()=>{for(const cleanup of pendingImages)cleanup(true);});
})();
