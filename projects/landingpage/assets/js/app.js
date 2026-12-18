/**
 * Waymark application: map, search, routing, location, tracking and navigation UI.
 * Depends on Leaflet (vendor/) and the WM.* modules loaded before this file.
 */
(function () {
  'use strict';
  const WM = window.WM, U = WM.util, C = WM.config, S = WM.services, G = WM.location;
  const $ = (s, c) => (c || document).querySelector(s);
  const $$ = (s, c) => Array.prototype.slice.call((c || document).querySelectorAll(s));
  const el = {
    map: $('#map'), loading: $('#mapLoading'), panel: $('#panel'), handle: $('#sheetHandle'), app: $('.app'),
    form: $('#routeForm'), start: $('#startInput'), dest: $('#destInput'), swap: $('#swapBtn'), go: $('#goBtn'),
    status: $('#statusBox'), empty: $('#emptyState'), summary: $('#routeSummary'), steps: $('#stepList'), alts: $('#altRoutes'),
    locate: $('#locateBtn'), track: $('#trackBtn'), openSearch: $('#openSearch'), toast: $('#toast'),
    chip: $('#trackChip'), chipState: $('#trackState'), chipCoords: $('#trackCoords'), follow: $('#followBtn'), stopTrack: $('#stopTrackBtn'),
    navBanner: $('#navBanner'), navBar: $('#navBar'), navIcon: $('#navIcon'), navDist: $('#navDist'), navInstr: $('#navInstr'), navThen: $('#navThen'),
    navRemain: $('#navRemain'), navTime: $('#navTime'), navAcc: $('#navAcc'), navAlert: $('#navAlert'), navFollow: $('#navFollowBtn'), navStop: $('#navStopBtn')
  };
  const MODE_LABEL = { driving: 'Driving', cycling: 'Cycling', walking: 'Walking' };

  const state = {
    start: null, dest: null, mode: 'driving',
    routes: [], selected: 0,
    pick: null,                 // 'start' | 'dest' while waiting for a map click
    me: null,                   // latest real GPS fix (never a placeholder)
    follow: true, navigating: false, navigator: null, trackedByNav: false, arrivedShown: false
  };

  /* ====================================================================== map */
  if (!window.L) {
    el.loading.className = 'map-loading error';
    el.loading.textContent = 'The map library could not be loaded. Please reload the page.';
    return;
  }
  const map = L.map(el.map, { zoomControl: false, attributionControl: true }).setView(C.map.center, C.map.zoom);
  L.control.zoom({ position: 'topright' }).addTo(map);
  L.control.scale({ position: 'bottomright', imperial: false }).addTo(map);

  let tilesLoaded = false, tileErrors = 0;
  const tiles = L.tileLayer(C.tiles.url, { attribution: C.tiles.attribution, maxZoom: C.tiles.maxZoom }).addTo(map);
  tiles.on('tileload', () => { tilesLoaded = true; });
  tiles.on('load', () => el.loading.classList.add('hide'));
  tiles.on('tileerror', () => {
    tileErrors++;
    if (tileErrors >= 6 && !tilesLoaded) {
      el.loading.className = 'map-loading error';
      el.loading.textContent = 'Map tiles could not be loaded. Check your connection, then reload.';
    }
  });
  setTimeout(() => { if (tilesLoaded) el.loading.classList.add('hide'); }, 8000);

  /* ================================================================== helpers */
  // Bottom-sheet layout applies to narrow portrait-ish screens; short landscape phones get a side card (see app.css).
  const isMobile = () => window.matchMedia('(max-width:859px) and (min-height:481px)').matches;
  let toastTimer;
  function toast(msg) {
    el.toast.textContent = msg; el.toast.hidden = false;
    clearTimeout(toastTimer); toastTimer = setTimeout(() => { el.toast.hidden = true; }, 4200);
  }

  function showStatus(type, title, message, actions) {
    const box = el.status;
    box.className = 'status ' + type; box.textContent = '';
    if (type === 'loading') {
      box.className = 'status info loading';
      const sp = document.createElement('span'); sp.className = 'spinner'; sp.setAttribute('aria-hidden', 'true');
      const t = document.createElement('span'); t.textContent = title;
      box.append(sp, t);
    } else {
      if (title) { const s = document.createElement('strong'); s.textContent = title; box.appendChild(s); }
      if (message) box.appendChild(document.createTextNode(message));
      if (actions && actions.length) {
        const row = document.createElement('div'); row.className = 'row';
        actions.forEach((a) => {
          const b = document.createElement('button'); b.type = 'button'; b.className = 'btn sm ' + (a.cls || 'ghost');
          b.textContent = a.label; b.addEventListener('click', a.onClick); row.appendChild(b);
        });
        box.appendChild(row);
      }
    }
    box.hidden = false; refreshEmpty();
    if (isMobile() && sheet.name === 'min') setSheet('half');
  }
  function hideStatus() { el.status.hidden = true; refreshEmpty(); }
  function refreshEmpty() { el.empty.hidden = !(el.summary.hidden && el.status.hidden && !state.start && !state.dest); }

  /* ================================================================ bottom sheet */
  const sheet = { name: 'half' };
  function sheetHeights() {
    const H = el.app.clientHeight;
    return { min: 150, half: Math.max(300, Math.round(H * 0.5)), full: Math.max(360, Math.round(H * 0.9)) };
  }
  function setBottomInset(px) { document.documentElement.style.setProperty('--inset-bottom', px + 'px'); }
  function setSheet(name, live) {
    sheet.name = name;
    const root = document.documentElement.style;
    if (!isMobile() || state.navigating) { root.removeProperty('--sheet-h'); if (!state.navigating) setBottomInset(0); return; }
    const px = typeof name === 'number' ? name : sheetHeights()[name];
    root.setProperty('--sheet-h', px + 'px'); setBottomInset(px);
    if (!live) setTimeout(() => map.invalidateSize(), 280);
  }
  (function initSheetDrag() {
    let startY = 0, startH = 0, moved = false, active = false;
    el.handle.addEventListener('pointerdown', (e) => {
      if (!isMobile()) return;
      active = true; moved = false; startY = e.clientY; startH = el.panel.offsetHeight;
      el.handle.setPointerCapture(e.pointerId); el.panel.classList.add('dragging');
    });
    el.handle.addEventListener('pointermove', (e) => {
      if (!active) return;
      const dy = startY - e.clientY;
      if (Math.abs(dy) > 4) moved = true;
      const h = sheetHeights();
      setSheet(Math.max(h.min, Math.min(h.full, startH + dy)), true);
    });
    const end = () => {
      if (!active) return; active = false; el.panel.classList.remove('dragging');
      if (!moved) return;
      const h = sheetHeights(), cur = el.panel.offsetHeight;
      const best = Object.keys(h).reduce((a, k) => (Math.abs(h[k] - cur) < Math.abs(h[a] - cur) ? k : a), 'half');
      setSheet(best);
    };
    el.handle.addEventListener('pointerup', end);
    el.handle.addEventListener('pointercancel', end);
    el.handle.addEventListener('click', () => {
      if (moved) { moved = false; return; }
      setSheet(sheet.name === 'min' ? 'half' : sheet.name === 'half' ? 'full' : 'min');
    });
  })();
  let resizeT;
  function onResize() {
    clearTimeout(resizeT);
    resizeT = setTimeout(() => { setSheet(typeof sheet.name === 'number' ? 'half' : sheet.name); map.invalidateSize(); }, 150);
  }
  window.addEventListener('resize', onResize);
  window.addEventListener('orientationchange', onResize);
  if (window.ResizeObserver) new ResizeObserver(() => { if (state.navigating) setBottomInset(el.navBar.offsetHeight + 10); }).observe(el.navBar);

  /* ================================================================== markers */
  const pinIcon = (cls, letter) => L.divIcon({ className: '', html: '<div class="wm-pin ' + cls + '"><span>' + letter + '</span></div>', iconSize: [30, 30], iconAnchor: [15, 36] });
  const markers = { start: null, dest: null };
  function placeMarker(kind) {
    const pt = state[kind];
    if (!pt) { if (markers[kind]) { map.removeLayer(markers[kind]); markers[kind] = null; } return; }
    if (!markers[kind]) {
      const m = L.marker([pt.lat, pt.lng], { icon: pinIcon(kind, kind === 'start' ? 'A' : 'B'), draggable: true, keyboard: false, title: kind === 'start' ? 'Starting point (drag to move)' : 'Destination (drag to move)' }).addTo(map);
      m.on('dragend', () => { const ll = m.getLatLng(); setPoint(kind, { lat: ll.lat, lng: ll.lng, label: U.fmtCoord(ll.lat, ll.lng), source: 'map' }, { reverse: true }); });
      markers[kind] = m;
    } else markers[kind].setLatLng([pt.lat, pt.lng]);
  }

  /* ====================================================== points + fields */
  const inputs = { start: el.start, dest: el.dest };
  const labelSeq = { start: 0, dest: 0 };
  const wrapOf = (kind) => $('[data-field="' + kind + '"]');
  const listOf = (kind) => $('#' + kind + 'Suggest');
  const clearBtnOf = (kind) => $('.clear', wrapOf(kind));

  function syncClear(kind) { clearBtnOf(kind).hidden = !inputs[kind].value; }

  function setPoint(kind, pt, opts) {
    opts = opts || {};
    const seq = ++labelSeq[kind];
    state[kind] = { lat: pt.lat, lng: pt.lng, label: pt.label, source: pt.source || 'search' };
    inputs[kind].value = pt.label; syncClear(kind); hideList(kind); placeMarker(kind);
    state.routes.length && invalidateRoute();
    refreshEmpty();
    if (opts.reverse) {
      S.reverseGeocode(pt.lat, pt.lng).then((name) => {
        if (name && labelSeq[kind] === seq && state[kind]) { state[kind].label = name; inputs[kind].value = name; syncClear(kind); if (!el.summary.hidden) renderSummary(true); }
      }).catch(() => { /* keep the coordinate label */ });
    }
    if (state.start && state.dest) { if (!opts.noRoute) calcRoute(); }
    else if (opts.fly !== false) {
      map.flyTo([pt.lat, pt.lng], Math.max(map.getZoom(), 15), { duration: 0.8 });
      if (kind === 'dest' && !state.start) {
        if (state.me && state.me.accuracy <= 1000) {
          setPoint('start', { lat: state.me.lat, lng: state.me.lng, label: 'My location', source: 'gps' }, { fly: false });
        } else {
          showStatus('info', 'Destination set', 'Now choose a starting point, or use your current location.', [
            { label: 'Use my location', cls: 'primary', onClick: () => useMyLocationAsStart() },
            { label: 'Pick start on map', onClick: () => startPick('start') }
          ]);
        }
      } else if (kind === 'start' && !state.dest) {
        showStatus('info', 'Starting point set', 'Now search for a destination or pick one on the map.');
        el.dest.focus();
      }
    }
  }
  function clearPoint(kind) {
    state[kind] = null; inputs[kind].value = ''; syncClear(kind); hideList(kind); placeMarker(kind);
    labelSeq[kind]++;
    if (state.routes.length || !el.summary.hidden) resetRoute(true);
    hideStatus(); refreshEmpty();
  }

  /* ------------------------------ search (Enter / button only; see config note) */
  const searchAbort = { start: null, dest: null };
  function hideList(kind) { const l = listOf(kind); l.hidden = true; l.textContent = ''; }
  function note(kind, text) {
    const l = listOf(kind); l.textContent = '';
    const li = document.createElement('li'); li.className = 'note'; li.textContent = text; li.setAttribute('role', 'presentation');
    l.appendChild(li); l.hidden = false;
  }
  function parseCoords(q) {
    const m = q.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
    if (!m) return null;
    const lat = parseFloat(m[1]), lng = parseFloat(m[2]);
    return Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? { lat, lng } : null;
  }
  async function searchField(kind) {
    const q = inputs[kind].value.trim();
    if (!q) { note(kind, 'Type a place or address first.'); return; }
    const co = parseCoords(q);
    if (co) { setPoint(kind, { lat: co.lat, lng: co.lng, label: U.fmtCoord(co.lat, co.lng), source: 'search' }, { reverse: true }); return; }
    if (q.length < 3) { note(kind, 'Type at least 3 characters to search.'); return; }
    if (searchAbort[kind]) searchAbort[kind].abort();
    const ac = new AbortController(); searchAbort[kind] = ac;
    note(kind, 'Searching…');
    try {
      let bounds = null;
      if (map.getZoom() >= 9) { const b = map.getBounds(); bounds = { west: b.getWest(), south: b.getSouth(), east: b.getEast(), north: b.getNorth() }; }
      const results = await S.geocode(q, { signal: ac.signal, bounds });
      if (searchAbort[kind] !== ac) return;
      renderResults(kind, q, results);
    } catch (e) {
      if (e.name === 'AbortError') return;
      note(kind, e.message || 'Search failed. Press Enter to try again.');
    }
  }
  function renderResults(kind, q, results) {
    const l = listOf(kind); l.textContent = '';
    if (!results.length) { note(kind, 'No places found for “' + q + '”. Check the spelling or add a city or country.'); return; }
    results.forEach((r, i) => {
      const li = document.createElement('li'); li.setAttribute('role', 'option'); li.tabIndex = -1; li.dataset.i = i;
      const a = document.createElement('strong'); a.textContent = r.title;
      const b = document.createElement('small'); b.textContent = r.subtitle;
      li.append(a, b);
      li.addEventListener('mousedown', (e) => e.preventDefault());
      li.addEventListener('click', () => setPoint(kind, { lat: r.lat, lng: r.lng, label: r.label, source: 'search' }));
      l.appendChild(li);
    });
    l.hidden = false;
  }
  ['start', 'dest'].forEach((kind) => {
    const input = inputs[kind], wrap = wrapOf(kind), list = listOf(kind);
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); searchField(kind); }
      else if (e.key === 'ArrowDown' && !list.hidden) { const f = $('li[role="option"]', list); if (f) { e.preventDefault(); f.focus(); } }
      else if (e.key === 'Escape') hideList(kind);
    });
    input.addEventListener('input', () => {
      syncClear(kind);
      if (!input.value.trim()) { if (state[kind]) clearPoint(kind); else hideList(kind); }
    });
    list.addEventListener('keydown', (e) => {
      const items = $$('li[role="option"]', list), i = items.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); (items[i + 1] || items[0]).focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); if (i <= 0) input.focus(); else items[i - 1].focus(); }
      else if (e.key === 'Enter' && i >= 0) { e.preventDefault(); items[i].click(); }
      else if (e.key === 'Escape') { hideList(kind); input.focus(); }
    });
    wrap.addEventListener('click', (e) => {
      const b = e.target.closest('button[data-act]'); if (!b) return;
      if (b.dataset.act === 'clear') { clearPoint(kind); input.focus(); }
      else if (b.dataset.act === 'search') searchField(kind);
    });
  });
  document.addEventListener('click', (e) => { ['start', 'dest'].forEach((k) => { if (!wrapOf(k).contains(e.target)) hideList(k); }); });

  /* ---------------------------------------------------------- pick on the map */
  function startPick(kind) {
    state.pick = kind; el.map.classList.add('picking');
    $$('.chip[data-quick^="pick"]').forEach((c) => c.classList.toggle('on', c.dataset.quick === 'pick' + kind));
    showStatus('info', kind === 'start' ? 'Pick a starting point' : 'Pick a destination', 'Tap or click the map. Press Esc to cancel.', [{ label: 'Cancel', onClick: endPick }]);
    if (isMobile()) setSheet('min');
  }
  function endPick() {
    state.pick = null; el.map.classList.remove('picking');
    $$('.chip[data-quick^="pick"]').forEach((c) => c.classList.remove('on'));
    if (!el.status.hidden && /^Pick a /.test((el.status.querySelector('strong') || {}).textContent || '')) hideStatus();
  }
  map.on('click', (e) => {
    if (!state.pick) return;
    const kind = state.pick; endPick();
    setPoint(kind, { lat: e.latlng.lat, lng: e.latlng.lng, label: U.fmtCoord(e.latlng.lat, e.latlng.lng), source: 'map' }, { reverse: true });
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && state.pick) endPick(); });
  // Right-click (desktop) or press-and-hold (touch) on the map offers quick actions.
  map.on('contextmenu', (e) => {
    const box = document.createElement('div'); box.className = 'popup-actions';
    const t = document.createElement('strong'); t.textContent = U.fmtCoord(e.latlng.lat, e.latlng.lng); box.appendChild(t);
    [['Directions from here', 'start'], ['Directions to here', 'dest']].forEach(([label, kind]) => {
      const b = document.createElement('button'); b.type = 'button'; b.textContent = label;
      b.addEventListener('click', () => { map.closePopup(); setPoint(kind, { lat: e.latlng.lat, lng: e.latlng.lng, label: U.fmtCoord(e.latlng.lat, e.latlng.lng), source: 'map' }, { reverse: true }); });
      box.appendChild(b);
    });
    L.popup({ closeButton: false }).setLatLng(e.latlng).setContent(box).openOn(map);
  });

  /* ============================================================ travel mode */
  const modeBtns = $$('.mode');
  const routeDebounced = U.debounce(() => calcRoute(), 400);
  function setMode(mode, focus) {
    if (!MODE_LABEL[mode]) return;
    const changed = state.mode !== mode;
    state.mode = mode;
    modeBtns.forEach((b) => { const on = b.dataset.mode === mode; b.setAttribute('aria-checked', on); b.tabIndex = on ? 0 : -1; if (on && focus) b.focus(); });
    if (changed && state.start && state.dest) {
      showStatus('loading', 'Updating ' + MODE_LABEL[mode].toLowerCase() + ' route…');
      routeDebounced();
    }
  }
  modeBtns.forEach((b, i) => {
    b.addEventListener('click', () => setMode(b.dataset.mode));
    b.addEventListener('keydown', (e) => {
      const step = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : e.key === 'ArrowLeft' || e.key === 'ArrowUp' ? -1 : 0;
      if (step) { e.preventDefault(); setMode(modeBtns[(i + step + modeBtns.length) % modeBtns.length].dataset.mode, true); }
    });
  });

  /* ================================================================= routing */
  let routeAbort = null, routeSeq = 0;
  const routeLayer = L.layerGroup().addTo(map);

  function invalidateRoute() {
    // A point changed: the old line is no longer valid. Remove it right away; a new one is requested by the caller.
    routeLayer.clearLayers(); state.routes = []; el.summary.hidden = true; refreshEmpty();
  }
  function resetRoute(keepPoints) {
    if (routeAbort) routeAbort.abort(); routeSeq++;
    routeDebounced.cancel(); routeLayer.clearLayers();
    state.routes = []; el.summary.hidden = true;
    if (!keepPoints) { state.dest = null; inputs.dest.value = ''; syncClear('dest'); placeMarker('dest'); }
    hideStatus(); refreshEmpty();
  }

  function mapPadding() {
    if (isMobile()) return { tl: [30, 80], br: [30, (el.panel.offsetHeight || 150) + 30] };
    return { tl: [el.panel.offsetWidth + 56, 90], br: [60, 60] };
  }
  function fitRoute() {
    const r = state.routes[state.selected]; if (!r) return;
    const p = mapPadding();
    map.fitBounds(L.latLngBounds(r.coords), { paddingTopLeft: p.tl, paddingBottomRight: p.br, maxZoom: 17 });
  }

  function drawRoutes() {
    routeLayer.clearLayers();
    state.routes.forEach((r, i) => {
      if (i === state.selected || state.navigating) return;   // only the active route is shown while navigating
      L.polyline(r.coords, { color: '#fff', weight: 9, opacity: 0.9, interactive: false }).addTo(routeLayer);
      L.polyline(r.coords, { color: '#7C8FA6', weight: 5, opacity: 0.95 }).on('click', () => selectRoute(i)).addTo(routeLayer);
    });
    const r = state.routes[state.selected]; if (!r) return;
    L.polyline(r.coords, { color: '#fff', weight: 11, opacity: 0.95, lineCap: 'round', interactive: false }).addTo(routeLayer);
    L.polyline(r.coords, { color: '#2F5BEA', weight: 6, opacity: 1, lineCap: 'round', lineJoin: 'round', interactive: false }).addTo(routeLayer);
  }
  function selectRoute(i) {
    state.selected = i; drawRoutes(); renderSummary();
    if (state.navigating) rebuildNavigator();
  }

  /** @returns {Promise<{ok:boolean, error?:object}>} */
  async function calcRoute() {
    if (!state.start || !state.dest) {
      showStatus('info', 'Choose both points', 'Add a starting point and a destination to see directions.');
      return { ok: false };
    }
    if (U.haversine(state.start, state.dest) < 15) {
      showStatus('warn', 'Start and destination are the same place', 'Choose two different points to get a route.');
      return { ok: false };
    }
    if (routeAbort) routeAbort.abort();
    const ac = new AbortController(); routeAbort = ac; const id = ++routeSeq;
    el.go.disabled = true;
    showStatus('loading', 'Finding the best ' + MODE_LABEL[state.mode].toLowerCase() + ' route…');
    try {
      const routes = await S.route(state.start, state.dest, state.mode, { signal: ac.signal });
      if (id !== routeSeq) return { ok: false };
      state.routes = routes; state.selected = 0;
      drawRoutes(); renderSummary(); hideStatus();
      if (!state.navigating) { if (isMobile()) setSheet('half'); fitRoute(); }
      return { ok: true };
    } catch (e) {
      if (e.name === 'AbortError' || id !== routeSeq) return { ok: false };
      routeLayer.clearLayers(); state.routes = []; el.summary.hidden = true;
      const retryable = e.code !== 'NO_ROUTE';
      showStatus('error', e.code === 'NO_ROUTE' ? 'No route found' : 'Could not calculate the route', e.message,
        retryable ? [{ label: 'Retry', cls: 'primary', onClick: () => calcRoute() }] : null);
      return { ok: false, error: e };
    } finally { if (id === routeSeq) el.go.disabled = false; }
  }

  /* ------------------------------------------------------------ route summary */
  const ROT = { straight: 0, 'slight right': 45, right: 90, 'sharp right': 135, uturn: 180, 'sharp left': -135, left: -90, 'slight left': -45 };
  function stepIcon(step) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg'); svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('width', '22'); svg.setAttribute('height', '22'); svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS(ns, 'path'); path.setAttribute('fill', 'currentColor');
    if (step && step.type === 'arrive') {
      path.setAttribute('d', 'M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.500A2.500 2.500 0 1 1 12 6.500a2.500 2.500 0 0 1 0 5z');
    } else if (step && /roundabout|rotary/.test(step.type)) {
      path.setAttribute('d', 'M12 4a8 8 0 1 0 8 8h-2.500a5.500 5.500 0 1 1-5.500-5.500V10l4-4-4-4v2z');
    } else {
      path.setAttribute('d', 'M12 3l-7 8h4.500v10h5V11H19z');
      const rot = step && step.type !== 'depart' ? (ROT[step.modifier] || 0) : 0;
      svg.style.transform = 'rotate(' + rot + 'deg)';
    }
    svg.appendChild(path); return svg;
  }
  function renderSummary() {
    const r = state.routes[state.selected]; if (!r) { el.summary.hidden = true; return; }
    $('#sumMode').textContent = MODE_LABEL[state.mode];
    $('#sumTime').textContent = U.fmtDuration(r.duration);
    $('#sumDist').textContent = U.fmtDistance(r.distance);
    $('#sumFrom').textContent = state.start.label; $('#sumTo').textContent = state.dest.label;
    // alternatives
    el.alts.textContent = '';
    if (state.routes.length > 1) {
      state.routes.forEach((alt, i) => {
        const b = document.createElement('button'); b.type = 'button'; b.className = 'alt'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', i === state.selected);
        const l = document.createElement('span'); l.textContent = (i === 0 ? 'Recommended' : 'Alternative ' + i);
        const rgt = document.createElement('span'); const t = document.createElement('strong'); t.textContent = U.fmtDuration(alt.duration);
        const d = document.createElement('small'); d.textContent = ' · ' + U.fmtDistance(alt.distance); rgt.append(t, d);
        b.append(l, rgt); b.addEventListener('click', () => selectRoute(i)); el.alts.appendChild(b);
      });
      el.alts.hidden = false;
    } else el.alts.hidden = true;
    // directions
    el.steps.textContent = '';
    r.steps.forEach((s) => {
      const li = document.createElement('li');
      const ic = document.createElement('span'); ic.className = 'step-ic'; ic.appendChild(stepIcon(s));
      const tx = document.createElement('span'); tx.className = 'step-txt'; tx.textContent = s.text;
      li.append(ic, tx);
      if (s.type !== 'arrive' && s.distance > 0) { const d = document.createElement('span'); d.className = 'step-dist'; d.textContent = U.fmtDistance(s.distance); li.appendChild(d); }
      li.style.cursor = s.location ? 'pointer' : '';
      if (s.location) li.addEventListener('click', () => map.flyTo(s.location, 17, { duration: 0.6 }));
      el.steps.appendChild(li);
    });
    $('#stepCount').textContent = '(' + r.steps.length + ' steps)';
    el.summary.hidden = false; el.empty.hidden = true;
  }

  /* =============================================================== my location */
  let meMarker = null, meCircle = null, meAnim = null;
  function ensureMe(fix) {
    if (meMarker) return;
    meMarker = L.marker([fix.lat, fix.lng], {
      icon: L.divIcon({ className: '', html: '<div class="wm-me"><span class="ring"></span><span class="dot"></span><span class="cone"></span></div>', iconSize: [22, 22], iconAnchor: [11, 11] }),
      zIndexOffset: 1000, interactive: false, keyboard: false
    }).addTo(map);
    meCircle = L.circle([fix.lat, fix.lng], { radius: Math.min(fix.accuracy, 5000), color: '#1A73E8', weight: 1, fillColor: '#1A73E8', fillOpacity: 0.12, interactive: false }).addTo(map);
  }
  /** Glide the marker to its new position instead of jumping (skipped for the first fix and large jumps). */
  function moveMe(fix) {
    ensureMe(fix);
    const from = meMarker.getLatLng(), to = L.latLng(fix.lat, fix.lng);
    meCircle.setRadius(Math.min(fix.accuracy, 5000));
    const root = meMarker.getElement && meMarker.getElement(); const inner = root && root.firstChild;
    if (inner) { inner.classList.toggle('has-heading', fix.heading !== null); if (fix.heading !== null) inner.style.setProperty('--h', fix.heading + 'deg'); }
    if (meAnim) cancelAnimationFrame(meAnim);
    const dist = from.distanceTo(to);
    if (dist < 1 || dist > 500 || window.matchMedia('(prefers-reduced-motion:reduce)').matches) { meMarker.setLatLng(to); meCircle.setLatLng(to); return; }
    const t0 = performance.now(), dur = 600;
    (function step(now) {
      const k = Math.min(1, (now - t0) / dur);
      const ll = L.latLng(from.lat + (to.lat - from.lat) * k, from.lng + (to.lng - from.lng) * k);
      meMarker.setLatLng(ll); meCircle.setLatLng(ll);
      if (k < 1) meAnim = requestAnimationFrame(step);
    })(t0);
  }

  async function locateMe(opts) {
    opts = opts || {};
    el.locate.classList.add('busy'); el.locate.disabled = true;
    try {
      const fix = await G.locateOnce();
      state.me = fix; moveMe(fix);
      const b = meCircle.getBounds().pad(0.5);
      map.flyToBounds(b, { maxZoom: C.map.locateZoom, duration: 0.8 });
      if (fix.accuracy > 1000) showStatus('warn', 'Approximate location only', 'Your device reported an accuracy of about ' + U.fmtDistance(fix.accuracy) + ' (often a Wi-Fi or network estimate). Move outdoors or turn on GPS for a precise position.');
      else toast('Location found (accurate to about ' + Math.max(1, Math.round(fix.accuracy)) + ' m)');
      if (opts.asStart || (!state.start && !opts.noAutoStart)) setPoint('start', { lat: fix.lat, lng: fix.lng, label: 'My location', source: 'gps' }, { fly: false });
      return fix;
    } catch (err) {
      showStatus('error', err.title, err.message, [
        err.retry ? { label: 'Retry', cls: 'primary', onClick: () => locateMe(opts) } : null,
        { label: 'Pick start on map', onClick: () => startPick('start') }
      ].filter(Boolean));
      return null;
    } finally { el.locate.classList.remove('busy'); el.locate.disabled = false; }
  }
  function useMyLocationAsStart() { return locateMe({ asStart: true }); }

  /* ================================================================== tracking */
  const tracker = G.createTracker({
    onFix: onTrackFix,
    onStatus: onTrackStatus,
    onError: (e, transient) => {
      if (transient) { toast(e.title + '. Still trying…'); return; }
      setTrackUI(false);
      if (state.navigating) { showNavAlert('warn', e.title + '. ' + e.message); return; }
      showStatus('error', e.title, e.message, [{ label: 'Retry', cls: 'primary', onClick: () => startTracking() }]);
    }
  });
  function setTrackUI(on) {
    el.track.setAttribute('aria-pressed', on);
    el.track.title = on ? 'Stop live tracking' : 'Start live tracking';
    el.track.setAttribute('aria-label', on ? 'Stop live tracking' : 'Start live tracking');
    el.chip.hidden = !on || state.navigating;
  }
  function startTracking(byNav) {
    if (tracker.active) return true;   // never create a second watcher
    state.trackedByNav = !!byNav;
    const ok = tracker.start();
    setTrackUI(ok);
    if (ok && !byNav) toast('Live tracking on. It works while this page is open; phones may pause it in the background or when locked.');
    return ok;
  }
  function stopTracking() {
    tracker.stop(); state.trackedByNav = false; setTrackUI(false);
  }
  function onTrackStatus(s) {
    el.chipState.textContent = s.state === 'tracking' && s.accuracy ? 'Tracking · ±' + Math.round(s.accuracy) + ' m' : s.message;
    const pulse = $('.pulse', el.chip); pulse.className = 'pulse' + (s.state === 'weak' ? ' weak' : s.state === 'waiting' ? ' waiting' : '');
    if (state.navigating) el.navAcc.textContent = s.accuracy ? '±' + Math.round(s.accuracy) + ' m' : '…';
    if (s.state === 'waiting' && state.navigating) showNavAlert('warn', 'Waiting for a GPS signal… your position may be out of date.');
  }
  let firstTrackFix = true;
  function onTrackFix(fix) {
    state.me = fix; moveMe(fix);
    el.chipCoords.textContent = U.fmtCoord(fix.lat, fix.lng);
    if (state.follow) {
      const ll = [fix.lat, fix.lng];
      if (firstTrackFix) { map.setView(ll, Math.max(map.getZoom(), state.navigating ? 17 : 16), { animate: true }); firstTrackFix = false; }
      else map.panTo(ll, { animate: true, duration: 0.5 });
    }
    if (state.navigating) navUpdate(fix);
  }
  function setFollow(on, msg) {
    state.follow = on;
    el.follow.setAttribute('aria-pressed', on); el.navFollow.setAttribute('aria-pressed', on);
    if (on && state.me) map.panTo([state.me.lat, state.me.lng]);
    if (msg) toast(msg);
  }
  map.on('dragstart', () => { if (state.follow && tracker.active) setFollow(false, 'Follow is off. Tap Follow to re-centre on you.'); });

  /* ================================================================= navigation */
  function rebuildNavigator() {
    const r = state.routes[state.selected];
    state.navigator = WM.navigation.createNavigator(r, state.dest, C.nav);
    state.arrivedShown = false; hideNavAlert();
    el.navRemain.textContent = U.fmtDistance(r.distance); el.navTime.textContent = '~' + U.fmtDuration(r.duration);
    setNavBanner(r.steps[0], r.steps[0] ? r.steps[0].distance : 0, r.steps[1]);
  }
  function setNavBanner(step, dist, after) {
    el.navDist.textContent = step && step.type === 'arrive' ? 'Arrive' : U.fmtDistance(dist);
    el.navInstr.textContent = step ? step.text : 'Continue to your destination';
    el.navThen.textContent = after ? 'Then: ' + after.text : '';
    el.navIcon.textContent = ''; el.navIcon.appendChild(stepIcon(step));
    const svg = el.navIcon.firstChild; svg.setAttribute('width', '32'); svg.setAttribute('height', '32');
  }
  function showNavAlert(type, text, actions) {
    el.navAlert.className = 'nav-alert ' + type; el.navAlert.textContent = text;
    if (actions && actions.length) {
      const row = document.createElement('div'); row.className = 'row';
      actions.forEach((a) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'btn sm ' + (a.cls || 'ghost'); b.textContent = a.label; b.addEventListener('click', a.onClick); row.appendChild(b); });
      el.navAlert.appendChild(row);
    }
    el.navAlert.hidden = false;
  }
  function hideNavAlert() { el.navAlert.hidden = true; }

  function startNavigation() {
    const r = state.routes[state.selected];
    if (!r) { toast('Calculate a route first.'); return; }
    endPick();
    state.navigating = true; document.body.classList.add('navigating');
    el.navBanner.hidden = false; el.navBar.hidden = false; el.chip.hidden = true;
    firstTrackFix = true; state.follow = true; setFollow(true);
    rebuildNavigator(); drawRoutes();
    el.navAcc.textContent = '…'; el.navStop.textContent = 'End navigation';
    showNavAlert('ok', 'Waiting for your GPS position…');
    setBottomInset(el.navBar.offsetHeight + 10);
    fitRoute();
    // Navigation needs live position; start the (single) watcher if it is not already running.
    const wasTracking = tracker.active;
    if (!startTracking(true)) { /* error already shown by the tracker's onError */ }
    if (wasTracking) { state.trackedByNav = false; if (state.me) navUpdate(state.me); }
    setTimeout(() => map.invalidateSize(), 50);
  }
  function stopNavigation() {
    state.navigating = false; state.navigator = null; document.body.classList.remove('navigating'); drawRoutes();
    el.navBanner.hidden = true; el.navBar.hidden = true; hideNavAlert();
    if (state.trackedByNav) stopTracking(); else setTrackUI(tracker.active);
    setSheet('half'); setTimeout(() => { map.invalidateSize(); fitRoute(); }, 60);
  }
  function navUpdate(fix) {
    if (!state.navigator) return;
    const s = state.navigator.update(fix);
    el.navAcc.textContent = '±' + Math.round(fix.accuracy) + ' m';
    if (!s.usable) { showNavAlert('warn', 'GPS accuracy is low (±' + Math.round(fix.accuracy) + ' m), so progress is paused until the signal improves.'); return; }
    el.navRemain.textContent = U.fmtDistance(s.remaining);
    el.navTime.textContent = '~' + U.fmtDuration(s.remainingTime);
    const steps = state.navigator.steps;
    if (s.next) setNavBanner(s.next, s.toNext, steps[s.stepIndex + 2]);
    else setNavBanner(steps[steps.length - 1] || null, s.remaining, null);
    if (s.arrived) {
      if (!state.arrivedShown) { state.arrivedShown = true; el.navStop.textContent = 'Finish'; }
      el.navDist.textContent = 'Arrived'; el.navInstr.textContent = 'You are within about ' + C.nav.arriveM + ' m of your destination.'; el.navThen.textContent = '';
      showNavAlert('ok', 'You have arrived. GPS can be off by several metres, so the exact spot may be a little further.');
    } else if (s.offRoute) {
      showNavAlert('warn', 'You seem to be off the route (about ' + U.fmtDistance(s.offDistance) + ' away).', [
        { label: 'Recalculate from here', cls: 'primary', onClick: () => recalcFromHere() }
      ]);
    } else hideNavAlert();
  }
  async function recalcFromHere() {
    if (!state.me) return;
    showNavAlert('warn', 'Recalculating from your current position…');
    state.start = { lat: state.me.lat, lng: state.me.lng, label: 'My location', source: 'gps' };
    inputs.start.value = 'My location'; syncClear('start'); placeMarker('start');
    const res = await calcRoute();
    if (res.ok && state.navigating) { rebuildNavigator(); fitRoute(); toast('New route ready.'); }
    else if (state.navigating) showNavAlert('warn', (res.error && res.error.message) || 'Could not recalculate the route.', [{ label: 'Try again', cls: 'primary', onClick: () => recalcFromHere() }]);
  }

  /* ================================================================== wiring */
  el.form.addEventListener('submit', (e) => {
    e.preventDefault();
    for (const kind of ['start', 'dest']) {
      const text = inputs[kind].value.trim(), pt = state[kind];
      if (text && (!pt || pt.label !== text)) { searchField(kind); showStatus('info', 'Choose a result', 'Pick one of the search results for the ' + (kind === 'start' ? 'starting point' : 'destination') + '.'); return; }
    }
    calcRoute();
  });
  el.swap.addEventListener('click', () => {
    const a = state.start, b = state.dest;
    state.start = b; state.dest = a;
    inputs.start.value = b ? b.label : ''; inputs.dest.value = a ? a.label : '';
    ['start', 'dest'].forEach((k) => { syncClear(k); placeMarker(k); });
    invalidateRoute();
    if (state.start && state.dest) calcRoute();
  });
  $$('.chip[data-quick]').forEach((c) => c.addEventListener('click', () => {
    const q = c.dataset.quick;
    if (q === 'mystart') useMyLocationAsStart(); else if (q === 'pickstart') startPick('start'); else if (q === 'pickdest') startPick('dest');
  }));
  el.locate.addEventListener('click', () => locateMe({ noAutoStart: false }));
  el.track.addEventListener('click', () => { if (tracker.active) { if (state.navigating) return; stopTracking(); toast('Tracking stopped.'); } else startTracking(false); });
  el.stopTrack.addEventListener('click', () => { stopTracking(); toast('Tracking stopped.'); });
  el.follow.addEventListener('click', () => setFollow(!state.follow));
  el.navFollow.addEventListener('click', () => setFollow(!state.follow));
  $('#startNavBtn').addEventListener('click', startNavigation);
  el.navStop.addEventListener('click', stopNavigation);
  $('#resetBtn').addEventListener('click', () => { resetRoute(false); map.setView(state.start ? [state.start.lat, state.start.lng] : map.getCenter(), map.getZoom()); });
  el.openSearch.addEventListener('click', () => { if (isMobile()) setSheet('half'); el.dest.focus(); });

  // Page lifecycle: nothing is kept after the tab closes; the watcher is released explicitly.
  window.addEventListener('pagehide', () => { if (tracker.active) tracker.stop(); });

  setSheet('half'); refreshEmpty();
  // Test/debug hook (read-only use): lets automated tests inspect state without touching the DOM.
  WM.app = { state, map, calcRoute, setPoint, setMode, startNavigation, stopNavigation, locateMe, startTracking, stopTracking, tracker };
})();
