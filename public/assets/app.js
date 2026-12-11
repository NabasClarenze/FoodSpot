(() => {
const grid = document.querySelector('#vendor-grid');
const searchForm = document.querySelector('#search-form');
const searchInput = document.querySelector('#search-input');
const categoryFilter = document.querySelector('#category-filter');
const resultsCount = document.querySelector('#results-count');
const emptyState = document.querySelector('#empty-state');
const loadError = document.querySelector('#load-error');
const detailDialog = document.querySelector('#restaurant-dialog');
const detailContent = document.querySelector('#restaurant-detail');
const reportDialog = document.querySelector('#report-dialog');
const reportForm = document.querySelector('#report-form');
const API_URL = window.foodSpotApiUrl;
let csrfToken = '';
let sessionRole = null;
let favoriteVendorIds = new Set();
let searchTimer;

async function api(url, options = {}) {
  const isFormData = options.body instanceof FormData;
  const response = await fetch(url, {
    ...options,
    headers: { Accept: 'application/json', ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}), ...options.headers },
  });
  const data = await response.json();
  if (!response.ok) throw new Error(data.error || 'Unable to complete the request.');
  return data;
}

function element(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined && text !== null) node.textContent = text;
  return node;
}

function imageBlock(vendor, detail = false) {
  const wrapper = element('div', detail ? 'detail-image' : 'card-image');
  if (vendor.image_url) {
    const image = document.createElement('img');
    image.src = vendor.image_url;
    image.alt = vendor.business_name;
    image.loading = 'lazy';
    image.referrerPolicy = 'no-referrer';
    image.addEventListener('error', () => {
      image.remove();
      wrapper.append(element('span', 'image-placeholder', '🍽️'));
    }, { once: true });
    wrapper.append(image);
  } else {
    wrapper.append(element('span', 'image-placeholder', '🍽️'));
  }
  return wrapper;
}

function renderVendors(vendors) {
  grid.replaceChildren();
  resultsCount.textContent = `${vendors.length} verified ${vendors.length === 1 ? 'vendor' : 'vendors'} to explore`;
  emptyState.classList.toggle('hidden', vendors.length !== 0);
  for (const vendor of vendors) {
    const card = element('article', 'restaurant-card');
    card.tabIndex = 0;
    card.setAttribute('role', 'button');
    card.setAttribute('aria-label', `View menu for ${vendor.business_name}`);
    card.append(imageBlock(vendor));
    const content = element('div', 'card-content');
    const meta = element('div', 'card-meta');
    meta.append(element('span', 'category-pill', vendor.category));
    meta.append(element('span', 'card-location', vendor.location));
    content.append(meta, element('h3', '', vendor.business_name), element('p', '', vendor.description || 'A local food vendor waiting to be discovered.'));
    content.append(element('span', 'card-link', 'View menu & details →'));
    card.append(content);
    card.addEventListener('click', () => showDetails(vendor));
    card.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        showDetails(vendor);
      }
    });
    grid.append(card);
  }
}

function appendFact(container, label, value, href) {
  if (!value) return;
  const row = element('div', '', `${label}: `);
  if (href) {
    const link = element('a', '', value);
    link.href = href;
    row.append(link);
  } else {
    row.append(element('span', '', value));
  }
  container.append(row);
}

function renderProducts(container, products) {
  container.replaceChildren();
  if (!products.length) {
    container.append(element('p', 'muted', 'No verified menu items have been added yet.'));
    return;
  }
  const list = element('div', 'product-list');
  for (const product of products) {
    const row = element('article', 'product-item');
    const copy = element('div', '');
    copy.append(element('h4', '', product.name));
    if (product.description) copy.append(element('p', '', product.description));
    row.append(copy, element('strong', 'product-price', `₱${Number(product.price).toFixed(2)}`));
    list.append(row);
  }
  container.append(list);
}

