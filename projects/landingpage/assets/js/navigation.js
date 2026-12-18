/**
 * Route-progress tracking for navigation mode (pure logic, no DOM, so it can be unit-tested).
 *
 * Given the selected route and a stream of GPS fixes it works out:
 *  - how far along the route the user is (by snapping the fix to the route line),
 *  - the current/next manoeuvre and distance to it,
 *  - remaining distance and an estimated remaining time (route duration scaled by distance left),
 *  - whether the user has left the route (needs several consecutive fixes beyond a threshold), and
 *  - whether they have arrived (close to the destination with a reasonably accurate fix).
 *
 * Limits: GPS in a browser is noisy, so every decision is thresholded. The time estimate is a simple
 * proportion of the route's planned duration, not live traffic.
 */
(function (root) {
  'use strict';
  const WM = (root.WM = root.WM || {});
  const U = () => WM.util;

  function createNavigator(route, destination, cfg) {
    const util = U();
    const index = util.buildRouteIndex(route.coords);
    const scale = index.length > 0 ? route.distance / index.length : 1;

    // Distance along the route at which each step begins.
    const starts = [];
    let acc = 0;
    route.steps.forEach((s) => { starts.push(acc); acc += s.distance; });

    let lastSeg = 0, offCount = 0, arrived = false;

    function update(fix) {
      const usable = fix.accuracy <= cfg.maxUsableAccuracyM;
      const proj = util.projectOnRoute(index, fix, lastSeg);
      if (usable) lastSeg = proj.seg;

      const along = Math.min(route.distance, proj.along * scale);
      const remaining = Math.max(0, route.distance - along);
      const threshold = Math.max(cfg.offRouteMinM, fix.accuracy * cfg.offRouteAccuracyFactor);

      if (usable) offCount = proj.dist > threshold ? offCount + 1 : 0;
      const offRoute = offCount >= cfg.offRouteConfirmCount;

      let stepIndex = 0;
      for (let i = 0; i < starts.length; i++) { if (starts[i] <= along + 1) stepIndex = i; }
      const next = route.steps[stepIndex + 1] || null;
      const toNext = next ? Math.max(0, starts[stepIndex + 1] - along) : remaining;

      const straight = util.haversine(fix, destination);
      if (!arrived && usable && fix.accuracy <= cfg.arriveM * 2 && straight <= cfg.arriveM) arrived = true;

      return {
        usable,
        along,
        remaining,
        remainingTime: route.distance > 0 ? route.duration * (remaining / route.distance) : 0,
        offRoute,
        offDistance: proj.dist,
        stepIndex,
        current: route.steps[stepIndex] || null,
        next,
        toNext,
        straightToDestination: straight,
        arrived
      };
    }

    return { update, get steps() { return route.steps; } };
  }

  WM.navigation = { createNavigator };
})(typeof window !== 'undefined' ? window : globalThis);
