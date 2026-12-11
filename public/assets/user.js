const authPanel = document.querySelector('#user-auth');
const dashboard = document.querySelector('#user-dashboard');
const logoutButton = document.querySelector('#user-logout');
const loginForm = document.querySelector('#user-login-form');
const registerForm = document.querySelector('#user-register-form');
const registerRole = document.querySelector('#register-role');
const vendorRegistrationFields = document.querySelector('#vendor-registration-fields');
const registerDisplayName = document.querySelector('#register-display-name');
const registerSubmit = document.querySelector('#register-submit');
const passwordToggles = document.querySelectorAll('#user-login-form .password-toggle, #user-register-form .password-toggle');
let csrfToken = '';
let currentRole = '';
let toastTimer;
let developmentRecords = {};
let developmentRecordView = { type: '', page: 1 };

const roleDetails = {
  customer: ['CUSTOMER / FOOD SEEKER', 'Find nearby vendors, browse verified menus, and keep a list of favorite places.'],
  community: ['COMMUNITY MEMBER', 'Help keep local listings accurate and follow the status of your reports.'],
  development: ['DEVELOPMENT TEAM', 'Review high-level system activity and keep FoodSpot running smoothly.'],
  adviser: ['PROJECT ADVISER', 'Review project progress and share recommendations with the team.'],
};

for (const toggle of passwordToggles) {
  const passwordInput = toggle.parentElement.querySelector('input[name="password"]');
  toggle.addEventListener('click', () => {
    const isVisible = passwordInput.type === 'text';
    passwordInput.type = isVisible ? 'password' : 'text';
    toggle.setAttribute('aria-pressed', String(!isVisible));
    toggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
  });
}

registerForm.addEventListener('reset', () => {
  for (const toggle of registerForm.querySelectorAll('.password-toggle')) {
    const passwordInput = toggle.parentElement.querySelector('input[name="password"]');
    passwordInput.type = 'password';
    toggle.setAttribute('aria-pressed', 'false');
    toggle.setAttribute('aria-label', 'Show password');
  }
});

