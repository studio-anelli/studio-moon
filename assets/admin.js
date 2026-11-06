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
