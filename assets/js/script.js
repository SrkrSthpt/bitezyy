const BITEZYY_CONFIG = window.BITEZYY || {};
const BASE_URL = BITEZYY_CONFIG.baseUrl || (window.location.origin + '/bitezyy');
const CURRENCY = BITEZYY_CONFIG.currency || 'Rs. ';
const CSRF_TOKEN = BITEZYY_CONFIG.csrfToken || '';

function apiFetch(url, options = {}) {
  const headers = Object.assign({ 'X-CSRF-Token': CSRF_TOKEN }, options.headers || {});
  return fetch(url, Object.assign({}, options, { headers: headers }));
}

function currentRelativePath() {
  let basePath = '';
  try {
    basePath = new URL(BASE_URL, window.location.origin).pathname.replace(/\/+$/, '');
  } catch (e) { /* ignore */ }
  let path = window.location.pathname;
  if (basePath && path.indexOf(basePath) === 0) {
    path = path.slice(basePath.length);
  }
  if (!path || path.charAt(0) !== '/') path = '/' + path;
  return path + window.location.search;
}

document.addEventListener('DOMContentLoaded', function() {
  initNavbar();
  initHeroSlider();
  initCartCount();
  initForms();
  initModals();
  initProgressBars();
  initCollapsibleSections();
});

function initNavbar() {
  const toggle = document.getElementById('navToggle');
  const menu = document.getElementById('navMenu');
  if (!toggle || !menu) return;

  toggle.addEventListener('click', function() {
    this.classList.toggle('active');
    menu.classList.toggle('active');
  });

  document.addEventListener('click', function(e) {
    if (!e.target.closest('.navbar')) {
      toggle.classList.remove('active');
      menu.classList.remove('active');
    }
  });

  window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    if (navbar) {
      navbar.classList.toggle('scrolled', window.scrollY > 50);
    }
  });
}

function initHeroSlider() {
  const slides = document.querySelectorAll('.hero-slide');
  if (!slides.length) return;
  let current = 0;

  setInterval(function() {
    slides[current].classList.remove('active');
    current = (current + 1) % slides.length;
    slides[current].classList.add('active');
  }, 4000);
}

function initCartCount() {
  updateCartCount();
}

function updateCartCount() {
  const badge = document.getElementById('cart-count');
  if (!badge) return;

  fetch(BASE_URL + '/api/get-cart-count.php')
    .then(r => r.json())
    .then(data => {
      badge.textContent = data.count || 0;
      badge.style.display = data.count > 0 ? 'inline' : 'none';
    })
    .catch(() => {});
}

function addToCart(foodId, button) {
  const formData = new FormData();
  formData.append('food_id', foodId);
  formData.append('quantity', 1);

  apiFetch(BASE_URL + '/api/add-to-cart.php', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (button) {
        button.classList.add('added');
        button.innerHTML = '<i class="fas fa-check"></i> Added';
        setTimeout(() => {
          button.classList.remove('added');
          button.innerHTML = '<i class="fas fa-shopping-cart"></i> Add';
        }, 2000);
      }
      updateCartCount();
      showToast(data.message || 'Added to cart!', 'success');
    } else if (data.redirect) {
      window.location.href = data.redirect + '?redirect=' + encodeURIComponent(currentRelativePath());
    } else {
      showToast(data.message || 'Failed to add item', 'error');
    }
  })
  .catch(() => showToast('Network error', 'error'));
}

const MAX_CART_QUANTITY = 99;
const cartUpdateQueues = {};

