/**
 * Network services: place search + reverse geocoding (Nominatim) and routing (OSRM / FOSSGIS).
 *
 * Both public servers allow at most ~1 request per second, so every request goes through a RequestGate
 * that spaces calls out, and callers pass an AbortSignal so superseded requests are cancelled before
 * they are ever sent. Results are cached for the page session. No user data is stored.
 */
(function (root) {
  'use strict';
  const WM = (root.WM = root.WM || {});
  const U = () => WM.util;

  /** Serialises requests and enforces a minimum gap between them. */
  class RequestGate {
    constructor(minMs) { this.minMs = minMs; this.last = 0; this.chain = Promise.resolve(); }
    run(task, signal) {
      const p = this.chain.then(async () => {
        if (signal && signal.aborted) throw U().abortError();
        const wait = Math.max(0, this.last + this.minMs - Date.now());
        if (wait) await U().sleep(wait, signal);
        if (signal && signal.aborted) throw U().abortError();
        this.last = Date.now();
        return task();
      });
      this.chain = p.catch(() => {});
      return p;
    }
  }

  class ServiceError extends Error {
    constructor(code, message) { super(message); this.name = 'ServiceError'; this.code = code; }
  }

  async function getJson(url, signal) {
    let res;
    try {
      res = await fetch(url, { signal, headers: { Accept: 'application/json' } });
    } catch (e) {
      if (e && e.name === 'AbortError') throw e;
      throw new ServiceError('NETWORK', 'Could not reach the service. Check your internet connection and try again.');
    }
    if (res.status === 429) throw new ServiceError('RATE_LIMIT', 'The free service is busy (rate limit). Please wait a few seconds and retry.');
    if (!res.ok && res.status !== 400) throw new ServiceError('HTTP', 'The service returned an error (' + res.status + '). Please try again shortly.');
    try { return await res.json(); } catch (e) { throw new ServiceError('BAD_RESPONSE', 'The service sent an unreadable response.'); }
  }

  /* ---------- geocoding ---------- */
  const geoGate = () => (geoGate.g = geoGate.g || new RequestGate(WM.config.geocoder.minIntervalMs));
  const geoCache = new Map();

  function splitLabel(display) {
    const parts = String(display).split(',').map((s) => s.trim()).filter(Boolean);
    return { title: parts[0] || display, subtitle: parts.slice(1, 4).join(', ') };
  }

  /** Search for places. `bounds` ({west,south,east,north}) only biases results, it does not restrict them. */
  async function geocode(query, opts) {
    opts = opts || {};
    const c = WM.config.geocoder;
    const q = query.trim();
    const key = q.toLowerCase();
    if (geoCache.has(key)) return geoCache.get(key);
    const params = new URLSearchParams({ format: 'jsonv2', q, limit: String(c.limit), addressdetails: '0' });
    if (c.email) params.set('email', c.email);
    if (opts.bounds) params.set('viewbox', [opts.bounds.west, opts.bounds.north, opts.bounds.east, opts.bounds.south].join(','));
    const data = await geoGate().run(() => getJson(c.base + '/search?' + params.toString(), opts.signal), opts.signal);
    if (!Array.isArray(data)) throw new ServiceError('BAD_RESPONSE', 'The search service sent an unexpected response.');
    const results = data
      .map((r) => ({ lat: parseFloat(r.lat), lng: parseFloat(r.lon), label: r.display_name, ...splitLabel(r.display_name) }))
      .filter((r) => isFinite(r.lat) && isFinite(r.lng));
    geoCache.set(key, results);
    return results;
  }

  /** Coordinates -> readable name. Falls back to the caller to show raw coordinates on failure. */
  async function reverseGeocode(lat, lng, signal) {
    const c = WM.config.geocoder;
    const params = new URLSearchParams({ format: 'jsonv2', lat: String(lat), lon: String(lng), zoom: '18' });
    if (c.email) params.set('email', c.email);
    const data = await geoGate().run(() => getJson(c.base + '/reverse?' + params.toString(), signal), signal);
    if (!data || !data.display_name) return null;
    return data.display_name.split(',').map((s) => s.trim()).slice(0, 3).join(', ');
  }

  /* ---------- routing ---------- */
  const routeGate = () => (routeGate.g = routeGate.g || new RequestGate(WM.config.routing.minIntervalMs));

  const MODIFIERS = { 'slight left': 'slight left', 'slight right': 'slight right', 'sharp left': 'sharp left', 'sharp right': 'sharp right', left: 'left', right: 'right', straight: 'straight', uturn: 'uturn' };
  const COMPASS = ['north', 'north-east', 'east', 'south-east', 'south', 'south-west', 'west', 'north-west'];

  /** OSRM gives structured manoeuvres, not sentences, so build readable instructions here. */
  function describeStep(step) {
    const m = step.maneuver || {};
    const name = step.name ? step.name : '';
    const onto = name ? ' onto ' + name : '';
    const on = name ? ' on ' + name : '';
    const mod = MODIFIERS[m.modifier] || '';
    switch (m.type) {
      case 'depart': {
        const dir = typeof m.bearing_after === 'number' ? ' ' + COMPASS[Math.round(m.bearing_after / 45) % 8] : '';
        return 'Head' + dir + on;
      }
      case 'arrive':
        return 'Arrive at your destination' + (mod === 'left' || mod === 'right' ? ', on the ' + mod : '');
      case 'turn':
      case 'end of road':
        if (mod === 'uturn') return 'Make a U-turn' + on;
        if (mod === 'straight') return 'Continue straight' + on;
        return (m.type === 'end of road' ? 'At the end of the road, turn ' : 'Turn ') + (mod || 'ahead') + onto;
      case 'new name':
      case 'continue':
        if (mod && mod !== 'straight') return 'Continue ' + mod + on;
        return 'Continue' + (name ? ' on ' + name : ' straight');
      case 'merge': return 'Merge' + (mod && mod !== 'straight' ? ' ' + mod : '') + on;
      case 'on ramp': return 'Take the ramp' + (mod && mod !== 'straight' ? ' on the ' + mod.replace(/^(slight|sharp) /, '') : '') + onto;
      case 'off ramp': return 'Take the exit' + (mod && mod !== 'straight' ? ' on the ' + mod.replace(/^(slight|sharp) /, '') : '') + onto;
      case 'fork': return 'Keep ' + (mod.indexOf('left') >= 0 ? 'left' : mod.indexOf('right') >= 0 ? 'right' : 'straight') + ' at the fork' + onto;
      case 'roundabout':
      case 'rotary':
        return typeof m.exit === 'number' ? 'At the roundabout, take exit ' + m.exit + onto : 'Enter the roundabout' + onto;
      case 'roundabout turn': return 'At the roundabout, turn ' + (mod || 'ahead') + onto;
      case 'exit roundabout':
      case 'exit rotary': return 'Exit the roundabout' + onto;
      default: return 'Continue' + on;
    }
  }

  function parseRoute(r) {
    const steps = [];
    (r.legs || []).forEach((leg) => (leg.steps || []).forEach((s) => {
      const m = s.maneuver || {};
      steps.push({
        type: m.type || 'continue',
        modifier: m.modifier || '',
        text: describeStep(s),
        name: s.name || '',
        distance: s.distance || 0,
        duration: s.duration || 0,
        location: Array.isArray(m.location) ? [m.location[1], m.location[0]] : null
      });
    }));
    return {
      distance: r.distance,
      duration: r.duration,
      coords: r.geometry.coordinates.map((c) => [c[1], c[0]]),
      steps
    };
  }

  /**
   * Calculate routes between two {lat,lng} points for a mode ('driving' | 'cycling' | 'walking').
   * Returns an array of routes (first = recommended). Rejects with ServiceError(code='NO_ROUTE', ...) if none exists.
   */
  async function route(start, end, mode, opts) {
    opts = opts || {};
    const c = WM.config.routing;
    const prefix = c.profiles[mode];
    if (!prefix) throw new ServiceError('BAD_MODE', 'Unsupported travel mode: ' + mode);
    // FOSSGIS instances are addressed by path prefix; the profile segment after /route/v1/ is always "driving".
    const url = c.base + '/' + prefix + '/route/v1/driving/' +
      start.lng.toFixed(6) + ',' + start.lat.toFixed(6) + ';' + end.lng.toFixed(6) + ',' + end.lat.toFixed(6) +
      '?overview=full&geometries=geojson&steps=true&alternatives=' + (c.alternatives ? 'true' : 'false');
    const data = await routeGate().run(() => getJson(url, opts.signal), opts.signal);
    if (!data || data.code !== 'Ok' || !Array.isArray(data.routes) || !data.routes.length) {
      const code = data && data.code;
      if (code === 'NoRoute' || code === 'NoSegment') {
        throw new ServiceError('NO_ROUTE', 'No ' + mode + ' route could be found between these points. Try a different destination or travel mode.');
      }
      throw new ServiceError('ROUTE_FAILED', 'The routing service could not calculate this route' + (data && data.message ? ' (' + data.message + ')' : '') + '.');
    }
    return data.routes.slice(0, 3).map(parseRoute);
  }

  WM.services = { RequestGate, ServiceError, geocode, reverseGeocode, route, describeStep };
})(typeof window !== 'undefined' ? window : globalThis);
