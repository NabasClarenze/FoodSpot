const loginPanel = document.querySelector('#login-panel');
const dashboard = document.querySelector('#dashboard');
const loginForm = document.querySelector('#login-form');
const loginMessage = document.querySelector('#login-message');
const setupHint = document.querySelector('#setup-hint');
const logoutButton = document.querySelector('#logout-button');
const passwordInput = loginForm.querySelector('input[name="password"]');
const passwordToggle = loginForm.querySelector('.password-toggle');
let csrfToken = '';
let toastTimer;
let dashboardRefreshTimer;
let dashboardRecords = { vendors: [], products: [], reports: [], accounts: [] };
let activeFilters = { vendors: 'all', products: 'all', reports: 'all' };
let accountPage = 1;
let accountSearchTimer;
const adminPageSize = 10;
const listingPages = { vendors: 1, products: 1, reports: 1 };
const listingSearchTimers = {};

function accountQuery() {
  return {
    type: document.querySelector('#account-type-filter').value,
    status: document.querySelector('#account-status-filter').value,
    q: document.querySelector('#account-search').value.trim(),
    from: document.querySelector('#account-date-from').value,
    to: document.querySelector('#account-date-to').value,
    sort: document.querySelector('#account-sort').value,
    page: String(accountPage),
  };
}

async function loadAccounts(resetPage = false) {
  if (resetPage) accountPage = 1;
  try {
    const data = await request('admin-accounts', {}, accountQuery());
    dashboardRecords.accounts = data.accounts;
    renderAccounts(data.accounts, data.pagination);
  } catch (error) {
    if (error.message.includes('sign-in')) setAuthenticated(false);
    showToast(error.message);
  }
}

async function request(action, options = {}, query = {}) {
  const search = new URLSearchParams({ action, ...query });
  const response = await fetch(`${window.foodSpotApiUrl}?${search}`, {
    ...options,
    headers: { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...options.headers },
  });
  const data = await response.json();
  if (!response.ok) throw new Error(data.error || 'Request failed.');
  return data;
}

function setupForgotPassword(buttonId) {
  const button = document.querySelector(`#${buttonId}`);
  if (! button) return;

  button.addEventListener('click', () => {
    const dialog = document.createElement('dialog');
    dialog.className = 'forgot-dialog';
    dialog.innerHTML = `
      <h2>Reset your password</h2>
      <p class="muted">Enter your administrator email. If it is registered, we will send a reset link.</p>
      <form class="stack-form">
        <label>Email address<input name="email" type="email" maxlength="190" autocomplete="email" required></label>
        <p class="form-message" role="alert"></p>
        <button class="button button-dark" type="submit">Send reset link</button>
      </form>
    `;
    document.body.append(dialog);
    dialog.showModal();
    const form = dialog.querySelector('form');
    const message = dialog.querySelector('.form-message');
    form.addEventListener('submit', async event => {
      event.preventDefault();
      message.textContent = '';
      try {
        const data = await request('forgot-password', {
          method: 'POST',
          body: JSON.stringify({ email: new FormData(form).get('email'), csrf_token: csrfToken }),
        });
        message.textContent = data.message;
        form.querySelector('button').disabled = true;
      } catch (error) {
        message.textContent = error.message;
      }
    });
    dialog.addEventListener('click', event => {
      if (event.target === dialog) dialog.close();
    });
  });
}

setupForgotPassword('admin-forgot-password');

function makeElement(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined && text !== null) node.textContent = text;
  return node;
}

