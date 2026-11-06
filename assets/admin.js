(() => {
  const button = document.getElementById('sm-prepare');
  if (!button || !window.SMAtmosphereAdmin) return;
  const status = document.getElementById('sm-prepare-status');
  button.addEventListener('click', async () => {
    button.disabled = true;
    let offset = 0, prepared = 0, skipped = 0;
    try {
      for (;;) {
        status.textContent = `Preparing images… ${offset} checked.`;
        const body = new URLSearchParams({action:'sm_prepare_palettes', nonce:SMAtmosphereAdmin.nonce, offset:String(offset)});
        const response = await fetch(SMAtmosphereAdmin.ajaxUrl, {method:'POST', credentials:'same-origin', body});
        if (!response.ok) throw new Error('The request failed. Please try again.');
        const result = await response.json();
        if (!result.success) throw new Error(result.data?.message || 'The request could not finish.');
        const data = result.data; prepared += data.prepared; skipped += data.skipped; offset = data.offset;
        if (data.done) break;
      }
      status.textContent = `Done. ${prepared} images ready; ${skipped} skipped (small, unsupported or unavailable).`;
    } catch (error) { status.textContent = error.message; }
    finally { button.disabled = false; }
  });
})();

(() => {
  if (!window.SMAtmosphereAdmin) return;
  for (const picker of document.querySelectorAll('[data-sm-picker]')) {
    const key=picker.dataset.smPicker, selected=picker.querySelector('[data-sm-selected]'), results=picker.querySelector('[data-sm-results]');
    const search=picker.querySelector('[data-sm-search]'), type=picker.querySelector('[data-sm-search-type]'), button=picker.querySelector('[data-sm-search-button]'), status=picker.querySelector('[data-sm-search-status]');
    const checked=id=>!!selected.querySelector(`input[value="${Number(id)}"]:checked`);
    function sync(){for(const input of results.querySelectorAll('input[data-sm-result-id]'))input.checked=checked(input.dataset.smResultId);}
    selected.addEventListener('change',sync);
    function choose(item,on){let input=selected.querySelector(`input[value="${Number(item.id)}"]`);if(input){input.checked=on;sync();return;}if(!on)return;const label=document.createElement('label');label.dataset.smSelectedId=item.id;input=document.createElement('input');input.type='checkbox';input.name=`sm_atmosphere_settings[${key}][]`;input.value=String(item.id);input.checked=true;label.append(input,document.createTextNode(' '+item.label));selected.append(label,document.createElement('br'));sync();}
    async function find(){button.disabled=true;results.replaceChildren();status.textContent='Searching…';try{const body=new URLSearchParams({action:'sm_search_content',nonce:SMAtmosphereAdmin.searchNonce,post_type:type.value,search:search.value});const response=await fetch(SMAtmosphereAdmin.ajaxUrl,{method:'POST',credentials:'same-origin',body});if(!response.ok)throw Error('Search could not finish. Please try again.');const result=await response.json();if(!result.success)throw Error(result.data?.message||'Search failed.');for(const item of result.data.items){const label=document.createElement('label'),input=document.createElement('input');input.type='checkbox';input.dataset.smResultId=item.id;input.checked=checked(item.id);input.addEventListener('change',()=>choose(item,input.checked));label.append(input,document.createTextNode(' '+item.label));results.append(label,document.createElement('br'));}status.textContent=result.data.total>30?`Showing 30 of ${result.data.total} items. Refine your search to find another item.`:`${result.data.total} items found.`;}catch(error){status.textContent=error.message;}finally{button.disabled=false;}}
    button.addEventListener('click',find);type.addEventListener('change',find);search.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();find();}});
  }
})();

(() => {
  const form=document.getElementById('sm-settings-form');if(!form)return;
  const allowed=['atmosphere/content','atmosphere/settings','parallax/settings','scroll/settings','sliders/manage'];
  const legacy={'content/pages':'atmosphere/content','content/types':'atmosphere/content','content/archives':'atmosphere/content','content/exclusions':'atmosphere/content','settings/reveal':'atmosphere/settings','settings/appearance':'atmosphere/settings','settings/media':'atmosphere/settings','settings/parallax':'parallax/settings','settings/scroll':'scroll/settings'};
  const key='studio-moon-settings-tab';
  function normalize(value){return legacy[value]||value;}
  function current(){let value=normalize(location.hash.slice(1));if(!allowed.includes(value)){try{value=normalize(sessionStorage.getItem(key));}catch{}}return allowed.includes(value)?value:'atmosphere/content';}
  function activate(route){route=normalize(route);if(!allowed.includes(route))route='atmosphere/content';const group=route.split('/')[0];for(const link of document.querySelectorAll('[data-sm-main]')){const active=link.dataset.smMain===group;link.classList.toggle('nav-tab-active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');}for(const nav of document.querySelectorAll('[data-sm-subnav]'))nav.hidden=nav.dataset.smSubnav!==group;for(const link of document.querySelectorAll('[data-sm-route]')){const active=link.dataset.smRoute===route;link.classList.toggle('current',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');}for(const panel of form.querySelectorAll('[data-sm-panel]'))panel.hidden=panel.dataset.smPanel!==route;form.querySelector('p.submit').hidden=route==='sliders/manage';try{sessionStorage.setItem(key,route);}catch{}}
  for(const link of document.querySelectorAll('[data-sm-main],[data-sm-route]'))link.addEventListener('click',event=>{event.preventDefault();const route=normalize(link.getAttribute('href').slice(1));history.replaceState(null,'','#'+route);activate(route);});
  window.addEventListener('hashchange',()=>activate(current()));activate(current());
})();
