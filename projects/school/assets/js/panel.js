(function () {
  var sb = document.getElementById('sidebar');
  var open = document.getElementById('menuBtn'), close = document.getElementById('closeSidebar');
  if (open && sb) open.addEventListener('click', function () { sb.classList.add('open'); });
  if (close && sb) close.addEventListener('click', function () { sb.classList.remove('open'); });
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-confirm]');
    if (t && !window.confirm(t.getAttribute('data-confirm'))) { e.preventDefault(); }
    var p = e.target.closest('[data-toggle-pw]');
    if (p) { var i = document.getElementById(p.getAttribute('data-toggle-pw')); if (i) i.type = i.type === 'password' ? 'text' : 'password'; }
  });
  // live format for scratch codes: XXXX-XXXX-XXXX
  document.querySelectorAll('input[data-code]').forEach(function (i) {
    i.addEventListener('input', function () {
      var v = i.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 12);
      i.value = v.replace(/(.{4})(?=.)/g, '$1-');
    });
  });
  // inline validation: show native message styling after first blur
  document.querySelectorAll('.field input, .field select, .field textarea').forEach(function (el) {
    el.addEventListener('blur', function () { el.classList.add('touched'); });
  });
  // password match hint
  var np = document.getElementById('f_new_password'), cp = document.getElementById('f_confirm_password');
  if (np && cp) {
    var chk = function () { cp.setCustomValidity(cp.value && cp.value !== np.value ? 'Passwords do not match' : ''); };
    np.addEventListener('input', chk); cp.addEventListener('input', chk);
  }
})();
