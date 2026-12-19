(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const csrf = $('meta[name=csrf]')?.content || '';
  const base = new URL('.', $('link[href*="assets/css/style.css"]').href).href.replace(/assets\/css\/$/, '');

  // Mobile nav + search toggle
  const burger = $('#burger'), nav = $('#nav');
  burger?.addEventListener('click', () => { const o = nav.classList.toggle('open'); burger.setAttribute('aria-expanded', o); });
  $('#searchToggle')?.addEventListener('click', () => { const s = $('#searchbar'); s.hidden = !s.hidden; if (!s.hidden) s.querySelector('input').focus(); });

  // Toasts
  function toast(msg, type = 'ok') {
    const t = document.createElement('div'); t.className = 'toast ' + type; t.textContent = msg;
    $('#toasts').appendChild(t); setTimeout(() => t.remove(), 3200);
  }
  window.keoraToast = toast;

  // Add to cart (server validates product + price)
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('.add-cart'); if (!b) return;
    b.disabled = true;
    const fd = new FormData(); fd.append('product_id', b.dataset.id); fd.append('qty', b.dataset.qty || 1); fd.append('csrf', csrf);
    (b.dataset.options ? b.dataset.options.split(',') : []).forEach(o => fd.append('options[]', o));
    try {
      const r = await fetch(base + 'actions/add-to-cart.php', { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) throw new Error(j.message || 'Could not add item');
      $('#cartCount').textContent = j.count; toast(j.message);
    } catch (err) { toast(err.message, 'err'); }
    b.disabled = false;
  });

  // Password visibility
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle-pw]'); if (!t) return;
    const i = document.getElementById(t.dataset.togglePw); i.type = i.type === 'password' ? 'text' : 'password';
  });
})();
// Product page: gallery, quantity, options, price preview (server recalculates real price), tabs
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const add = $('#pdAdd'); 
  document.querySelectorAll('.thumbs button').forEach(b => b.addEventListener('click', () => {
    $('#mainImg').src = b.dataset.src; document.querySelectorAll('.thumbs button').forEach(x => x.classList.toggle('on', x === b));
  }));
  document.querySelectorAll('.tabs button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.tabs button').forEach(x => x.classList.toggle('on', x === b));
    document.querySelectorAll('.panel').forEach(p => p.classList.toggle('on', p.id === 'tab-' + b.dataset.tab));
  }));
  if (!add) return;
  const price = $('#pdPrice'); let qty = 1;
  const sync = () => {
    const checked = [...document.querySelectorAll('.opt input:checked')];
    const unit = parseFloat(price.dataset.base) + checked.reduce((s, i) => s + parseFloat(i.dataset.delta || 0), 0);
    price.textContent = price.dataset.sym + unit.toFixed(2);
    add.dataset.options = checked.map(i => i.value).join(','); add.dataset.qty = qty; $('#qtyVal').textContent = qty;
  };
  $('#pdQty').addEventListener('click', e => { const d = e.target.closest('[data-d]'); if (d) { qty = Math.max(1, Math.min(20, qty + +d.dataset.d)); sync(); } });
  document.querySelectorAll('.opt input').forEach(i => i.addEventListener('change', sync));
  sync();
})();