async function request(action, options = {}) {
  const isFormData = options.body instanceof FormData;
  const response = await fetch(`${window.foodSpotApiUrl}?action=${encodeURIComponent(action)}`, {
    ...options,
    headers: { Accept: 'application/json', ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}), ...options.headers },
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
      <p class="muted">Enter your account email. If it is registered, we will send a reset link.</p>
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
      const email = new FormData(form).get('email');
      try {
        const data = await request('forgot-password', {
          method: 'POST',
          body: JSON.stringify({ email, csrf_token: csrfToken }),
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

setupForgotPassword('user-forgot-password');

function node(tag, className, text) {
  const element = document.createElement(tag);
  if (className) element.className = className;
  if (text !== undefined && text !== null) element.textContent = text;
  return element;
}

function toast(message) {
  const element = document.querySelector('#user-toast');
  element.textContent = message;
  element.classList.add('visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => element.classList.remove('visible'), 3000);
}

function switchAuth(register) {
  document.querySelector('#user-login-panel').classList.toggle('hidden', register);
  document.querySelector('#user-register-panel').classList.toggle('hidden', !register);
  document.querySelector('#show-user-login').classList.toggle('active', !register);
  document.querySelector('#show-user-register').classList.toggle('active', register);
}

function metricCards(container, entries, onCardClick = null) {
  container.replaceChildren();
  for (const [label, value, recordType] of entries) {
    const card = node(onCardClick ? 'button' : 'article', `metric-card${onCardClick ? ' development-metric-card' : ''}`);
    if (onCardClick) {
      card.type = 'button';
      card.setAttribute('aria-label', `${label}: ${value}. View records.`);
      card.addEventListener('click', () => onCardClick(recordType));
    }
    card.append(node('span', 'muted', label), node('strong', '', String(value)));
    container.append(card);
  }
}

function developmentRecordDetails(type, record) {
  if (type === 'vendors' || type === 'pending_vendors') {
    const status = type === 'pending_vendors'
      ? 'Pending'
      : (record.account_status && record.account_status !== 'active'
        ? record.account_status
        : (record.store_disabled_at ? 'disabled' : (record.status === 'verified' ? 'active' : record.status)));
    return {
      title: record.business_name,
      details: `${record.category || 'Category unavailable'} · ${record.location || 'Location unavailable'} · Registered ${record.created_at ? new Date(record.created_at.replace(' ', 'T')).toLocaleDateString() : 'date unavailable'}`,
      status,
    };
  }
  if (type === 'products') {
    return {
      title: record.name,
      details: `${record.business_name} · ${record.category || 'Uncategorized'} · ₱${Number(record.price).toFixed(2)} · ${record.status === 'verified' ? 'Active' : record.status} · Added ${record.created_at ? new Date(record.created_at.replace(' ', 'T')).toLocaleDateString() : 'date unavailable'}`,
      description: record.description,
      status: record.status === 'verified' ? 'active' : record.status,
    };
  }
  if (type === 'reports' || type === 'unresolved_reports') {
    const target = record.target_type === 'account'
      ? 'Reported target: user account'
      : `Reported store: ${record.business_name || 'Unavailable store'}`;
    return {
      title: `Report #${record.id}`,
      details: `${target} · ${record.status.replaceAll('_', ' ')} · Submitted ${record.created_at ? new Date(record.created_at.replace(' ', 'T')).toLocaleDateString() : 'date unavailable'}`,
      status: record.status,
    };
  }
  return {
    title: `Account #${record.id}`,
    details: `${record.role} · ${record.account_status || 'active'} · Registered ${record.created_at ? new Date(record.created_at.replace(' ', 'T')).toLocaleDateString() : 'date unavailable'}`,
    status: record.account_status || 'active',
  };
}

function renderDevelopmentRecords() {
  const type = developmentRecordView.type;
  const records = developmentRecords[type] || [];
  const search = document.querySelector('#development-record-search').value.trim().toLocaleLowerCase();
  const filtered = records.filter(record => {
    const details = developmentRecordDetails(type, record);
    return `${details.title} ${details.details} ${details.description || ''}`.toLocaleLowerCase().includes(search);
  });
  const pageSize = 10;
  const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
  developmentRecordView.page = Math.min(developmentRecordView.page, pages);
  const page = developmentRecordView.page;
  const list = document.querySelector('#development-record-list');
  list.replaceChildren();
  document.querySelector('#development-record-count').textContent =
    `${filtered.length} record${filtered.length === 1 ? '' : 's'} found`;
  document.querySelector('#development-record-page-label').textContent = `Page ${page} of ${pages}`;
  document.querySelector('#development-record-prev').disabled = page <= 1;
  document.querySelector('#development-record-next').disabled = page >= pages;
  const pageRecords = filtered.slice((page - 1) * pageSize, page * pageSize);
  if (!pageRecords.length) {
    list.append(node('p', 'muted', 'No records match this search.'));
    return;
  }
  for (const record of pageRecords) {
    const details = developmentRecordDetails(type, record);
    const row = node('article', 'admin-row review-row');
    const info = document.createElement('div');
    const heading = node('div', 'review-heading');
    heading.append(node('h3', '', details.title));
    if (details.status) {
      const label = details.status.replaceAll('_', ' ');
      heading.append(node('span', `status-pill status-${details.status}`, `${label.charAt(0).toUpperCase()}${label.slice(1)}`));
    }
    info.append(heading, node('p', '', details.details));
    if (details.description) info.append(node('p', 'review-description', details.description));
    row.append(info);
    list.append(row);
  }
}

function openDevelopmentRecords(type) {
  if (!Array.isArray(developmentRecords[type])) {
    toast('These activity records could not be loaded. Please refresh and try again.');
    return;
  }
  developmentRecordView = { type, page: 1 };
  document.querySelector('#development-record-search').value = '';
  document.querySelector('#development-record-title').textContent = ({
    vendors: 'Vendor listings',
    pending_vendors: 'Vendors awaiting review',
    products: 'Menu products',
    reports: 'Community reports',
    unresolved_reports: 'Unresolved reports',
    accounts: 'User accounts',
  })[type];
  renderDevelopmentRecords();
  document.querySelector('#development-record-dialog').showModal();
}

function setAuthenticated(role) {
  const authenticated = Boolean(roleDetails[role]);
  currentRole = authenticated ? role : '';
  authPanel.classList.toggle('hidden', authenticated);
  dashboard.classList.toggle('hidden', !authenticated);
  logoutButton.classList.toggle('hidden', !authenticated);
  for (const panelRole of Object.keys(roleDetails)) {
    document.querySelector(`#${panelRole}-panel`).classList.toggle('hidden', role !== panelRole);
  }
  document.querySelector('#complaint-panel').classList.toggle('hidden', !authenticated);
  document.querySelector('#dashboard-vendor-explorer')?.classList.toggle(
    'hidden',
    !['customer', 'community'].includes(role),
  );
  if (authenticated) {
    document.querySelector('#user-role-label').textContent = roleDetails[role][0];
    document.querySelector('#user-title').textContent = 'Your FoodSpot dashboard.';
    document.querySelector('#user-intro').textContent = roleDetails[role][1];
    loadDashboard();
  }
}

async function loadDashboard() {
  try {
    const { user } = await request('user-self');
    document.querySelector('#user-title').textContent = `Welcome, ${user.display_name}.`;
    const [reports] = await Promise.all([
      request('community-own-reports'),
      loadNotifications(),
      loadReportVendors(),
    ]);
    if (currentRole === 'customer') {
      const { vendors } = await request('customer-favorites');
      const list = document.querySelector('#favorites-list');
      list.replaceChildren();
      if (!vendors.length) {
        const empty = node('div', 'dashboard-empty-favorites');
        const icon = node('span', 'dashboard-empty-icon', '♡');
        icon.setAttribute('aria-hidden', 'true');
        const copy = document.createElement('div');
        copy.append(node('h3', '', 'Your next favorite is out there.'), node('p', '', 'Explore local spots and save the ones you would love to visit again.'));
        const explore = node('a', 'dashboard-empty-link', 'Browse vendors →');
        explore.href = '#dashboard-vendor-explorer';
        empty.append(icon, copy, explore);
        list.append(empty);
      }
      for (const vendor of vendors) {
        const row = node('article', 'admin-row');
        const info = document.createElement('div');
        info.append(node('h3', '', vendor.business_name), node('p', '', `${vendor.category} · ${vendor.location}`));
        const remove = node('button', 'outline-button', 'Remove favorite');
        remove.type = 'button';
        remove.addEventListener('click', () => toggleFavorite(vendor.id));
        row.append(info, remove);
        list.append(row);
      }
    } else if (currentRole === 'community') {
      const list = document.querySelector('#community-reports');
      renderOwnReports(list, reports.reports);
    } else if (currentRole === 'development') {
      const { metrics, records } = await request('development-dashboard');
      developmentRecords = records;
      metricCards(document.querySelector('#development-metrics'), [
        ['Vendor listings', metrics.vendors, 'vendors'],
        ['Awaiting review', metrics.pending_vendors, 'pending_vendors'],
        ['Menu products', metrics.products, 'products'],
        ['Community reports', metrics.reports, 'reports'],
        ['Unresolved reports', metrics.open_reports, 'unresolved_reports'],
        ['User accounts', metrics.accounts, 'accounts'],
      ], openDevelopmentRecords);
    } else if (currentRole === 'adviser') {
      const { summary, feedback } = await request('adviser-dashboard');
      metricCards(document.querySelector('#adviser-metrics'), [
        ['Verified vendors', summary.vendors], ['Verified menu products', summary.products],
        ['Community reports received', summary.reports],
      ]);
      const list = document.querySelector('#adviser-feedback-list');
      list.replaceChildren(node('h3', '', 'Recent recommendations'));
      if (!feedback.length) list.append(node('p', 'muted', 'No recommendations have been submitted yet.'));
      for (const item of feedback) {
        const row = node('article', 'admin-row review-row');
        row.append(node('div', '', `${item.display_name} · ${new Date(item.created_at.replace(' ', 'T')).toLocaleString()}`), node('p', 'review-description', item.message));
        list.append(row);
      }
    }
    if (currentRole !== 'community') {
      renderOwnReports(document.querySelector('#account-submitted-reports'), reports.reports);
    }
  } catch (error) {
    if (error.message.includes('sign-in')) setAuthenticated('');
    toast(error.message);
  }
}

function renderOwnReports(list, reports) {
  list.replaceChildren();
  if (!reports.length) list.append(node('p', 'muted', 'Your submitted reports will appear here.'));
  for (const report of reports) {
    const row = node('article', 'admin-row review-row');
    const info = document.createElement('div');
    const heading = node('div', 'review-heading');
    heading.append(
      node('h3', '', report.business_name || report.reported_user_name || 'Account report'),
      node('span', `status-pill status-${report.status}`, report.status.replaceAll('_', ' ')),
    );
    info.append(heading, node('p', 'review-description', report.message));
    row.append(info);
    list.append(row);
  }
}

async function loadNotifications() {
  const { notifications } = await request('account-notifications');
  const panel = document.querySelector('#account-notification-panel');
  const list = document.querySelector('#account-notification-list');
  panel.classList.toggle('hidden', notifications.length === 0);
  list.replaceChildren();
  for (const notification of notifications) {
    const row = node('article', 'admin-row review-row notification-row');
    const info = document.createElement('div');
    info.append(node('h3', '', notification.title), node('p', '', notification.message));
    info.append(node('p', 'muted', new Date(notification.created_at.replace(' ', 'T')).toLocaleString()));
    row.append(info);
    if (!notification.read_at) {
      const read = node('button', 'outline-button', 'Mark read');
      read.type = 'button';
      read.addEventListener('click', async () => {
        try {
          await request('notifications-read', {
            method: 'POST',
            body: JSON.stringify({ csrf_token: csrfToken, id: notification.id }),
          });
          await loadNotifications();
        } catch (error) {
          toast(error.message);
        }
      });
      row.append(read);
    }
    list.append(row);
  }
}

async function loadReportVendors() {
  const { vendors } = await request('vendors');
  const select = document.querySelector('#account-report-vendor');
  select.replaceChildren(new Option('Choose a vendor', ''));
  for (const vendor of vendors) select.append(new Option(`${vendor.business_name} · ${vendor.location}`, vendor.id));
}

async function toggleFavorite(vendorId) {
  try {
    await request('customer-toggle-favorite', {
      method: 'POST',
      body: JSON.stringify({ csrf_token: csrfToken, vendor_id: vendorId }),
    });
    await loadDashboard();
  } catch (error) {
    toast(error.message);
  }
}

document.querySelector('#show-user-login').addEventListener('click', () => switchAuth(false));
document.querySelector('#show-user-register').addEventListener('click', () => switchAuth(true));

const developmentRecordDialog = document.querySelector('#development-record-dialog');
developmentRecordDialog.querySelector('.dialog-close').addEventListener('click', () => developmentRecordDialog.close());
developmentRecordDialog.addEventListener('click', event => {
  if (event.target === developmentRecordDialog) developmentRecordDialog.close();
});
document.querySelector('#development-record-search').addEventListener('input', () => {
  developmentRecordView.page = 1;
  renderDevelopmentRecords();
});
document.querySelector('#development-record-prev').addEventListener('click', () => {
  developmentRecordView.page = Math.max(developmentRecordView.page - 1, 1);
  renderDevelopmentRecords();
});
document.querySelector('#development-record-next').addEventListener('click', () => {
  developmentRecordView.page += 1;
  renderDevelopmentRecords();
});

loginForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#user-login-message');
  message.textContent = '';
  const form = Object.fromEntries(new FormData(loginForm).entries());
  try {
    const data = await request('account-login', {
      method: 'POST',
      body: JSON.stringify({ ...form, csrf_token: csrfToken }),
    });
    csrfToken = data.csrf_token;
    loginForm.reset();
    if (data.role === 'vendor' || data.role === 'admin') {
      window.location.assign(window.foodSpotRoutes[data.role]);
      return;
    }
    if (Object.hasOwn(roleDetails, data.role)) {
      window.location.assign(window.foodSpotRoutes.dashboard);
      return;
    }
    message.textContent = 'This account could not be opened. Please contact the FoodSpot administrator.';
  } catch (error) {
    message.textContent = error.message;
  }
});

registerForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#user-register-message');
  message.textContent = '';
  const form = Object.fromEntries(new FormData(registerForm).entries());
  try {
    const vendorRegistration = form.role === 'vendor';
    const data = await request(vendorRegistration ? 'vendor-register' : 'user-register', {
      method: 'POST',
      body: JSON.stringify({ ...form, csrf_token: csrfToken }),
    });
    registerForm.reset();
    updateRegistrationFields();
    switchAuth(false);
    document.querySelector('#user-login-message').textContent = data.message;
  } catch (error) {
    message.textContent = error.message;
  }
});

function updateRegistrationFields() {
  const isVendor = registerRole.value === 'vendor';
  vendorRegistrationFields.classList.toggle('hidden', !isVendor);
  registerDisplayName.classList.toggle('hidden', isVendor);
  registerDisplayName.querySelector('input').required = !isVendor;
  for (const input of vendorRegistrationFields.querySelectorAll('input, textarea')) {
    input.required = isVendor && ['business_name', 'category', 'location'].includes(input.name);
  }
  registerSubmit.firstChild.textContent = isVendor ? 'Register business ' : 'Create account ';
}

registerRole.addEventListener('change', updateRegistrationFields);
updateRegistrationFields();

document.querySelector('#adviser-feedback-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const message = document.querySelector('#adviser-feedback-message');
  message.textContent = '';
  try {
    await request('adviser-submit-feedback', {
      method: 'POST',
      body: JSON.stringify({ message: new FormData(form).get('message'), csrf_token: csrfToken }),
    });
    form.reset();
    toast('Recommendation submitted.');
    await loadDashboard();
  } catch (error) {
    message.textContent = error.message;
  }
});

