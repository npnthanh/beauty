document.addEventListener('DOMContentLoaded', () => {
  // 1. Auto submit forms on change (Market switch, Sort select)
  document.querySelectorAll('[data-auto-submit]').forEach(el => {
    el.addEventListener('change', () => el.form?.requestSubmit());
  });

  // 2. Mobile Navigation Drawer (Offcanvas Menu)
  const drawer = document.querySelector('[data-drawer]');
  const drawerOverlay = document.querySelector('[data-drawer-overlay]');
  const drawerOpenBtn = document.querySelector('[data-drawer-open]');
  const drawerCloseBtn = document.querySelector('[data-drawer-close]');

  function openDrawer() {
    drawer?.classList.add('open');
    drawerOverlay?.classList.add('open');
    document.body.classList.add('drawer-open');
    drawerOpenBtn?.setAttribute('aria-expanded', 'true');
    drawer?.setAttribute('aria-hidden', 'false');
  }

  function closeDrawer() {
    drawer?.classList.remove('open');
    drawerOverlay?.classList.remove('open');
    document.body.classList.remove('drawer-open');
    drawerOpenBtn?.setAttribute('aria-expanded', 'false');
    drawer?.setAttribute('aria-hidden', 'true');
  }

  drawerOpenBtn?.addEventListener('click', openDrawer);
  drawerCloseBtn?.addEventListener('click', closeDrawer);
  drawerOverlay?.addEventListener('click', closeDrawer);

  // 3. Mobile Search Box Toggle
  const searchToggleBtn = document.querySelector('[data-toggle-search]');
  const mobileSearchWrap = document.querySelector('[data-mobile-search]');
  searchToggleBtn?.addEventListener('click', () => {
    const isOpen = mobileSearchWrap?.classList.toggle('open');
    searchToggleBtn.classList.toggle('active', isOpen);
    if (isOpen) {
      document.querySelector('#mobile-q')?.focus();
    }
  });

  // 4. Mobile Filter Bottom Sheet / Drawer (Catalog / Shop)
  const filterDrawer = document.querySelector('[data-filter-drawer]');
  const filterOverlay = document.querySelector('[data-filter-overlay]');
  const openFilterBtn = document.querySelector('[data-open-filter]');
  const closeFilterBtn = document.querySelector('[data-close-filter]');

  function openFilterDrawer() {
    filterDrawer?.classList.add('open');
    filterOverlay?.classList.add('open');
    document.body.classList.add('filter-open');
  }

  function closeFilterDrawer() {
    filterDrawer?.classList.remove('open');
    filterOverlay?.classList.remove('open');
    document.body.classList.remove('filter-open');
  }

  openFilterBtn?.addEventListener('click', openFilterDrawer);
  closeFilterBtn?.addEventListener('click', closeFilterDrawer);
  filterOverlay?.addEventListener('click', closeFilterDrawer);

  // Close drawers on ESC key
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeDrawer();
      closeFilterDrawer();
      closeCartDrawer();
      closeLiveSearch();
    }
  });

  // 5. Quantity Stepper on Product Detail Page
  const qtyInput = document.querySelector('[data-qty-input]');
  document.querySelector('[data-qty-minus]')?.addEventListener('click', () => {
    if (!qtyInput) return;
    const current = parseInt(qtyInput.value) || 1;
    if (current > 1) qtyInput.value = current - 1;
  });
  document.querySelector('[data-qty-plus]')?.addEventListener('click', () => {
    if (!qtyInput) return;
    const current = parseInt(qtyInput.value) || 1;
    const max = parseInt(qtyInput.max) || 50;
    if (current < max) qtyInput.value = current + 1;
  });

  // 6. Cart Quantity Stepper & Quick Remove on Full Cart Page
  document.querySelectorAll('[data-cart-minus]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.cart-qty-stepper')?.querySelector('.cart-qty-input');
      if (!input) return;
      const val = parseInt(input.value) || 1;
      if (val > 1) {
        input.value = val - 1;
        input.form?.requestSubmit();
      } else {
        if (confirm('Bạn muốn xóa sản phẩm này khỏi giỏ hàng?')) {
          input.value = 0;
          input.form?.requestSubmit();
        }
      }
    });
  });

  document.querySelectorAll('[data-cart-plus]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.cart-qty-stepper')?.querySelector('.cart-qty-input');
      if (!input) return;
      const val = parseInt(input.value) || 1;
      const max = parseInt(input.max) || 50;
      if (val < max) {
        input.value = val + 1;
        input.form?.requestSubmit();
      }
    });
  });

  document.querySelectorAll('[data-remove-cart-item]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.cart-item')?.querySelector('.cart-qty-input');
      if (!input) return;
      if (confirm('Xác nhận xóa sản phẩm này khỏi giỏ hàng?')) {
        input.value = 0;
        input.form?.requestSubmit();
      }
    });
  });

  // 7. Product Gallery Thumbnails
  document.querySelectorAll('[data-image]').forEach(button => {
    button.addEventListener('click', () => {
      const mainImg = document.querySelector('#main-product-image');
      if (mainImg && button.dataset.image) {
        mainImg.src = button.dataset.image;
        document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
        button.classList.add('active');
      }
    });
  });

  // 8. Variant Selector (Swatches & Hidden Select synchronization)
  const variantSelect = document.querySelector('[data-variant]');
  const swatchButtons = document.querySelectorAll('.swatch-pill');

  function updateVariantDetails() {
    const option = variantSelect?.selectedOptions[0];
    if (!option) return;
    const stock = Number(option.dataset.stock);
    const priceText = option.dataset.price;
    const variantName = option.dataset.name || option.textContent.trim();

    // Update variant active text
    const activeVariantLabel = document.querySelector('[data-selected-variant-name]');
    if (activeVariantLabel) {
      activeVariantLabel.textContent = variantName;
    }

    // Update prices on PDP and Sticky Bar
    document.querySelectorAll('[data-selected-price]').forEach(el => {
      el.textContent = priceText;
    });

    // Update stock label & dot
    const stockLabel = document.querySelector('[data-stock-label]');
    if (stockLabel) {
      const labelText = stock ? `Còn ${stock} sản phẩm · Sẵn sàng giao ngay` : 'Sản phẩm tạm hết hàng';
      stockLabel.className = stock ? 'stock-status in-stock' : 'stock-status out-of-stock';
      const textSpan = stockLabel.querySelector('span:not(.stock-pulse-dot)');
      if (textSpan) {
        textSpan.textContent = labelText;
      } else {
        stockLabel.textContent = labelText;
      }
    }

    // Update Add to Cart buttons
    const addButtons = document.querySelectorAll('[data-add-button], [data-sticky-trigger]');
    addButtons.forEach(btn => {
      btn.disabled = stock <= 0;
    });

    // Update quantity limits
    if (qtyInput) {
      qtyInput.max = String(Math.min(50, stock));
      if (parseInt(qtyInput.value) > stock && stock > 0) {
        qtyInput.value = stock;
      }
    }

    // Update images if variant has specific image
    if (option.dataset.image) {
      const mainImg = document.querySelector('#main-product-image');
      if (mainImg) mainImg.src = option.dataset.image;
      const stickyThumb = document.querySelector('.sticky-buy-thumb img');
      if (stickyThumb) stickyThumb.src = option.dataset.image;
    }

    // Sync active swatch button
    swatchButtons.forEach(btn => {
      const isActive = btn.dataset.swatchId === option.value;
      btn.classList.toggle('active', isActive);
      btn.setAttribute('aria-checked', isActive ? 'true' : 'false');
    });
  }

  // Handle Swatch Button Click
  swatchButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      if (btn.disabled || !variantSelect) return;
      variantSelect.value = btn.dataset.swatchId;
      variantSelect.dispatchEvent(new Event('change'));
    });
  });

  variantSelect?.addEventListener('change', updateVariantDetails);
  updateVariantDetails();

  // 9. Sticky Buy Bar on Scroll (PDP)
  const stickyBuyBar = document.querySelector('[data-sticky-buy]');
  const mainForm = document.querySelector('#product-form');
  if (stickyBuyBar && mainForm) {
    const observer = new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting && entry.boundingClientRect.top < 0) {
        stickyBuyBar.classList.add('visible');
      } else {
        stickyBuyBar.classList.remove('visible');
      }
    }, { threshold: 0.1 });

    observer.observe(mainForm);

    document.querySelector('[data-sticky-trigger]')?.addEventListener('click', () => {
      mainForm.requestSubmit();
    });
  }

  // 10. Sticky Header on Scroll
  const siteHeader = document.querySelector('[data-site-header]');
  if (siteHeader) {
    let lastScrollY = window.scrollY;
    window.addEventListener('scroll', () => {
      const currentScrollY = window.scrollY;
      if (currentScrollY > 40) {
        siteHeader.classList.add('is-sticky');
      } else {
        siteHeader.classList.remove('is-sticky');
      }
      lastScrollY = currentScrollY;
    }, { passive: true });
  }

  // 11. Toast Notifications
  const toastContainer = document.querySelector('[data-toast-container]');
  function showToast(message, type = 'success', duration = 3600) {
    if (!toastContainer) {
      alert(message);
      return;
    }
    const toast = document.createElement('div');
    toast.className = `toast-item ${type}`;
    const icon = type === 'success' ? '✓' : (type === 'error' ? '✕' : 'ℹ');
    toast.innerHTML = `
      <span class="toast-icon">${icon}</span>
      <span class="toast-msg">${message}</span>
      <button class="toast-close" aria-label="Đóng">✕</button>
    `;
    toast.querySelector('.toast-close')?.addEventListener('click', () => {
      toast.classList.add('hiding');
      setTimeout(() => toast.remove(), 250);
    });
    toastContainer.appendChild(toast);
    setTimeout(() => {
      if (toast.isConnected) {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 250);
      }
    }, duration);
  }

  // 12. Mini Cart Slide-over Drawer
  const cartDrawer = document.querySelector('[data-cart-drawer]');
  const cartDrawerOverlay = document.querySelector('[data-cart-drawer-overlay]');
  const cartDrawerCloseBtn = document.querySelector('[data-cart-drawer-close]');
  const cartDrawerBody = document.querySelector('[data-cart-drawer-items]');
  const cartDrawerCount = document.querySelector('[data-cart-drawer-count]');
  const cartDrawerSubtotal = document.querySelector('[data-cart-drawer-subtotal]');
  const freeShippingText = document.querySelector('[data-free-shipping-text]');
  const freeShippingFill = document.querySelector('[data-free-shipping-fill]');

  function openCartDrawer() {
    cartDrawer?.classList.add('open');
    cartDrawerOverlay?.classList.add('open');
    document.body.classList.add('cart-drawer-open');
    cartDrawer?.setAttribute('aria-hidden', 'false');
    loadCartData();
  }

  function closeCartDrawer() {
    cartDrawer?.classList.remove('open');
    cartDrawerOverlay?.classList.remove('open');
    document.body.classList.remove('cart-drawer-open');
    cartDrawer?.setAttribute('aria-hidden', 'true');
  }

  document.querySelectorAll('[data-open-cart-drawer]').forEach(trigger => {
    trigger.addEventListener('click', (e) => {
      // Prevent standard page navigation if javascript is enabled
      e.preventDefault();
      openCartDrawer();
    });
  });

  cartDrawerCloseBtn?.addEventListener('click', closeCartDrawer);
  cartDrawerOverlay?.addEventListener('click', closeCartDrawer);

  // Fetch Cart via Ajax & Render
  async function loadCartData() {
    try {
      const res = await fetch('/cart', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (res.ok) {
        const data = await res.json();
        renderCartDrawer(data);
      }
    } catch (err) {
      console.warn('Could not load cart drawer:', err);
    }
  }

  function renderCartDrawer(data) {
    const totalCount = data.count || 0;
    
    // Update Badges
    document.querySelectorAll('[data-cart-count-badge]').forEach(badge => {
      badge.textContent = totalCount;
      badge.style.display = totalCount > 0 ? 'flex' : 'none';
      badge.classList.add('badge-bounce');
      setTimeout(() => badge.classList.remove('badge-bounce'), 400);
    });
    if (cartDrawerCount) cartDrawerCount.textContent = totalCount;
    if (cartDrawerSubtotal) cartDrawerSubtotal.textContent = data.subtotal || '$0.00';

    // Free Shipping Progress
    if (freeShippingText && freeShippingFill) {
      const threshold = data.threshold || (data.country === 'US' ? 10000 : 4000);
      const subtotal = data.raw_subtotal || 0;
      const percent = Math.min(100, Math.round((subtotal / threshold) * 100));
      freeShippingFill.style.width = `${percent}%`;

      if (subtotal >= threshold && subtotal > 0) {
        freeShippingFill.classList.add('complete');
        freeShippingText.innerHTML = `
          <span class="shipping-icon">🎉</span>
          <b>Chúc mừng! Đơn hàng của bạn được FREESHIP!</b>
        `;
      } else {
        freeShippingFill.classList.remove('complete');
        const remaining = (threshold - subtotal) / 100;
        const formattedRemaining = data.country === 'VN' 
          ? new Intl.NumberFormat('vi-VN').format(Math.round(remaining * (25000))) + ' ₫' 
          : '$' + remaining.toFixed(2);
        freeShippingText.innerHTML = `
          <span class="shipping-icon">🚚</span>
          <span>Mua thêm <b>${formattedRemaining}</b> để được <b>FREESHIP</b>!</span>
        `;
      }
    }

    // Render items or empty state
    if (!cartDrawerBody) return;
    if (!data.items || data.items.length === 0) {
      cartDrawerBody.innerHTML = `
        <div class="cart-drawer-empty">
          <div class="cart-empty-icon">🛍️</div>
          <h4>Giỏ hàng của bạn đang trống</h4>
          <p>Khám phá ngay các bộ sưu tập mỹ phẩm, thời trang & thực phẩm sức khỏe cao cấp chuẩn Hàn.</p>
          <a href="/shop" class="btn btn-primary btn-sm" data-cart-drawer-close>Khám phá ngay &rarr;</a>
        </div>
      `;
      cartDrawerBody.querySelector('[data-cart-drawer-close]')?.addEventListener('click', closeCartDrawer);
      document.querySelector('[data-cart-drawer-footer]')?.classList.add('disabled');
      return;
    }

    document.querySelector('[data-cart-drawer-footer]')?.classList.remove('disabled');

    let html = '<div class="drawer-items-list">';
    data.items.forEach(item => {
      html += `
        <div class="drawer-item" data-item-id="${item.id}">
          <a href="/products/${item.slug}" class="drawer-item-img">
            <img src="${item.image}" alt="${item.name}" loading="lazy">
          </a>
          <div class="drawer-item-info">
            <h4 class="drawer-item-title"><a href="/products/${item.slug}">${item.name}</a></h4>
            <div class="drawer-item-variant">${item.variant_name}</div>
            <div class="drawer-item-price">${item.price}</div>
            <div class="drawer-item-controls">
              <div class="drawer-qty-stepper">
                <button type="button" class="drawer-qty-btn" data-drawer-minus="${item.id}">−</button>
                <span class="drawer-qty-val">${item.quantity}</span>
                <button type="button" class="drawer-qty-btn" data-drawer-plus="${item.id}">+</button>
              </div>
              <button type="button" class="drawer-remove-btn" data-drawer-remove="${item.id}">Xóa</button>
            </div>
          </div>
        </div>
      `;
    });
    html += '</div>';
    cartDrawerBody.innerHTML = html;

    // Attach Event Handlers for Drawer Quantity Adjustments
    cartDrawerBody.querySelectorAll('[data-drawer-minus]').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.drawerMinus;
        const currentItem = data.items.find(i => String(i.id) === String(id));
        if (!currentItem) return;
        updateDrawerCartItem(id, currentItem.quantity - 1);
      });
    });

    cartDrawerBody.querySelectorAll('[data-drawer-plus]').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.drawerPlus;
        const currentItem = data.items.find(i => String(i.id) === String(id));
        if (!currentItem) return;
        updateDrawerCartItem(id, currentItem.quantity + 1);
      });
    });

    cartDrawerBody.querySelectorAll('[data-drawer-remove]').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.drawerRemove;
        updateDrawerCartItem(id, 0);
      });
    });
  }

  // Update Drawer Item via Patch Ajax
  async function updateDrawerCartItem(variantId, newQuantity) {
    const payload = {};
    payload[`quantities[${variantId}]`] = newQuantity;

    const formData = new FormData();
    formData.append(`quantities[${variantId}]`, newQuantity);
    formData.append('_method', 'PATCH');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    formData.append('_token', csrfToken);

    try {
      const res = await fetch('/cart', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken
        },
        body: formData
      });
      if (res.ok) {
        const result = await res.json();
        renderCartDrawer(result);
        if (newQuantity === 0) {
          showToast('Đã xóa sản phẩm khỏi giỏ hàng.', 'info', 2500);
        }
      }
    } catch (err) {
      console.warn('Could not update cart quantity:', err);
    }
  }

  // 13. Intercept Ajax Add-To-Cart (PDP form & Quick Add)
  const productForm = document.querySelector('[data-product-form]');
  if (productForm) {
    productForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const addBtn = productForm.querySelector('[data-add-button]');
      const originalText = addBtn ? addBtn.innerHTML : '';
      if (addBtn) {
        addBtn.disabled = true;
        addBtn.innerHTML = '<span>Đang thêm vào giỏ...</span>';
      }

      const formData = new FormData(productForm);
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const res = await fetch('/cart', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
          },
          body: formData
        });

        if (res.ok) {
          const result = await res.json();
          showToast(result.message || 'Đã thêm sản phẩm vào giỏ hàng!', 'success');
          renderCartDrawer(result.cart);
          openCartDrawer();
        } else {
          const errData = await res.json();
          showToast(errData.error || errData.message || 'Không thể thêm vào giỏ hàng.', 'error');
        }
      } catch (err) {
        // Fallback to normal form submit if fetch fails
        productForm.submit();
      } finally {
        if (addBtn) {
          addBtn.disabled = false;
          addBtn.innerHTML = originalText;
        }
      }
    });
  }

  // 14. Live Search Autocomplete (Desktop & Mobile)
  let searchTimeout = null;
  const searchInputs = document.querySelectorAll('[data-search-input]');

  function closeLiveSearch() {
    document.querySelectorAll('[data-live-search-dropdown]').forEach(dd => {
      dd.classList.remove('open');
      dd.setAttribute('aria-hidden', 'true');
    });
  }

  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-search-form]') && !e.target.closest('[data-live-search-dropdown]')) {
      closeLiveSearch();
    }
  });

  searchInputs.forEach(input => {
    input.addEventListener('input', () => {
      clearTimeout(searchTimeout);
      const query = input.value.trim();
      const dropdown = input.closest('.search-form-wrapper, [data-mobile-search]')?.querySelector('[data-live-search-dropdown]');
      if (!dropdown) return;

      if (query.length < 2) {
        dropdown.classList.remove('open');
        dropdown.innerHTML = '';
        return;
      }

      searchTimeout = setTimeout(async () => {
        dropdown.innerHTML = '<div class="live-search-loading">Đang tìm kiếm sản phẩm...</div>';
        dropdown.classList.add('open');

        try {
          const res = await fetch(`/shop?q=${encodeURIComponent(query)}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
          });
          if (res.ok) {
            const data = await res.json();
            renderLiveSearchResults(dropdown, data.products, query);
          }
        } catch (err) {
          dropdown.classList.remove('open');
        }
      }, 240);
    });

    input.addEventListener('focus', () => {
      if (input.value.trim().length >= 2) {
        const dropdown = input.closest('.search-form-wrapper, [data-mobile-search]')?.querySelector('[data-live-search-dropdown]');
        if (dropdown && dropdown.innerHTML.trim() !== '') {
          dropdown.classList.add('open');
        }
      }
    });
  });

  function renderLiveSearchResults(dropdown, products, query) {
    if (!products || products.length === 0) {
      dropdown.innerHTML = `
        <div class="live-search-empty">
          <span>Không tìm thấy sản phẩm phù hợp với "<b>${escapeHtml(query)}</b>".</span>
        </div>
      `;
      dropdown.classList.add('open');
      return;
    }

    let html = '<div class="live-search-list">';
    products.forEach(p => {
      html += `
        <a href="/products/${p.slug}" class="live-search-item">
          <img src="${p.image}" alt="${escapeHtml(p.name)}" class="live-search-thumb" loading="lazy">
          <div class="live-search-meta">
            <span class="live-search-brand">${escapeHtml(p.brand)}</span>
            <span class="live-search-title">${escapeHtml(p.name)}</span>
            <div class="live-search-price-row">
              <span class="live-search-price">${p.price}</span>
              ${p.compare_price ? `<del class="live-search-compare">${p.compare_price}</del>` : ''}
            </div>
          </div>
        </a>
      `;
    });
    html += `
      <div class="live-search-footer">
        <a href="/shop?q=${encodeURIComponent(query)}" class="live-search-all-link">
          Xem tất cả kết quả cho "<b>${escapeHtml(query)}</b>" &rarr;
        </a>
      </div>
    </div>`;
    dropdown.innerHTML = html;
    dropdown.classList.add('open');
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // 15. Checkout Address Autocomplete
  document.querySelector('[data-address-select]')?.addEventListener('change', event => {
    const option = event.target.selectedOptions[0];
    if (!option.dataset.address) return;
    const address = JSON.parse(option.dataset.address);
    for (const key of ['name', 'phone', 'line1', 'city', 'region', 'postal']) {
      const input = document.querySelector(`#checkout-form [name=${key}]`);
      if (input) input.value = address[key] || '';
    }
  });

  // 16. Form Confirmations & Submit States
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-submit-once]').forEach(button => {
    button.form?.addEventListener('submit', () => {
      button.disabled = true;
      button.textContent = 'Đang tiếp nhận...';
    });
  });

  // 17. Slug generator for admin
  document.querySelectorAll('[data-slug-source]').forEach(el => {
    el.addEventListener('blur', () => {
      const target = document.querySelector('[name=slug]');
      if (!target || target.value) return;
      target.value = el.value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    });
  });

  // 18. Print action
  document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

  // 19. Admin Sidebar Toggle (Collapse / Mobile Open)
  document.querySelectorAll('[data-toggle-sidebar]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (window.innerWidth <= 900) {
        document.body.classList.toggle('mobile-sidebar-open');
      } else {
        document.body.classList.toggle('sidebar-collapsed');
      }
    });
  });

  // 20. Custom Market Dropdown Toggle & Selection
  const marketDropdown = document.querySelector('[data-market-dropdown]');
  const marketToggle = document.querySelector('[data-market-toggle]');
  if (marketDropdown && marketToggle) {
    marketToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = marketDropdown.classList.toggle('is-open');
      marketToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
      if (!marketDropdown.contains(e.target)) {
        marketDropdown.classList.remove('is-open');
        marketToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // 21. Admin Image File Upload Dropzone & Instant Preview
  window.handleAdminImageSelect = function(input, previewContainerId, hiddenInputId) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const previewContainer = document.getElementById(previewContainerId);
    if (!previewContainer) return;

    const img = previewContainer.querySelector('.upload-preview-img');
    const badge = previewContainer.querySelector('.preview-status-badge');
    const fileNameEl = previewContainer.querySelector('.preview-file-name');

    if (img) {
      img.src = URL.createObjectURL(file);
      img.style.display = 'block';
    }
    if (badge) {
      badge.textContent = 'Ảnh mới chọn';
      badge.className = 'preview-status-badge';
    }
    if (fileNameEl) {
      fileNameEl.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
      fileNameEl.title = file.name;
    }
    previewContainer.classList.remove('is-empty');
  };

  // Drag and drop support on dropzones
  document.querySelectorAll('.upload-dropzone').forEach(zone => {
    const fileInput = zone.querySelector('input[type="file"]');
    if (!fileInput) return;

    ['dragenter', 'dragover'].forEach(name => {
      zone.addEventListener(name, (e) => {
        e.preventDefault();
        e.stopPropagation();
        zone.classList.add('drag-over');
      });
    });

    ['dragleave', 'drop'].forEach(name => {
      zone.addEventListener(name, (e) => {
        e.preventDefault();
        e.stopPropagation();
        zone.classList.remove('drag-over');
      });
    });

    zone.addEventListener('drop', (e) => {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
        fileInput.files = e.dataTransfer.files;
        const targetId = fileInput.dataset.previewTarget;
        const hiddenId = fileInput.closest('.admin-upload-widget')?.querySelector('input[type="hidden"]')?.id;
        window.handleAdminImageSelect(fileInput, targetId, hiddenId);
      }
    });
  });

  // 22. Admin Sidebar: Auto-scroll to Active Link and Persist Scroll Position
  const adminSidebarNav = document.querySelector('.sidebar-nav');
  if (adminSidebarNav) {
    const activeLink = adminSidebarNav.querySelector('.sidebar-link.active');

    // Restore previous scroll position across navigation
    const savedPos = sessionStorage.getItem('admin_sidebar_scroll');
    if (savedPos !== null) {
      adminSidebarNav.scrollTop = parseInt(savedPos, 10);
    }

    // Ensure active link is fully visible in viewport, never scrolled off-screen
    if (activeLink) {
      const navRect = adminSidebarNav.getBoundingClientRect();
      const linkRect = activeLink.getBoundingClientRect();
      
      // If active link is outside the visible area of the sidebar nav
      if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
        activeLink.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'instant' });
      }
    }

    // Save scroll position on user scroll
    adminSidebarNav.addEventListener('scroll', () => {
      sessionStorage.setItem('admin_sidebar_scroll', adminSidebarNav.scrollTop);
    }, { passive: true });
  }

  // Mobile Admin Sidebar Backdrop & Close handlers
  document.querySelector('[data-sidebar-backdrop]')?.addEventListener('click', () => {
    document.body.classList.remove('mobile-sidebar-open');
  });
  document.querySelectorAll('.admin-sidebar .sidebar-link').forEach(link => {
    link.addEventListener('click', () => {
      if (window.innerWidth <= 900) {
        document.body.classList.remove('mobile-sidebar-open');
      }
    });
  });

  // Shopee Quick Chips: Mouse Drag-to-Scroll Support
  const chipSliders = document.querySelectorAll('.shopee-quick-chips, [data-swipe-chips]');
  chipSliders.forEach(slider => {
    let isDown = false;
    let startX = 0;
    let scrollLeft = 0;
    let moved = false;

    slider.addEventListener('mousedown', (e) => {
      isDown = true;
      moved = false;
      slider.classList.add('is-dragging');
      startX = e.pageX - slider.offsetLeft;
      scrollLeft = slider.scrollLeft;
    });

    slider.addEventListener('mouseleave', () => {
      isDown = false;
      slider.classList.remove('is-dragging');
    });

    slider.addEventListener('mouseup', () => {
      isDown = false;
      slider.classList.remove('is-dragging');
    });

    slider.addEventListener('mousemove', (e) => {
      if (!isDown) return;
      e.preventDefault();
      moved = true;
      const x = e.pageX - slider.offsetLeft;
      const walk = (x - startX) * 1.5;
      slider.scrollLeft = scrollLeft - walk;
    });

    // Prevent link click when user was dragging
    slider.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', (e) => {
        if (moved) {
          e.preventDefault();
          moved = false;
        }
      });
    });
  });
});
