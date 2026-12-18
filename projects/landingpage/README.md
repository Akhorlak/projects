# Waymark: interactive map, routes and live navigation

A redesign of `https://digital.akhorlak.com/landingpage/` ("GeoMap Premium"). Plain HTML, CSS and JavaScript:
no framework, no build step, no accounts, no API keys, nothing stored.

## What was there before

`index.php` was a single static page (it contained no PHP code) that loaded Mapbox GL JS and Tailwind from CDNs and
drew a straight search form with a Route button. It had no location detection, tracking, turn-by-turn directions, navigation mode or
phone layout. **Its Mapbox access token was visible in the page source.** Mapbox `pk.` tokens are designed for browsers,
but anyone can copy yours and spend your free quota. Restrict it to your domain in your Mapbox account (or rotate it).
Waymark does not use Mapbox, so this token is no longer needed by this page.

## Technology and why

| Part | Choice | Why / limits |
|---|---|---|
| Map | **Leaflet 1.9.4** (bundled in `vendor/leaflet/`) | Lightweight, open source, no key. |
| Tiles | **OpenStreetMap standard tiles** | Free, attribution shown. The public server is for light use: no heavy or commercial traffic, no bulk downloads ([policy](https://operations.osmfoundation.org/policies/tiles/)). For real traffic switch provider (see below). |
| Search | **Nominatim** (public) | No key. Max **1 request/second**, **no search-as-you-type** (so Waymark searches on Enter / the search button only), results cached, `Referer` identifies the site ([policy](https://operations.osmfoundation.org/policies/nominatim/)). |
| Routing | **OSRM by FOSSGIS** at `routing.openstreetmap.de` | Free, no key, and (unlike the plain `router.project-osrm.org` demo, which only returns car routes) it runs separate **car, bike and foot** instances, so all three modes are real. Demo server rules: reasonable non-commercial use, **max 1 request/second**, no uptime guarantee. Alternatives are returned for driving. |

All limits are enforced in code (`assets/js/services.js`): requests are queued and spaced ≥ 1.1 s, superseded requests are cancelled before being sent,
mode switches are debounced, results are cached.

## Features

- Search places/addresses or type coordinates (`6.45, 3.40`); pick start/destination by clicking the map; right-click (or press-and-hold on touch) for "Directions from/to here"; drag the A/B pins; swap and clear.
- **My location** (browser Geolocation API): permission is requested only when you press the button. Clear messages for blocked permission, unavailable location, timeout, unsupported browser and non-HTTPS pages, each with retry and a manual alternative.
- **Live tracking** (`watchPosition`, one watcher at a time): smooth marker, accuracy circle, heading arrow only when the device supplies a heading, jitter filter, weak-signal and lost-signal status, follow mode (turns off when you drag the map), Stop button that really releases the watcher.
- **Routes** for driving, cycling and walking with distance, duration, alternatives (driving) and readable turn-by-turn steps. Changing mode recalculates.
- **Navigation mode**: next manoeuvre and distance, remaining distance and estimated time, progress by snapping GPS to the route, off-route warning (needs several consecutive fixes beyond max(50 m, 1.5× accuracy)) with "Recalculate from here", arrival detection (within 30 m with a reasonably accurate fix) and an honest GPS caveat.
- Responsive: side panel on desktop; draggable bottom sheet on phones and tablets; compact side card on landscape phones.

## Install

1. Back up the existing `landingpage` folder on your hosting.
2. Upload **the contents** of this folder into `/landingpage/` (`index.php`, `assets/`, `vendor/`, `.htaccess`). `README.md` is optional.
3. Open `https://digital.akhorlak.com/landingpage/` and test: press the location button, search a place, get directions.

`index.php` replaces your old file and contains no PHP, so it works on any static host too. All paths are relative, so the folder can live anywhere. Location requires **HTTPS** (or localhost), which your site already uses.
No database, API key or server setup is needed.

## Configuration (`assets/js/config.js`)

Everything provider-specific is in this one public file. **Never put a secret key in it.**

- `geocoder.email`: optional contact email sent to Nominatim (recommended by their policy).
- `map.center` / `map.zoom`: the initial view (not shown as the user's location).
- Thresholds for GPS jitter, off-route and arrival.

**If traffic grows**, switch providers rather than stretching the free ones:
- *Tiles:* change `tiles.url` / `attribution` to a provider such as MapTiler, Stadia Maps or Thunderforest. Their keys are placed in the tile URL, so restrict the key to your domain in their dashboard, and follow their terms.
- *Routing/search:* host your own OSRM/Nominatim, or use a commercial or key-based service (openrouteservice, etc.). A key that must stay private cannot live in browser code; it needs a small server-side proxy, which is not included because the defaults need no key.

## Privacy

No accounts, cookies, analytics or storage. Your position stays in your browser. Live tracking positions are **never sent anywhere**.
What leaves the browser: map tile requests (the viewed area), search text, and, only when you ask for a route, the start and destination coordinates
sent to the FOSSGIS routing server. Those services see your IP address and keep their own logs.

## Known limits (please read)

- Browsers can pause or throttle GPS when the tab is in the background or the screen is locked. Waymark is foreground navigation, not guaranteed background tracking.
- Time left is an estimate (planned route time scaled by distance remaining), not live traffic.
- Visual navigation only: **no voice guidance**.
- Rerouting is manual (button), to respect the 1 request/second limit.
- Free services have no uptime guarantee; errors are explained and can be retried.

## Testing status

Done in a headless Chromium with Playwright, from a `/landingpage/` subdirectory: Leaflet map initialisation and tile display; search, selection and every error message; routing for all three modes (request URLs, recalculation on mode change, debouncing, 1 s spacing); route drawing, summary, steps and alternatives; swap/clear/pick-on-map; geolocation permission granted/denied/unavailable/timeout/unsupported; marker updates, jitter and weak-signal filtering, follow mode, single watcher, stop; navigation (progress, off-route, recalculation, arrival, ending); layouts at 1366, 1024, 820, 390 and landscape 844x390 (no horizontal overflow, controls not covered, sheet drag); no JavaScript errors. Plus 52 Node unit tests of the maths, instruction text and request throttling. 111 browser checks passed.

**Not verified (the build environment had no internet access):**
- Live responses from OpenStreetMap tiles, Nominatim and the FOSSGIS routing server. They were simulated with mock responses built from the services' documented formats, so please open the page once on your hosting and confirm tiles, a search and routes in all three modes load. If the routing path layout ever changes, adjust `routing.profiles` in `config.js`.
- Real GPS hardware, real movement and mobile browsers. Positions were supplied by the browser's location override (clearly test data), not a device.
- Firefox and Safari were not tested (Chromium only).

## Third-party

Leaflet 1.9.4 (BSD-2-Clause, https://leafletjs.com) is bundled. Map data © OpenStreetMap contributors (ODbL).
