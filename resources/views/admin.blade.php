<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f7f2">
  <title>FoodSpot system administration</title>
  <link rel="stylesheet" href="{{ asset('assets/styles.css?v=20261204') }}">
  <script>
    window.foodSpotApiUrl = @json(url('/api'));
    window.foodSpotActivitiesUrl = @json(route('admin.activities'));
  </script>
  <script src="{{ asset('assets/admin.js?v=20261204') }}" defer></script>
</head>
<body class="admin-page">
  <header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a>
    <nav><a class="nav-link" href="{{ route('home') }}">← Public finder</a><button class="button button-dark button-small hidden" id="logout-button" type="button">Log out</button></nav>
  </header>
  <main class="admin-main">
    <section class="login-panel" id="login-panel">
      <p class="eyebrow">FOODSPOT SYSTEM ADMIN</p><h1>Welcome back.</h1><p class="muted">Review vendor listings, verify menus, and respond to community reports.</p>
      <form id="login-form" class="stack-form">
        <label>Email address<input name="email" type="email" autocomplete="username" required maxlength="190"></label>
        <label>Password
          <span class="password-input-wrap">
            <input name="password" type="password" autocomplete="current-password" required>
            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
              <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 3.1-.5"/></svg>
            </button>
          </span>
        </label>
        <button class="text-button" id="admin-forgot-password" type="button">Forgot password?</button>
        <button class="button button-dark" type="submit">Sign in <span aria-hidden="true">→</span></button>
      </form>
      <p class="form-message" id="login-message" role="alert"></p>
      <p class="setup-hint hidden" id="setup-hint">No admin account yet? <a href="{{ route('setup-admin') }}">Create the first admin account</a>.</p>
    </section>

    <section class="dashboard hidden" id="dashboard">
      <div class="admin-welcome">
        <div class="admin-welcome-copy">
          <p class="admin-welcome-kicker">SYSTEM ADMINISTRATION</p>
          <h1>FoodSpot review desk.</h1>
          <p>Keep local listings accurate, review new submissions, and help the community find great food.</p>
        </div>
        <div class="admin-welcome-art" aria-hidden="true">
          <span class="admin-welcome-ring"></span>
          <span class="admin-welcome-plate">✳</span>
          <span class="admin-welcome-note">FOODSPOT<br>CONTROL ROOM</span>
        </div>
      </div>
      <div class="admin-tabs" id="admin-tabs" role="tablist" aria-label="Admin review sections">
        <button class="admin-tab active" type="button" data-panel="overview-panel" role="tab" aria-selected="true">System overview</button>
        <button class="admin-tab" type="button" data-panel="vendors-panel" role="tab" aria-selected="false">Vendors <span id="vendor-count">0</span></button>
        <button class="admin-tab" type="button" data-panel="products-panel" role="tab" aria-selected="false">Products <span id="product-count">0</span></button>
        <button class="admin-tab" type="button" data-panel="reports-panel" role="tab" aria-selected="false">Community reports <span id="report-count">0</span></button>
        <button class="admin-tab" type="button" data-panel="accounts-panel" role="tab" aria-selected="false">Accounts <span id="account-count">0</span></button>
        <button class="admin-tab" type="button" data-panel="activities-panel" role="tab" aria-selected="false">Activity <span id="activity-count">0</span></button>
      </div>
<!-- Vendor Registration Date Search -->
<div class="registered-date-search">

    <form id="registered-date-form"
          class="registered-date-form">

        <label for="exact-registration-date">
            Registration date
        </label>

        <div class="registered-date-row">

            <input type="date"
                   id="exact-registration-date"
                   required>

            <button class="button button-dark"
                    type="submit">
                Search
            </button>

        </div>
    </form>

    <!-- Vendor Search Results -->
    <div id="registered-vendor-results"
         class="registered-vendor-results"
         hidden>
    </div>

</div>
    </form>
