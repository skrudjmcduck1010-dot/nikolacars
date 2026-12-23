window.ncBindPartsOrder = ({ root, t, readCart, clearCart, onReset, requireItems }) => {
  const $ = (selector, context = document) => context.querySelector(selector);
  const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const city = { list: $('[data-city-suggestions]') };
  const warehouse = { list: $('[data-warehouse-suggestions]') };

  function cancel(field) {
    clearTimeout(field.timer);
    field.controller?.abort();
    field.list.replaceChildren();
  }

  async function suggestions(url, params, container, select, signal) {
    const response = await fetch(`${url}?${new URLSearchParams(params)}`, { signal, headers: { Accept: 'application/json' } });
    const data = await response.json();
    if (signal.aborted) return;
    if (!response.ok) throw new Error(data.message || 'Directory error');
    container.innerHTML = data.map(item => `<button type="button" data-ref="${escapeHtml(item.ref)}" data-description="${escapeHtml(item.description)}">${escapeHtml(item.description)}</button>`).join('');
    $$('button', container).forEach(button => button.addEventListener('click', () => {
      if (signal.aborted || !container.contains(button)) return;
      select(button.dataset.ref, button.dataset.description);
      container.replaceChildren();
    }));
  }

  function lookup(field, url, params, select) {
    field.controller = new AbortController();
    const { signal } = field.controller;
    field.timer = setTimeout(() => suggestions(url, params, field.list, select, signal).catch(() => {}), 300);
  }

  const cityInput = $('input[name="nova_poshta_city"]');
  const warehouseInput = $('input[name="nova_poshta_warehouse"]');
  function resetLocation() {
    cancel(city);
    cancel(warehouse);
    cityInput.form.nova_poshta_city_ref.value = '';
    warehouseInput.value = '';
    warehouseInput.form.nova_poshta_warehouse_ref.value = '';
    warehouseInput.disabled = true;
  }
  cityInput.form.addEventListener('reset', resetLocation);
  cityInput.addEventListener('input', () => {
    resetLocation();
    const query = cityInput.value.trim();
    if (query.length < 2) return;
    lookup(city, root.dataset.citiesUrl, { query }, (ref, description) => {
      cityInput.value = description; cityInput.form.nova_poshta_city_ref.value = ref; warehouseInput.disabled = false; warehouseInput.focus();
    });
  });
  warehouseInput.addEventListener('input', () => {
    cancel(warehouse);
    warehouseInput.form.nova_poshta_warehouse_ref.value = '';
    const cityRef = warehouseInput.form.nova_poshta_city_ref.value; if (!cityRef || warehouseInput.value.trim().length < 1) return;
    lookup(warehouse, root.dataset.warehousesUrl, { city_ref: cityRef, query: warehouseInput.value.trim() }, (ref, description) => {
      if (warehouseInput.form.nova_poshta_city_ref.value !== cityRef) return;
      warehouseInput.value = description; warehouseInput.form.nova_poshta_warehouse_ref.value = ref;
    });
  });

  $('[data-order-form]').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget; const errorBox = $('[data-order-error]'); errorBox.hidden = true;
    const cart = readCart();
    if ((requireItems && !cart.length) || !form.reportValidity()) return;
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
    try {
      data.request_id = await window.ncLeadRequest?.requestId('parts_order', data) || crypto.randomUUID();
      const response = await fetch(root.dataset.orderUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content }, body: JSON.stringify(data) });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || t.orderError);
      window.ncLeadRequest?.complete('parts_order', { ok: true });
      window.ncAnalytics?.lead('parts_order', { request_id: data.request_id, crm_saved: true });
      clearCart();
      form.reset();
      onReset?.();
      if (afterHoursNotice) afterHoursNotice.hidden = result.after_hours !== true;
      $('[data-success-text]').textContent = t.success.replace(':number', result.number); $('[data-success]').hidden = false;
      const empty = $('[data-page-empty]');
      if (empty) empty.hidden = true;
    } catch (error) { errorBox.textContent = error.message || t.orderError; errorBox.hidden = false; }
    finally { submit.disabled = false; }
  });
};
