/**
 * Waymark configuration.  Everything provider-specific lives here so you can swap services
 * without touching the application code.  No secret keys belong in this file: it is public.
 */
(function (root) {
  'use strict';
  const WM = (root.WM = root.WM || {});

  WM.config = {
    // Map tiles. The public OpenStreetMap tile server is fine for a portfolio demo but its usage policy
    // forbids heavy or commercial traffic. See README.md for drop-in alternatives.
    tiles: {
      url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
      maxZoom: 19
    },

    // Place search (Nominatim). The public instance allows at most 1 request/second and does NOT allow
    // search-as-you-type, so Waymark only searches when the user presses Enter or the search button.
    geocoder: {
      base: 'https://nominatim.openstreetmap.org',
      minIntervalMs: 1100,
      limit: 5,
      email: ''            // optional: your contact email, sent as the "email" parameter (recommended by Nominatim)
    },

    // Routing (OSRM run by FOSSGIS). The demo server exposes separate car / bike / foot instances via path
    // prefixes; the plain router.project-osrm.org demo only returns car routes. Limit: 1 request/second,
    // reasonable non-commercial use, no uptime guarantee.
    routing: {
      base: 'https://routing.openstreetmap.de',
      minIntervalMs: 1100,
      alternatives: true,
      profiles: { driving: 'routed-car', cycling: 'routed-bike', walking: 'routed-foot' }
    },

    // Initial map view before the visitor does anything (it is NOT presented as their location).
    map: { center: [9.08, 8.68], zoom: 6, locateZoom: 16 },

    // GPS handling
    tracking: {
      minMoveFloorM: 3,        // ignore movements smaller than this ...
      minMoveCapM: 25,         // ... or half the reported accuracy, capped at this value
      weakAccuracyM: 150,      // fixes worse than this (and much worse than the last one) are treated as weak signal
      heartbeatMs: 15000,      // always accept a fix after this long so the status stays fresh
      staleMs: 20000           // no fix for this long while tracking = "waiting for GPS"
    },

    // Navigation thresholds
    nav: {
      maxUsableAccuracyM: 100, // fixes less accurate than this are not used for route progress
      offRouteMinM: 50,        // distance from the route line that counts as off-route ...
      offRouteAccuracyFactor: 1.5, // ... or this multiple of the reported accuracy, whichever is larger
      offRouteConfirmCount: 3, // consecutive off-route fixes required before warning
      arriveM: 30              // straight-line distance to the destination that counts as arrival
    }
  };
})(typeof window !== 'undefined' ? window : globalThis);
