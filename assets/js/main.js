/* AjwaZeen - shared JS helpers */
(function () {
  'use strict';
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  window.AZ = window.AZ || {};
  AZ.url = (p) => (AZ.base || '') + '/' + String(p).replace(/^\//, '');
  AZ.money = (n) => 'Rs. ' + Math.round(Number(n) || 0).toLocaleString('en-US');
  AZ.esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  AZ.debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  // JSON request helper (always sends the CSRF token)
  AZ.api = async function (name, data, method) {
    method = method || (data ? 'POST' : 'GET');
    const opts = { method, headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' };
    let url = AZ.url('api/' + name);
    if (method === 'POST') { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(data || {}); }
    else if (data) { url += '?' + new URLSearchParams(data).toString(); }
    try {
      const res = await fetch(url, opts);
      return await res.json();
    } catch (e) { return { ok: false, error: 'Network error. Please try again.' }; }
  };

  // Cost breakdown renderer used by the reservation form and builder
  AZ.renderCost = function (est, el, opts) {
    opts = opts || {};
    if (!est) { el.innerHTML = ''; return; }
    let h = '';
    const row = (l, v, cls) => `<div class="cost-row ${cls || ''}"><span>${l}</span><span>${v}</span></div>`;
    (est.errors || []).forEach((m) => h += `<div class="alert alert-danger py-2 small mb-2">${AZ.esc(m)}</div>`);
    (est.warnings || []).forEach((m) => h += `<div class="alert alert-warning py-2 small mb-2"><i class="bi bi-exclamation-triangle"></i> ${AZ.esc(m)}</div>`);
    if (est.banquet_total !== undefined && !opts.servicesOnly) {
      h += row('Banquet charge', AZ.money(est.banquet_charge));
      if (est.extra_hour_charge > 0) h += row(`Extra hours (${est.extra_hours} h beyond ${est.included_hours} h)`, AZ.money(est.extra_hour_charge));
      if (est.weekend_surcharge > 0) h += row('Weekend surcharge', AZ.money(est.weekend_surcharge));
    }
    if (est.package) h += row('Package: ' + AZ.esc(est.package.name), AZ.money(est.package_charge));
    (est.lines || []).forEach((l) => {
      if (l.source === 'package') h += row('&nbsp;&nbsp;<small class="text-muted">Included: ' + AZ.esc(l.name) + '</small>', '<small class="text-muted">included</small>', 'muted');
      else h += row(AZ.esc(l.name) + (l.qty > 1 ? ` <small class="text-muted">&times; ${l.qty}</small>` : ''), AZ.money(l.line_total));
    });
    if (est.discount_amount > 0) h += row(`Bulk discount (${est.discount_percent}%)`, '- ' + AZ.money(est.discount_amount), 'text-success');
    (est.convenience_lines || []).forEach((l) => {
      h += row(AZ.esc(l.name) + (l.qty > 1 ? ` <small class="text-muted">&times; ${l.qty}</small>` : ''), l.quotation ? '<small class="text-muted">Quotation required</small>' : AZ.money(l.line_total));
    });
    h += row('Estimated total', AZ.money(est.total), 'total');
    if (!opts.servicesOnly) h += row('Advance required (' + est.advance_percent + '%)', AZ.money(est.advance_required), 'muted');
    h += '<div class="small text-muted mt-2">Estimated cost. The final amount becomes binding only when the admin confirms the booking.' + (est.quotations_pending ? ' Quotation-based services are not included until quoted.' : '') + '</div>';
    el.innerHTML = h;
  };

  // Confirm dialogs (SweetAlert2) for buttons / links / forms with data-confirm
  function ask(msg, ok) {
    if (window.Swal) {
      Swal.fire({ title: 'Are you sure?', text: msg, icon: 'question', showCancelButton: true, confirmButtonColor: '#4b1d8f', cancelButtonColor: '#6b6785', confirmButtonText: 'Yes, continue' })
        .then((r) => r.isConfirmed && ok());
    } else if (window.confirm(msg)) ok();
  }
  document.addEventListener('click', (ev) => {
    const el = ev.target.closest('button[data-confirm], a[data-confirm], input[type=submit][data-confirm]');
    if (!el || el._ok) return;
    ev.preventDefault();
    ask(el.getAttribute('data-confirm'), () => {
      el._ok = true;
      if (el.tagName === 'A') window.location = el.href;
      else if (el.form) el.form.requestSubmit(el);
    });
  });
  document.addEventListener('submit', (ev) => {
    const f = ev.target;
    if (f.matches && f.matches('form[data-confirm]') && !f._ok) {
      ev.preventDefault();
      ask(f.getAttribute('data-confirm'), () => { f._ok = true; f.submit(); });
    }
  });

  // Flash messages stay on one line; if a message is wider than the screen it wraps instead of being cut off
  document.querySelectorAll('.flash-stack .alert').forEach((el) => {
    const t = el.querySelector('.flash-text');
    if (t && el.scrollWidth > el.clientWidth + 1) el.classList.add('flash-wrap');
  });

  // Flash messages (success / error / warning) disappear after 5 seconds
  document.querySelectorAll('.alert-dismissible').forEach((el) => {
    setTimeout(() => {
      if (!el.isConnected) return;
      if (window.bootstrap && bootstrap.Alert) bootstrap.Alert.getOrCreateInstance(el).close();
      else el.remove();
    }, 5000);
  });

  // After an action (form POST -> redirect back to the same page) return to the same scroll position, immediately.
  // The message itself floats on screen (see .flash-stack) and disappears by itself without moving the page.
  (function () {
    const KEY = 'az_scroll';
    let y = window.scrollY, touched = false;
    window.addEventListener('scroll', () => { if (!document.body.classList.contains('swal2-shown')) y = window.scrollY; }, { passive: true });
    ['wheel', 'touchstart', 'keydown'].forEach((ev) => window.addEventListener(ev, () => { touched = true; }, { passive: true, once: true }));
    document.addEventListener('submit', (e) => {
      const f = e.target;
      if (!f || f.tagName !== 'FORM' || String(f.method).toLowerCase() !== 'post' || f.hasAttribute('data-no-scroll-restore')) return;
      try { sessionStorage.setItem(KEY, JSON.stringify({ p: location.pathname, y: y, t: Date.now() })); } catch (err) {}
    });
    let saved = null;
    try { saved = JSON.parse(sessionStorage.getItem(KEY) || 'null'); sessionStorage.removeItem(KEY); } catch (err) {}
    if (saved && saved.p === location.pathname && saved.y > 0 && Date.now() - saved.t < 30000) {
      const go = () => { if (!touched) window.scrollTo(0, saved.y); };
      go();                                                    // right now, before anything is painted further down
      document.addEventListener('DOMContentLoaded', go);
      window.addEventListener('load', go);                     // fonts / images can change the page height
      setTimeout(go, 200);
    }
  })();

  // Mobile sidebar
  const sideToggle = document.getElementById('sideToggle'), sideNav = document.getElementById('sideNav');
  if (sideToggle && sideNav) {
    sideToggle.addEventListener('click', () => sideNav.classList.toggle('open'));
    document.addEventListener('click', (e) => { if (sideNav.classList.contains('open') && !sideNav.contains(e.target) && !sideToggle.contains(e.target)) sideNav.classList.remove('open'); });
  }

  // Notification bell (customer & admin)
  const bell = document.getElementById('notifCount'), list = document.getElementById('notifList');
  async function loadNotifs() {
    if (!bell) return;
    const r = await AZ.api('notifications', null, 'GET');
    if (!r || !r.ok) return;
    bell.textContent = r.unread > 99 ? '99+' : r.unread; bell.hidden = r.unread < 1;
    document.querySelectorAll('.notif-count-m').forEach((m) => { m.textContent = r.unread > 99 ? '99+' : r.unread; m.hidden = r.unread < 1; });
    list.innerHTML = r.items.length ? r.items.map((n) =>
      `<a class="notif-item ${n.is_read == 0 ? 'unread' : ''}" href="${AZ.esc(n.link ? AZ.url(n.link) : '#')}" data-id="${n.id}"><strong class="small">${AZ.esc(n.title)}</strong><div class="small">${AZ.esc(n.message)}</div><small>${AZ.esc(n.ago)}</small></a>`).join('')
      : '<div class="p-3 text-muted small">You have no notifications yet.</div>';
  }
  if (bell) {
    loadNotifs(); setInterval(loadNotifs, 30000);
    list.addEventListener('click', async (e) => {
      const a = e.target.closest('.notif-item'); if (!a) return;
      e.preventDefault(); await AZ.api('notifications-read', { id: a.dataset.id }); window.location = a.getAttribute('href') === '#' ? window.location.href : a.href;
    });
    const all = document.getElementById('markAllRead');
    if (all) all.addEventListener('click', async () => { await AZ.api('notifications-read', { all: 1 }); loadNotifs(); });
  }
})();
