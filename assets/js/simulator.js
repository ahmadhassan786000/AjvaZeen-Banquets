/* Event Change Impact Simulator - compares plan A (current) with plan B (what-if) */
(function () {
  'use strict';
  const form = document.getElementById('simForm'); if (!form) return;
  const out = document.getElementById('simResult');
  const bsel = document.getElementById('banquet_id'), fixed = document.getElementById('banquet_fixed');

  function collect(p) {
    const g = (n) => form.elements[p + '_' + n].value;
    const services = {};
    form.querySelectorAll(`input[name^="${p}_svc["]`).forEach((c) => {
      if (!c.checked) return; const id = c.name.match(/\[(\d+)\]/)[1];
      const q = form.elements[`${p}_qty[${id}]`]; services[id] = q ? Math.max(1, parseInt(q.value || '1', 10)) : 1;
    });
    return { banquet_id: fixed ? fixed.value : bsel.value, guests: g('guests'), event_date: g('date'), start: g('start'), end: g('end'), package_id: g('package'), services };
  }
  // "Choose one" categories: ticking an option un-ticks the others of that category in the same plan (current / what-if)
  form.addEventListener('change', (ev) => {
    const t = ev.target;
    if (!t.matches || !t.matches('input[type=checkbox][data-group]') || !t.checked) return;
    const p = t.name.split('_')[0];
    form.querySelectorAll(`input[name^="${p}_svc["][data-group="${t.dataset.group}"]`).forEach((c) => { if (c !== t) c.checked = false; });
  }, true);
  const row = (l, a, b, cls) => `<tr class="${cls || ''}"><td>${l}</td><td class="text-end">${a}</td><td class="text-end">${b}</td></tr>`;

  const run = AZ.debounce(async () => {
    const bid = fixed ? fixed.value : bsel.value;
    if (!bid || !form.elements.b_guests.value) { out.innerHTML = '<p class="text-muted small mb-0">Select a banquet and enter guests, date and times.</p>'; return; }
    out.innerHTML = '<div class="text-muted small">Calculating...</div>';
    const r = await AZ.api('simulate', { a: collect('a'), b: collect('b'), booking_id: document.getElementById('booking_id').value || 0 });
    if (!r.ok) { out.innerHTML = '<div class="alert alert-danger">' + AZ.esc(r.error || 'Could not calculate.') + '</div>'; return; }
    const A = r.a, B = r.b; let h = '';
    (B.errors || []).forEach((m) => h += `<div class="alert alert-danger py-2 small">${AZ.esc(m)}</div>`);
    (B.warnings || []).forEach((m) => h += `<div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle"></i> ${AZ.esc(m)}</div>`);
    if (B.total !== undefined) {
      const diff = r.difference, cls = diff > 0 ? 'text-danger' : (diff < 0 ? 'text-success' : '');
      h += '<table class="table table-sm"><thead><tr><th></th><th class="text-end">Original</th><th class="text-end">Updated</th></tr></thead><tbody>';
      h += row('Guests', A.guests || '-', B.guests);
      h += row('Estimated cost' + (r.original_source === 'booking' ? ' <small class="text-muted">(booking)</small>' : ''), AZ.money(r.original_total), '<strong>' + AZ.money(B.total) + '</strong>');
      h += row(diff >= 0 ? 'Additional cost' : 'Savings', '', `<strong class="${cls}">${diff >= 0 ? '+' : '-'} ${AZ.money(Math.abs(diff))}</strong>`);
      h += '</tbody></table>';
      h += `<div class="cost-row"><span>Banquet capacity</span><span>${B.capacity_ok ? '<span class="text-success">Within capacity (' + B.capacity_free + ' spare)</span>' : '<span class="text-danger">Exceeded by ' + B.capacity_over + ' guests</span>'}</span></div>`;
      // service requirement changes
      const aN = {}, bN = {}; (A.lines || []).forEach((l) => aN[l.service_id] = l); (B.lines || []).forEach((l) => bN[l.service_id] = l);
      const added = Object.keys(bN).filter((k) => !aN[k]).map((k) => bN[k].name), removed = Object.keys(aN).filter((k) => !bN[k]).map((k) => aN[k].name);
      const changed = Object.keys(bN).filter((k) => aN[k] && aN[k].qty !== bN[k].qty).map((k) => `${bN[k].name} (${aN[k].qty} → ${bN[k].qty})`);
      h += '<div class="mt-2 small"><strong>Service requirement changes</strong>';
      h += (added.length || removed.length || changed.length) ? '<ul class="mb-1">' + added.map((n) => '<li class="text-success">Added: ' + AZ.esc(n) + '</li>').join('') + removed.map((n) => '<li class="text-danger">Removed: ' + AZ.esc(n) + '</li>').join('') + changed.map((n) => '<li>Changed: ' + AZ.esc(n) + '</li>').join('') + '</ul>' : '<div class="text-muted">No service changes.</div>';
      h += '</div>';
      if (B.package_charge !== A.package_charge) h += `<div class="cost-row"><span>Package charge</span><span>${AZ.money(A.package_charge)} → ${AZ.money(B.package_charge)}</span></div>`;
      if (B.extra_hour_charge !== A.extra_hour_charge) h += `<div class="cost-row"><span>Extra-hour charge</span><span>${AZ.money(A.extra_hour_charge)} → ${AZ.money(B.extra_hour_charge)}</span></div>`;
      if (r.availability) h += `<div class="cost-row"><span>Availability</span><span class="${r.availability.available ? 'text-success' : 'text-danger'}">${AZ.esc(r.availability.message)}</span></div>`;
      if (r.weather) {
        if (r.weather.status === 'ok') h += `<div class="mt-2 p-2 rounded risk-${r.weather.risk.level}"><strong>Weather risk: ${r.weather.risk.level.charAt(0).toUpperCase() + r.weather.risk.level.slice(1)}</strong><div class="small">${AZ.esc(r.weather.conditions)}, ${r.weather.temp_min}-${r.weather.temp_max}°C, rain ${r.weather.pop_percent}%</div></div>`;
        else h += `<div class="small text-muted mt-2"><i class="bi bi-cloud-slash"></i> Weather: ${AZ.esc(r.weather.message)}</div>`;
      }
      h += '<div class="small text-muted mt-2">All amounts are estimates. Confirmed pricing is fixed by the admin.</div>';
    }
    out.innerHTML = h;
  }, 450);

  form.addEventListener('input', run); form.addEventListener('change', run);
  run();
})();
