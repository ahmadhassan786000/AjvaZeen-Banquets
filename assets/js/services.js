/* Custom Service Builder */
(function () {
  'use strict';
  const checks = [...document.querySelectorAll('.b-check')]; if (!checks.length) return;
  const guests = document.getElementById('bGuests'), list = document.getElementById('bList'), cost = document.getElementById('bCost'), use = document.getElementById('bUse');
  const names = {}; checks.forEach((c) => names[c.dataset.id] = c.closest('.svc-row').querySelector('strong').textContent);
  const sel = () => { const s = {}; checks.forEach((c) => { if (c.checked) { const q = c.closest('.svc-row').querySelector('.b-qty'); s[c.dataset.id] = q ? Math.max(1, parseInt(q.value || '1', 10)) : 1; } }); return s; };

  const run = AZ.debounce(async () => {
    const s = sel(), ids = Object.keys(s);
    use.disabled = ids.length === 0;
    list.innerHTML = ids.map((id) => `<div class="d-flex justify-content-between align-items-center border-bottom py-1"><span>${AZ.esc(names[id])}${s[id] > 1 ? ' &times; ' + s[id] : ''}</span><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove="${id}" aria-label="Remove ${AZ.esc(names[id])}"><i class="bi bi-x-circle"></i></button></div>`).join('');
    if (!ids.length) { cost.innerHTML = '<p class="text-muted small mb-0">Select services to build your package.</p>'; return; }
    const est = await AZ.api('estimate', { services_only: 1, guests: guests.value || 1, services: s });
    AZ.renderCost(est, cost, { servicesOnly: true });
  }, 250);

  document.addEventListener('change', (e) => {
    const t = e.target;
    if (t.matches('.b-check[data-group]') && t.checked) checks.forEach((c) => { if (c !== t && c.dataset.group === t.dataset.group) c.checked = false; });   // "choose one" category
    if (t.matches('.b-check, #bGuests')) run();
  });
  document.addEventListener('input', (e) => { if (e.target.matches('.b-qty, #bGuests')) run(); });
  list.addEventListener('click', (e) => { const b = e.target.closest('[data-remove]'); if (!b) return; document.getElementById('b' + b.dataset.remove).checked = false; run(); });
  document.getElementById('bClear').addEventListener('click', () => { checks.forEach((c) => c.checked = false); run(); });
  use.addEventListener('click', () => { sessionStorage.setItem('az_builder', JSON.stringify({ services: sel(), guests: guests.value })); window.location = AZ.url('customer/reserve'); });
  run();
})();
