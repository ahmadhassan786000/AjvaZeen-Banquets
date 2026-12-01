/* Home page: reveal sections smoothly while scrolling */
(function () {
  'use strict';
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const groups = document.querySelectorAll('main .section, main section.section-alt, main .cta-band');
  const io = new IntersectionObserver((entries) => {
    entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

  document.querySelectorAll('main .section, main .section-alt').forEach((sec) => {
    // headings first, then each card of a row one after another
    sec.querySelectorAll('.section-title, .gold-rule, .section-sub').forEach((el, i) => { el.classList.add('reveal'); el.style.setProperty('--d', (i * 90) + 'ms'); io.observe(el); });
    sec.querySelectorAll('.row').forEach((row) => {
      Array.from(row.children).forEach((col, i) => { col.classList.add('reveal'); if (i % 2) col.classList.add('reveal-zoom'); col.style.setProperty('--d', Math.min(i, 8) * 110 + 'ms'); io.observe(col); });
    });
  });
})();
