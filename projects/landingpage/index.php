<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Waymark | Maps, routes and live navigation</title>
<meta name="description" content="Waymark is a free interactive map: search places, see where you are, plan driving, cycling and walking routes and follow them step by step.">
<meta name="theme-color" content="#0F2A33">
<link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
<link rel="stylesheet" href="vendor/leaflet/leaflet.css">
<link rel="stylesheet" href="assets/css/app.css?v=1">
</head>
<body>
<a class="skip-link" href="#map">Skip to map</a>

<header class="topbar">
  <a class="brand" href="./" aria-label="Waymark home">
    <img src="assets/img/logo.svg" width="36" height="36" alt="">
    <span class="brand-name">Way<span>mark</span></span>
  </a>
  <button id="openSearch" class="search-pill" type="button">
    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
    <span>Search places or get directions</span>
  </button>
  <button id="trackBtn" class="icon-btn" type="button" aria-pressed="false" aria-label="Start live tracking" title="Start live tracking">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 3l7 17-7-4-7 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
  </button>
  <button id="locateBtn" class="icon-btn accent" type="button" aria-label="Show my location" title="Show my location">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="currentColor"/><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 1v3M12 20v3M1 12h3M20 12h3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
  </button>
</header>

<main class="app">
  <div id="map" role="application" aria-label="Interactive map"></div>
  <div id="mapLoading" class="map-loading" role="status"><span class="spinner" aria-hidden="true"></span><span>Loading map…</span></div>
  <noscript><div class="noscript">Waymark needs JavaScript to show the interactive map. Please enable it and reload.</div></noscript>

  <!-- Live tracking status -->
  <div id="trackChip" class="track-chip" hidden>
    <span class="pulse" aria-hidden="true"></span>
    <span class="track-text"><strong id="trackState">Tracking</strong><small id="trackCoords"></small></span>
    <button id="followBtn" type="button" class="chip-btn" aria-pressed="true">Follow</button>
    <button id="stopTrackBtn" type="button" class="chip-btn danger">Stop</button>
  </div>

  <!-- Search / directions panel (side card on desktop, bottom sheet on mobile) -->
  <section id="panel" class="panel" data-sheet="half" aria-label="Search and directions">
    <button id="sheetHandle" class="sheet-handle" type="button" aria-label="Expand or collapse panel"><span></span></button>
    <div class="panel-scroll">
      <form id="routeForm" class="route-form" novalidate>
        <div class="fields">
          <div class="field-wrap" data-field="start">
            <div class="field">
              <span class="pin pin-start" aria-hidden="true"></span>
              <label class="sr-only" for="startInput">Starting point</label>
              <input id="startInput" type="text" autocomplete="off" enterkeyhint="search" placeholder="Starting point" maxlength="200" aria-describedby="searchHint">
              <button type="button" class="mini clear" data-act="clear" aria-label="Clear starting point" hidden>&times;</button>
              <button type="button" class="mini" data-act="search" aria-label="Search for starting point">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
              </button>
            </div>
            <ul class="suggest" id="startSuggest" role="listbox" aria-label="Starting point suggestions" hidden></ul>
          </div>

          <button id="swapBtn" class="swap" type="button" aria-label="Swap start and destination" title="Swap start and destination">
            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M8 4v14m0 0l-3.500-3.500M8 18l3.500-3.500M16 20V6m0 0l-3.500 3.500M16 6l3.500 3.500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>

          <div class="field-wrap" data-field="dest">
            <div class="field">
              <span class="pin pin-dest" aria-hidden="true"></span>
              <label class="sr-only" for="destInput">Destination</label>
              <input id="destInput" type="text" autocomplete="off" enterkeyhint="search" placeholder="Where to?" maxlength="200" aria-describedby="searchHint">
              <button type="button" class="mini clear" data-act="clear" aria-label="Clear destination" hidden>&times;</button>
              <button type="button" class="mini" data-act="search" aria-label="Search for destination">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
              </button>
            </div>
            <ul class="suggest" id="destSuggest" role="listbox" aria-label="Destination suggestions" hidden></ul>
          </div>
        </div>
        <p id="searchHint" class="hint">Type a place or address and press <kbd>Enter</kbd> to search.</p>

        <div class="chips" role="group" aria-label="Quick actions">
          <button type="button" class="chip" data-quick="mystart">Use my location as start</button>
          <button type="button" class="chip" data-quick="pickstart">Pick start on map</button>
          <button type="button" class="chip" data-quick="pickdest">Pick destination on map</button>
        </div>

        <div class="modes" role="radiogroup" aria-label="Travel mode">
          <button type="button" class="mode" role="radio" aria-checked="true" data-mode="driving" tabindex="0">
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M5 16V11l1.600-4.400A2 2 0 0 1 8.500 5h7a2 2 0 0 1 1.900 1.600L19 11v5M3 16h18v3a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-1H7v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="7.500" cy="13" r="1" fill="currentColor"/><circle cx="16.500" cy="13" r="1" fill="currentColor"/></svg>
            <span>Driving</span>
          </button>
          <button type="button" class="mode" role="radio" aria-checked="false" data-mode="cycling" tabindex="-1">
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="6" cy="16" r="3.500" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="18" cy="16" r="3.500" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M6 16l4-8h5l3 8M10 8L9 6H7M12.500 12h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Cycling</span>
          </button>
          <button type="button" class="mode" role="radio" aria-checked="false" data-mode="walking" tabindex="-1">
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="13" cy="4.500" r="1.800" fill="currentColor"/><path d="M12 8l-3 3 1 4-2.500 5M12 8l3.500 2.500 2 .5M11.500 13l3 2.500 .5 4.500M10 11l-3 .5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Walking</span>
          </button>
        </div>

        <button id="goBtn" class="btn primary block" type="submit">Get directions</button>
      </form>

      <div id="statusBox" class="status" role="status" aria-live="polite" hidden></div>

      <div id="emptyState" class="empty">
        <h2>Where are you headed?</h2>
        <ul>
          <li>Search for a place, or tap <strong>Pick on map</strong>.</li>
          <li>Press the location button to see where you are.</li>
          <li>Choose driving, cycling or walking and get a route with step-by-step directions.</li>
        </ul>
      </div>

      <div id="routeSummary" class="summary" hidden>
        <div class="summary-top">
          <div>
            <p class="eyebrow" id="sumMode">Driving</p>
            <p class="big"><span id="sumTime">–</span> <small id="sumDist">–</small></p>
          </div>
          <button id="startNavBtn" class="btn accent" type="button">Start navigation</button>
        </div>
        <ol class="ft">
          <li><span class="pin pin-start" aria-hidden="true"></span><div><small>From</small><strong id="sumFrom">–</strong></div></li>
          <li><span class="pin pin-dest" aria-hidden="true"></span><div><small>To</small><strong id="sumTo">–</strong></div></li>
        </ol>
        <div id="altRoutes" class="alts" role="radiogroup" aria-label="Route options" hidden></div>
        <div class="summary-actions">
          <button id="resetBtn" class="btn ghost" type="button">Clear route</button>
        </div>
        <details class="steps" open>
          <summary>Directions <span id="stepCount"></span></summary>
          <ol id="stepList" class="step-list"></ol>
        </details>
      </div>

      <p class="legal">Map data &copy; OpenStreetMap contributors. Search by Nominatim, routes by OSRM (FOSSGIS). Your location stays in your browser unless you request a route, which sends only the two route points to the routing server.</p>
    </div>
  </section>

  <!-- Navigation mode HUD -->
  <div id="navBanner" class="nav-banner" hidden aria-live="polite">
    <span id="navIcon" class="nav-icon" aria-hidden="true"></span>
    <div class="nav-text"><strong id="navDist">–</strong><span id="navInstr">–</span><small id="navThen"></small></div>
  </div>
  <div id="navBar" class="nav-bar" hidden>
    <div class="nav-stats">
      <div><small>Remaining</small><strong id="navRemain">–</strong></div>
      <div><small>Time left</small><strong id="navTime">–</strong></div>
      <div><small>Signal</small><strong id="navAcc">–</strong></div>
    </div>
    <div id="navAlert" class="nav-alert" hidden></div>
    <div class="nav-actions">
      <button id="navFollowBtn" class="btn ghost" type="button" aria-pressed="true">Follow me</button>
      <button id="navStopBtn" class="btn danger" type="button">End navigation</button>
    </div>
  </div>

  <div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
</main>

<script src="vendor/leaflet/leaflet.js"></script>
<script src="assets/js/config.js?v=1"></script>
<script src="assets/js/util.js?v=1"></script>
<script src="assets/js/services.js?v=1"></script>
<script src="assets/js/location.js?v=1"></script>
<script src="assets/js/navigation.js?v=1"></script>
<script src="assets/js/app.js?v=1"></script>
</body>
</html>
