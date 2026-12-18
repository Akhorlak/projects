/**
 * Browser geolocation: one-off "locate me" and continuous tracking (watchPosition).
 *
 * Nothing here is sent anywhere or stored; fixes are only handed to the callbacks supplied by the app.
 * Limits to keep in mind: browsers can throttle or pause watchPosition when the tab is hidden or the screen
 * is locked, and Geolocation only works on HTTPS (or localhost).
 */
(function (root) {
  'use strict';
  const WM = (root.WM = root.WM || {});

  function supportIssue() {
    if (typeof navigator === 'undefined' || !('geolocation' in navigator) || !navigator.geolocation) {
      return { code: 'UNSUPPORTED', title: 'Location is not supported', message: 'This browser does not support location services. You can still search for places or pick points on the map.' };
    }
    const host = root.location ? root.location.hostname : '';
    if (root.isSecureContext === false && host !== 'localhost' && host !== '127.0.0.1') {
      return { code: 'INSECURE', title: 'Location needs a secure connection', message: 'Browsers only share location on HTTPS pages. Open this page with https:// to use location features.' };
    }
    return null;
  }

  /** Turn a GeolocationPositionError (or a support issue) into user-facing text. */
  function explainError(err) {
    if (err && err.title) return Object.assign({ retry: false }, err);
    switch (err && err.code) {
      case 1: return { code: 'DENIED', retry: true, title: 'Location permission is blocked', message: 'Allow location for this site in your browser or device settings (usually the lock icon beside the address bar), then press Retry. Or search for a starting point instead.' };
      case 2: return { code: 'UNAVAILABLE', retry: true, title: 'Your location is unavailable', message: 'Your device could not work out where you are. Check that location services are on and that you have a GPS or network signal, then retry.' };
      case 3: return { code: 'TIMEOUT', retry: true, title: 'Location request timed out', message: 'It took too long to get a location fix. Try again, ideally with a clear view of the sky or a Wi-Fi connection.' };
      default: return { code: 'UNKNOWN', retry: true, title: 'Could not get your location', message: 'Something went wrong while reading your location. Please try again.' };
    }
  }

  /** Validate a browser position object and convert it to a plain fix. Returns null if it is not trustworthy. */
  function toFix(pos) {
    const c = pos && pos.coords;
    if (!c || !isFinite(c.latitude) || !isFinite(c.longitude) || Math.abs(c.latitude) > 90 || Math.abs(c.longitude) > 180) return null;
    const speedOk = isFinite(c.speed) && c.speed > 0.5;
    return {
      lat: c.latitude,
      lng: c.longitude,
      accuracy: isFinite(c.accuracy) ? c.accuracy : Infinity,
      // Only report a heading the device itself provides (and only while actually moving).
      heading: isFinite(c.heading) && speedOk ? c.heading : null,
      speed: isFinite(c.speed) ? c.speed : null,
      time: pos.timestamp || Date.now()
    };
  }

  /** One-off position. Resolves with a fix or rejects with explainError() output. */
  function locateOnce() {
    return new Promise((resolve, reject) => {
      const issue = supportIssue();
      if (issue) return reject(explainError(issue));
      navigator.geolocation.getCurrentPosition(
        (pos) => { const fix = toFix(pos); fix ? resolve(fix) : reject(explainError({ code: 2 })); },
        (err) => reject(explainError(err)),
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 5000 }
      );
    });
  }

  /**
   * Continuous tracker. Only ever one watcher at a time; start() while active is a no-op.
   * handlers: onFix(fix), onStatus({state, message, accuracy}), onError(explained)
   * states: 'starting' | 'tracking' | 'weak' | 'waiting' | 'stopped'
   */
  function createTracker(handlers) {
    const cfg = () => WM.config.tracking;
    let watchId = null, staleTimer = null, last = null, lastAcceptAt = 0, lastEventAt = 0;

    function status(state, message, accuracy) { handlers.onStatus && handlers.onStatus({ state, message, accuracy }); }

    function onPosition(pos) {
      lastEventAt = Date.now();
      const fix = toFix(pos);
      if (!fix) return;
      const t = cfg();
      if (last) {
        // A suddenly much worse fix is usually the device falling back to cell/Wi-Fi: ignore it, keep the good one.
        if (fix.accuracy > t.weakAccuracyM && fix.accuracy > last.accuracy * 2) {
          status('weak', 'Weak GPS signal (±' + Math.round(fix.accuracy) + ' m)', fix.accuracy);
          return;
        }
        // Ignore jitter: movement smaller than a fraction of the reported accuracy.
        const moved = WM.util.haversine(last, fix);
        const minMove = Math.max(t.minMoveFloorM, Math.min(fix.accuracy * 0.5, t.minMoveCapM));
        const improved = fix.accuracy < last.accuracy * 0.7;
        if (moved < minMove && !improved && Date.now() - lastAcceptAt < t.heartbeatMs) return;
      }
      last = fix;
      lastAcceptAt = Date.now();
      status(fix.accuracy > t.weakAccuracyM ? 'weak' : 'tracking', fix.accuracy > t.weakAccuracyM ? 'Low accuracy (±' + Math.round(fix.accuracy) + ' m)' : 'Tracking', fix.accuracy);
      handlers.onFix && handlers.onFix(fix);
    }

    function onError(err) {
      const e = explainError(err);
      // Timeouts and temporary unavailability keep the watcher alive; permission loss ends tracking.
      if (err && err.code === 1) { stop(); handlers.onError && handlers.onError(e); return; }
      status('waiting', e.title, null);
      handlers.onError && handlers.onError(e, true);
    }

    function start() {
      if (watchId !== null) return true;
      const issue = supportIssue();
      if (issue) { handlers.onError && handlers.onError(explainError(issue)); return false; }
      last = null; lastAcceptAt = 0; lastEventAt = Date.now();
      status('starting', 'Waiting for GPS…', null);
      watchId = navigator.geolocation.watchPosition(onPosition, onError, { enableHighAccuracy: true, maximumAge: 1000, timeout: 20000 });
      staleTimer = setInterval(() => {
        if (watchId !== null && Date.now() - lastEventAt > cfg().staleMs) status('waiting', 'No GPS updates recently. Waiting for signal…', null);
      }, 5000);
      return true;
    }

    function stop() {
      if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
      if (staleTimer) { clearInterval(staleTimer); staleTimer = null; }
      last = null;
      status('stopped', 'Tracking stopped', null);
    }

    return { start, stop, get active() { return watchId !== null; }, get lastFix() { return last; } };
  }

  WM.location = { supportIssue, explainError, toFix, locateOnce, createTracker };
})(typeof window !== 'undefined' ? window : globalThis);