function showToast(message) {
  const toast = document.querySelector('#admin-toast');
  toast.textContent = message;
  toast.classList.add('visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('visible'), 3000);
}

function setAuthenticated(authenticated) {
  loginPanel.classList.toggle('hidden', authenticated);
  dashboard.classList.toggle('hidden', !authenticated);
  logoutButton.classList.toggle('hidden', !authenticated);
  clearInterval(dashboardRefreshTimer);
  if (authenticated) {
    loadDashboard();
    dashboardRefreshTimer = setInterval(loadDashboard, 30000);
  }
}

passwordToggle.addEventListener('click', () => {
  const isVisible = passwordInput.type === 'text';
  passwordInput.type = isVisible ? 'password' : 'text';
  passwordToggle.setAttribute('aria-pressed', String(!isVisible));
  passwordToggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
});

function statusPill(status, label = status) {
  return makeElement('span', `status-pill status-${status}`, label);
}

function actionButton(label, className, action) {
  const button = makeElement('button', className, label);
  button.type = 'button';
  button.addEventListener('click', action);
  return button;
}

function formatStatus(status) {
  return String(status || '').replaceAll('_', ' ').replace(/\b\w/g, character => character.toUpperCase());
}

function formatTimestamp(value) {
  if (!value) return '—';
  const timestamp = new Date(String(value).replace(' ', 'T'));
  return Number.isNaN(timestamp.getTime()) ? '—' : timestamp.toLocaleString();
}

function vendorListingStatus(vendor) {
  if (vendor.store_disabled_at) return 'disabled';
  return vendor.status === 'verified' ? 'active' : vendor.status;
}

function updateCategoryOptions(type, records, categoryFor) {
  const select = document.querySelector(`#${type.slice(0, -1)}-category-filter`);
  const selected = select.value;
  const categories = [...new Set(records.map(categoryFor).filter(Boolean))]
    .sort((left, right) => left.localeCompare(right));
  select.replaceChildren(new Option(type === 'reports' ? 'All reports' : 'All categories', 'all'));
  for (const category of categories) select.append(new Option(category, category));
  select.value = categories.includes(selected) ? selected : 'all';
}

function paginateAdminRecords(type, records, options) {
  const {
    search, status, category, dateFrom, dateTo, searchValues, statusFor, statusMatches, categoryFor,
  } = options;
  const query = search.trim().toLocaleLowerCase();
  const from = dateFrom ? new Date(`${dateFrom}T00:00:00`) : null;
  const to = dateTo ? new Date(`${dateTo}T23:59:59.999`) : null;
  const filtered = records.filter(record => {
    const searchable = searchValues(record).filter(Boolean).join(' ').toLocaleLowerCase();
    const recordStatus = statusFor(record);
    const recordCategory = String(categoryFor(record) || '').toLocaleLowerCase();
    const createdAt = new Date(String(record.created_at || '').replace(' ', 'T'));
    if (query && !searchable.includes(query)) return false;
    if (status === 'unresolved') {
      if (!['pending', 'under_investigation'].includes(recordStatus)) return false;
    } else if (status !== 'all' && !(statusMatches ? statusMatches(record, status) : recordStatus === status)) {
      return false;
    }
    if (category !== 'all' && recordCategory !== category.toLocaleLowerCase()) return false;
    if (from && (Number.isNaN(createdAt.getTime()) || createdAt < from)) return false;
    if (to && (Number.isNaN(createdAt.getTime()) || createdAt > to)) return false;
    return true;
  });
  const pages = Math.max(1, Math.ceil(filtered.length / adminPageSize));
  listingPages[type] = Math.min(listingPages[type], pages);
  const page = listingPages[type];
  const prefix = type.slice(0, -1);
  document.querySelector(`#${prefix}-result-count`).textContent =
    `${filtered.length} ${type === 'vendors' ? 'store' : type === 'products' ? 'product' : 'report'}${filtered.length === 1 ? '' : 's'} found`;
  document.querySelector(`#${prefix}-page-label`).textContent = `Page ${page} of ${pages}`;
  document.querySelector(`#${prefix}-page-prev`).disabled = page <= 1;
  document.querySelector(`#${prefix}-page-next`).disabled = page >= pages;
  return filtered.slice((page - 1) * adminPageSize, page * adminPageSize);
}

function renderVendors(vendors, filter = activeFilters.vendors) {
  const list = document.querySelector('#vendor-list');
  list.replaceChildren();
  const pending = vendors.filter(vendor => vendor.status === 'pending').length;
  document.querySelector('#vendor-count').textContent = String(pending);
  updateCategoryOptions('vendors', vendors, vendor => vendor.category);
  const statusFilter = document.querySelector('#vendor-status-filter');
  if (filter === 'pending' && statusFilter.value === 'all') statusFilter.value = 'pending';
  const visibleVendors = paginateAdminRecords('vendors', vendors, {
    search: document.querySelector('#vendor-search').value,
    status: statusFilter.value,
    category: document.querySelector('#vendor-category-filter').value,
    dateFrom: document.querySelector('#vendor-date-from').value,
    dateTo: document.querySelector('#vendor-date-to').value,
    searchValues: vendor => [vendor.business_name, vendor.email, vendor.location, vendor.address, vendor.category, vendor.description, vendor.phone],
    statusFor: vendorListingStatus,
    statusMatches: (vendor, status) => {
      const accountStatus = vendor.account_status || 'active';
      if (status === 'pending' || status === 'rejected') return vendor.status === status;
      if (status === 'active') return vendor.status === 'verified' && !vendor.store_disabled_at && accountStatus === 'active';
      if (status === 'disabled') return Boolean(vendor.store_disabled_at) || accountStatus === 'disabled';
      return accountStatus === status;
    },
    categoryFor: vendor => vendor.category,
  });
  if (!visibleVendors.length) {
    list.append(makeElement('p', 'muted', statusFilter.value === 'pending' ? 'No vendors are awaiting review.' : 'No vendor listings match these filters.'));
    return;
  }
  for (const vendor of visibleVendors) {
    const row = makeElement('article', 'admin-row review-row');
    const info = document.createElement('div');
    const heading = makeElement('div', 'review-heading');
    const storeStatus = vendorListingStatus(vendor);
    heading.append(makeElement('h3', '', vendor.business_name), statusPill(storeStatus, formatStatus(storeStatus)));
    if (vendor.account_status && vendor.account_status !== 'active') {
      heading.append(statusPill(vendor.account_status, `Account ${formatStatus(vendor.account_status)}`));
    }
    info.append(heading);
    info.append(makeElement('p', '', `${vendor.category} · ${vendor.location} · ${vendor.email || 'Admin-managed listing'}`));
    info.append(makeElement('p', '', [vendor.address, vendor.phone, vendor.opening_hours].filter(Boolean).join(' · ')));
    if (vendor.description) info.append(makeElement('p', 'review-description', vendor.description));
    info.append(makeElement('p', 'muted', `Registered ${formatTimestamp(vendor.created_at)}`));
    if (vendor.rejection_reason) info.append(makeElement('p', 'account-status-reason', `Rejection reason: ${vendor.rejection_reason}`));
    if (vendor.store_disabled_reason) info.append(makeElement('p', 'account-status-reason', `Restriction reason: ${vendor.store_disabled_reason}`));
    const actions = makeElement('div', 'admin-actions');
    actions.append(actionButton('View store', 'outline-button', () => viewAccount('vendor', vendor.id)));
    const menu = makeElement('details', 'account-actions-menu');
    menu.append(makeElement('summary', '', 'Manage'));
    const menuActions = makeElement('div', 'account-actions-popover');
    menuActions.append(actionButton('Edit store details', 'outline-button', () => editAccount({ account_type: 'vendor', ...vendor })));
    if (vendor.status !== 'verified') {
      menuActions.append(actionButton('Approve store', 'outline-button approve-button', () => openAdminAction('store', 'vendor', vendor.id, 'approve')));
    }
    if (vendor.status !== 'rejected') {
      menuActions.append(actionButton('Reject store', 'danger-button', () => openAdminAction('store', 'vendor', vendor.id, 'reject')));
    }
    menuActions.append(actionButton(vendor.store_disabled_at ? 'Reactivate store' : 'Disable store', 'outline-button', () =>
      openAdminAction('store', 'vendor', vendor.id, vendor.store_disabled_at ? 'reactivate' : 'disable')));
    menuActions.append(actionButton(vendor.account_status === 'banned' ? 'Unban vendor' : 'Ban vendor', 'danger-button', () =>
      openAdminAction('account', 'vendor', vendor.id, vendor.account_status === 'banned' ? 'unban' : 'ban')));
    menuActions.append(actionButton('Archive store', 'danger-button', () => openAdminAction('store', 'vendor', vendor.id, 'delete')));
    menu.append(menuActions);
    actions.append(menu);
    row.append(info, actions);
    list.append(row);
  }
}

function renderProducts(products, filter = activeFilters.products) {
  const list = document.querySelector('#product-list');
  list.replaceChildren();
  document.querySelector('#product-count').textContent = String(products.filter(product => product.status === 'pending').length);
  updateCategoryOptions('products', products, product => product.category);
  const statusFilter = document.querySelector('#product-status-filter');
  if (filter === 'pending' && statusFilter.value === 'all') statusFilter.value = 'pending';
  const visibleProducts = paginateAdminRecords('products', products, {
    search: document.querySelector('#product-search').value,
    status: statusFilter.value,
    category: document.querySelector('#product-category-filter').value,
    dateFrom: document.querySelector('#product-date-from').value,
    dateTo: document.querySelector('#product-date-to').value,
    searchValues: product => [product.name, product.description, product.business_name, product.category, product.location],
    statusFor: product => product.status === 'verified' ? 'active' : product.status,
    categoryFor: product => product.category,
  });
  if (!visibleProducts.length) {
    list.append(makeElement('p', 'muted', 'No menu products match these filters.'));
    return;
  }
  for (const product of visibleProducts) {
    const row = makeElement('article', 'admin-row review-row');
    const info = document.createElement('div');
    const heading = makeElement('div', 'review-heading');
    heading.append(makeElement('h3', '', product.name), statusPill(product.status === 'verified' ? 'active' : product.status, formatStatus(product.status === 'verified' ? 'active' : product.status)));
    info.append(heading);
    info.append(makeElement('p', '', `${product.business_name} · ${product.category || 'Uncategorized'} · ${product.location || 'Location unavailable'}`));
    info.append(makeElement('p', '', `₱${Number(product.price).toFixed(2)} · Added ${formatTimestamp(product.created_at)}`));
    if (product.description) info.append(makeElement('p', 'review-description', product.description));
    const actions = makeElement('div', 'admin-actions');
    actions.append(actionButton('View details', 'outline-button', () => viewProduct(product)));
    actions.append(actionButton('Edit', 'outline-button', () => editProduct(product)));
    if (product.status !== 'verified') {
      actions.append(actionButton('Approve', 'outline-button approve-button', () => review('admin-review-product', product.id, 'verified')));
    }
    if (product.status !== 'rejected') {
      actions.append(actionButton('Remove from menu', 'danger-button', () => review('admin-review-product', product.id, 'rejected')));
    }
    row.append(info, actions);
    list.append(row);
  }
}

function renderReports(reports, filter = activeFilters.reports) {
  const list = document.querySelector('#report-list');
  list.replaceChildren();
  document.querySelector('#report-count').textContent = String(reports.filter(report => !['resolved', 'dismissed'].includes(report.status)).length);
  updateCategoryOptions('reports', reports, report => report.reported_user_id ? 'Account reports' : 'Store reports');
  const statusFilter = document.querySelector('#report-status-filter');
  if (filter === 'unresolved' && statusFilter.value === 'all') statusFilter.value = 'unresolved';
  const visibleReports = paginateAdminRecords('reports', reports, {
    search: document.querySelector('#report-search').value,
    status: statusFilter.value,
    category: document.querySelector('#report-category-filter').value,
    dateFrom: document.querySelector('#report-date-from').value,
    dateTo: document.querySelector('#report-date-to').value,
    searchValues: report => [
      report.id, report.business_name, report.reported_user_name, report.reported_user_email,
      report.user_reporter_name, report.user_reporter_email, report.vendor_reporter_name,
      report.vendor_reporter_email, report.reporter_name, report.reporter_email, report.message,
    ],
    statusFor: report => report.status,
    categoryFor: report => report.reported_user_id ? 'Account reports' : 'Store reports',
  });
  if (!visibleReports.length) {
    list.append(makeElement('p', 'muted', 'No community reports match these filters.'));
    return;
  }
  for (const report of visibleReports) {
    const row = makeElement('article', 'admin-row review-row');
    const info = document.createElement('div');
    const heading = makeElement('div', 'review-heading');
    const reportStatusLabel = formatStatus(report.status);
    heading.append(makeElement('h3', '', `Report #${report.id} · ${report.business_name || report.reported_user_name || 'Unavailable account'}`), statusPill(report.status, reportStatusLabel));
    info.append(heading);
    const reporterName = report.user_reporter_name || report.vendor_reporter_name || report.reporter_name || 'Community member';
    const reporterEmail = report.user_reporter_email || report.vendor_reporter_email || report.reporter_email;
    info.append(makeElement('p', '', `Reported by ${reporterName}${reporterEmail ? ` · ${reporterEmail}` : ''} · ${formatTimestamp(report.created_at)}`));
    info.append(makeElement('p', '', `Reported ${report.reported_user_id ? 'account' : 'store'}${report.reported_user_email ? ` · ${report.reported_user_email}` : ''}`));
    info.append(makeElement('p', 'review-description', report.message));
    const actions = makeElement('div', 'admin-actions');
    actions.append(actionButton('View report', 'outline-button', () => viewReport(report)));
    if (report.has_evidence) {
      actions.append(actionButton('Evidence', 'outline-button', async () => {
        try {
          const evidence = await request('admin-report-evidence', {}, { id: report.id });
          window.open(evidence.url, '_blank', 'noopener');
        } catch (error) {
          showToast(error.message);
        }
      }));
    }
    const statusMenu = makeElement('details', 'account-actions-menu report-status-menu');
    statusMenu.append(makeElement('summary', '', 'Update report'));
    const statusActions = makeElement('div', 'account-actions-popover');
    for (const [status, label] of [
      ['pending', 'Pending'],
      ['under_investigation', 'Under investigation'],
      ['resolved', 'Resolved'],
      ['dismissed', 'Dismissed'],
    ]) {
      statusActions.append(actionButton(label, 'outline-button', () => review('admin-review-report', report.id, status)));
    }
    statusMenu.append(statusActions);
    actions.append(statusMenu);
    if (report.reported_user_id) {
      actions.append(actionButton('Take action', 'outline-button', () => viewAccount('user', report.reported_user_id)));
    } else if (report.vendor_id) {
      actions.append(actionButton('Take action', 'outline-button', () => viewAccount('vendor', report.vendor_id)));
    }

    const notes = makeElement('details', 'report-notes');
    notes.append(makeElement('summary', '', `Internal notes (${report.notes.length})`));
    const noteList = makeElement('div', 'report-note-list');
    for (const note of report.notes) {
      noteList.append(makeElement('p', '', `${note.note} · ${note.admin_email} · ${new Date(note.created_at.replace(' ', 'T')).toLocaleString()}`));
    }
    const noteForm = document.createElement('form');
    noteForm.className = 'stack-form';
    const noteInput = makeElement('textarea');
    noteInput.name = 'note';
    noteInput.rows = 2;
    noteInput.maxLength = 2000;
    noteInput.required = true;
    noteInput.setAttribute('aria-label', 'Internal note');
    const noteSubmit = actionButton('Add internal note', 'outline-button', async () => {
      if (!noteForm.reportValidity()) return;
      try {
        await request('admin-report-note', {
          method: 'POST',
          body: JSON.stringify({ csrf_token: csrfToken, id: report.id, note: noteInput.value }),
        });
        showToast('Internal note added.');
        await loadDashboard();
      } catch (error) {
        showToast(error.message);
      }
    });
    noteForm.append(noteInput, noteSubmit);
    noteForm.addEventListener('submit', event => event.preventDefault());
    notes.append(noteList, noteForm);
    row.append(info, actions, notes);
    list.append(row);
  }
}

function renderAccounts(accounts, pagination) {
  const list = document.querySelector('#account-list');
  list.replaceChildren();
  document.querySelector('#account-count').textContent = String(pagination.total);
  document.querySelector('#account-result-count').textContent = `${pagination.total} account${pagination.total === 1 ? '' : 's'} found`;
  document.querySelector('#account-page-label').textContent = `Page ${pagination.page} of ${pagination.last_page}`;
  document.querySelector('#account-page-prev').disabled = pagination.page <= 1;
  document.querySelector('#account-page-next').disabled = pagination.page >= pagination.last_page;
  if (!accounts.length) {
    list.append(makeElement('p', 'muted', 'No registered accounts yet.'));
    return;
  }
  for (const account of accounts) {
    const row = makeElement('article', 'admin-row review-row');
    const info = document.createElement('div');
    const heading = makeElement('div', 'review-heading');
    const name = account.account_type === 'vendor' ? account.business_name : account.display_name;
    heading.append(makeElement('h3', '', name || 'Administrator'));
    heading.append(statusPill(account.deleted_at ? 'archived' : account.account_status));
    if (account.account_type === 'vendor') {
      const storeStatus = account.store_deleted_at ? 'archived' : (account.store_disabled_at ? 'disabled' : account.store_status);
      heading.append(statusPill(storeStatus === 'verified' ? 'active' : storeStatus));
    } else if (account.account_type === 'user') {
      heading.append(statusPill(account.role));
    }
    info.append(heading);
    const details = [`${account.account_type} #${account.id}`, account.email];
    if (account.account_type === 'vendor') details.push(account.category, account.location);
    details.push(new Date(account.created_at.replace(' ', 'T')).toLocaleString());
    info.append(makeElement('p', '', details.filter(Boolean).join(' · ')));
    if (account.account_status_reason) info.append(makeElement('p', 'account-status-reason', account.account_status_reason));
    const menu = makeElement('details', 'account-actions-menu');
    menu.append(makeElement('summary', '', 'Manage'));
    const actions = makeElement('div', 'account-actions-popover');
    actions.append(actionButton('View account', 'outline-button', () => viewAccount(account.account_type, account.id)));
    if (account.account_type !== 'admin') {
      if (!account.deleted_at) {
        actions.append(actionButton('Edit account', 'outline-button', () => editAccount(account)));
        actions.append(actionButton('Issue warning', 'outline-button', () => openAdminAction('account', account.account_type, account.id, 'warn')));
        actions.append(actionButton('Suspend account', 'outline-button', () => openAdminAction('account', account.account_type, account.id, 'suspend')));
        actions.append(actionButton(account.account_status === 'disabled' ? 'Enable account' : 'Disable account', 'outline-button', () => openAdminAction('account', account.account_type, account.id, account.account_status === 'disabled' ? 'enable' : 'disable')));
        actions.append(actionButton(account.account_status === 'banned' ? 'Unban account' : 'Ban account', 'danger-button', () => openAdminAction('account', account.account_type, account.id, account.account_status === 'banned' ? 'unban' : 'ban')));
        actions.append(actionButton('Archive account', 'danger-button', () => openAdminAction('account', account.account_type, account.id, 'archive')));
      } else {
        actions.append(actionButton('Recover account', 'outline-button', () => openAdminAction('account', account.account_type, account.id, 'restore')));
      }
      if (account.account_type === 'vendor') {
        actions.append(actionButton('View store', 'outline-button', () => viewAccount('vendor', account.id)));
        if (account.store_deleted_at) {
          actions.append(actionButton('Recover store', 'outline-button', () => openAdminAction('store', 'vendor', account.id, 'restore')));
        } else {
          if (account.store_status !== 'verified') actions.append(actionButton('Approve store', 'outline-button approve-button', () => openAdminAction('store', 'vendor', account.id, 'approve')));
          if (account.store_status !== 'rejected') actions.append(actionButton('Reject store', 'danger-button', () => openAdminAction('store', 'vendor', account.id, 'reject')));
          actions.append(actionButton(account.store_disabled_at ? 'Reactivate store' : 'Disable store', 'outline-button', () => openAdminAction('store', 'vendor', account.id, account.store_disabled_at ? 'reactivate' : 'disable')));
          actions.append(actionButton('Archive store', 'danger-button', () => openAdminAction('store', 'vendor', account.id, 'delete')));
        }
      }
    }
    menu.append(actions);
    row.append(info, menu);
    list.append(row);
  }
}

function renderActivities(activities, total) {
  const list = document.querySelector('#activity-list');
  list.replaceChildren();
  document.querySelector('#activity-count').textContent = String(total);
  if (!activities.length) {
    list.append(makeElement('p', 'muted', 'No FoodSpot activity has been recorded yet.'));
    return;
  }
  for (const activity of activities) {
    const row = makeElement('article', 'admin-row review-row activity-row');
    const marker = makeElement('span', 'activity-marker', activity.actor_type.slice(0, 1).toUpperCase());
    marker.setAttribute('aria-hidden', 'true');
    const info = document.createElement('div');
    const heading = makeElement('div', 'review-heading');
    heading.append(
      makeElement('h3', '', activity.description),
      makeElement('span', `activity-type activity-${activity.actor_type}`, activity.actor_type),
    );
    info.append(heading);
    info.append(makeElement('p', '', `By ${activity.actor_name} · ${activity.action.replaceAll('.', ' ')}`));
    if (activity.metadata && activity.metadata.status) {
      info.append(makeElement('p', 'activity-detail', `Status: ${activity.metadata.status}`));
    }
    const timestamp = new Date(activity.created_at);
    row.append(marker, info, makeElement('time', 'activity-time', Number.isNaN(timestamp.getTime()) ? '' : timestamp.toLocaleString()));
    list.append(row);
  }
}

function renderOverview(metrics, database) {
  const container = document.querySelector('#admin-metrics');
  container.replaceChildren();
  for (const [label, value, detail, icon, tone, panel, filter] of [
    ['Vendor listings', metrics.vendors, 'Local businesses on FoodSpot', 'V', 'green', 'vendors-panel', 'all'],
    ['Awaiting review', metrics.pending_vendors, 'Vendor stores need your review', 'V', 'amber', 'vendors-panel', 'pending'],
    ['Menu products', metrics.products, 'Items submitted by vendors', 'M', 'green', 'products-panel', 'all'],
    ['Community reports', metrics.reports, 'Reports submitted by the community', 'C', 'amber', 'reports-panel', 'all'],
    ['Unresolved reports', metrics.open_reports, 'Community reports to check', '!', 'rose', 'reports-panel', 'unresolved'],
    ['User accounts', metrics.accounts, 'Registered FoodSpot accounts', 'A', 'green', 'accounts-panel', 'all'],
  ]) {
    const card = makeElement('button', `metric-card admin-metric-card metric-${tone}`);
    card.type = 'button';
    card.setAttribute('aria-label', `${label}: ${value}. View records.`);
    card.addEventListener('click', () => openAdminSection(panel, filter));
    const heading = makeElement('div', 'admin-metric-heading');
    const iconBadge = makeElement('span', 'admin-metric-icon', icon);
    iconBadge.setAttribute('aria-hidden', 'true');
    heading.append(makeElement('span', 'admin-metric-label', label), iconBadge);
    card.append(heading, makeElement('strong', 'admin-metric-value', String(value)), makeElement('span', 'admin-metric-detail', detail));
    container.append(card);
  }
  const status = document.querySelector('#admin-system-status');
  status.replaceChildren();
  const statusDot = makeElement('span', 'admin-status-dot');
  statusDot.setAttribute('aria-hidden', 'true');
  status.append(statusDot, makeElement('strong', '', 'All systems operational'), makeElement('span', '', `Database ${database}`));
}

async function refreshOverview() {
  try {
    const { metrics, database } = await request('admin-overview');
    renderOverview(metrics, database);
  } catch (error) {
    if (error.message.includes('sign-in')) setAuthenticated(false);
    showToast(error.message);
  }
}

async function loadDashboard() {
  try {
    const [overview, vendors, products, reports, accounts, activityResponse] = await Promise.all([
      request('admin-overview'),
      request('admin-vendors'),
      request('admin-products'),
      request('admin-reports'),
      request('admin-accounts', {}, accountQuery()),
      fetch(window.foodSpotActivitiesUrl, { headers: { Accept: 'application/json' } }).then(async response => {
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load the activity log.');
        return data;
      }),
    ]);
    dashboardRecords = {
      vendors: vendors.vendors,
      products: products.products,
      reports: reports.reports,
      accounts: accounts.accounts,
    };
    renderOverview(overview.metrics, overview.database);
    renderVendors(vendors.vendors);
    renderProducts(products.products);
    renderReports(reports.reports);
    renderAccounts(accounts.accounts, accounts.pagination);
    renderActivities(activityResponse.activities, activityResponse.total);
  } catch (error) {
    if (error.message.includes('sign-in')) setAuthenticated(false);
    showToast(error.message);
  }
}

function openAdminSection(panelId, filter) {
  activeFilters = { vendors: 'all', products: 'all', reports: 'all' };
  if (panelId === 'vendors-panel') activeFilters.vendors = filter;
  if (panelId === 'products-panel') activeFilters.products = filter;
  if (panelId === 'reports-panel') activeFilters.reports = filter;
  const type = { 'vendors-panel': 'vendors', 'products-panel': 'products', 'reports-panel': 'reports' }[panelId];
  if (type) {
    const prefix = type.slice(0, -1);
    document.querySelector(`#${prefix}-search`).value = '';
    document.querySelector(`#${prefix}-category-filter`).value = 'all';
    document.querySelector(`#${prefix}-date-from`).value = '';
    document.querySelector(`#${prefix}-date-to`).value = '';
    document.querySelector(`#${prefix}-status-filter`).value = filter === 'pending' || filter === 'unresolved' ? filter : 'all';
    listingPages[type] = 1;
  }

  document.querySelectorAll('.admin-tab').forEach(tab => {
    const active = tab.dataset.panel === panelId;
    tab.classList.toggle('active', active);
    tab.setAttribute('aria-selected', String(active));
  });
  document.querySelectorAll('.admin-panel').forEach(panel => {
    panel.classList.toggle('hidden', panel.id !== panelId);
  });

  if (panelId === 'vendors-panel') renderVendors(dashboardRecords.vendors);
  if (panelId === 'products-panel') renderProducts(dashboardRecords.products);
  if (panelId === 'reports-panel') renderReports(dashboardRecords.reports);
  if (panelId === 'accounts-panel') loadAccounts();
}

function localDateTime(date) {
  const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
  return local.toISOString().slice(0, 16);
}

function openAdminAction(kind, type, id, action) {
  const form = document.querySelector('#admin-action-form');
  form.reset();
  form.elements.namedItem('target_type').value = kind === 'account' ? `${kind}-${type}` : kind;
  form.elements.namedItem('id').value = id;
  form.elements.namedItem('action').value = action;
  document.querySelector('#admin-action-title').textContent = `${action.replaceAll('_', ' ')} ${kind === 'store' ? 'store' : kind.includes('review') || kind === 'report-status' ? 'record' : 'account'}`;
  document.querySelector('#admin-action-message').textContent = '';
  const suspensionFields = document.querySelector('.suspension-fields');
  const isSuspension = kind === 'account' && action === 'suspend';
  suspensionFields.classList.toggle('hidden', !isSuspension);
  const start = form.elements.namedItem('suspended_from');
  const end = form.elements.namedItem('suspended_until');
  start.required = isSuspension;
  end.required = isSuspension;
  if (isSuspension) {
    const now = new Date();
    start.value = localDateTime(now);
    end.value = localDateTime(new Date(now.getTime() + 24 * 60 * 60 * 1000));
  }
  document.querySelector('#admin-action-dialog').showModal();
}

function accountField(label, value) {
  const row = makeElement('div', 'account-detail-field');
  row.append(makeElement('strong', '', label), makeElement('span', '', value || '—'));
  return row;
}

function editProduct(product) {
  const form = document.querySelector('#product-edit-form');
  form.reset();
  form.elements.namedItem('id').value = product.id;
  form.elements.namedItem('name').value = product.name;
  form.elements.namedItem('description').value = product.description || '';
  form.elements.namedItem('price').value = product.price;
  document.querySelector('#product-edit-message').textContent = '';
  document.querySelector('#product-edit-dialog').showModal();
}

function viewProduct(product) {
  const content = document.querySelector('#product-detail-content');
  content.replaceChildren(
    makeElement('p', 'eyebrow', 'MENU PRODUCT'),
    makeElement('h2', '', product.name),
  );
  const fields = makeElement('div', 'account-detail-grid');
  for (const [label, value] of [
    ['Product ID', `#${product.id}`],
    ['Store', product.business_name],
    ['Store category', product.category],
    ['Store location', product.location],
    ['Availability', product.status === 'verified' ? 'Active' : formatStatus(product.status)],
    ['Price', `₱${Number(product.price).toFixed(2)}`],
    ['Added', formatTimestamp(product.created_at)],
    ['Description', product.description],
  ]) fields.append(accountField(label, value));
  content.append(fields);
  const actions = makeElement('div', 'admin-actions');
  actions.append(actionButton('Edit product', 'outline-button', () => {
    document.querySelector('#product-detail-dialog').close();
    editProduct(product);
  }));
  if (product.status !== 'verified') {
    actions.append(actionButton('Approve', 'outline-button approve-button', () => {
      document.querySelector('#product-detail-dialog').close();
      review('admin-review-product', product.id, 'verified');
    }));
  }
  if (product.status !== 'rejected') {
    actions.append(actionButton('Remove from menu', 'danger-button', () => {
      document.querySelector('#product-detail-dialog').close();
      review('admin-review-product', product.id, 'rejected');
    }));
  }
  content.append(actions);
  document.querySelector('#product-detail-dialog').showModal();
}

function viewReport(report) {
  const content = document.querySelector('#report-detail-content');
  const reporterName = report.user_reporter_name || report.vendor_reporter_name || report.reporter_name || 'Community member';
  const reporterEmail = report.user_reporter_email || report.vendor_reporter_email || report.reporter_email;
  const target = report.reported_user_id
    ? `Account: ${report.reported_user_name || 'Unavailable account'}${report.reported_user_email ? ` · ${report.reported_user_email}` : ''}`
    : `Store: ${report.business_name || 'Unavailable store'}`;
  content.replaceChildren(
    makeElement('p', 'eyebrow', 'COMMUNITY REPORT'),
    makeElement('h2', '', `Report #${report.id}`),
  );
  const fields = makeElement('div', 'account-detail-grid');
  for (const [label, value] of [
    ['Reported target', target],
    ['Category', report.reported_user_id ? 'Account report' : 'Store report'],
    ['Submitted by', `${reporterName}${reporterEmail ? ` · ${reporterEmail}` : ''}`],
    ['Submitted', formatTimestamp(report.created_at)],
    ['Status', formatStatus(report.status)],
    ['Description', report.message],
  ]) fields.append(accountField(label, value));
  content.append(fields);
  const actions = makeElement('div', 'admin-actions');
  if (report.has_evidence) {
    actions.append(actionButton('View evidence', 'outline-button', async () => {
      try {
        const evidence = await request('admin-report-evidence', {}, { id: report.id });
        window.open(evidence.url, '_blank', 'noopener');
      } catch (error) {
        showToast(error.message);
      }
    }));
  }
  if (report.reported_user_id) {
    actions.append(actionButton('Take action on account', 'danger-button', () => {
      document.querySelector('#report-detail-dialog').close();
      viewAccount('user', report.reported_user_id);
    }));
  } else if (report.vendor_id) {
    actions.append(actionButton('Take action on store', 'danger-button', () => {
      document.querySelector('#report-detail-dialog').close();
      viewAccount('vendor', report.vendor_id);
    }));
  }
  content.append(actions);
  document.querySelector('#report-detail-dialog').showModal();
}

async function viewAccount(type, id) {
  try {
    const data = await request('admin-account-details', {}, { type, id });
    const account = data.account;
    const content = document.querySelector('#account-detail-content');
    content.replaceChildren(
      makeElement('p', 'eyebrow', type === 'vendor' ? 'VENDOR ACCOUNT & STORE' : 'ACCOUNT DETAILS'),
      makeElement('h2', '', account.business_name || account.display_name || account.email),
    );
    const fields = makeElement('div', 'account-detail-grid');
    const details = [
      ['Account ID', `${type} #${account.id}`],
      ['Email', account.email],
      ['Account status', account.deleted_at ? 'Archived' : (account.account_status || 'Active')],
      ['Registered', new Date(account.created_at.replace(' ', 'T')).toLocaleString()],
    ];
    if (type === 'user') details.push(['Account type', account.role]);
    if (type === 'vendor') {
      details.push(
        ['Store status', account.store_deleted_at ? 'Archived' : (account.store_disabled_at ? 'Disabled' : account.status)],
        ['Category', account.category],
        ['Location', account.location],
        ['Address', account.address],
        ['Phone', account.phone],
        ['Opening hours', account.opening_hours],
        ['Description', account.description],
        ['Application decision reason', account.rejection_reason],
        ['Account restriction reason', account.account_status_reason],
        ['Store restriction reason', account.store_disabled_reason],
      );
    }
    for (const [label, value] of details) fields.append(accountField(label, value));
    content.append(fields);

    if (account.account_type !== 'admin') {
      const actions = makeElement('div', 'admin-actions');
      if (account.deleted_at) {
        actions.append(actionButton('Recover account', 'outline-button', () =>
          openAdminAction('account', account.account_type, account.id, 'restore')));
      } else {
        actions.append(actionButton('Edit account', 'outline-button', () => editAccount(account)));
        actions.append(actionButton('Issue warning', 'outline-button', () =>
          openAdminAction('account', account.account_type, account.id, 'warn')));
        actions.append(actionButton('Suspend account', 'outline-button', () =>
          openAdminAction('account', account.account_type, account.id, 'suspend')));
        actions.append(actionButton(account.account_status === 'disabled' ? 'Enable account' : 'Disable account', 'outline-button', () =>
          openAdminAction('account', account.account_type, account.id, account.account_status === 'disabled' ? 'enable' : 'disable')));
        actions.append(actionButton(account.account_status === 'banned' ? 'Unban account' : 'Ban account', 'danger-button', () =>
          openAdminAction('account', account.account_type, account.id, account.account_status === 'banned' ? 'unban' : 'ban')));
        actions.append(actionButton('Archive account', 'danger-button', () =>
          openAdminAction('account', account.account_type, account.id, 'archive')));
      }
      if (type === 'vendor') {
        if (account.store_deleted_at) {
          actions.append(actionButton('Recover store', 'outline-button', () =>
            openAdminAction('store', 'vendor', account.id, 'restore')));
        } else {
          if (account.status !== 'verified') {
            actions.append(actionButton('Approve store', 'outline-button approve-button', () =>
              openAdminAction('store', 'vendor', account.id, 'approve')));
          }
          if (account.status !== 'rejected') {
            actions.append(actionButton('Reject store', 'danger-button', () =>
              openAdminAction('store', 'vendor', account.id, 'reject')));
          }
          actions.append(actionButton(account.store_disabled_at ? 'Reactivate store' : 'Disable store', 'outline-button', () =>
            openAdminAction('store', 'vendor', account.id, account.store_disabled_at ? 'reactivate' : 'disable')));
          actions.append(actionButton('Archive store', 'danger-button', () =>
            openAdminAction('store', 'vendor', account.id, 'delete')));
        }
      }
      content.append(actions);
    }

    const complaints = makeElement('section', 'account-history-section');
    complaints.append(makeElement('h3', '', `Complaint history (${data.complaints.length})`));
    if (!data.complaints.length) complaints.append(makeElement('p', 'muted', 'No complaints have been recorded against this account.'));
    for (const report of data.complaints) {
      complaints.append(makeElement('p', '', `${report.business_name || report.reported_user_name || 'Account report'} · ${report.moderation_status} · ${report.message}`));
    }
    content.append(complaints);

    const history = makeElement('section', 'account-history-section');
    history.append(makeElement('h3', '', 'Moderation and activity history'));
    if (!data.history.length) history.append(makeElement('p', 'muted', 'No administrative history has been recorded.'));
    for (const entry of data.history) {
      let metadata = entry.metadata;
      if (typeof metadata === 'string') {
        try {
          metadata = JSON.parse(metadata);
        } catch {
          metadata = {};
        }
      }
      const previousStatus = metadata?.previous_status;
      const nextStatus = metadata?.new_status;
      const reason = metadata?.reason;
      history.append(makeElement('p', '', `${entry.description} · ${entry.actor_name || 'Administrator'} · ${new Date(entry.created_at.replace(' ', 'T')).toLocaleString()}${previousStatus || nextStatus ? ` · ${previousStatus || '—'} → ${nextStatus || '—'}` : ''}${reason ? ` · Reason: ${reason}` : ''}`));
    }
    content.append(history);
    document.querySelector('#account-detail-dialog').showModal();
  } catch (error) {
    showToast(error.message);
  }
}

function editAccount(account) {
  const dialog = document.querySelector('#account-edit-dialog');
  const form = document.querySelector('#account-edit-form');
  form.reset();
  form.elements.namedItem('type').value = account.account_type;
  form.elements.namedItem('id').value = account.id;
  form.elements.namedItem('email').value = account.email;
  const vendor = account.account_type === 'vendor';
  document.querySelector('.vendor-edit-fields').classList.toggle('hidden', !vendor);
  document.querySelector('.user-edit-field').classList.toggle('hidden', vendor);
  form.elements.namedItem('display_name').required = !vendor;
  for (const key of ['business_name', 'category', 'location']) {
    form.elements.namedItem(key).required = vendor;
  }
  for (const key of ['display_name', 'business_name', 'category', 'location', 'address', 'description', 'phone', 'opening_hours', 'image_url']) {
    const field = form.elements.namedItem(key);
    if (field) field.value = account[key] || '';
  }
  document.querySelector('#account-edit-message').textContent = '';
  dialog.showModal();
}

function review(action, id, status) {
  const kind = {
    'admin-review-vendor': 'vendor-review',
    'admin-review-product': 'product-review',
    'admin-review-report': 'report-status',
  }[action];
  openAdminAction(kind, '', id, status);
}

document.querySelector('#account-edit-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = Object.fromEntries(new FormData(event.currentTarget).entries());
  const message = document.querySelector('#account-edit-message');
  message.textContent = '';
  try {
    await request('admin-account-save', {
      method: 'POST',
      body: JSON.stringify({ ...form, id: Number(form.id), csrf_token: csrfToken }),
    });
    document.querySelector('#account-edit-dialog').close();
    showToast('Account updated.');
    await loadDashboard();
  } catch (error) {
    message.textContent = error.message;
  }
});

