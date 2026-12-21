document.addEventListener('DOMContentLoaded', () => {
  const root = document.getElementById('partsCatalog');
  if (!root) return;

  const t = window.partsI18n || {};
  const $ = (selector, context = document) => context.querySelector(selector);
  const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
  const initialParams = new URLSearchParams(location.search);
  const state = {
    model: initialParams.get('model') || '',
    category: initialParams.get('category') || '',
    modelSlug: root.dataset.modelSlug || '',
    categorySlug: root.dataset.categorySlug || '',
    categoryPath: '',
    categoryPathSlug: root.dataset.categoryPathSlug || '',
    q: initialParams.get('q') || '',
    sort: initialParams.get('sort') || 'newest',
    page: Math.max(1, Number(initialParams.get('page')) || 1), lastPage: 1, models: [], categories: [], products: [], total: 0
  };
  const cartKey = 'nikolacars-parts-cart-v1';
  let cart = JSON.parse(localStorage.getItem(cartKey) || '[]').filter(item => Number(item?.price_uah) > 0);
  let cityTimer;
  let warehouseTimer;
  let searchTimer;
  let searchAbort;
  let searchSuggestionQuery = '';
  let searchSuggestionPage = 0;
  let searchSuggestionLastPage = 1;
  let searchSuggestionOrderVersion;
  let searchSuggestionLoading = false;
  let searchSuggestionProducts = [];
  let searchSuggestionTotal = 0;

  const money = value => `${new Intl.NumberFormat(root.dataset.locale === 'ru' ? 'ru-UA' : 'uk-UA', { maximumFractionDigits: 0 }).format(value)} ${t.uah}`;
  const hasPrice = product => Number(product?.price_uah) > 0;
  const priceLabel = product => hasPrice(product)
    ? money(product.price_uah)
    : `<strong>${escapeHtml(t.priceOnRequest)} ${escapeHtml(t.byPhone)}</strong><span><a href="tel:+380501753084">${escapeHtml(t.pricePhone)}</a></span>`;
  const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[char]));
  const saveCart = () => { localStorage.setItem(cartKey, JSON.stringify(cart)); renderCart(); renderProducts(); };
  const sectionUrl = (modelSlug = '', categorySlug = '') => {
    const base = root.dataset.catalogBase;
    if (modelSlug && categorySlug) return `${base}/${modelSlug}/${categorySlug}/`;
    if (modelSlug) return `${base}/${modelSlug}/`;
    if (categorySlug) return `${base}/${categorySlug}/`;
    return `${base}/`;
  };
  const subcategoryUrl = (modelSlug = '', categoryPathSlug = '') => {
    const base = root.dataset.catalogBase;
    if (!categoryPathSlug) return modelSlug ? `${base}/${modelSlug}/` : `${base}/`;
    const normalizedPath = categoryPathSlug.split(/(?:\/|--)+/).filter(Boolean).join('/');
    const categoryPath = window.partsPreferredCategoryPaths?.[modelSlug]?.[normalizedPath] || normalizedPath;
    return modelSlug
      ? `${base}/${modelSlug}/${categoryPath}/`
      : `${base}/${categoryPath}/`;
  };

  function renderLoading() {
    $('[data-products]').innerHTML = Array.from({ length: 6 }, () => `
      <div class="part-card part-skeleton" aria-hidden="true">
        <div class="part-image"></div>
        <div class="part-card-body"><i></i><i></i><i></i><i></i></div>
      </div>`).join('');
  }

  let trackedSearch = '';
  let catalogRequest;
  let orderVersion;
  function applyCatalog(data, append = false) {
    orderVersion = data.pagination?.order_version;
    state.models = data.models || [];
    state.categories = data.categories || [];
    state.navigation = Array.isArray(data.navigation) ? data.navigation : null;
    state.model = data.selection?.model || state.model;
    state.category = data.selection?.category || state.category;
    state.modelSlug = data.selection?.model_slug || state.modelSlug;
    state.categorySlug = data.selection?.category_slug || state.categorySlug;
    state.categoryPath = data.selection?.category_path ?? state.categoryPath;
    state.categoryPathSlug = data.selection?.category_path_slug ?? state.categoryPathSlug;
    state.products = append ? [...state.products, ...(data.products || [])] : (data.products || []);
    state.total = data.pagination?.total || 0;
    if (!append && state.q !== trackedSearch) {
      trackedSearch = state.q;
      window.ncAnalytics?.search(state.q, state.total);
    }
    state.page = data.pagination?.page || state.page;
    state.lastPage = data.pagination?.last_page || 1;
    render();
  }

  async function loadCatalog(append = false) {
    if (append && (catalogRequest || state.page >= state.lastPage)) return;
    catalogRequest?.abort();
    const request = catalogRequest = new AbortController();
    const more = $('[data-more]');
    const retry = $('[data-catalog-retry]');
    if (retry) retry.hidden = true;
    more.disabled = true;
    const page = state.page + (append ? 1 : 0);
    const params = new URLSearchParams({ page, per_page: 24, sort: state.sort });
    if (state.model && !state.modelSlug) params.set('model', state.model);
    if (state.category && !state.categorySlug && !state.categoryPathSlug) params.set('category', state.category);
    if (state.modelSlug) params.set('model_slug', state.modelSlug);
    if (state.categorySlug && !state.categoryPathSlug) params.set('category_slug', state.categorySlug);
    if (state.categoryPathSlug) params.set('category_path_slug', state.categoryPathSlug);
    if (state.q) params.set('q', state.q);
    if (!append && state.products.length === 0) renderLoading();
    $('[data-products]').classList.add('loading');
    try {
      const response = await fetch(`${root.dataset.catalogUrl}?${params}`, { headers: { Accept: 'application/json' }, signal: request.signal });
      const data = await response.json();
      if (request.signal.aborted) return;
      if (!response.ok) throw new Error(data.message || t.loadError);
      if (append && orderVersion !== data.pagination?.order_version) {
        location.assign(paginationUrl(1));
        return;
      }
      applyCatalog(data, append);
    } catch (error) {
      if (request.signal.aborted) return;
      if (!append) {
        Object.assign(state, { products: [], total: 0, page: 1, lastPage: 1 });
        orderVersion = undefined;
        render();
        if (retry) retry.hidden = false;
      }
      $('[data-empty]').hidden = false;
      $('[data-empty]').textContent = append && error.message ? error.message : t.loadError;
    } finally {
      if (catalogRequest === request) {
        catalogRequest = null;
        more.disabled = false;
        $('[data-products]').classList.remove('loading');
      }
    }
  }

  const searchInput = $('[data-search-input]');
  const searchSuggestions = $('[data-search-suggestions]');

  function hideSearchSuggestions() {
    searchSuggestions.hidden = true;
    searchSuggestions.innerHTML = '';
    searchInput.setAttribute('aria-expanded', 'false');
  }

  function renderSearchSuggestions(products, total = products.length, preserveScroll = false) {
    const previousScrollTop = preserveScroll ? searchSuggestions.scrollTop : 0;
    if (!products.length) {
      searchSuggestions.innerHTML = `<div class="parts-search-empty">${escapeHtml(t.searchEmpty)}</div>`;
    } else {
      const productRows = products.map(product => {
        const imageUrl = product.thumbnail_url || product.image_url;
        const imageWidth = Number(product.thumbnail_width || 360);
        const imageHeight = Number(product.thumbnail_height || 300);
        const productUrl = `${root.dataset.productBase}/${product.url_slug || product.id}/`;
        const codes = [product.display_part_number || product.part_number, product.sku].filter(Boolean).join(' · ');
        return `<a href="${productUrl}" class="parts-search-suggestion" role="option">
          <span class="parts-search-suggestion-image ${imageUrl ? '' : 'no-image'}">
            ${imageUrl ? `<img src="${escapeHtml(imageUrl)}" alt="" width="${imageWidth}" height="${imageHeight}" loading="lazy" decoding="async" onerror="this.parentElement.classList.add('no-image');this.remove()">` : ''}
            <span>N</span>
          </span>
          <span class="parts-search-suggestion-copy">
            <strong>${escapeHtml(product.name)}</strong>
            ${product.model ? `<span class="parts-search-suggestion-model">${escapeHtml(product.model)}</span>` : ''}
            <small>${escapeHtml(codes)}</small>
          </span>
          <b>${priceLabel(product)}</b>
        </a>`;
      }).join('');
      const progress = products.length < total
        ? `<div class="parts-search-progress">${products.length} / ${total}</div>`
        : '';
      searchSuggestions.innerHTML = productRows + progress;
    }
    searchSuggestions.hidden = false;
    searchSuggestions.scrollTop = previousScrollTop;
    searchInput.setAttribute('aria-expanded', 'true');
  }

  async function loadSearchSuggestions(query, page = 1, append = false) {
    if (searchSuggestionLoading && append) return;
    searchAbort?.abort();
    const controller = new AbortController();
    searchAbort = controller;
    searchSuggestionLoading = true;
    const params = new URLSearchParams({ q: query, page, per_page: 100, sort: 'relevance' });
    if (state.model) params.set('model', state.model);
    if (state.category) params.set('category', state.category);
    if (state.modelSlug) params.set('model_slug', state.modelSlug);
    if (state.categorySlug) params.set('category_slug', state.categorySlug);
    if (state.categoryPathSlug) params.set('category_path_slug', state.categoryPathSlug);
    try {
      const response = await fetch(`${root.dataset.catalogUrl}?${params}`, {
        headers: { Accept: 'application/json' },
        signal: controller.signal
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || t.loadError);
      if (controller.signal.aborted || searchAbort !== controller || searchInput.value.trim() !== query) return;
      const products = data.products || [];
      const pagination = data.pagination || {};
      if (append && searchSuggestionOrderVersion !== pagination.order_version) {
        hideSearchSuggestions();
        return loadSearchSuggestions(query);
      }
      searchSuggestionOrderVersion = pagination.order_version;
      searchSuggestionQuery = query;
      searchSuggestionPage = Number(pagination.page || page);
      searchSuggestionLastPage = Number(pagination.last_page || 1);
      searchSuggestionTotal = Number(pagination.total || products.length);
      searchSuggestionProducts = append ? [...searchSuggestionProducts, ...products] : products;
      renderSearchSuggestions(searchSuggestionProducts, searchSuggestionTotal, append);
    } catch (error) {
      if (searchAbort === controller && !controller.signal.aborted) hideSearchSuggestions();
    } finally {
      if (searchAbort === controller) searchSuggestionLoading = false;
    }
  }

  function scheduleSearchSuggestions() {
    clearTimeout(searchTimer);
    const query = searchInput.value.trim();
    if (query.length < 2) {
      searchAbort?.abort();
      hideSearchSuggestions();
      return;
    }
    if (query !== searchSuggestionQuery) hideSearchSuggestions();
    searchTimer = setTimeout(() => loadSearchSuggestions(query, 1, false), 300);
  }

  function resetSearch() {
    clearTimeout(searchTimer);
    searchAbort?.abort();
    hideSearchSuggestions();
    const needsReload = state.q !== '' || state.sort !== 'newest' || state.page !== 1;
    state.q = '';
    state.sort = 'newest';
    state.page = 1;
    const sort = $('[data-sort]');
    if (sort) sort.value = 'newest';
    history.replaceState(null, '', location.pathname);
    if (needsReload) loadCatalog();
  }

  function render() {
    renderModels();
    renderCategories();
    renderProducts();
    renderPagination();
    $('[data-model-total]').textContent = state.categories.reduce((sum, item) => sum + Number(item.count), 0);
    const selectedCategory = state.categoryPath.split(' / ').filter(Boolean).pop() || state.category;
    const selectedModel = state.model
      ? `Tesla ${state.model.replace(/^tesla\s+/i, '').trim()}`
      : '';
    let catalogTitle = t.seoBase;
    if (selectedCategory && selectedModel) catalogTitle = `${selectedCategory} — ${selectedModel}`;
    else if (selectedCategory) catalogTitle = `${selectedCategory} — ${t.seoBase}`;
    else if (selectedModel) catalogTitle = `${t.seoBase} — ${selectedModel}`;
    const modelLanding = window.partsModelLanding || null;
    if (modelLanding) catalogTitle = modelLanding.heading;

    $('[data-page-title]').textContent = catalogTitle;
    $('[data-results-title]').textContent = selectedCategory || state.model || t.allProducts;
    $('[data-more]').hidden = state.page >= state.lastPage;
    $('[data-empty]').hidden = state.products.length > 0;
    if (!state.products.length) $('[data-empty]').textContent = t.empty;
    const pageLabel = state.page > 1 ? `${t.pagePrefix} ${state.page}` : '';
    document.title = [modelLanding?.title || catalogTitle, pageLabel, t.seoSuffix].filter(Boolean).join(' — ');
  }

  function paginationUrl(page) {
    const params = new URLSearchParams();
    if (page > 1) params.set('page', page);
    if (state.q) params.set('q', state.q);
    if (state.sort !== 'newest') params.set('sort', state.sort);
    const query = params.toString();
    return `${location.pathname}${query ? `?${query}` : ''}`;
  }

  function renderPagination() {
    const pagination = $('[data-pagination]');
    if (!pagination) return;
    pagination.hidden = state.lastPage <= 1;
    if (state.lastPage <= 1) {
      pagination.innerHTML = '';
      return;
    }

    const pages = [...new Set([1, state.lastPage, state.page - 50, state.page - 10,
      state.page - 2, state.page - 1, state.page, state.page + 1, state.page + 2,
      state.page + 10, state.page + 50])]
      .filter(page => page >= 1 && page <= state.lastPage)
      .sort((a, b) => a - b);
    let previous = null;
    const links = [];
    if (state.page > 1) links.push(`<a href="${paginationUrl(state.page - 1)}" rel="prev">← ${root.dataset.locale === 'ru' ? 'Назад' : 'Назад'}</a>`);
    pages.forEach(page => {
      if (previous !== null && page > previous + 1) links.push('<span class="parts-pagination-gap">…</span>');
      links.push(page === state.page
        ? `<span class="active" aria-current="page">${page}</span>`
        : `<a href="${paginationUrl(page)}">${page}</a>`);
      previous = page;
    });
    if (state.page < state.lastPage) links.push(`<a href="${paginationUrl(state.page + 1)}" rel="next">${root.dataset.locale === 'ru' ? 'Далее' : 'Далі'} →</a>`);
    pagination.innerHTML = links.join('');
  }

  function renderModels() {
    const modelLabelParts = label => {
      const match = String(label || '').trim().match(/^(.*?)(\d{2}\.\d{4}\s*-\s*(?:\d{2}\.\d{4})?)$/);
      return match
        ? { name: match[1].trim(), years: match[2].trim().replace(/\s*-\s*/g, '-') }
        : { name: String(label || '').trim(), years: '' };
    };
    const html = [{ value: '', label: t.allModels, slug: '', count: null }, ...state.models].map(item => {
      const label = modelLabelParts(item.label);
      return `
      <a href="${state.categoryPathSlug ? subcategoryUrl(item.slug, state.categoryPathSlug) : sectionUrl(item.slug, state.categorySlug)}" class="parts-model-tab ${item.value === state.model ? 'active' : ''}">
        <span class="parts-model-copy"><span class="parts-model-name">${escapeHtml(label.name)}</span>${label.years ? `<span class="parts-model-years">${escapeHtml(label.years)}</span>` : ''}</span>
        ${item.count === null ? '' : `<span class="parts-model-count">${item.count}</span>`}
      </a>`;
    }).join('');
    $('[data-models]').innerHTML = html;
  }

  function renderCategories() {
    $('[data-sidebar-title]').textContent = state.model || t.catalog;
    $('[data-all-parts]').href = sectionUrl(state.modelSlug);
    $('[data-all-parts]').classList.toggle('active', state.category === '');
    if (state.category === '') $('[data-all-parts]').setAttribute('aria-current', 'page');
    else $('[data-all-parts]').removeAttribute('aria-current');
    const nodes = state.navigation || state.categories.map(item => ({
      url: sectionUrl(state.modelSlug, item.slug), label: item.label, count: item.count,
      depth: 0, active: state.category === item.value, ancestor: false, has_children: false
    }));
    $('[data-categories]').innerHTML = nodes.map(item => `<li>
      <a href="${escapeHtml(item.url)}" class="parts-category parts-category-node${item.active ? ' active' : ''}${item.ancestor ? ' is-ancestor' : ''}${Number(item.count) === 0 ? ' is-unavailable' : ''}" style="--category-depth:${Math.max(0, Number(item.depth) || 0)}"${item.active ? ' aria-current="page"' : ''}>
        <span class="parts-category-chevron" aria-hidden="true">${item.has_children ? (item.active || item.ancestor ? '⌄' : '›') : ''}</span>
        <span class="parts-category-label">${escapeHtml(item.label)}${Number(item.count) === 0 ? `<small>${root.dataset.locale === 'ru' ? 'Нет в наличии' : 'Немає в наявності'}</small>` : ''}</span><b>${Number(item.count) || 0}</b>
      </a></li>`).join('');
  }

  function renderProducts() {
    $('[data-products]').innerHTML = state.products.map((product, index) => {
      const inCart = cart.some(item => item.id === product.id);
      const isSold = product.availability_status === 'sold';
      const imageUrl = product.thumbnail_url || product.image_url;
      const imageWidth = Number(product.thumbnail_width || 360);
      const imageHeight = Number(product.thumbnail_height || 300);
      const image = imageUrl ? `<img src="${escapeHtml(imageUrl)}" alt="${escapeHtml(product.name)}" width="${imageWidth}" height="${imageHeight}" loading="${index === 0 ? 'eager' : 'lazy'}" decoding="async"${index === 0 ? ' fetchpriority="high"' : ''} onerror="this.closest('.part-image').classList.add('no-image');this.remove()">` : '';
      const productUrl = `${root.dataset.productBase}/${product.url_slug || product.id}/`;
      return `<article class="part-card ${isSold ? 'is-sold' : ''}">
        <a href="${productUrl}" class="part-image ${image ? '' : 'no-image'}">${image}<span>NIKOLACARS</span>${isSold ? `<b class="part-sold-badge">${escapeHtml(t.sold)}</b>` : ''}</a>
        <div class="part-card-body">
          <h3><a href="${productUrl}">${escapeHtml(product.name)}</a></h3>
          <div class="part-codes">${escapeHtml(product.display_part_number || product.part_number)}</div>
          <div class="part-purchase-row">
            <div class="part-purchase-info">
              ${isSold ? '' : `<div class="part-price ${hasPrice(product) ? '' : 'part-price-on-request'}">${priceLabel(product)}</div>`}
              <div class="part-stock ${isSold ? 'is-sold' : ''}">${isSold ? escapeHtml(t.sold) : `${t.inStock}: ${product.quantity}`}</div>
            </div>
            ${hasPrice(product) && !isSold ? `<button type="button" class="add-cart ${inCart ? 'added' : ''}" data-add-cart="${product.id}" aria-label="${inCart ? t.inCart : t.toCart}" title="${inCart ? t.inCart : t.toCart}">
              <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 7H6"></path>
                <circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle>
              </svg>
            </button>` : ''}
          </div>
        </div>
      </article>`;
    }).join('');
  }

  function renderCart() {
    $$('[data-cart-count]').forEach(element => {
      element.textContent = cart.reduce((sum, item) => sum + item.quantity, 0);
    });
    window.dispatchEvent(new Event('nc:cart-updated'));
    $('[data-cart-empty]').hidden = cart.length > 0;
    $('[data-checkout]').hidden = cart.length === 0;
    $('[data-cart-lines]').innerHTML = cart.map(item => {
      const imageUrl = item.thumbnail_url || item.image_url;
      const imageWidth = Number(item.thumbnail_width || 360);
      const imageHeight = Number(item.thumbnail_height || 300);
      return `
      <div class="cart-line">
        <div class="cart-line-image">${imageUrl ? `<img src="${escapeHtml(imageUrl)}" alt="" width="${imageWidth}" height="${imageHeight}" loading="lazy" decoding="async">` : ''}</div>
        <div class="cart-line-info"><b>${escapeHtml(item.name)}</b><span>${money(item.price_uah)}</span>
          <div class="cart-quantity"><button type="button" data-cart-minus="${item.id}">−</button><span>${item.quantity}</span><button type="button" data-cart-plus="${item.id}">+</button><button class="cart-remove" type="button" data-cart-remove="${item.id}">×</button></div>
        </div>
      </div>`;
    }).join('');
    $('[data-cart-total]').textContent = money(cart.reduce((sum, item) => sum + item.price_uah * item.quantity, 0));
  }

  function openCart() { window.ncCartModal.open(); }
  window.addEventListener('nc:cart-edited', () => { cart = JSON.parse(localStorage.getItem(cartKey) || '[]'); renderCart(); renderProducts(); });
  window.addEventListener('nc:checkout', () => { openCheckout(); $('[name="client_first_name"]').focus(); });
  function openCheckout() { location.href = root.dataset.locale === 'ru' ? '/ru/parts/checkout/' : '/parts/checkout/'; }
  function closeCart() {
    $('[data-cart-drawer]').classList.remove('open');
    $('[data-cart-drawer]').setAttribute('aria-hidden', 'true');
    $('[data-overlay]').hidden = true;
    document.body.classList.remove('cart-open');
  }

  document.addEventListener('click', event => {
    const add = event.target.closest('[data-add-cart]');
    if (add) {
      const product = state.products.find(item => item.id === Number(add.dataset.addCart));
      if (product && hasPrice(product) && !cart.some(item => item.id === product.id)) {
        cart.push({ ...product, available: product.quantity, quantity: 1 });
        window.ncAnalytics?.addToCart(product);
      }
      saveCart(); openCart();
    }
    const minus = event.target.closest('[data-cart-minus]');
    if (minus) { const item = cart.find(row => row.id === Number(minus.dataset.cartMinus)); if (item) item.quantity = Math.max(1, item.quantity - 1); saveCart(); }
    const plus = event.target.closest('[data-cart-plus]');
    if (plus) { const item = cart.find(row => row.id === Number(plus.dataset.cartPlus)); if (item) item.quantity = Math.min(item.quantity + 1, item.available || item.quantity + 1); saveCart(); }
    const remove = event.target.closest('[data-cart-remove]');
    if (remove) { cart = cart.filter(row => row.id !== Number(remove.dataset.cartRemove)); saveCart(); }
    if (event.target.closest('[data-open-cart]')) openCart();
    if (event.target.closest('[data-close-cart]') || event.target.matches('[data-overlay]')) closeCart();
    if (event.target.closest('[data-scroll-catalog]')) root.scrollIntoView({ behavior: 'smooth' });
    if (event.target.closest('[data-success-close]')) $('[data-success]').hidden = true;
    if (!event.target.closest('.parts-title-search')) hideSearchSuggestions();
  });

  $('[data-filter-form]').addEventListener('submit', event => {
    event.preventDefault();
    clearTimeout(searchTimer); searchAbort?.abort(); hideSearchSuggestions();
    const data = new FormData(event.currentTarget);
    state.q = String(data.get('q') || '').trim(); state.sort = data.get('sort') || 'newest'; state.page = 1;
    history.replaceState(null, '', paginationUrl(1));
    loadCatalog();
  });
  $('[data-sort]')?.addEventListener('change', event => {
    state.sort = event.currentTarget.value || 'newest';
    state.page = 1;
    history.replaceState(null, '', paginationUrl(1));
    loadCatalog();
  });
  $('[data-more]').addEventListener('click', () => loadCatalog(true));
  $('[data-catalog-retry]')?.addEventListener('click', () => {
    if (!catalogRequest) loadCatalog();
  });

  searchInput.addEventListener('input', () => {
    if (searchInput.value === '') {
      resetSearch();
      return;
    }
    scheduleSearchSuggestions();
  });
  searchInput.addEventListener('focus', scheduleSearchSuggestions);
  searchInput.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      hideSearchSuggestions();
      searchInput.blur();
    }
  });
  searchSuggestions.addEventListener('scroll', () => {
    const nearBottom = searchSuggestions.scrollTop + searchSuggestions.clientHeight >= searchSuggestions.scrollHeight - 100;
    if (searchSuggestions.hidden || !nearBottom || searchSuggestionLoading || searchSuggestionPage >= searchSuggestionLastPage) return;
    if (searchInput.value.trim() !== searchSuggestionQuery) return;
    loadSearchSuggestions(searchSuggestionQuery, searchSuggestionPage + 1, true);
  });

  $$('input[name="delivery_method"]').forEach(input => input.addEventListener('change', () => {
    $('[data-np-fields]').hidden = input.form.delivery_method.value !== 'nova_poshta';
  }));

  async function suggestions(url, params, container, select) {
    const response = await fetch(`${url}?${new URLSearchParams(params)}`, { headers: { Accept: 'application/json' } });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Directory error');
    container.innerHTML = data.map(item => `<button type="button" data-ref="${escapeHtml(item.ref)}" data-description="${escapeHtml(item.description)}">${escapeHtml(item.description)}</button>`).join('');
    $$('button', container).forEach(button => button.addEventListener('click', () => { select(button.dataset.ref, button.dataset.description); container.innerHTML = ''; }));
  }

  const cityInput = $('input[name="nova_poshta_city"]');
  const warehouseInput = $('input[name="nova_poshta_warehouse"]');
  cityInput.addEventListener('input', () => {
    cityInput.form.nova_poshta_city_ref.value = ''; warehouseInput.value = ''; warehouseInput.form.nova_poshta_warehouse_ref.value = ''; warehouseInput.disabled = true;
    clearTimeout(cityTimer); if (cityInput.value.trim().length < 2) return;
    cityTimer = setTimeout(() => suggestions(root.dataset.citiesUrl, { query: cityInput.value.trim() }, $('[data-city-suggestions]'), (ref, description) => {
      cityInput.value = description; cityInput.form.nova_poshta_city_ref.value = ref; warehouseInput.disabled = false; warehouseInput.focus();
    }).catch(() => {}), 300);
  });
  warehouseInput.addEventListener('input', () => {
    warehouseInput.form.nova_poshta_warehouse_ref.value = ''; clearTimeout(warehouseTimer);
    const cityRef = warehouseInput.form.nova_poshta_city_ref.value; if (!cityRef || warehouseInput.value.trim().length < 1) return;
    warehouseTimer = setTimeout(() => suggestions(root.dataset.warehousesUrl, { city_ref: cityRef, query: warehouseInput.value.trim() }, $('[data-warehouse-suggestions]'), (ref, description) => {
      warehouseInput.value = description; warehouseInput.form.nova_poshta_warehouse_ref.value = ref;
    }).catch(() => {}), 300);
  });

  $('[data-order-form]').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget; const errorBox = $('[data-order-error]'); errorBox.hidden = true;
    if (!form.reportValidity()) return;
    if (form.delivery_method.value === 'nova_poshta' && (!form.nova_poshta_city_ref.value || !form.nova_poshta_warehouse_ref.value)) {
      errorBox.textContent = t.required; errorBox.hidden = false; return;
    }
    $('[data-success]').hidden = true;
    const afterHoursNotice = $('[data-success-after-hours]');
    if (afterHoursNotice) afterHoursNotice.hidden = true;
    const submit = $('.checkout-submit', form); submit.disabled = true;
    const data = Object.fromEntries(new FormData(form).entries());
    data.items = cart.map(item => ({ product_id: item.id, quantity: item.quantity }));
    const attribution = window.ncPartsAttribution?.();
    if (attribution) data.attribution = attribution;
    data.request_id = await window.ncLeadRequest?.requestId('parts_order', data) || crypto.randomUUID();
    try {
      const response = await fetch(root.dataset.orderUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content }, body: JSON.stringify(data) });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || t.orderError);
      window.ncLeadRequest?.complete('parts_order', { ok: true });
      window.ncAnalytics?.lead('parts_order', { request_id: data.request_id, crm_saved: true });
      cart = []; saveCart(); form.reset(); closeCart();
      if (afterHoursNotice) afterHoursNotice.hidden = result.after_hours !== true;
      $('[data-success-text]').textContent = t.success.replace(':number', result.number); $('[data-success]').hidden = false;
    } catch (error) { errorBox.textContent = error.message || t.orderError; errorBox.hidden = false; }
    finally { submit.disabled = false; }
  });

  cart = cart.filter(item => item && Number.isInteger(item.id));
  $('[data-filter-form] input[name="q"]').value = state.q;
  if ($(`[data-sort] option[value="${CSS.escape(state.sort)}"]`)) {
    $('[data-sort]').value = state.sort;
  }
  renderCart();
  if (window.initialPartsCatalog) applyCatalog(window.initialPartsCatalog);
  else loadCatalog();
  if (location.hash === '#cart') openCart();
  if (initialParams.get('checkout') === 'open') openCheckout();
});
