<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f7f2">
  <title>FoodSpot — Find local food vendors</title>
  <link rel="stylesheet" href="{{ asset('assets/styles.css?v=20261202-1800') }}">
  <script>window.foodSpotApiUrl = @json(url('/api'));</script>
  <script src="{{ asset('assets/app.js') }}" defer></script>
</head>
<body>
  <header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a>
    <nav><a class="nav-link" href="#restaurants">Explore vendors</a><a class="nav-link" href="{{ route('user') }}">Sign in / Create account</a>@if (session()->has('admin_id'))<a class="button button-dark button-small" href="{{ route('admin') }}">Admin portal</a>@endif</nav>
  </header>

  <main>
    <section class="hero">
      <div class="hero-copy">
        <p class="eyebrow">GOOD FOOD, RIGHT AROUND YOU</p>
        <h1>Find your next<br>favorite meal.</h1>
        <p class="hero-description">Discover local food vendors, browse their menus and prices, and check where and when they are open.</p>
        <a class="button button-dark" href="#restaurants">Explore local vendors <span aria-hidden="true">→</span></a>
      </div>
      <div class="hero-art" aria-hidden="true">
        <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
        <div class="hero-dish"><span>🍜</span></div>
        <div class="hero-note note-top">SUPPORT LOCAL FOOD VENDORS</div>
        <div class="hero-note note-bottom">FIND SOMETHING DELICIOUS ↗</div>
      </div>
    </section>

    <section class="explore-section" id="restaurants">
      <div class="section-heading">
        <div><p class="eyebrow">THE LOCAL TABLE</p><h2>Browse verified vendors.</h2></div>
        <p class="section-intro">Search by vendor, dish, or location to find menus, prices, and operating hours.</p>
      </div>
      <form class="search-panel" id="search-form">
        <label class="search-field"><span aria-hidden="true">⌕</span><input id="search-input" type="search" placeholder="Vendor, food, or location" aria-label="Search food vendors"></label>
        <label class="select-field"><span class="sr-only">Cuisine</span><select id="category-filter"><option value="">All cuisines</option></select></label>
        <button class="button button-dark search-button" type="submit">Search <span aria-hidden="true">→</span></button>
      </form>

      <div class="results-bar"><p id="results-count">Loading restaurants…</p><button class="text-button" id="clear-filters" type="button">Clear filters <span aria-hidden="true">×</span></button></div>
      <div class="restaurant-grid" id="vendor-grid" aria-live="polite"></div>
      <div class="empty-state hidden" id="empty-state"><span aria-hidden="true">🍽️</span><h3>No vendors found just yet.</h3><p>Try another search, or ask a local vendor to register.</p><a class="button button-dark" href="{{ route('vendor') }}">Register as a food vendor</a></div>
      <p class="error-message hidden" id="load-error" role="alert"></p>
    </section>
  </main>

  <footer class="site-footer"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a><p>Helping the community find and support local food vendors.</p></footer>

  <dialog class="detail-dialog" id="restaurant-dialog" aria-labelledby="detail-name">
    <button class="dialog-close" type="button" aria-label="Close restaurant details">×</button>
    <div id="restaurant-detail"></div>
  </dialog>
  <dialog class="detail-dialog report-dialog" id="report-dialog">
    <button class="dialog-close" type="button" aria-label="Close report form">×</button>
    <div class="detail-copy">
      <p class="eyebrow">COMMUNITY FEEDBACK</p><h2>Report outdated info.</h2>
      <p>Tell the FoodSpot admin what may be incorrect for <strong id="report-vendor-name"></strong>.</p>
      <form class="stack-form" id="report-form">
        <input type="hidden" name="vendor_id">
        <label>Your name (optional)<input name="reporter_name" maxlength="100"></label>
        <label>Email (optional)<input name="reporter_email" type="email" maxlength="190"></label>
        <label>What needs checking?<textarea name="message" rows="4" maxlength="1000" required></textarea></label>
        <p class="form-message" id="report-message" role="alert"></p>
        <button class="button button-dark" type="submit">Send report <span aria-hidden="true">→</span></button>
      </form>
    </div>
  </dialog>
  @include('partials.chatbot')
</body>
</html>