document.querySelector('#product-edit-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = Object.fromEntries(new FormData(event.currentTarget).entries());
  const message = document.querySelector('#product-edit-message');
  message.textContent = '';
  try {
    await request('admin-product-save', {
      method: 'POST',
      body: JSON.stringify({
        ...form,
        id: Number(form.id),
        price: Number(form.price),
        csrf_token: csrfToken,
      }),
    });
    document.querySelector('#product-edit-dialog').close();
    showToast('Product updated and sent for review.');
    await loadDashboard();
  } catch (error) {
    message.textContent = error.message;
  }
});

document.querySelector('#admin-action-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const values = Object.fromEntries(new FormData(form).entries());
  const [kind, accountType] = values.target_type.split('-');
  let endpoint;
  let payload = { csrf_token: csrfToken, id: Number(values.id), reason: values.reason };
  if (kind === 'account') {
    endpoint = 'admin-account-moderate';
    payload = { ...payload, type: accountType, action: values.action };
    if (values.action === 'suspend') {
      payload.suspended_from = values.suspended_from;
      payload.suspended_until = values.suspended_until;
    }
  } else if (kind === 'store') {
    endpoint = 'admin-store-moderate';
    payload.action = values.action;
  } else if (kind === 'vendor') {
    endpoint = 'admin-review-vendor';
    payload.status = values.action;
  } else if (kind === 'product') {
    endpoint = 'admin-review-product';
    payload.status = values.action;
  } else {
    endpoint = 'admin-review-report';
    payload.status = values.action;
  }

  const message = document.querySelector('#admin-action-message');
  message.textContent = '';
  const submit = form.querySelector('button[type="submit"]');
  submit.disabled = true;
  try {
    await request(endpoint, { method: 'POST', body: JSON.stringify(payload) });
    document.querySelector('#admin-action-dialog').close();
    showToast('Administrative action recorded.');
    await loadDashboard();
  } catch (error) {
    message.textContent = error.message;
  } finally {
    submit.disabled = false;
  }
});

