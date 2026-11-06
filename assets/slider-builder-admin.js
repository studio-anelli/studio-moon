/* Conditional visibility only; WPBakery keeps the native controls and stores all values. */
(($)=>{
 let pending=false;
 function update(){pending=false;
  for(const marker of document.querySelectorAll('.sm-slider-builder-label')){
   const panel=marker.closest('#vc_ui-panel-edit-element,.vc_ui-panel-window,.vc_edit_form_elements');if(!panel)continue;
   const field=key=>panel.querySelector('[name="'+key+'"]'),value=key=>field(key)?.value||'',on=key=>['1','yes','true','on'].includes(value(key));
   const saved=Number(value('id'))>0,continuous=on('autoplay')||['gentle','dynamic'].includes(value('scroll_response'));
   const film=value('layout')==='filmstrip',sizing=value('filmstrip_sizing')||'columns',natural=film&&sizing==='natural',wall=film&&sizing!=='columns';
   const rules={height:value('layout')==='columns'||wall,columns:value('layout')!=='cards'&&!natural,mobile_columns:value('layout')!=='cards'&&!natural,ratio:!wall,fit:!natural&&(wall||value('ratio')!=='auto'),image_parallax:true,image_parallax_invert:['horizontal','vertical'].includes(value('image_parallax')),image_parallax_amount:['horizontal','vertical'].includes(value('image_parallax')),smoothness:continuous,pause_hover:continuous,easing:on('navigation')||on('drag'),transition_duration:on('navigation')||on('drag')};
   for(const input of panel.querySelectorAll('.wpb_vc_param_value')){
    const key=input.name,row=input.closest('.vc_shortcode-param');if(!row||!key||key==='id')continue;
    const visible=!saved&&(rules[key]??true);
    if(!visible&&!row.hasAttribute('data-sm-conditional-hidden')){row.dataset.smConditionalHidden=row.style.display;row.style.display='none';}
    else if(visible&&row.hasAttribute('data-sm-conditional-hidden')){row.style.display=row.dataset.smConditionalHidden;row.removeAttribute('data-sm-conditional-hidden');}
   }
  }
  for(const marker of document.querySelectorAll('.sm-hero-builder-marker')){
   const panel=marker.closest('#vc_ui-panel-edit-element,.vc_ui-panel-window,.vc_edit_form_elements');if(!panel)continue;
   const enabled=panel.querySelector('[name="sm_hero"]')?.value==='yes',tone=panel.querySelector('[name="sm_hero_contrast"]')?.value,row=panel.querySelector('[name="sm_hero_tint"]')?.closest('.vc_shortcode-param');
   for(const key of ['sm_hero_hold','sm_hero_fade']){const target=panel.querySelector('[name="'+key+'"]')?.closest('.vc_shortcode-param');if(!target)continue;const visible=enabled&&panel.querySelector('[name="sm_hero_sequence"]')?.value==='cycle';if(!visible&&!target.hasAttribute('data-sm-conditional-hidden')){target.dataset.smConditionalHidden=target.style.display;target.style.display='none';}else if(visible&&target.hasAttribute('data-sm-conditional-hidden')){target.style.display=target.dataset.smConditionalHidden;target.removeAttribute('data-sm-conditional-hidden');}}
   if(row){const visible=enabled&&['light','dark'].includes(tone);if(!visible&&!row.hasAttribute('data-sm-conditional-hidden')){row.dataset.smConditionalHidden=row.style.display;row.style.display='none';}else if(visible&&row.hasAttribute('data-sm-conditional-hidden')){row.style.display=row.dataset.smConditionalHidden;row.removeAttribute('data-sm-conditional-hidden');}}
  }
 }
 function schedule(){if(!pending){pending=true;setTimeout(update,0);}}
 document.addEventListener('change',schedule);document.addEventListener('input',schedule);$(document).on('vcPanel.shown',schedule);
 const observer=new MutationObserver(schedule);observer.observe(document.body,{childList:true,subtree:true});schedule();
})(jQuery);
