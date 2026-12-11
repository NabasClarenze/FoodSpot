<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f7f2">
  <title>FoodSpot user accounts</title>
  <link rel="stylesheet" href="{{ asset('assets/styles.css?v=20261204') }}">
  <script>
    window.foodSpotApiUrl = @json(url('/api'));
    window.foodSpotRoutes = {
      admin: @json(route('admin')),
      vendor: @json(route('vendor')),
      dashboard: @json(route('dashboard')),
    };
  </script>
  <script src="{{ asset('assets/user.js?v=20261204') }}" defer></script>
  @if (request()->routeIs('dashboard'))
    <script src="{{ asset('assets/app.js?v=20261202-1800') }}" defer></script>
  @endif
</head>
<body class="admin-page user-account-page @if (request()->routeIs('dashboard')) dashboard-page @endif">
  <header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a>
    <nav>@if (request()->routeIs('dashboard'))<a class="nav-link" href="{{ route('dashboard') }}">My dashboard</a>@else<a class="nav-link" href="{{ route('home') }}">← Find food</a>@endif<button class="button button-dark button-small hidden" id="user-logout" type="button">Log out</button></nav>
  </header>
  <main class="user-account-main">
    <section class="user-auth" id="user-auth">
      <aside class="account-showcase">
        <a class="account-brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a>
        <div class="account-showcase-copy">
          <p class="account-kicker">GOOD FOOD. GREAT COMMUNITY.</p>
          <h1>A place for<br>every food lover.</h1>
          <p>Find local favorites, share what you know, and help your neighborhood's food scene thrive.</p>
        </div>
        <div class="account-art" aria-hidden="true">
          <span class="account-spark account-spark-one">✳</span>
          <span class="account-spark account-spark-two">✳</span>
          <div class="account-plate"><span>🍜</span></div>
          <div class="account-art-note">MADE FOR YOUR COMMUNITY <span>↗</span></div>
        </div>
        <p class="account-showcase-footer">Discover good things, close to home.</p>
      </aside>
      <div class="account-panel">
        <div class="auth-switch">
          <button class="auth-tab active" id="show-user-login" type="button">Sign in</button>
          <button class="auth-tab" id="show-user-register" type="button">Create account</button>
        </div>
        <section class="login-panel" id="user-login-panel">
        <p class="eyebrow">WELCOME BACK</p><h2>Sign in to FoodSpot.</h2><p class="muted">Pick up where your local food journey left off.</p>
        <form class="stack-form" id="user-login-form">
          <label>Email address<input name="email" type="email" maxlength="190" placeholder="you@example.com" autocomplete="username" required></label>
          <label>Password
            <span class="password-input-wrap">
              <input name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
              <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 3.1-.5"/></svg>
              </button>
            </span>
          </label>
          <p class="form-message" id="user-login-message" role="alert">{{ session('account-access-message') }}</p>
          <button class="text-button" id="user-forgot-password" type="button">Forgot password?</button>
          <button class="button button-dark account-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
      </section>
      <section class="login-panel hidden" id="user-register-panel">
        <p class="eyebrow">JOIN THE COMMUNITY</p><h2>Create your account.</h2><p class="muted">One account for your FoodSpot experience.</p>
        <form class="stack-form" id="user-register-form">
          <label>Account type<select name="role" id="register-role" required><option value="customer">Customer / Food Seeker</option><option value="community">Community Member</option><option value="development">Development Team</option><option value="adviser">Project Adviser</option><option value="vendor">Food Vendor</option></select></label>
          <label id="register-display-name">Your name<input name="display_name" maxlength="120" autocomplete="name" required></label>
          <div class="hidden" id="vendor-registration-fields">
            <label>Business name<input name="business_name" maxlength="150" required></label>
            <div class="form-row">
              <label>Cuisine / category<input name="category" maxlength="80" placeholder="e.g. Filipino" required></label>
              <label>City / location<input name="location" maxlength="120" placeholder="e.g. Cebu City" required></label>
            </div>
            <label>Street address<input name="address" maxlength="255"></label>
            <label>Description<textarea name="description" rows="3" maxlength="2000"></textarea></label>
            <div class="form-row">
              <label>Phone<input name="phone" type="tel" maxlength="40"></label>
              <label>Operating hours<input name="opening_hours" maxlength="120" placeholder="e.g. Daily, 10 AM–9 PM"></label>
            </div>
            <label>Image URL<input name="image_url" type="url" maxlength="500" placeholder="https://…"></label>
            <p class="muted">Your business listing will be reviewed by the admin before appearing publicly.</p>
          </div>
          <label>Email address<input name="email" type="email" maxlength="190" placeholder="you@example.com" autocomplete="email" required></label>
          <label>Password (at least 10 characters)
            <span class="password-input-wrap">
              <input name="password" type="password" minlength="10" placeholder="Create a secure password" autocomplete="new-password" required>
              <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 3.1-.5"/></svg>
              </button>
            </span>
          </label>
          <p class="form-message" id="user-register-message" role="alert"></p>
          <button class="button button-dark account-submit" id="register-submit" type="submit">Create account <span aria-hidden="true">→</span></button>
        </form>
      </section>
      </div>
    </section>
    <section class="user-dashboard hidden" id="user-dashboard">
      <section class="vendor-section notification-section hidden" id="account-notification-panel">
        <div class="vendor-section-heading"><div><p class="eyebrow">ACCOUNT UPDATES</p><h2>Your notifications</h2></div></div>
        <div class="admin-list" id="account-notification-list"></div>
      </section>
      <div class="dashboard-welcome">
        <div class="dashboard-welcome-copy">
          <p class="dashboard-kicker" id="user-role-label">FOODSPOT DASHBOARD</p>
          <h1 id="user-title">Your dashboard.</h1>
          <p id="user-intro">Find nearby vendors, browse verified menus, and keep a list of favorite places.</p>
          <a class="dashboard-discover-button" href="#dashboard-vendor-explorer">Discover local vendors <span aria-hidden="true">→</span></a>
        </div>
        <div class="dashboard-welcome-art" aria-hidden="true">
          <div class="dashboard-art-ring"></div>
          <div class="dashboard-art-plate"><span>🍜</span></div>
          <span class="dashboard-art-spark">✳</span>
          <span class="dashboard-art-note">GOOD FOOD<br>CLOSE TO HOME</span>
        </div>
      </div>
      <section class="vendor-section hidden" id="customer-panel"><div class="vendor-section-heading"><div><p class="eyebrow">YOUR SAVED PLACES</p><h2>Favorite vendors</h2></div><a class="button button-dark button-small" href="#dashboard-vendor-explorer">Explore vendors</a></div><div class="admin-list" id="favorites-list"></div></section>
      <section class="vendor-section hidden" id="community-panel"><div class="vendor-section-heading"><div><p class="eyebrow">COMMUNITY CONTRIBUTIONS</p><h2>Your vendor reports</h2></div><a class="button button-dark button-small" href="#dashboard-vendor-explorer">Find a vendor to report</a></div><div class="admin-list" id="community-reports"></div></section>
      <section class="vendor-section hidden" id="development-panel"><p class="eyebrow">SYSTEM OVERVIEW</p><h2>FoodSpot activity</h2><p class="muted">Aggregate operational counts only; no account credentials or private details are shown.</p><div class="metric-grid" id="development-metrics"></div></section>
      <section class="vendor-section hidden" id="adviser-panel"><p class="eyebrow">PROJECT ADVISER</p><h2>Project progress</h2><div class="metric-grid" id="adviser-metrics"></div><form class="stack-form" id="adviser-feedback-form"><label>Guidance or recommendation<textarea name="message" rows="4" maxlength="2000" required></textarea></label><p class="form-message" id="adviser-feedback-message" role="alert"></p><button class="button button-dark" type="submit">Submit recommendation</button></form><div class="admin-list" id="adviser-feedback-list"></div></section>
      <section class="explore-section hidden" id="dashboard-vendor-explorer">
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
        <div class="empty-state hidden" id="empty-state"><span aria-hidden="true">🍽️</span><h3>No vendors found just yet.</h3><p>Try another search, or ask a local vendor to register.</p></div>
        <p class="error-message hidden" id="load-error" role="alert"></p>
      </section>
      <section class="vendor-section hidden" id="complaint-panel">
        <div class="vendor-section-heading"><div><p class="eyebrow">COMMUNITY SAFETY</p><h2>Submit a report</h2></div></div>
        <form class="stack-form" id="account-report-form">
          <label>Report type<select name="target_type" id="account-report-target"><option value="vendor">Vendor store</option><option value="account">User account</option></select></label>
          <label id="account-report-vendor-field">Vendor store<select name="vendor_id" id="account-report-vendor" required></select></label>
          <label class="hidden" id="account-report-email-field">Account email<input name="reported_account_email" type="email" maxlength="190"></label>
          <label>What happened?<textarea name="message" rows="4" maxlength="1000" required></textarea></label>
          <label>Evidence (optional; JPEG, PNG, WebP, or PDF, up to 8 MB)<input name="evidence" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
          <p class="form-message" id="account-report-message" role="alert"></p>
          <button class="button button-dark" type="submit">Submit report</button>
        </form>
        <h3 class="account-history-heading">Your submitted reports</h3>
        <div class="admin-list" id="account-submitted-reports"></div>
      </section>
    </section>
  </main>
  <dialog class="detail-dialog admin-management-dialog" id="development-record-dialog">
    <button class="dialog-close" type="button" aria-label="Close activity details">×</button>
    <p class="eyebrow">FOODSPOT ACTIVITY</p>
    <h2 id="development-record-title">Activity records</h2>
    <p class="muted">Operational details only. Names, contact details, report descriptions, and credentials are not shown.</p>
    <label class="development-record-search">Search records<input id="development-record-search" type="search" placeholder="Search these records"></label>
    <p class="account-result-count" id="development-record-count" role="status"></p>
    <div class="admin-list" id="development-record-list"></div>
    <div class="account-pagination">
      <button class="outline-button" type="button" id="development-record-prev">← Previous</button>
      <span id="development-record-page-label"></span>
      <button class="outline-button" type="button" id="development-record-next">Next →</button>
    </div>
  </dialog>
  <p class="admin-toast" id="user-toast" role="status" aria-live="polite"></p>
  @if (request()->routeIs('dashboard'))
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
          <label>Supporting evidence (optional; JPEG, PNG, WebP, or PDF, up to 8 MB)<input name="evidence" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
          <label>Your name (optional)<input name="reporter_name" maxlength="100"></label>
          <label>Email (optional)<input name="reporter_email" type="email" maxlength="190"></label>
          <label>What needs checking?<textarea name="message" rows="4" maxlength="1000" required></textarea></label>
          <p class="form-message" id="report-message" role="alert"></p>
          <button class="button button-dark" type="submit">Send report <span aria-hidden="true">→</span></button>
        </form>
      </div>
    </dialog>
  @endif
  @include('partials.chatbot')
</body>
</html>