for (const dialogId of [
  'account-detail-dialog', 'account-edit-dialog', 'product-detail-dialog',
  'product-edit-dialog', 'report-detail-dialog', 'admin-action-dialog',
]) {
  const dialog = document.querySelector(`#${dialogId}`);
  dialog.querySelector('.dialog-close').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
  });
}

loginForm.addEventListener('submit', async event => {
  event.preventDefault();
  loginMessage.textContent = '';
  const form = new FormData(loginForm);
  try {
    const data = await request('login', {
      method: 'POST',
      body: JSON.stringify({ csrf_token: csrfToken, email: form.get('email'), password: form.get('password') }),
    });
    csrfToken = data.csrf_token;
    loginForm.reset();
    setAuthenticated(true);
  } catch (error) {
    loginMessage.textContent = error.message;
  }
});

logoutButton.addEventListener('click', async () => {
  try {
    const data = await request('logout', {
      method: 'POST',
      body: JSON.stringify({ csrf_token: csrfToken }),
    });
    csrfToken = data.csrf_token;
    setAuthenticated(false);
    showToast('You have signed out.');
  } catch (error) {
    showToast(error.message);
  }
});

for (const tab of document.querySelectorAll('.admin-tab')) {
  tab.addEventListener('click', () => {
    openAdminSection(tab.dataset.panel, 'all');
  });
}

