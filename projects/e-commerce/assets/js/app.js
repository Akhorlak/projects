/* WishCraft front-end behaviour: vanilla JS, no dependencies. */
(function () {
  'use strict';

  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- mobile navigation ---------- */
  var toggle = $('.nav-toggle');
  var nav = $('#site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      document.body.classList.toggle('nav-open', open);
    });
  }

  /* ---------- categories dropdown: close on outside click / Escape ---------- */
  var menus = $$('details.menu');
  document.addEventListener('click', function (e) {
    menus.forEach(function (m) { if (!m.contains(e.target)) { m.removeAttribute('open'); } });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { menus.forEach(function (m) { m.removeAttribute('open'); }); }
  });

  /* ---------- toast ---------- */
  var toastEl = $('#toast');
  var toastTimer;
  function toast(msg, isError) {
    if (!toastEl) { return; }
    toastEl.textContent = msg;
    toastEl.className = 'toast show' + (isError ? ' error' : '');
    toastEl.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.className = 'toast'; toastEl.hidden = true; }, 3200);
  }

  /* ---------- cart badge ---------- */
  function setCount(n) {
    var badge = $('#cartCount');
    if (!badge) { return; }
    badge.textContent = n;
    badge.hidden = !n;
    var link = badge.closest('a');
    if (link) { link.setAttribute('aria-label', 'Cart, ' + n + ' items'); }
    badge.classList.remove('bump'); void badge.offsetWidth; badge.classList.add('bump');
  }

  /* ---------- add to cart without leaving the page ---------- */
  $$('form.js-add-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.fetch || !window.FormData) { return; }          // fall back to normal submit
      e.preventDefault();
      var btn = $('button[type="submit"]', form);
      var label = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = 'Adding…'; }
      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' },
        credentials: 'same-origin'
      }).then(function (r) {
        return r.json().then(function (d) { return { ok: r.ok, data: d }; });
      }).then(function (res) {
        if (typeof res.data.count === 'number') { setCount(res.data.count); }
        toast(res.data.message || 'Done', !res.ok);
      }).catch(function () {
        form.submit();                                              // network/JSON problem: do it the classic way
      }).then(function () {
        if (btn) { btn.disabled = false; btn.textContent = label; }
      });
    });
  });

  /* ---------- quantity steppers (product page and cart) ---------- */
  $$('[data-qty]').forEach(function (box) {
    var input = $('input', box);
    var form = box.closest('form.qty-form');
    var timer;
    function clamp() {
      var min = parseInt(input.min || '1', 10), max = parseInt(input.max || '99', 10);
      var v = parseInt(input.value, 10);
      if (isNaN(v) || v < min) { v = min; }
      if (v > max) { v = max; }
      input.value = v;
    }
    function queueSubmit() {
      if (!form) { return; }
      clearTimeout(timer);
      timer = setTimeout(function () { form.submit(); }, 500);
    }
    $$('button[data-step]', box).forEach(function (b) {
      b.addEventListener('click', function () {
        input.value = (parseInt(input.value, 10) || 1) + parseInt(b.getAttribute('data-step'), 10);
        clamp(); queueSubmit();
      });
    });
    input.addEventListener('change', function () { clamp(); queueSubmit(); });
  });

  /* ---------- scroll reveal ---------- */
  var items = $$('.reveal');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!('IntersectionObserver' in window) || reduce) {
    items.forEach(function (el) { el.classList.add('in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
    items.forEach(function (el) { io.observe(el); });
  }
})();