async function showDetails(vendor) {
  detailContent.replaceChildren();
  detailContent.append(imageBlock(vendor, true));
  const copy = element('div', 'detail-copy');
  copy.append(element('span', 'category-pill', vendor.category), element('h2', '', vendor.business_name));
  copy.append(element('p', '', vendor.description || 'A local food vendor waiting to be discovered.'));
  const facts = element('div', 'detail-facts');
  appendFact(facts, 'Location', vendor.location);
  appendFact(facts, 'Address', vendor.address);
  appendFact(facts, 'Operating hours', vendor.opening_hours);
  appendFact(facts, 'Phone', vendor.phone, vendor.phone ? `tel:${vendor.phone.replace(/[^\d+]/g, '')}` : null);
  copy.append(facts);
  const menu = element('section', 'menu-section');
  menu.append(element('h3', '', 'Menu & prices'));
  const productContainer = element('div', '');
  productContainer.append(element('p', 'muted', 'Loading menu…'));
  menu.append(productContainer);
  const reportButton = element('button', 'text-button report-trigger', 'Report incorrect information');
  reportButton.type = 'button';
  reportButton.addEventListener('click', () => openReport(vendor));
  if (sessionRole === 'customer') {
    const favoriteButton = element('button', 'button button-dark favorite-trigger', favoriteVendorIds.has(String(vendor.id)) ? 'Remove from favorites' : 'Save to favorites');
    favoriteButton.type = 'button';
    favoriteButton.addEventListener('click', async () => {
      try {
        const result = await api(`${API_URL}?action=customer-toggle-favorite`, {
          method: 'POST',
          body: JSON.stringify({ vendor_id: vendor.id, csrf_token: csrfToken }),
        });
        if (result.saved) favoriteVendorIds.add(String(vendor.id));
        else favoriteVendorIds.delete(String(vendor.id));
        favoriteButton.textContent = result.saved ? 'Remove from favorites' : 'Save to favorites';
      } catch (error) {
        window.alert(error.message);
      }
    });
    copy.append(menu, favoriteButton, reportButton);
  } else {
    copy.append(menu, reportButton);
  }
  detailContent.append(copy);
  detailDialog.showModal();
  try {
    const data = await api(`${API_URL}?action=vendor-products&vendor_id=${encodeURIComponent(vendor.id)}`);
    renderProducts(productContainer, data.products);
  } catch (error) {
    productContainer.replaceChildren(element('p', 'error-message', error.message));
  }
}

function openReport(vendor) {
  detailDialog.close();
  reportForm.reset();
  reportForm.elements.namedItem('vendor_id').value = vendor.id;
  document.querySelector('#report-vendor-name').textContent = vendor.business_name;
  document.querySelector('#report-message').textContent = '';
  reportDialog.showModal();
}

async function loadVendors() {
  loadError.classList.add('hidden');
  const query = new URLSearchParams();
  if (searchInput.value.trim()) query.set('q', searchInput.value.trim());
  if (categoryFilter.value) query.set('category', categoryFilter.value);
  try {
    const data = await api(`${API_URL}?action=vendors&${query.toString()}`);
    renderVendors(data.vendors);
  } catch (error) {
    loadError.textContent = error.message;
    loadError.classList.remove('hidden');
    resultsCount.textContent = 'Could not load vendors.';
  }
}

async function initialize() {
  try {
    const [session, categories] = await Promise.all([
      api(`${API_URL}?action=csrf`),
      api(`${API_URL}?action=categories`),
    ]);
    csrfToken = session.csrf_token;
    sessionRole = session.role;
    if (sessionRole === 'customer') {
      const favorites = await api(`${API_URL}?action=customer-favorites`);
      favoriteVendorIds = new Set(favorites.vendors.map(vendor => String(vendor.id)));
    }
    for (const category of categories.categories) {
      const option = document.createElement('option');
      option.value = category;
      option.textContent = category;
      categoryFilter.append(option);
    }
    await loadVendors();
  } catch (error) {
    loadError.textContent = error.message;
    loadError.classList.remove('hidden');
    resultsCount.textContent = 'Could not load vendors.';
  }
}

searchForm.addEventListener('submit', event => {
  event.preventDefault();
  clearTimeout(searchTimer);
  loadVendors();
});
searchInput.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(loadVendors, 250);
});
categoryFilter.addEventListener('change', loadVendors);
document.querySelector('#clear-filters').addEventListener('click', () => {
  searchInput.value = '';
  categoryFilter.value = '';
  loadVendors();
});
detailDialog.querySelector('.dialog-close').addEventListener('click', () => detailDialog.close());
detailDialog.addEventListener('click', event => {
  if (event.target === detailDialog) detailDialog.close();
});
reportDialog.querySelector('.dialog-close').addEventListener('click', () => reportDialog.close());
reportDialog.addEventListener('click', event => {
  if (event.target === reportDialog) reportDialog.close();
});
reportForm.addEventListener('submit', async event => {
  event.preventDefault();
  const message = document.querySelector('#report-message');
  message.textContent = '';
  const form = new FormData(reportForm);
  form.append('csrf_token', csrfToken);
  try {
    await api(`${API_URL}?action=community-report`, {
      method: 'POST',
      body: form,
    });
    reportDialog.close();
    reportForm.reset();
    window.alert('Thanks for helping keep FoodSpot accurate. Your report was sent to the admin.');
  } catch (error) {
    message.textContent = error.message;
  }
});

initialize();
})();
