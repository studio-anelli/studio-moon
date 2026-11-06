/* Uses the WordPress media modal, native buttons and jQuery UI sortable. */
(($)=>{
 const input=document.getElementById('sm-slider-ids'),list=document.getElementById('sm-slider-images');if(!input||!list)return;
 const ids=()=>[...list.children].map(el=>Number(el.dataset.id));
 function sync(){input.value=ids().join(',');[...list.children].forEach((el,i)=>{el.querySelector('[data-sm-earlier]').disabled=i===0;el.querySelector('[data-sm-later]').disabled=i===list.children.length-1;});}
 function item(attachment){const li=document.createElement('li');li.dataset.id=attachment.id;const img=document.createElement('img');img.src=attachment.sizes?.thumbnail?.url||attachment.url;img.alt=attachment.alt||'';img.width=80;img.height=80;const title=document.createElement('span');title.textContent=' '+(attachment.title||'Image')+' ';li.append(img,title);for(const [key,label] of [['earlier','Earlier'],['later','Later'],['remove','Remove']]){const button=document.createElement('button');button.type='button';button.className=key==='remove'?'button-link-delete':'button';button.dataset['sm'+key[0].toUpperCase()+key.slice(1)]='';button.textContent=label;li.append(button,document.createTextNode(' '));}return li;}
 document.getElementById('sm-slider-choose').addEventListener('click',()=>{const frame=wp.media({title:'Choose slider images',library:{type:'image'},multiple:'add',button:{text:'Use selected images'}});frame.on('open',()=>{const selection=frame.state().get('selection');for(const id of ids())selection.add(wp.media.attachment(id));});frame.on('select',()=>{const selected=frame.state().get('selection').toJSON(),byId=new Map(selected.map(a=>[Number(a.id),a]));const ordered=ids().filter(id=>byId.has(id));for(const a of selected)if(!ordered.includes(Number(a.id)))ordered.push(Number(a.id));list.replaceChildren(...ordered.map(id=>item(byId.get(id))));sync();});frame.open();});
 list.addEventListener('click',e=>{const button=e.target.closest('button'),li=button?.closest('li');if(!li)return;if(button.hasAttribute('data-sm-earlier')&&li.previousElementSibling)list.insertBefore(li,li.previousElementSibling);if(button.hasAttribute('data-sm-later')&&li.nextElementSibling)list.insertBefore(li.nextElementSibling,li);if(button.hasAttribute('data-sm-remove'))li.remove();sync();});
 $(list).sortable({items:'>li',cancel:'button,a,input',update:sync});sync();
 const source=document.getElementById('sm-slider-source');
 function toggle(){
  for(const section of document.querySelectorAll('[data-sm-slider-source]'))section.hidden=section.dataset.smSliderSource!==source.value;
  const get=key=>document.getElementById('sm-slider-'+key),on=key=>!!get(key)?.checked,layout=get('layout')?.value;
  const show=(key,visible)=>{const row=get(key)?.closest('tr');if(row)row.hidden=!visible;};
  const film=layout==='filmstrip',sizing=get('filmstrip_sizing')?.value||'columns',natural=film&&sizing==='natural',wall=film&&sizing!=='columns';
  show('filmstrip_sizing',film);for(const key of ['columns','mobile_columns'])show(key,layout!=='cards'&&!natural);show('height',layout==='columns'||wall);show('wall_width',layout==='columns');show('depth',layout==='cards');show('ratio',!wall);show('fit',!natural&&(wall||get('ratio')?.value!=='auto'));show('image_parallax',true);
  show('image_parallax_invert',get('image_parallax')?.value!=='off');show('image_parallax_amount',get('image_parallax')?.value!=='off');show('speed',on('autoplay'));show('scroll_strength',get('scroll_response')?.value!=='off');
  show('smoothness',on('autoplay')||get('scroll_response')?.value!=='off');show('pause_hover',on('autoplay')||get('scroll_response')?.value!=='off');
  for(const key of ['easing','transition_duration'])show(key,on('navigation')||on('drag'));
 }
 document.addEventListener('change',toggle);toggle();
})(jQuery);