</div>
      <p class="form-message" id="dashboard-message" role="status"></p>
      <section id="overview-panel" class="admin-panel">
        <div class="admin-overview-heading"><div><p class="eyebrow">AT A GLANCE</p><h2>Platform overview</h2></div><p>Live totals across the FoodSpot community.</p></div>
        <div class="metric-grid admin-metric-grid" id="admin-metrics"></div>
        <p class="admin-system-status" id="admin-system-status" role="status"></p>
      </section>
      <section id="vendors-panel" class="admin-panel hidden">
        <div class="admin-overview-heading"><div><p class="eyebrow">STORE DIRECTORY</p><h2>Vendor listings</h2></div><button class="outline-button" type="button" data-back-dashboard>← Back to dashboard</button></div>
        <div class="account-filter-grid admin-record-filter-grid">
          <label>Search<input id="vendor-search" type="search" placeholder="Store, owner, location, or category"></label>
          <label>Status<select id="vendor-status-filter"><option value="all">All statuses</option><option value="active">Active</option><option value="pending">Pending</option><option value="rejected">Rejected</option><option value="disabled">Disabled</option><option value="suspended">Suspended</option><option value="banned">Banned</option></select></label>
          <label>Category<select id="vendor-category-filter"><option value="all">All categories</option></select></label>
          <label>Registered from<input id="vendor-date-from" type="date"></label>
          <label>Registered to<input id="vendor-date-to" type="date"></label>
        </div>
        <p class="account-result-count" id="vendor-result-count" role="status"></p>
        <div class="admin-list" id="vendor-list"></div>
        <div class="account-pagination">
          <button class="outline-button" type="button" id="vendor-page-prev">← Previous</button>
          <span id="vendor-page-label"></span>
          <button class="outline-button" type="button" id="vendor-page-next">Next →</button>
        </div>
      </section>
      <section id="products-panel" class="admin-panel hidden">
        <div class="admin-overview-heading"><div><p class="eyebrow">MENU DIRECTORY</p><h2>Menu products</h2></div><button class="outline-button" type="button" data-back-dashboard>← Back to dashboard</button></div>
        <div class="account-filter-grid admin-record-filter-grid">
          <label>Search<input id="product-search" type="search" placeholder="Product, store, or description"></label>
          <label>Status<select id="product-status-filter"><option value="all">All statuses</option><option value="pending">Pending review</option><option value="active">Active</option><option value="rejected">Rejected</option></select></label>
          <label>Store category<select id="product-category-filter"><option value="all">All categories</option></select></label>
          <label>Added from<input id="product-date-from" type="date"></label>
          <label>Added to<input id="product-date-to" type="date"></label>
        </div>
        <p class="account-result-count" id="product-result-count" role="status"></p>
        <div class="admin-list" id="product-list"></div>
        <div class="account-pagination">
          <button class="outline-button" type="button" id="product-page-prev">← Previous</button>
          <span id="product-page-label"></span>
          <button class="outline-button" type="button" id="product-page-next">Next →</button>
        </div>
      </section>
      <section id="reports-panel" class="admin-panel hidden">
        <div class="admin-overview-heading"><div><p class="eyebrow">COMMUNITY SAFETY</p><h2>Community reports</h2></div><button class="outline-button" type="button" data-back-dashboard>← Back to dashboard</button></div>
        <div class="account-filter-grid admin-record-filter-grid">
          <label>Search<input id="report-search" type="search" placeholder="Report, reporter, store, or details"></label>
          <label>Status<select id="report-status-filter"><option value="all">All statuses</option><option value="unresolved">Unresolved</option><option value="pending">Pending</option><option value="under_investigation">Under investigation</option><option value="resolved">Resolved</option><option value="dismissed">Dismissed</option></select></label>
          <label>Report category<select id="report-category-filter"><option value="all">All reports</option><option value="store">Store reports</option><option value="account">Account reports</option></select></label>
          <label>Submitted from<input id="report-date-from" type="date"></label>
          <label>Submitted to<input id="report-date-to" type="date"></label>
        </div>
        <p class="account-result-count" id="report-result-count" role="status"></p>
        <div class="admin-list" id="report-list"></div>
        <div class="account-pagination">
          <button class="outline-button" type="button" id="report-page-prev">← Previous</button>
          <span id="report-page-label"></span>
          <button class="outline-button" type="button" id="report-page-next">Next →</button>
        </div>
      </section>
      <section id="accounts-panel" class="admin-panel hidden">
        <div class="admin-overview-heading"><div><p class="eyebrow">ACCOUNT DIRECTORY</p><h2>Registered accounts</h2></div><div><p>Administrator, vendor, and community accounts.</p><button class="outline-button" type="button" data-back-dashboard>← Back to dashboard</button></div></div>
        <div class="account-filter-grid">
          <label>Search<input id="account-search" type="search" placeholder="Name, business, or email"></label>
          <label>Account type<select id="account-type-filter"><option value="all">All accounts</option><option value="vendor">Vendors</option><option value="customer">Customers</option><option value="community">Community</option><option value="development">Development</option><option value="adviser">Advisers</option><option value="admin">Administrators</option></select></label>
          <label>Status<select id="account-status-filter"><option value="">All statuses</option><option value="active">Active</option><option value="pending">Pending</option><option value="disabled">Disabled</option><option value="suspended">Suspended</option><option value="banned">Banned</option><option value="rejected">Rejected</option><option value="archived">Archived</option></select></label>
          <label>Registered from<input id="account-date-from" type="date"></label>
          <label>Registered to<input id="account-date-to" type="date"></label>
          <label>Sort<select id="account-sort"><option value="newest">Newest</option><option value="oldest">Oldest</option><option value="alphabetical">Alphabetical</option></select></label>
        </div>
        <div class="account-quick-filters" role="group" aria-label="Account views">
          <button type="button" class="active" data-account-type="all">All Accounts</button>
          <button type="button" data-account-type="vendor">Vendors</button>
          <button type="button" data-account-type="customer">Customers</button>
          <button type="button" data-account-type="community">Community</button>
          <button type="button" data-account-type="admin">Administrators</button>
          <button type="button" data-account-status="disabled">Disabled</button>
          <button type="button" data-account-status="banned">Banned</button>
        </div>
        <p class="account-result-count" id="account-result-count" role="status"></p>
        <div class="admin-list" id="account-list"></div>
        <div class="account-pagination">
          <button class="outline-button" type="button" id="account-page-prev">← Previous</button>
          <span id="account-page-label"></span>
          <button class="outline-button" type="button" id="account-page-next">Next →</button>
        </div>
      </section>
      <section id="activities-panel" class="admin-panel hidden">
        <div class="admin-overview-heading"><div><p class="eyebrow">AUDIT TRAIL</p><h2>Recent FoodSpot activity</h2></div><p>Latest account and marketplace changes.</p></div>
        <div class="admin-list activity-list" id="activity-list"></div>
      </section>
    </section>
  </main>
  <dialog class="detail-dialog admin-management-dialog" id="account-detail-dialog">
    <button class="dialog-close" type="button" aria-label="Close account details">×</button>
    <div id="account-detail-content"></div>
  </dialog>
  <dialog class="detail-dialog admin-management-dialog" id="product-detail-dialog">
    <button class="dialog-close" type="button" aria-label="Close product details">×</button>
    <div id="product-detail-content"></div>
  </dialog>
  <dialog class="detail-dialog admin-management-dialog" id="report-detail-dialog">
    <button class="dialog-close" type="button" aria-label="Close report details">×</button>
    <div id="report-detail-content"></div>
  </dialog>
  <dialog class="detail-dialog edit-dialog" id="product-edit-dialog">
    <button class="dialog-close" type="button" aria-label="Close product editor">×</button>
    <p class="eyebrow">MENU MANAGEMENT</p><h2>Edit menu product</h2>
    <form class="stack-form" id="product-edit-form">
      <input type="hidden" name="id">
      <label>Product name<input name="name" maxlength="150" required></label>
      <label>Description<textarea name="description" rows="3" maxlength="1000"></textarea></label>
      <label>Price (₱)<input name="price" type="number" min="0.01" max="99999999.99" step="0.01" required></label>
      <label>Reason for edit<textarea name="reason" rows="2" maxlength="1000" required></textarea></label>
      <p class="form-message" id="product-edit-message" role="alert"></p>
      <button class="button button-dark" type="submit">Save and send for review</button>
    </form>
  </dialog>
  <dialog class="detail-dialog admin-management-dialog" id="account-edit-dialog">
    <button class="dialog-close" type="button" aria-label="Close account editor">×</button>
    <p class="eyebrow">ACCOUNT MANAGEMENT</p><h2>Edit account</h2>
    <form class="stack-form" id="account-edit-form">
      <input type="hidden" name="type"><input type="hidden" name="id">
      <label>Email<input name="email" type="email" maxlength="190" required></label>
      <label class="user-edit-field">Full name<input name="display_name" maxlength="120" required></label>
      <div class="vendor-edit-fields hidden">
        <label>Business name<input name="business_name" maxlength="150" required></label>
        <div class="form-row"><label>Category<input name="category" maxlength="80" required></label><label>Location<input name="location" maxlength="120" required></label></div>
        <label>Address<input name="address" maxlength="255"></label>
        <label>Description<textarea name="description" rows="3" maxlength="2000"></textarea></label>
        <div class="form-row"><label>Phone<input name="phone" maxlength="40"></label><label>Opening hours<input name="opening_hours" maxlength="120"></label></div>
        <label>Image URL<input name="image_url" type="url" maxlength="500"></label>
      </div>
      <label>Reason for edit<textarea name="reason" rows="2" maxlength="1000" required></textarea></label>
      <p class="form-message" id="account-edit-message" role="alert"></p>
      <button class="button button-dark" type="submit">Save changes</button>
    </form>
  </dialog>
  <dialog class="detail-dialog admin-management-dialog" id="admin-action-dialog">
    <button class="dialog-close" type="button" aria-label="Close action form">×</button>
    <p class="eyebrow">ADMINISTRATIVE ACTION</p><h2 id="admin-action-title">Confirm action</h2>
    <form class="stack-form" id="admin-action-form">
      <input type="hidden" name="target_type"><input type="hidden" name="id"><input type="hidden" name="action">
      <div class="suspension-fields hidden">
        <label>Suspension starts<input name="suspended_from" type="datetime-local"></label>
        <label>Suspension ends<input name="suspended_until" type="datetime-local"></label>
      </div>
      <label>Reason (required)<textarea name="reason" rows="3" maxlength="1000" required></textarea></label>
      <label class="confirmation-check"><input name="confirm" type="checkbox" required> I have reviewed this action and confirm it.</label>
      <p class="form-message" id="admin-action-message" role="alert"></p>
      <button class="button button-dark" type="submit">Confirm and record action</button>
    </form>
  </dialog>
  <p class="admin-toast" id="admin-toast" role="status" aria-live="polite"></p>
  @include('partials.chatbot')
</body>
</html>
