(function () {
  const btn = document.getElementById('avBtn'); if (!btn) return;
  btn.addEventListener('click', async () => {
    const out = document.getElementById('avResult');
    const d = document.getElementById('avDate').value, s = document.getElementById('avStart').value, e = document.getElementById('avEnd').value;
    if (!d || !s || !e) { out.innerHTML = '<span class="text-danger">Choose a date, start and end time.</span>'; return; }
    out.textContent = 'Checking...';
    const r = await AZ.api('availability', { banquet_id: window.AZ_BANQUET_ID, event_date: d, start: s, end: e });
    if (!r.ok) out.innerHTML = '<span class="text-danger">' + AZ.esc(r.error) + '</span>';
    else out.innerHTML = '<span class="' + (r.available ? 'text-success' : 'text-danger') + '"><i class="bi ' + (r.available ? 'bi-check-circle' : 'bi-x-circle') + '"></i> ' + AZ.esc(r.message) + '</span>';
  });
})();
