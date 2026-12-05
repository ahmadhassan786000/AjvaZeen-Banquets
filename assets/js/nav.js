/* Customer header: grouped dropdowns (hover + click on desktop, tap on phones) and Lucide icons.
 * The "current page" label and the active highlight are rendered by PHP (app/includes/customer-navbar.php), so they
 * survive refreshes; this file only handles opening / closing. */
(function () {
  'use strict';
  function icons() { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }
  icons();
  window.addEventListener('load', icons);               // second chance if the CDN script was slow

  var nav = document.querySelector('.customer-nav');
  if (!nav) return;
  var dds = [].slice.call(nav.querySelectorAll('[data-cn-dd]'));
  var hoverMQ = window.matchMedia('(min-width: 992px) and (hover: hover)');   // desktop / laptop with a mouse
  var timers = new WeakMap();

  function toggleOf(dd) { return dd.querySelector('.cn-toggle'); }
  function openDD(dd, pinned) {
    dds.forEach(function (o) { if (o !== dd) closeDD(o); });
    clearTimeout(timers.get(dd));
    dd.classList.add('is-open');
    toggleOf(dd).setAttribute('aria-expanded', 'true');
    if (pinned) dd.dataset.pinned = '1';
  }
  function closeDD(dd) {
    clearTimeout(timers.get(dd));
    dd.classList.remove('is-open');
    delete dd.dataset.pinned;
    toggleOf(dd).setAttribute('aria-expanded', 'false');
  }
  function closeAll() { dds.forEach(closeDD); }

  dds.forEach(function (dd) {
    var btn = toggleOf(dd), items = function () { return [].slice.call(dd.querySelectorAll('.cn-item')); };

    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var isOpen = dd.classList.contains('is-open');
      if (hoverMQ.matches) {            // mouse: hover already opened it -> click keeps it open (pinned); click again closes
        if (!isOpen) openDD(dd, true);
        else if (dd.dataset.pinned === '1') closeDD(dd);
        else dd.dataset.pinned = '1';
      } else {                          // touch / small screens: plain tap toggle
        if (isOpen) closeDD(dd); else openDD(dd, true);
      }
    });

    dd.addEventListener('mouseenter', function () { if (hoverMQ.matches) openDD(dd, false); });
    dd.addEventListener('mouseleave', function () {
      if (hoverMQ.matches && dd.dataset.pinned !== '1') timers.set(dd, setTimeout(function () { closeDD(dd); }, 180));
    });

    // keyboard: Down/Up move through the items, Esc closes, Tab out closes
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); openDD(dd, true); var f = items()[0]; if (f) f.focus(); }
    });
    dd.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { closeDD(dd); btn.focus(); return; }
      if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && e.target.classList.contains('cn-item')) {
        e.preventDefault();
        var list = items(), i = list.indexOf(e.target), n = e.key === 'ArrowDown' ? i + 1 : i - 1;
        if (n >= 0 && n < list.length) list[n].focus(); else if (n < 0) btn.focus();
      }
    });
    dd.addEventListener('focusout', function (e) { if (e.relatedTarget && !dd.contains(e.relatedTarget)) closeDD(dd); });
  });

  // click outside closes; choosing an option closes (the page then loads and PHP marks the new active item)
  document.addEventListener('click', function (e) { if (!e.target.closest('[data-cn-dd]')) closeAll(); });
  nav.addEventListener('click', function (e) { if (e.target.closest('.cn-item')) closeAll(); });
  hoverMQ.addEventListener ? hoverMQ.addEventListener('change', closeAll) : hoverMQ.addListener(closeAll);
  window.addEventListener('pageshow', closeAll);        // back/forward cache: never show a stale open menu
})();
