/* Client-side validation with visible messages under each field (the server validates everything again) */
(function () {
  'use strict';
  const FIELDS = 'input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea';

  function labelOf(el) {
    let t = '';
    if (el.id) { const l = document.querySelector('label[for="' + el.id + '"]'); if (l) t = l.textContent; }
    if (!t) t = el.getAttribute('aria-label') || el.getAttribute('placeholder') || el.name || 'This field';
    return t.replace(/\s*\*\s*$/, '').trim();
  }
  function messageFor(el) {
    const v = el.validity, name = labelOf(el);
    if (el.dataset.error) return el.dataset.error;
    if (v.valueMissing) return (el.type === 'checkbox' || el.tagName === 'SELECT' ? 'Please select ' : 'Please enter ') + (el.type === 'checkbox' ? 'this option.' : name.toLowerCase() + '.');
    if (v.typeMismatch) return el.type === 'email' ? 'Enter a valid email address.' : el.type === 'url' ? 'Enter a valid URL.' : 'Enter a valid value.';
    if (v.tooShort) return name + ' must be at least ' + el.minLength + ' characters (you entered ' + el.value.length + ').';
    if (v.tooLong) return name + ' must be at most ' + el.maxLength + ' characters.';
    if (v.rangeUnderflow) return name + ' must be at least ' + el.min + '.';
    if (v.rangeOverflow) return name + ' must be at most ' + el.max + '.';
    if (v.stepMismatch) return 'Enter a valid number for ' + name.toLowerCase() + '.';
    if (v.patternMismatch) return el.title || ('Enter a valid ' + name.toLowerCase() + '.');
    if (v.customError) return el.validationMessage;
    return el.validationMessage || 'Invalid value.';
  }
  function anchorOf(el) {
    const starGroup = el.closest('.star-rating');          // rating stars: one message under the whole group
    if (starGroup) return starGroup;
    const loginWrap = el.closest('.login-input-wrap');
    if (loginWrap) return loginWrap;
    const signupWrap = el.closest('.signup-input-wrap');
    if (signupWrap) return signupWrap;
    return el.closest('.input-group') || (el.type === 'checkbox' || el.type === 'radio' ? el.closest('.form-check') || el : el);
  }
  function signupFeedback(el) {
    const field = el.closest('.signup-form .login-field');
    if (!field) return null;
    for (const child of field.children) {
      if (child.classList.contains('invalid-feedback')) return child;
    }
    return null;
  }
  function slot(el) {
    const signupMessage = signupFeedback(el);
    if (signupMessage) {
      signupMessage.classList.add('d-block');
      signupMessage.setAttribute('role', 'alert');
      return signupMessage;
    }
    const anchor = anchorOf(el);
    let n = anchor.nextElementSibling;
    if (n && n.classList.contains('invalid-feedback')) { n.classList.add('d-block'); return n; }   // reuse a message element already in the page
    n = document.createElement('div'); n.className = 'invalid-feedback d-block az-err'; n.setAttribute('role', 'alert');
    anchor.insertAdjacentElement('afterend', n); return n;
  }
  function clear(el) {
    const n = signupFeedback(el) || anchorOf(el).nextElementSibling;
    if (!n || !n.classList.contains('invalid-feedback')) return;
    if (n.classList.contains('az-err')) n.remove(); else n.classList.remove('d-block');
  }
  function check(el) {
    if (!el.willValidate) return true;
    if (el.validity.valid) { clear(el); return true; }
    slot(el).textContent = messageFor(el); return false;
  }

  document.querySelectorAll('form.needs-validation').forEach((form) => {
    form.noValidate = true;
    form.querySelectorAll('[data-match]').forEach((input) => {
      const other = document.querySelector(input.dataset.match);
      const run = () => input.setCustomValidity(other && input.value !== other.value ? 'Passwords do not match.' : '');
      input.addEventListener('input', run); if (other) other.addEventListener('input', run);
    });
    // live feedback once a field has been touched or the form was submitted
    form.addEventListener('input', (ev) => { if (ev.target.matches && ev.target.matches(FIELDS) && (form.classList.contains('was-validated') || ev.target.dataset.touched)) check(ev.target); });
    form.addEventListener('focusout', (ev) => { const t = ev.target; if (t.matches && t.matches(FIELDS) && t.value !== '') { t.dataset.touched = '1'; check(t); } });
    form.addEventListener('submit', (ev) => {
      form.querySelectorAll('[data-match]').forEach((i) => i.dispatchEvent(new Event('input')));
      let first = null;
      form.querySelectorAll(FIELDS).forEach((el) => { if (!check(el) && !first) first = el; });
      if (first) { ev.preventDefault(); ev.stopPropagation(); first.focus(); }
      else if (form.dataset.once !== undefined) {
        const btn = ev.submitter || form.querySelector('button[type=submit]');
        if (btn) setTimeout(() => { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Please wait...'; }, 30);
      }
      form.classList.add('was-validated');
    });
  });
  // Password visibility toggles
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => btn.addEventListener('click', () => {
    const t = document.querySelector(btn.dataset.togglePassword); if (!t) return;
    t.type = t.type === 'password' ? 'text' : 'password'; btn.querySelector('i').className = t.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
  }));
})();
