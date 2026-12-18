/** Small, dependency-free helpers: formatting, distance maths, route projection. */
(function (root) {
  'use strict';
  const WM = (root.WM = root.WM || {});
  const EARTH_R = 6371008.8;
  const rad = (d) => (d * Math.PI) / 180;

  /** Great-circle distance in metres between {lat,lng} points. */
  function haversine(a, b) {
    const dLat = rad(b.lat - a.lat), dLng = rad(b.lng - a.lng);
    const s = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;
    return 2 * EARTH_R * Math.asin(Math.min(1, Math.sqrt(s)));
  }

  /** "850 m", "1.2 km", "14 km". */
  function fmtDistance(m) {
    if (!isFinite(m) || m < 0) return '–';
    if (m < 1000) {
      const step = m < 100 ? 5 : 10;
      const r = Math.round(m / step) * step;
      if (r < 1000) return r + ' m';
    }
    const km = m / 1000;
    return (km < 10 ? km.toFixed(1) : String(Math.round(km))) + ' km';
  }

  /** "< 1 min", "12 min", "1 h 5 min". */
  function fmtDuration(s) {
    if (!isFinite(s) || s < 0) return '–';
    if (s < 60) return '< 1 min';
    const min = Math.round(s / 60);
    if (min < 60) return min + ' min';
    const h = Math.floor(min / 60), m = min % 60;
    return m ? h + ' h ' + m + ' min' : h + ' h';
  }

  const fmtCoord = (lat, lng) => lat.toFixed(5) + ', ' + lng.toFixed(5);

  function esc(str) {
    return String(str).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function abortError() {
    const e = new Error('Aborted');
    e.name = 'AbortError';
    return e;
  }

  /** setTimeout as a promise that rejects with AbortError if the signal fires first. */
  function sleep(ms, signal) {
    return new Promise((resolve, reject) => {
      if (signal && signal.aborted) return reject(abortError());
      const t = setTimeout(() => { if (signal) signal.removeEventListener('abort', onAbort); resolve(); }, ms);
      function onAbort() { clearTimeout(t); reject(abortError()); }
      if (signal) signal.addEventListener('abort', onAbort, { once: true });
    });
  }

  function debounce(fn, ms) {
    let t;
    const d = (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
    d.cancel = () => clearTimeout(t);
    return d;
  }

  /* ---------- route geometry ---------- */

  /** Pre-compute cumulative distances for a polyline of [lat,lng] pairs. */
  function buildRouteIndex(coords) {
    const cum = [0];
    for (let i = 1; i < coords.length; i++) {
      cum.push(cum[i - 1] + haversine({ lat: coords[i - 1][0], lng: coords[i - 1][1] }, { lat: coords[i][0], lng: coords[i][1] }));
    }
    return { coords, cum, length: cum[cum.length - 1] || 0 };
  }

  function scanSegments(index, p, from, to) {
    const cos = Math.cos(rad(p.lat));
    let best = { dist: Infinity, along: 0, seg: from };
    for (let i = from; i < to; i++) {
      const a = index.coords[i], b = index.coords[i + 1];
      // local flat projection (metres) with the query point at the origin
      const ax = (a[1] - p.lng) * 111320 * cos, ay = (a[0] - p.lat) * 110540;
      const bx = (b[1] - p.lng) * 111320 * cos, by = (b[0] - p.lat) * 110540;
      const dx = bx - ax, dy = by - ay, len2 = dx * dx + dy * dy;
      let t = len2 ? -(ax * dx + ay * dy) / len2 : 0;
      t = Math.max(0, Math.min(1, t));
      const d = Math.hypot(ax + t * dx, ay + t * dy);
      if (d < best.dist) best = { dist: d, along: index.cum[i] + t * (index.cum[i + 1] - index.cum[i]), seg: i };
    }
    return best;
  }

  /**
   * Nearest point on the route to p: {dist (m off the line), along (m from the start), seg}.
   * `hintSeg` (the previous result) narrows the search so out-and-back routes do not snap to the
   * wrong half; if that window is far from p we fall back to scanning the whole line.
   */
  function projectOnRoute(index, p, hintSeg) {
    const last = index.coords.length - 1;
    if (last < 1) return { dist: Infinity, along: 0, seg: 0 };
    if (typeof hintSeg === 'number') {
      const from = Math.max(0, hintSeg - 15), to = Math.min(last, hintSeg + 250);
      const local = scanSegments(index, p, from, to);
      if (local.dist < 100) return local;
    }
    return scanSegments(index, p, 0, last);
  }

  WM.util = { haversine, fmtDistance, fmtDuration, fmtCoord, esc, abortError, sleep, debounce, buildRouteIndex, projectOnRoute };
})(typeof window !== 'undefined' ? window : globalThis);
