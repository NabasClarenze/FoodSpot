const authPanel = document.querySelector('#vendor-auth');
const vendorDashboard = document.querySelector('#vendor-dashboard');
const vendorLogout = document.querySelector('#vendor-logout');
const vendorLoginForm = document.querySelector('#vendor-login-form');
const vendorRegisterForm = document.querySelector('#vendor-register-form');
const profileForm = document.querySelector('#vendor-profile-form');
const productDialog = document.querySelector('#product-dialog');
const productForm = document.querySelector('#product-form');
let csrfToken = '';
let vendor = null;
let storeWritable = true;
let toastTimer;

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
      <p class="muted">Enter your vendor account email. If it is registered, we will send a reset link.</p>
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

setupForgotPassword('vendor-forgot-password');

function node(tag, className, text) {
  const element = document.createElement(tag);
  if (className) element.className = className;
  if (text !== undefined && text !== null) element.textContent = text;
  return element;
}

function toast(message) {
  const element = document.querySelector('#vendor-toast');
  element.textContent = message;
  element.classList.add('visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => element.classList.remove('visible'), 3000);
}

function switchAuth(register) {
  document.querySelector('#vendor-login-panel').classList.toggle('hidden', register);
  document.querySelector('#vendor-register-panel').classList.toggle('hidden', !register);
  document.querySelector('#show-vendor-login').classList.toggle('active', !register);
  document.querySelector('#show-vendor-register').classList.toggle('active', register);
}

function setAuthenticated(authenticated) {
  authPanel.classList.toggle('hidden', authenticated);
  vendorDashboard.classList.toggle('hidden', !authenticated);
  vendorLogout.classList.toggle('hidden', !authenticated);
  if (authenticated) loadDashboard();
}

function statusNotice(status) {
  const box = document.querySelector('#vendor-status-box');
  const storeStatus = status.store_deleted_at ? 'archived' : (status.store_disabled_at ? 'disabled' : status.status);
  storeWritable = !status.store_deleted_at && !status.store_disabled_at;
  box.className = `vendor-status-box status-box-${storeStatus}`;
  document.querySelector('#toggle-profile').disabled = !storeWritable;
  document.querySelector('#add-product').disabled = !storeWritable;
  if (status.store_deleted_at) {
    box.textContent = 'Your store is archived from active listings. Your vendor account remains available; contact the administrator if you need the store restored.';
  } else if (status.store_disabled_at) {
    box.textContent = `Your store is temporarily disabled. Reason: ${status.store_disabled_reason || 'Please contact the administrator.'} Your vendor account remains active.`;
  } else if (status.status === 'verified') {
    box.textContent = 'Verified: your business listing is visible to the FoodSpot community. Any profile or menu edits will be reviewed again before publication.';
  } else if (status.status === 'rejected') {
    box.textContent = `Your listing was not approved. Reason: ${status.rejection_reason || 'Please update your business details.'} Save changes to request another review.`;
  } else {
    box.textContent = 'Pending admin verification: your listing is not public yet. The admin will review your business details.';
  }
}

function renderProducts(products) {
  const list = document.querySelector('#vendor-product-list');
  list.replaceChildren();
  if (!products.length) {
    list.append(node('p', 'muted', 'No food items yet. Add your menu and prices to get started.'));
    return;
  }
  for (const product of products) {
    const row = node('article', 'admin-row review-row');
    const info = document.createElement('div');
    const heading = node('div', 'review-heading');
    heading.append(node('h3', '', product.name), node('span', `status-pill status-${product.status}`, product.status));
    info.append(heading);
    info.append(node('p', '', `₱${Number(product.price).toFixed(2)}`));
    if (product.description) info.append(node('p', 'review-description', product.description));
    if (storeWritable) {
      const actions = node('div', 'admin-actions');
      const edit = node('button', 'outline-button', 'Edit');
      edit.type = 'button';
      edit.addEventListener('click', () => openProduct(product));
      const remove = node('button', 'danger-button', 'Delete');
      remove.type = 'button';
      remove.addEventListener('click', () => deleteProduct(product));
      actions.append(edit, remove);
      row.append(info, actions);
    } else {
      row.append(info);
    }
    list.append(row);
  }
}

async function loadDashboard() {
  try {
    const [profile, items, notifications] = await Promise.all([
      request('vendor-self'),
      request('vendor-own-products'),
      request('account-notifications'),
    ]);
    vendor = profile.vendor;
    document.querySelector('#vendor-title').textContent = vendor.business_name;
    statusNotice(vendor);
    for (const [key, value] of Object.entries(vendor)) {
      if (profileForm.elements.namedItem(key)) profileForm.elements.namedItem(key).value = value ?? '';
    }
    renderProducts(items.products);
    renderNotifications(notifications.notifications);
  } catch (error) {
    if (error.message.includes('Vendor sign-in')) {
      document.querySelector('#vendor-login-message').textContent = error.message;
      setAuthenticated(false);
    }
    toast(error.message);
  }
}

function renderNotifications(notifications) {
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
          await loadDashboard();
        } catch (error) {
          toast(error.message);
        }
      });
      row.append(read);
    }
    list.append(row);
  }
}