function updateCartItem(foodId, change) {
  const qtySpan = document.querySelector(`.cart-item-qty[data-id="${foodId}"] span`);
  const row = document.querySelector(`.cart-item[data-id="${foodId}"]`);
  if (!qtySpan || !row) return;

  let state = cartUpdateQueues[foodId];
  if (!state) {
    state = cartUpdateQueues[foodId] = {
      inFlight: false,
      desired: parseInt(qtySpan.textContent, 10) || 0
    };
  }

  let next = state.desired + change;
  if (next > MAX_CART_QUANTITY) next = MAX_CART_QUANTITY;
  if (next < 1) next = 0;
  if (next === state.desired) {
    if (next === 0 && !state.inFlight) {
      delete cartUpdateQueues[foodId];
      removeCartItem(foodId);
    }
    return;
  }

  state.desired = next;
  qtySpan.textContent = next > 0 ? next : 0;
  if (next === 0 && !state.inFlight) {
    delete cartUpdateQueues[foodId];
    removeCartItem(foodId);
    return;
  }
  flushCartUpdate(foodId);
}

function flushCartUpdate(foodId) {
  const state = cartUpdateQueues[foodId];
  if (!state || state.inFlight) return;
  if (state.desired < 1) {
    delete cartUpdateQueues[foodId];
    removeCartItem(foodId);
    return;
  }

  const sending = state.desired;
  const formData = new FormData();
  formData.append('food_id', foodId);
  formData.append('quantity', sending);
  state.inFlight = true;

  apiFetch(BASE_URL + '/api/update-cart.php', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    state.inFlight = false;
    if (cartUpdateQueues[foodId] !== state) return;
    if (!data.success) {
      delete cartUpdateQueues[foodId];
      showToast(data.message || 'Could not update cart', 'error');
      return;
    }
    if (state.desired !== sending) {
      flushCartUpdate(foodId);
      return;
    }
    delete cartUpdateQueues[foodId];
    if (data.quantity < 1) {
      removeCartItem(foodId);
      return;
    }
    const qtySpan = document.querySelector(`.cart-item-qty[data-id="${foodId}"] span`);
    if (qtySpan) qtySpan.textContent = data.quantity;
    const row = document.querySelector(`.cart-item[data-id="${foodId}"]`);
    if (row && data.item_total) {
      const priceEl = row.querySelector('.cart-item-price');
      if (priceEl) {
        const total = parseFloat(data.item_total).toFixed(2);
        priceEl.textContent = CURRENCY + total;
        priceEl.dataset.subtotal = total;
      }
    }
    updateCartSummary();
    updateCartCount();
  })
  .catch(() => {
    state.inFlight = false;
    if (cartUpdateQueues[foodId] !== state) return;
    delete cartUpdateQueues[foodId];
    showToast('Network error', 'error');
  });
}

function removeCartItem(foodId) {
  delete cartUpdateQueues[foodId];
  const row = document.querySelector(`.cart-item[data-id="${foodId}"]`);
  if (row) {
    row.classList.add('removing');
    setTimeout(function() {
      const formData = new FormData();
      formData.append('food_id', foodId);
      apiFetch(BASE_URL + '/api/remove-from-cart.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            row.remove();
            updateCartSummary();
            updateCartCount();
            checkCartEmpty();
          }
        });
    }, 400);
  }
}

function updateCartSummary() {
  const subtotalEl = document.getElementById('cart-subtotal');
  const totalEl = document.getElementById('cart-total');
  const feeEl = document.querySelector('.cart-summary');
  const fee = feeEl ? parseFloat(feeEl.dataset.deliveryFee) || 0 : 0;
  const items = document.querySelectorAll('.cart-item');
  let subtotal = 0;

  items.forEach(item => {
    const priceEl = item.querySelector('.cart-item-price');
    if (!priceEl) return;
    if (priceEl.dataset.subtotal !== undefined) {
      subtotal += parseFloat(priceEl.dataset.subtotal) || 0;
      return;
    }
    const match = priceEl.textContent.match(/\d+(?:\.\d+)?/);
    subtotal += match ? parseFloat(match[0]) : 0;
  });

  if (subtotalEl) subtotalEl.textContent = CURRENCY + subtotal.toFixed(2);
  if (totalEl) totalEl.textContent = CURRENCY + (subtotal + fee).toFixed(2);
}

