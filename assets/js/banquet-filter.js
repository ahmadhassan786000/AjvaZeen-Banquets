/* Banquet filters: apply as soon as a choice is made (no need to press the button) */
(function () {
  'use strict';
  const form = document.getElementById('filterForm'); if (!form) return;
  const sort = document.getElementById('fs');
  const filterBox = document.getElementById('filterBox');
  const filtersOpen = document.getElementById('filtersOpen');
  if (filterBox && filtersOpen) {
    filterBox.addEventListener('shown.bs.collapse', () => { filtersOpen.value = '1'; });
    filterBox.addEventListener('hidden.bs.collapse', () => { filtersOpen.value = '0'; });
  }
  const submit = () => {
    // do not send empty values, so the address bar stays clean
    form.querySelectorAll('input, select').forEach((el) => { if (el.type !== 'checkbox' && el.value === '' || (el.name === 'min_rating' && el.value === '0')) el.disabled = true; });
    if (sort && sort.value === '') sort.disabled = true;
    form.submit();
  };
  let timer;
  form.addEventListener('change', (e) => {
    const t = e.target; if (!t.matches('select, input[type=checkbox], input[type=date], input[type=number], input[type=text], input[type=search]')) return;
    clearTimeout(timer); timer = setTimeout(submit, t.matches('input[type=number], input[type=search], input[type=text]') ? 250 : 0);
  });
  if (sort) sort.addEventListener('change', submit);
  form.addEventListener('submit', (e) => { if (!e.submitter) return; e.preventDefault(); submit(); });
  const more = document.getElementById('facMore');
  if (more) more.addEventListener('click', () => {
    const hidden = document.querySelectorAll('#facList .fac-extra'); const open = more.dataset.open === '1';
    hidden.forEach((el) => el.classList.toggle('d-none', open)); more.dataset.open = open ? '0' : '1'; more.textContent = open ? 'Show more' : 'Show less';
  });
  window.addEventListener('pageshow', () => form.querySelectorAll('[disabled]').forEach((el) => { el.disabled = false; }));   // back button after a submit
  if (sort) window.addEventListener('pageshow', () => { sort.disabled = false; });
  const applyBtn = document.getElementById('applyBtn'); if (applyBtn) applyBtn.classList.add('d-lg-none');   // on desktop the filters apply instantly
})();
