/* Admin DASHBOARD motion only: number count-up, chart animation and a loading bar */
(function () {
  'use strict';
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const dashboard = document.body.classList.contains('page-admin-dashboard');
  if (window.Chart && !dashboard) Chart.defaults.animation = false;   // reports etc.: charts appear at once
  if (!dashboard) return;                                              // no motion on any other admin page

  // ---- charts draw themselves smoothly ----
  if (window.Chart && !reduce) {
    Chart.defaults.animation = { duration: 1400, easing: 'easeOutQuart' };
    Chart.defaults.transitions.active = { animation: { duration: 250 } };
  }

  // ---- statistic numbers count up (keeps prefixes/suffixes such as "Rs. " and thousands separators) ----
  function countUp(el) {
    const raw = el.textContent.trim();
    const m = raw.match(/^(\D*?)(\d[\d,]*)(\.\d+)?(.*)$/);
    if (!m) return;
    const target = parseFloat(m[2].replace(/,/g, '') + (m[3] || ''));
    if (!isFinite(target) || target <= 0) return;
    const dec = m[3] ? m[3].length - 1 : 0, comma = m[2].indexOf(',') !== -1, start = performance.now(), dur = 1100;
    const fmt = (v) => { const s = v.toFixed(dec); return comma || target >= 10000 ? Number(s).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) : s; };
    el.style.minWidth = el.offsetWidth + 'px';
    (function tick(now) {
      const p = Math.min((now - start) / dur, 1), v = target * (1 - Math.pow(1 - p, 3));
      el.textContent = m[1] + fmt(p < 1 ? v : target) + m[4];
      if (p < 1) requestAnimationFrame(tick); else el.style.minWidth = '';
    })(start);
  }
  if (!reduce) {
    const nums = document.querySelectorAll('.stat-card .num');
    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { io.unobserve(e.target); countUp(e.target); } }), { threshold: 0.4 });
      nums.forEach((n) => io.observe(n));
    } else nums.forEach(countUp);
  }

  // ---- loading bar when moving to another page or submitting a form ----
  const bar = document.createElement('div'); bar.id = 'azBar'; document.body.appendChild(bar);
  let timer;
  function start() {
    if (reduce) return;
    bar.classList.add('run'); bar.style.width = '12%';
    clearTimeout(timer); let w = 12;
    (function creep() { w += (90 - w) * 0.12; bar.style.width = w + '%'; timer = setTimeout(creep, 220); })();
  }
  function reset() { clearTimeout(timer); bar.classList.remove('run'); bar.style.width = '0'; }
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle')) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;   // other site, or just an anchor on this page
    start();
  });
  document.addEventListener('submit', (e) => { if (!e.defaultPrevented) start(); });
  window.addEventListener('pageshow', reset);   // back/forward button
})();