function checkCartEmpty() {
  const container = document.querySelector('.cart-items-container');
  const summary = document.querySelector('.cart-summary');
  const items = document.querySelectorAll('.cart-item');

  if (items.length === 0 && container) {
    if (summary) summary.style.display = 'none';
    container.innerHTML = `
      <div class="cart-empty">
        <i class="fas fa-shopping-cart"></i>
        <h3>Your cart is empty</h3>
        <p>Looks like you haven't added anything yet.</p>
        <a href="${BASE_URL}/pages/foods.php" class="btn btn-primary" style="margin-top:20px">Browse Foods</a>
      </div>`;
  }
}

function showToast(message, type = 'info') {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
  const icon = document.createElement('i');
  icon.className = `fas ${icons[type] || icons.info}`;
  toast.appendChild(icon);
  toast.appendChild(document.createTextNode(' ' + message));
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('removing');
    setTimeout(() => toast.remove(), 400);
  }, 3000);
}

function initForms() {
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', function(e) {
      let valid = true;
      this.querySelectorAll('[required]').forEach(input => {
        const group = input.closest('.form-group');
        if (!group) return;
        if (!input.value.trim()) {
          group.classList.add('error');
          group.classList.remove('success');
          valid = false;
        } else {
          group.classList.remove('error');
          group.classList.add('success');
          if (input.type === 'email' && !isValidEmail(input.value)) {
            group.classList.add('error');
            valid = false;
          }
          if (input.type === 'password' && input.value.length < 6) {
            group.classList.add('error');
            valid = false;
          }
        }
      });
      if (!valid) e.preventDefault();
    });

    form.querySelectorAll('input').forEach(input => {
      input.addEventListener('input', function() {
        const group = this.closest('.form-group');
        if (!group) return;
        if (this.value.trim()) {
          group.classList.remove('error');
          group.classList.add('success');
        } else {
          group.classList.remove('success');
        }
      });
    });
  });
}

function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function initModals() {
  document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', function() {
      const target = document.getElementById(this.dataset.modal);
      if (target) target.classList.add('active');
    });
  });

  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
      if (e.target === this) this.classList.remove('active');
    });
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
      document.querySelectorAll('.modal-overlay.active').forEach(overlay => overlay.classList.remove('active'));
    }
  });
}

function initProgressBars() {
  document.querySelectorAll('.progress-container').forEach(container => {
    const fill = container.querySelector('.progress-bar-fill');
    if (!fill) return;
    const steps = container.querySelectorAll('.progress-step');
    const activeIdx = Array.from(steps).findIndex(s => s.classList.contains('active'));
    const completedIdx = Array.from(steps).filter(s => s.classList.contains('completed')).length;

    setTimeout(() => {
      const pct = activeIdx >= 0
        ? (activeIdx / (steps.length - 1)) * 100
        : (completedIdx / steps.length) * 100;
      fill.style.width = pct + '%';
    }, 500);
  });
}

function initCollapsibleSections() {
  document.querySelectorAll('details[data-collapse-key]').forEach(details => {
    const key = 'bitezyy-collapse-' + details.dataset.collapseKey;
    let saved = null;
    try { saved = localStorage.getItem(key); } catch (e) { /* storage unavailable */ }

    if (saved === 'open') details.open = true;
    if (saved === 'closed') details.open = false;

    details.addEventListener('toggle', () => {
      try { localStorage.setItem(key, details.open ? 'open' : 'closed'); } catch (e) { /* ignore */ }
    });
  });
}

function deleteItem(type, id) {
  if (!confirm('Are you sure you want to delete this ' + type + '?')) return;

  const formData = new FormData();
  formData.append('id', id);
  formData.append('type', type);

  apiFetch(BASE_URL + '/api/delete-item.php', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      showToast(type + ' deleted successfully!', 'success');
      setTimeout(() => location.reload(), 500);
    } else {
      showToast(data.message || 'Delete failed', 'error');
    }
  })
  .catch(() => showToast('Network error', 'error'));
}
