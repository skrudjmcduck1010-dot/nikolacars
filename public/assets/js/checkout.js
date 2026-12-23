document.addEventListener('DOMContentLoaded', () => {
  const root = document.getElementById('partsCheckout');
  if (!root) return;
  const t = window.checkoutI18n;
  const $ = (selector, context = document) => context.querySelector(selector);
  const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
  const { read: readCart } = window.ncCartStorage;
  let cart = readCart();
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const money = value => new Intl.NumberFormat(root.dataset.locale === 'ru' ? 'ru-UA' : 'uk-UA', { maximumFractionDigits: 0 }).format(value) + ' грн';
  const render = () => {
    $('[data-page-checkout]').hidden = !cart.length;
    $('[data-page-empty]').hidden = cart.length > 0;
    $('[data-checkout-items]').innerHTML = cart.map(item => `<div class="checkout-page-item"><img src="${escapeHtml(item.thumbnail_url || item.image_url || '')}" alt=""><div>${escapeHtml(item.name)}<small>${item.quantity} × ${money(item.price_uah)}</small></div><strong>${money(item.quantity * item.price_uah)}</strong></div>`).join('');
    $('[data-checkout-total]').textContent = money(cart.reduce((sum,item) => sum + item.quantity * item.price_uah, 0));
    $$('[data-cart-count]').forEach(el => { el.textContent = cart.reduce((sum,item) => sum + item.quantity, 0); });
  };
  const saveCart = () => { window.ncCartStorage.write(cart); render(); window.dispatchEvent(new Event('nc:cart-updated')); };
  window.addEventListener('nc:cart-edited', () => { cart = readCart(); render(); });
  window.addEventListener('storage', () => { cart = readCart(); render(); });
  $('[data-edit-basket]').addEventListener('click', () => window.ncCartModal.open());
  $('[data-open-cart]')?.addEventListener('click', () => window.ncCartModal.open());
  $$('input[name="delivery_method"]').forEach(input => input.addEventListener('change', () => {
    $('[data-np-fields]').hidden = input.form.delivery_method.value !== 'nova_poshta';
  }));

  window.ncBindPartsOrder({
    root, t,
    readCart: () => cart,
    clearCart: () => { cart = []; saveCart(); },
    requireItems: true,
  });


  render();
});