const accountReportForm = document.querySelector('#account-report-form');
const accountReportTarget = document.querySelector('#account-report-target');
const accountReportVendorField = document.querySelector('#account-report-vendor-field');
const accountReportEmailField = document.querySelector('#account-report-email-field');
const accountReportVendor = document.querySelector('#account-report-vendor');
const accountReportEmail = accountReportForm.elements.namedItem('reported_account_email');
function updateAccountReportTarget() {
  const accountTarget = accountReportTarget.value === 'account';
  accountReportVendorField.classList.toggle('hidden', accountTarget);
  accountReportEmailField.classList.toggle('hidden', !accountTarget);
  accountReportVendor.disabled = accountTarget;
  accountReportVendor.required = !accountTarget;
  accountReportEmail.disabled = !accountTarget;
  accountReportEmail.required = accountTarget;
}
accountReportTarget.addEventListener('change', updateAccountReportTarget);
updateAccountReportTarget();
accountReportForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#account-report-message');
  message.textContent = '';
  const body = new FormData(accountReportForm);
  body.append('csrf_token', csrfToken);
  try {
    await request('community-report', { method: 'POST', body });
    accountReportForm.reset();
    updateAccountReportTarget();
    message.textContent = 'Your report was submitted for administrator review.';
    await loadDashboard();
  } catch (error) {
    message.textContent = error.message;
  }
});

logoutButton.addEventListener('click', async () => {
  try {
    const data = await request('logout', { method: 'POST', body: JSON.stringify({ csrf_token: csrfToken }) });
    csrfToken = data.csrf_token;
    setAuthenticated('');
    toast('You have signed out.');
  } catch (error) {
    toast(error.message);
  }
});

async function initialize() {
  try {
    const session = await request('csrf');
    csrfToken = session.csrf_token;
    if (session.role === 'vendor') {
      window.location.replace(window.foodSpotRoutes.vendor);
      return;
    }
    if (session.role === 'admin') {
      window.location.replace(window.foodSpotRoutes.admin);
      return;
    }
    if (session.account_access_message) {
      document.querySelector('#user-login-message').textContent = session.account_access_message;
    }
    const dashboardPath = new URL(window.foodSpotRoutes.dashboard, window.location.href).pathname;
    if (roleDetails[session.role] && window.location.pathname !== dashboardPath) {
      window.location.replace(window.foodSpotRoutes.dashboard);
      return;
    }
    setAuthenticated(session.role);
  } catch (error) {
    document.querySelector('#user-login-message').textContent = error.message;
  }
}

initialize();