function openProduct(product = null) {
  productForm.reset();
  document.querySelector('#product-message').textContent = '';
  document.querySelector('#product-dialog-title').textContent = product ? 'Edit food item' : 'Add food item';
  if (product) {
    productForm.elements.namedItem('id').value = product.id;
    productForm.elements.namedItem('name').value = product.name;
    productForm.elements.namedItem('description').value = product.description ?? '';
    productForm.elements.namedItem('price').value = product.price;
  }
  productDialog.showModal();
}

async function deleteProduct(product) {
  if (!window.confirm(`Delete "${product.name}" from your menu?`)) return;
  try {
    await request('vendor-delete-product', {
      method: 'POST',
      body: JSON.stringify({ csrf_token: csrfToken, id: product.id }),
    });
    toast('Menu item deleted.');
    await loadDashboard();
  } catch (error) {
    toast(error.message);
  }
}

document.querySelector('#show-vendor-login').addEventListener('click', () => switchAuth(false));
document.querySelector('#show-vendor-register').addEventListener('click', () => switchAuth(true));

vendorLoginForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#vendor-login-message');
  message.textContent = '';
  const form = Object.fromEntries(new FormData(vendorLoginForm).entries());
  try {
    const data = await request('vendor-login', {
      method: 'POST',
      body: JSON.stringify({ ...form, csrf_token: csrfToken }),
    });
    csrfToken = data.csrf_token;
    vendorLoginForm.reset();
    setAuthenticated(true);
  } catch (error) {
    message.textContent = error.message;
  }
});

vendorRegisterForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#vendor-register-message');
  message.textContent = '';
  const form = Object.fromEntries(new FormData(vendorRegisterForm).entries());
  try {
    const data = await request('vendor-register', {
      method: 'POST',
      body: JSON.stringify({ ...form, csrf_token: csrfToken }),
    });
    vendorRegisterForm.reset();
    switchAuth(false);
    document.querySelector('#vendor-login-message').textContent = data.message;
    toast('Vendor account submitted for verification.');
  } catch (error) {
    message.textContent = error.message;
  }
});

vendorLogout.addEventListener('click', async () => {
  try {
    const data = await request('logout', {
      method: 'POST',
      body: JSON.stringify({ csrf_token: csrfToken }),
    });
    csrfToken = data.csrf_token;
    setAuthenticated(false);
    switchAuth(false);
    toast('You have signed out.');
  } catch (error) {
    toast(error.message);
  }
});

document.querySelector('#toggle-profile').addEventListener('click', () => {
  const visible = profileForm.classList.toggle('hidden') === false;
  document.querySelector('#toggle-profile').textContent = visible ? 'Cancel editing' : 'Edit details';
});

profileForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#profile-message');
  message.textContent = '';
  const form = Object.fromEntries(new FormData(profileForm).entries());
  try {
    await request('vendor-save-profile', {
      method: 'POST',
      body: JSON.stringify({ ...form, csrf_token: csrfToken }),
    });
    profileForm.classList.add('hidden');
    document.querySelector('#toggle-profile').textContent = 'Edit details';
    toast('Business details saved for admin review.');
    await loadDashboard();
  } catch (error) {
    message.textContent = error.message;
  }
});

document.querySelector('#add-product').addEventListener('click', () => openProduct());
productDialog.querySelector('.dialog-close').addEventListener('click', () => productDialog.close());
productDialog.addEventListener('click', event => {
  if (event.target === productDialog) productDialog.close();
});

productForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#product-message');
  message.textContent = '';
  const form = Object.fromEntries(new FormData(productForm).entries());
  form.id = form.id ? Number(form.id) : null;
  form.price = Number(form.price);
  try {
    await request('vendor-save-product', {
      method: 'POST',
      body: JSON.stringify({ ...form, csrf_token: csrfToken }),
    });
    productDialog.close();
    toast('Menu item saved for admin review.');
    await loadDashboard();
  } catch (error) {
    message.textContent = error.message;
  }
});

async function initialize() {
  try {
    const session = await request('csrf');
    csrfToken = session.csrf_token;
    if (session.account_access_message) {
      document.querySelector('#vendor-login-message').textContent = session.account_access_message;
    }
    setAuthenticated(session.role === 'vendor');
  } catch (error) {
    document.querySelector('#vendor-login-message').textContent = error.message;
  }
}

initialize();
