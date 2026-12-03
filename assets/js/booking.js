/* Reservation wizard: steps, availability, live estimate (PHP stays the final authority) */
(function () {
  'use strict';
  const form = document.getElementById('reserveForm'); if (!form) return;
  const steps = [...form.querySelectorAll('.wizard-step')], pills = [...document.querySelectorAll('[data-pill]')];
  const prev = document.getElementById('prevBtn'), next = document.getElementById('nextBtn');
  let cur = 1, lastEst = null;
  const $ = (s) => form.querySelector(s);
  const draftKey = `az_reservation_draft_${form.dataset.userId}`;
  let draftActive = true;

  function removeDraft() {
    try { localStorage.removeItem(draftKey); }
    catch (e) { console.error('Could not clear the saved reservation draft.', e); }
  }
  if (form.dataset.clearDraft === '1') removeDraft();
  let savedDraft = null;
  let storedDraft = null;
  try { storedDraft = localStorage.getItem(draftKey); }
  catch (e) { console.error('Could not access the saved reservation draft.', e); }
  if (storedDraft) {
    try {
      const parsed = JSON.parse(storedDraft);
      if (parsed && parsed.fields && parsed.selection && parsed.selection.services && parsed.selection.convenience &&
          Number(parsed.step) >= 1 && Number(parsed.step) <= steps.length) savedDraft = parsed;
      else removeDraft();
    } catch (e) {
      console.error('Could not read the saved reservation draft.', e);
      removeDraft();
    }
  }
  // Arriving from "Book this banquet", a package link or the Custom Services builder is an explicit new start
  try {
    const q = new URLSearchParams(location.search);
    if (q.has('banquet') || q.has('package') || sessionStorage.getItem('az_builder')) savedDraft = null;
  } catch (e) { /* ignore */ }

  function persistDraft() {
    if (!draftActive) return;
    const fields = {};
    form.querySelectorAll('input[name], select[name], textarea[name]').forEach((el) => {
      if (el.type === 'hidden' || el.name === 'agree') return;
      if (el.type === 'radio' || el.type === 'checkbox') {
        if (el.checked) {
          if (!Array.isArray(fields[el.name])) fields[el.name] = [];
          fields[el.name].push(el.value);
        }
      } else fields[el.name] = el.value;
    });
    const sel = selection();
    if (!sel.banquet_id) return;
    try {
      localStorage.setItem(draftKey, JSON.stringify({
        step: cur,
        fields,
        selection: { services: sel.services, convenience: sel.convenience }
      }));
    } catch (e) {
      console.error('Could not save the reservation draft.', e);
    }
  }

  function restoreDraft(draft) {
    form.querySelectorAll('input[name], select[name], textarea[name]').forEach((el) => {
      if (el.type === 'hidden' || el.name === 'agree') return;
      const value = draft.fields[el.name];
      if (value === undefined) return;
      if (el.type === 'radio' || el.type === 'checkbox') {
        el.checked = Array.isArray(value) && value.includes(el.value);
      } else el.value = value;
    });
    applyPackage();
    form.querySelectorAll('.svc-check').forEach((el) => {
      const qty = el.closest('.svc-row').querySelector('.svc-qty');
      const selected = draft.selection.services[el.dataset.id];
      el.checked = selected !== undefined && !el.disabled;
      if (qty && selected !== undefined) qty.value = selected;
    });
    form.querySelectorAll('.conv-check').forEach((el) => {
      const qty = el.closest('.svc-row').querySelector('.conv-qty');
      const selected = draft.selection.convenience[el.dataset.id];
      el.checked = selected !== undefined;
      if (qty && selected !== undefined) qty.value = selected;
    });
    if (draft.fields.end !== undefined) endTouched = true;   // keep the end time the customer saved
    capHint();
    draftActive = true;
    show(Number(draft.step));
    refresh();
  }

  // "Start new" (top right): throw the saved draft away and begin again from step 1
  const startNew = document.getElementById('startNewBtn');
  if (startNew) startNew.addEventListener('click', () => {
    draftActive = false;
    removeDraft();
    window.location.href = window.location.pathname;
  });

  function show(n) {
    cur = n;
    steps.forEach((s) => s.classList.toggle('d-none', Number(s.dataset.step) !== n));
    pills.forEach((p) => { const i = Number(p.dataset.pill); p.classList.toggle('active', i === n); p.classList.toggle('done', i < n); });
    prev.style.visibility = n === 1 ? 'hidden' : 'visible';
    next.style.display = n === steps.length ? 'none' : '';
    if (n >= 6) refresh(true);
    persistDraft();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function selection() {
    const services = {}, convenience = {};
    form.querySelectorAll('.svc-check:checked:not(:disabled)').forEach((c) => {
      const row = c.closest('.svc-row'), q = row.querySelector('.svc-qty');
      services[c.dataset.id] = q ? Math.max(1, parseInt(q.value || '1', 10)) : 1;
    });
    form.querySelectorAll('.conv-check:checked').forEach((c) => {
      const q = c.closest('.svc-row').querySelector('.conv-qty'); convenience[c.dataset.id] = Math.max(1, parseInt(q.value || '1', 10));
    });
    const bq = form.querySelector('input[name=banquet_id]:checked'), pk = form.querySelector('input[name=package_id]:checked');
    return { banquet_id: bq ? bq.value : 0, guests: $('#guests').value, event_date: $('#event_date').value, start: $('#start').value, end: $('#end').value,
             package_id: pk ? pk.value : 0, services, convenience };
  }

  function applyPackage() {
    const pk = form.querySelector('input[name=package_id]:checked');
    const ids = pk && pk.dataset.services ? pk.dataset.services.split(',') : [];
    const all = [...form.querySelectorAll('.svc-check')];
    all.forEach((c) => {
      const inc = ids.includes(c.dataset.id), row = c.closest('.svc-row');
      if (inc) { c.checked = true; c.disabled = true; row.classList.add('included'); } else { if (c.disabled) c.checked = false; c.disabled = false; row.classList.remove('included'); }
    });
    lockSingleGroups(all);
  }

  // "Choose one" categories: when the package already includes an option from the group, the other options are locked
  function lockSingleGroups(all) {
    const locked = new Set(all.filter((c) => c.dataset.group && c.classList.contains('svc-check') && c.closest('.svc-row').classList.contains('included')).map((c) => c.dataset.group));
    all.forEach((c) => {
      if (!c.dataset.group || !locked.has(c.dataset.group) || c.closest('.svc-row').classList.contains('included')) return;
      c.checked = false; c.disabled = true; c.closest('.svc-row').classList.add('group-locked');
    });
    all.forEach((c) => { if (!c.disabled || c.closest('.svc-row').classList.contains('included')) c.closest('.svc-row').classList.remove('group-locked'); });
  }

  // choosing an option in a "choose one" category un-ticks the others in the same category
  form.addEventListener('change', (ev) => {
    const t = ev.target;
    if (!t.matches || !t.matches('.svc-check[data-group]') || !t.checked) return;
    form.querySelectorAll('.svc-check[data-group="' + t.dataset.group + '"]').forEach((c) => { if (c !== t && !c.disabled) c.checked = false; });
  });

  const refresh = AZ.debounce(async function (immediate) {
    const sel = selection();
    if (!sel.banquet_id) return;
    const est = await AZ.api('estimate', sel);
    lastEst = est;
    const box = document.getElementById('costBox'); AZ.renderCost(est, box);
    if (est.availability) {
      const a = document.getElementById('availBox');
      a.innerHTML = '<span class="' + (est.availability.available ? 'text-success' : 'text-danger') + '"><i class="bi ' + (est.availability.available ? 'bi-check-circle' : 'bi-x-circle') + '"></i> ' + AZ.esc(est.availability.message) + '</span>';
    }
    if (cur >= 6) AZ.renderCost(est, document.getElementById('costReview'));
    if (cur === 7) {
      document.getElementById('finalSummary').innerHTML = `<div class="row small"><div class="col-sm-6"><strong>${AZ.esc(est.banquet ? est.banquet.name : '')}</strong><br>${AZ.esc(sel.event_date)} &middot; ${AZ.esc(sel.start)}-${AZ.esc(sel.end)}<br>${AZ.esc(sel.guests)} guests</div><div class="col-sm-6 text-sm-end">Estimated total<br><strong class="fs-5">${AZ.money(est.total)}</strong></div></div>`;
    }
  }, 350);

  // Event types: the list only offers what the chosen banquet is available for
  const typeMap = (() => { try { return JSON.parse(form.dataset.eventTypes || '{}'); } catch (e) { return {}; } })();
  function syncEventTypes() {
    const r = form.querySelector('input[name=banquet_id]:checked'), sel = document.getElementById('category_id'), hint = document.getElementById('typeHint');
    if (!sel) return;
    const allowed = r && typeMap[r.value] ? typeMap[r.value].map(String) : null;   // null: no banquet chosen yet
    [...sel.options].forEach((o) => { if (!o.value) return; const ok = !allowed || allowed.includes(o.value); o.disabled = !ok; o.hidden = !ok; });
    if (sel.value && !(allowed === null || allowed.includes(sel.value))) sel.value = '';       // an earlier choice this banquet does not offer
    if (allowed && allowed.length === 1 && !sel.value) sel.value = allowed[0];                   // only one possible type: pick it
  }

  function capHint() {
    const r = form.querySelector('input[name=banquet_id]:checked'); const h = document.getElementById('capHint');
    h.textContent = r ? `Capacity ${r.dataset.capacity}${Number(r.dataset.min) > 1 ? ', minimum ' + r.dataset.min : ''} guests` : '';
    syncEventTypes();   // runs on load, on draft restore and whenever the banquet changes
  }

  // Default event length: the end time follows the start time (start + default hours) until the customer picks an end time
  const defaultHours = Number(form.dataset.defaultHours) || 4, startEl = $('#start'), endEl = $('#end');
  const toMin = (t) => { const p = String(t || '').split(':'); return p.length >= 2 ? Number(p[0]) * 60 + Number(p[1]) : NaN; };
  let endTouched = !(toMin(endEl.value) - toMin(startEl.value) === defaultHours * 60);   // a different length was already chosen / saved
  endEl.addEventListener('input', () => { if (!endEl.dataset.auto) endTouched = true; });
  startEl.addEventListener('change', () => {
    const s = toMin(startEl.value); if (endTouched || isNaN(s)) return;
    const e = Math.min(s + defaultHours * 60, 23 * 60 + 59);                                   // events finish on the same day
    endEl.dataset.auto = '1'; endEl.value = String(Math.floor(e / 60)).padStart(2, '0') + ':' + String(e % 60).padStart(2, '0');
    endEl.dispatchEvent(new Event('input', { bubbles: true })); delete endEl.dataset.auto;
  });

  async function validStep(n) {
    if (n === 1 && !form.querySelector('input[name=banquet_id]:checked')) { Swal.fire({ icon: 'info', title: 'Select a banquet', confirmButtonColor: '#4b1d8f' }); return false; }
    const ids = { 2: ['#category_id', '#event_date', '#start', '#end', '#guests'], 3: ['#customer_name', '#customer_phone', '#customer_email'] }[n] || [];
    for (const s of ids) { const el = $(s); if (!el.checkValidity()) { el.reportValidity(); return false; } }
    if (n === 2) {
      const r = form.querySelector('input[name=banquet_id]:checked');
      if (Number($('#guests').value) > Number(r.dataset.capacity)) { $('#guests').setCustomValidity('Exceeds capacity'); Swal.fire({ icon: 'warning', title: 'Over capacity', text: `This banquet holds ${r.dataset.capacity} guests. Reduce guests or choose a larger hall.`, confirmButtonColor: '#4b1d8f' }); $('#guests').setCustomValidity(''); return false; }
      if (Number($('#guests').value) < Number(r.dataset.min)) { Swal.fire({ icon: 'warning', title: 'Below minimum', text: `This banquet requires at least ${r.dataset.min} guests.`, confirmButtonColor: '#4b1d8f' }); return false; }
      if ($('#end').value <= $('#start').value) { Swal.fire({ icon: 'warning', title: 'Check times', text: 'End time must be after start time.', confirmButtonColor: '#4b1d8f' }); return false; }
      const a = await AZ.api('availability', { banquet_id: r.value, event_date: $('#event_date').value, start: $('#start').value, end: $('#end').value });
      if (!a.ok || !a.available) { Swal.fire({ icon: 'error', title: 'Not available', text: a.error || a.message, confirmButtonColor: '#4b1d8f' }); return false; }
    }
    return true;
  }

  next.addEventListener('click', async () => { if (await validStep(cur)) show(Math.min(steps.length, cur + 1)); });
  prev.addEventListener('click', () => show(Math.max(1, cur - 1)));
  form.addEventListener('change', (e) => { if (e.target.matches('.pkg')) applyPackage(); if (e.target.name === 'banquet_id') capHint(); refresh(); persistDraft(); });
  form.addEventListener('input', (e) => { if (e.target.matches('.svc-qty, .conv-qty, #guests, #start, #end, #event_date')) refresh(); });
  form.addEventListener('input', persistDraft);

  form.addEventListener('submit', (ev) => {
    const hid = document.getElementById('hiddenSel'); hid.innerHTML = '';
    const sel = selection();
    Object.entries(sel.services).forEach(([id, q]) => hid.insertAdjacentHTML('beforeend', `<input type="hidden" name="svc[${id}]" value="${q}">`));
    Object.entries(sel.convenience).forEach(([id, q]) => hid.insertAdjacentHTML('beforeend', `<input type="hidden" name="conv[${id}]" value="${q}">`));
    persistDraft();
    if (!$('#agree').checked) { ev.preventDefault(); $('#agree').reportValidity(); }
  });

  // Values handed over from the Custom Service Builder
  try {
    const b = JSON.parse(sessionStorage.getItem('az_builder') || 'null');
    if (b) {
      Object.keys(b.services || {}).forEach((id) => { const c = form.querySelector(`.svc-check[data-id="${id}"]`); if (c) { c.checked = true; const q = c.closest('.svc-row').querySelector('.svc-qty'); if (q) q.value = b.services[id]; } });
      if (b.guests && !$('#guests').value) $('#guests').value = b.guests;
      sessionStorage.removeItem('az_builder');
    }
  } catch (e) { /* ignore */ }

  applyPackage(); capHint();
  if (savedDraft) restoreDraft(savedDraft);   // reopen exactly where the customer left off
  else show(form.querySelector('input[name=banquet_id]:checked') && new URLSearchParams(location.search).get('banquet') ? 2 : 1);
  refresh();
})();