document.querySelector('#account-search').addEventListener('input', () => {
  clearTimeout(accountSearchTimer);
  accountSearchTimer = setTimeout(() => loadAccounts(true), 250);
});
for (const selector of ['#account-type-filter', '#account-status-filter', '#account-date-from', '#account-date-to', '#account-sort']) {
  document.querySelector(selector).addEventListener('change', () => {
    document.querySelectorAll('.account-quick-filters button').forEach(button => button.classList.remove('active'));
    loadAccounts(true);
  });
}
for (const button of document.querySelectorAll('.account-quick-filters button')) {
  button.addEventListener('click', () => {
    document.querySelectorAll('.account-quick-filters button').forEach(item => item.classList.toggle('active', item === button));
    document.querySelector('#account-type-filter').value = button.dataset.accountType || 'all';
    document.querySelector('#account-status-filter').value = button.dataset.accountStatus || '';
    loadAccounts(true);
  });
}
for (const [type, render] of [
  ['vendors', renderVendors],
  ['products', renderProducts],
  ['reports', renderReports],
]) {
  const prefix = type.slice(0, -1);
  const rerender = () => {
    listingPages[type] = 1;
    render(dashboardRecords[type]);
  };
  document.querySelector(`#${prefix}-search`).addEventListener('input', () => {
    clearTimeout(listingSearchTimers[type]);
    listingSearchTimers[type] = setTimeout(rerender, 200);
  });
  for (const suffix of ['status-filter', 'category-filter', 'date-from', 'date-to']) {
    document.querySelector(`#${prefix}-${suffix}`).addEventListener('change', rerender);
  }
  document.querySelector(`#${prefix}-page-prev`).addEventListener('click', () => {
    listingPages[type] = Math.max(listingPages[type] - 1, 1);
    render(dashboardRecords[type]);
  });
  document.querySelector(`#${prefix}-page-next`).addEventListener('click', () => {
    listingPages[type] += 1;
    render(dashboardRecords[type]);
  });
}
for (const button of document.querySelectorAll('[data-back-dashboard]')) {
  button.addEventListener('click', () => openAdminSection('overview-panel', 'all'));
}
document.querySelector('#account-page-prev').addEventListener('click', () => {
  accountPage = Math.max(accountPage - 1, 1);
  loadAccounts();
});
document.querySelector('#account-page-next').addEventListener('click', () => {
  accountPage += 1;
  loadAccounts();
});

