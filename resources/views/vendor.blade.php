<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f7f2">
  <title>Food vendor portal — FoodSpot</title>
  <link rel="stylesheet" href="{{ asset('assets/styles.css?v=20261204') }}">
  <script>window.foodSpotApiUrl = @json(url('/api'));</script>
  <script src="{{ asset('assets/vendor.js?v=20261204') }}" defer></script>
</head>
<body class="admin-page">
  <header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a>
    <nav><a class="nav-link" href="{{ route('home') }}">← Find food</a><button class="button button-dark button-small hidden" id="vendor-logout" type="button">Log out</button></nav>
  </header>
  <main class="admin-main">
    <section class="vendor-auth" id="vendor-auth">
      <div class="auth-switch">
        <button class="auth-tab active" id="show-vendor-login" type="button">Vendor sign in</button>
        <button class="auth-tab" id="show-vendor-register" type="button">Register business</button>
      </div>
      <section class="login-panel" id="vendor-login-panel">
        <p class="eyebrow">FOOD VENDOR PORTAL</p><h1>Your menu, your spot.</h1><p class="muted">Update your food listing and prices for the community.</p>
        <form class="stack-form" id="vendor-login-form">
          <label>Email address<input name="email" type="email" maxlength="190" autocomplete="username" required></label>
          <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
          <p class="form-message" id="vendor-login-message" role="alert"></p>
          <button class="text-button" id="vendor-forgot-password" type="button">Forgot password?</button>
          <button class="button button-dark" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
      </section>
      <section class="login-panel hidden" id="vendor-register-panel">
        <p class="eyebrow">JOIN FOODSPOT</p><h1>Register your business.</h1><p class="muted">Your listing and menu will be reviewed by the system admin before showing publicly.</p>
        <form class="stack-form" id="vendor-register-form">
          <label>Business name<input name="business_name" required maxlength="150"></label>
          <div class="form-row">
            <label>Cuisine / category<input name="category" required maxlength="80" placeholder="e.g. Filipino"></label>
            <label>City / location<input name="location" required maxlength="120" placeholder="e.g. Cebu City"></label>
          </div>
          <label>Street address<input name="address" maxlength="255"></label>
          <label>Description<textarea name="description" rows="3" maxlength="2000"></textarea></label>
          <div class="form-row">
            <label>Phone<input name="phone" type="tel" maxlength="40"></label>
            <label>Operating hours<input name="opening_hours" maxlength="120" placeholder="e.g. Daily, 10 AM–9 PM"></label>
          </div>
          <label>Image URL<input name="image_url" type="url" maxlength="500" placeholder="https://…"></label>
          <label>Account email<input name="email" type="email" maxlength="190" autocomplete="email" required></label>
          <label>Password (at least 10 characters)<input name="password" type="password" minlength="10" autocomplete="new-password" required></label>
          <p class="form-message" id="vendor-register-message" role="alert"></p>
          <button class="button button-dark" type="submit">Submit for verification <span aria-hidden="true">→</span></button>
        </form>
      </section>
    </section>

    <section class="vendor-dashboard hidden" id="vendor-dashboard">
      <section class="vendor-section notification-section hidden" id="account-notification-panel">
        <div class="vendor-section-heading"><div><p class="eyebrow">ACCOUNT UPDATES</p><h2>Your notifications</h2></div></div>
        <div class="admin-list" id="account-notification-list"></div>
      </section>
      <div class="section-heading admin-heading">
        <div><p class="eyebrow">FOOD VENDOR PORTAL</p><h1 id="vendor-title">Your business.</h1></div>
      </div>
      <div class="vendor-status-box" id="vendor-status-box" role="status"></div>
      <section class="vendor-section">
        <div class="vendor-section-heading"><div><p class="eyebrow">BUSINESS INFORMATION</p><h2>Vendor profile</h2></div><button class="button button-dark button-small" id="toggle-profile" type="button">Edit details</button></div>
        <form class="stack-form vendor-profile-form hidden" id="vendor-profile-form">
          <label>Business name<input name="business_name" required maxlength="150"></label>
          <div class="form-row">
            <label>Cuisine / category<input name="category" required maxlength="80"></label>
            <label>City / location<input name="location" required maxlength="120"></label>
          </div>
          <label>Street address<input name="address" maxlength="255"></label>
          <label>Description<textarea name="description" rows="3" maxlength="2000"></textarea></label>
          <div class="form-row">
            <label>Phone<input name="phone" type="tel" maxlength="40"></label>
            <label>Operating hours<input name="opening_hours" maxlength="120"></label>
          </div>
          <label>Image URL<input name="image_url" type="url" maxlength="500"></label>
          <p class="form-message" id="profile-message" role="alert"></p>
          <button class="button button-dark" type="submit">Save and send for review</button>
        </form>
      </section>
      <section class="vendor-section">
        <div class="vendor-section-heading"><div><p class="eyebrow">FOOD & PRICES</p><h2>Your menu items</h2></div><button class="button button-dark button-small" id="add-product" type="button">Add food item +</button></div>
        <div class="admin-list" id="vendor-product-list"></div>
      </section>
    </section>
  </main>

  <dialog class="detail-dialog edit-dialog" id="product-dialog">
    <button class="dialog-close" type="button" aria-label="Close product form">×</button>
    <p class="eyebrow">MENU MANAGEMENT</p><h2 id="product-dialog-title">Add food item</h2>
    <form class="stack-form" id="product-form">
      <input type="hidden" name="id">
      <label>Food / product name<input name="name" required maxlength="150"></label>
      <label>Description<textarea name="description" rows="3" maxlength="1000"></textarea></label>
      <label>Price (₱)<input name="price" type="number" min="0.01" max="99999999.99" step="0.01" required></label>
      <p class="form-message" id="product-message" role="alert"></p>
      <button class="button button-dark" type="submit">Save for admin review</button>
    </form>
  </dialog>
  <p class="admin-toast" id="vendor-toast" role="status" aria-live="polite"></p>
  @include('partials.chatbot')
</body>
</html>
