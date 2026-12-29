// Slide-out cart, using WooCommerce's Store API.
const data = JSON.parse(document.getElementById('wp-script-module-data-ostra')?.textContent || '{}');
const drawer = document.querySelector('.cart-drawer');
const list = document.querySelector('.cart-lines');
const status = document.querySelector('.cart-status');
let nonce = data.nonce;

async function api(path, body) {
  const response = await fetch(data.api + path, {
    method: body ? 'POST' : 'GET',
    credentials: 'same-origin',
    headers: { Nonce: nonce, ...(body && { 'Content-Type': 'application/json' }) },
    body: body && JSON.stringify(body),
  });
  nonce = response.headers.get('Nonce') || nonce;
  const json = await response.json();
  if (!response.ok) throw new Error(json.message || 'The cart did not answer. Reload the page and try again.');
  return json;
}

const text = (html) => { const el = document.createElement('textarea'); el.innerHTML = html; return el.value; };
const money = (value, t) => {
  const n = Number(value) / 10 ** t.currency_minor_unit;
  return `${text(t.currency_prefix)}${n.toLocaleString('en', { minimumFractionDigits: t.currency_minor_unit })}${text(t.currency_suffix)}`;
};
const el = (tag, props = {}, ...children) => { const n = Object.assign(document.createElement(tag), props); n.append(...children); return n; };

function draw(cart) {
  document.querySelectorAll('.cart-count').forEach((n) => { n.textContent = cart.items_count; n.hidden = !cart.items_count; });
  drawer.classList.toggle('is-empty', !cart.items_count);
  list.replaceChildren(...cart.items.map((item) => {
    const colour = item.variation.map((v) => text(v.value)).join(', ');
    const name = text(item.name);
    const change = (quantity) => run(() => (quantity ? api('/cart/update-item', { key: item.key, quantity }) : api('/cart/remove-item', { key: item.key })), quantity ? `${name}: ${quantity}` : `${name} removed`);
    const less = el('button', { type: 'button', textContent: '−', ariaLabel: `One ${name} less` });
    const more = el('button', { type: 'button', textContent: '+', ariaLabel: `One ${name} more`, disabled: item.quantity >= item.quantity_limits.maximum });
    const gone = el('button', { type: 'button', className: 'cart-remove', textContent: 'Remove', ariaLabel: `Remove ${name}` });
    // Fast clicks are counted first and sent together, so none get lost.
    const shown = el('span', { textContent: item.quantity });
    let want = item.quantity;
    let wait;
    const step = (by) => {
      want = Math.max(0, Math.min(item.quantity_limits.maximum, want + by));
      shown.textContent = want;
      clearTimeout(wait);
      wait = setTimeout(() => change(want), 250);
    };
    less.onclick = () => step(-1);
    more.onclick = () => step(1);
    gone.onclick = () => change(0);
    return el('li', {},
      el('img', { src: item.images[0]?.thumbnail || '', alt: '', width: 96, height: 96 }),
      el('div', {}, el('a', { href: item.permalink, textContent: name }), el('span', { className: 'cart-colour', textContent: colour }),
        el('div', { className: 'cart-qty' }, less, shown, more, gone)),
      el('strong', { textContent: money(item.totals.line_total, item.totals) }));
  }));
  document.querySelector('.cart-total').textContent = money(cart.totals.total_items, cart.totals);
}

async function run(task, message) {
  drawer.setAttribute('aria-busy', 'true');
  try {
    draw(await task());
    status.textContent = message || '';
    return true;
  } catch (error) {
    status.textContent = text(error.message);
    return false;
  } finally {
    drawer.removeAttribute('aria-busy');
  }
}

export function startCart() {
  if (!drawer || !data.api) return;
  const open = () => { if (!drawer.open) drawer.showModal(); };
  document.querySelectorAll('.cart-open').forEach((b) => b.addEventListener('click', (e) => {
    e.preventDefault();
    open();
    run(() => api('/cart'));
  }));
  drawer.addEventListener('click', (e) => { if (e.target === drawer || e.target.closest('.cart-close')) drawer.close(); });
  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('.buy');
    if (!form) return;
    e.preventDefault();
    const button = form.querySelector('[type=submit]');
    button.disabled = true;
    const chosen = new FormData(form);
    await run(() => api('/cart/add-item', { id: Number(chosen.get('add-to-cart')), quantity: Number(chosen.get('quantity') || 1) }), 'Added to your cart');
    button.disabled = false;
    open();
  });
  // Buying takes the browser's back button into account: always show the true count.
  addEventListener('pageshow', (e) => { if (e.persisted) run(() => api('/cart')); });
}