async function initialize() {
  try {
    const [session, status] = await Promise.all([request('csrf'), request('status')]);
    csrfToken = session.csrf_token;
    setupHint.classList.toggle('hidden', status.has_admin);
    setAuthenticated(session.role === 'admin');
  } catch (error) {
    loginMessage.textContent = error.message;
  }
}

initialize();
setInterval(() => {
  if (!dashboard.classList.contains('hidden') && document.visibilityState === 'visible') refreshOverview();
}, 30000);
document.addEventListener('visibilitychange', () => {
  if (!dashboard.classList.contains('hidden') && document.visibilityState === 'visible') refreshOverview();
});
// Search vendors without leaving dashboard

document.getElementById('registered-date-form')
    .addEventListener('submit', async function (event) {

        event.preventDefault();

        const selectedDate = document.getElementById(
            'exact-registration-date'
        ).value;

        const results = document.getElementById(
            'registered-vendor-results'
        );

        if (!selectedDate) return;

        const button = this.querySelector(
            'button[type="submit"]'
        );

        button.disabled = true;
        results.hidden = false;
        results.textContent = 'Searching vendors...';

        try {

            const data = await request('admin-vendors');

            const from = new Date(
                selectedDate + 'T00:00:00'
            );

            const to = new Date(
                selectedDate + 'T23:59:59.999'
            );

            const vendors = data.vendors.filter(vendor => {

                const registeredDate = new Date(
                    String(vendor.created_at || '')
                        .replace(' ', 'T')
                );

                return registeredDate >= from &&
                       registeredDate <= to;
            });

            results.replaceChildren();

            results.append(
                makeElement(
                    'h3',
                    '',
                    'Registered vendors'
                )
            );

            results.append(
                makeElement(
                    'p',
                    'registered-result-count',
                    `${vendors.length} vendor(s) found · ${selectedDate}`
                )
            );

            if (!vendors.length) {

                results.append(
                    makeElement(
                        'p',
                        'muted',
                        'No vendors registered on this date.'
                    )
                );

                return;
            }

            vendors.forEach(vendor => {

                const row = makeElement(
                    'div',
                    'registered-vendor-row'
                );

                row.append(
                    makeElement(
                        'h4',
                        '',
                        vendor.business_name
                    )
                );

                row.append(
                    makeElement(
                        'p',
                        '',
                        `Category: ${vendor.category || '—'}`
                    )
                );

                row.append(
                    makeElement(
                        'p',
                        '',
                        `Location: ${vendor.location || '—'}`
                    )
                );

                row.append(
                    makeElement(
                        'p',
                        '',
                        `Email: ${vendor.email || '—'}`
                    )
                );

                row.append(
                    makeElement(
                        'p',
                        '',
                        `Registered: ${formatTimestamp(vendor.created_at)}`
                    )
                );

                row.append(
                    statusPill(
                        vendorListingStatus(vendor),
                        formatStatus(vendorListingStatus(vendor))
                    )
                );

                row.append(
                    actionButton(
                        'View store',
                        'outline-button',
                        () => viewAccount('vendor', vendor.id)
                    )
                );

                results.append(row);
            });

        } catch (error) {

            results.textContent = error.message;

        } finally {

            button.disabled = false;
        }
    });
