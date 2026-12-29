// Reading guide and working tools for the policy pages.
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

/* ---------- the bulb slides down its cord as you read ---------- */
function guide() {
  const body = $('.policy-text');
  const nav = $('.policy-guide');
  if (!body || !nav) return;
  const links = $$('a', nav);
  const heads = links.map((a) => document.getElementById(decodeURIComponent(a.hash.slice(1))));
  const update = () => {
    const line = innerHeight * 0.36;
    let current = 0;
    heads.forEach((h, i) => { if (h.getBoundingClientRect().top <= line) current = i; });
    if (scrollY + innerHeight >= document.documentElement.scrollHeight - 4) current = links.length - 1;
    links.forEach((a, i) => { a.classList.toggle('is-read', i <= current); if (i === current) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
    heads.forEach((h, i) => h.closest('section').classList.toggle('is-lit', i === current));
    const li = links[current].parentElement;
    nav.style.setProperty('--at', `${li.offsetTop + li.offsetHeight / 2}px`);
  };
  addEventListener('scroll', update, { passive: true });
  addEventListener('resize', update);
  update();
}

/* ---------- delivery dates ---------- */
const plus = (date, days) => {
  const d = new Date(date);
  while (days > 0) { d.setDate(d.getDate() + 1); if (d.getDay() % 6) days -= 1; }
  return d;
};
function delivery() {
  const tool = $('.tool-delivery');
  if (!tool) return;
  const regions = JSON.parse(tool.dataset.regions);
  const day = (d) => d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
  const out = (n, v) => { $(`[data-out="${n}"]`, tool).textContent = v; };
  const range = (a, b) => (day(a) === day(b) ? day(a) : `${day(a)} to ${day(b)}`);
  const show = () => {
    const r = regions[$('#d-region').value];
    const own = $('#d-colour').value === 'stock';
    const today = new Date();
    const first = own ? plus(today, 1) : plus(today, 20);
    const last = own ? plus(today, 3) : plus(today, 30);
    out('today', day(today));
    out('leaves', range(first, last));
    out('arrives', range(plus(first, r.days[0]), plus(last, r.days[1])));
    out('cost', r.free ? `Delivery costs €${r.cost}. It is free when you spend €${r.free} or more.` : `Delivery costs €${r.cost}.`);
  };
  tool.addEventListener('change', show);
  show();
}

/* ---------- what we know about you ---------- */
function known() {
  const tool = $('.tool-data');
  if (!tool) return;
  const buttons = $$('[data-show]', tool);
  const show = (id) => {
    buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.show === id)));
    $$('tbody tr', tool).forEach((tr) => tr.classList.toggle('is-off', !tr.dataset.when.split(' ').includes(id)));
  };
  buttons.forEach((b) => b.addEventListener('click', () => show(b.dataset.show)));
  show('browse');
}

/* ---------- the cookie jar ---------- */
const EXPLAIN = [
  [/^ostra-light$/, 'Light', 'Remembers whether you left the light on.'],
  [/^(ostra-country|oc_country)$/, 'Country', 'Remembers which country you chose.'],
  [/^ostra-cart$|^woocommerce_items_in_cart$/, 'Cart', 'Keeps your lamps in your cart.'],
  [/^woocommerce_cart_hash$|^wc_cart_(hash|created)/, 'Cart changes', 'Notices when your cart changes.'],
  [/^(wc_fragments|storeApi|wc-blocks|WOOCOMMERCE_CHECKOUT)/i, 'Cart copy', 'Helps the cart and checkout load faster.'],
  [/^(wp-settings|wordpress_|WP_|wp_|wp-)/i, 'Sign-in', 'For people who log in.'],
];function jar() {
  const list = $('.jar');
  if (!list) return;
  const about = (name) => EXPLAIN.find(([r]) => r.test(name)) || [null, name, 'Not set by Ostra.'];
  const draw = () => {
    const found = [];
    document.cookie.split('; ').filter(Boolean).forEach((c) => { const name = c.split('=')[0]; found.push({ name, kind: 'cookie', drop: () => { document.cookie = `${name}=; path=/; max-age=0`; } }); });
    try {
      [localStorage, sessionStorage].forEach((store) => Object.keys(store).forEach((name) => found.push({ name, kind: 'saved setting', drop: () => store.removeItem(name) })));
    } catch { /* storage is blocked */ }
    if (!found.length) {
      list.innerHTML = '<li class="jar-empty">Empty. Pull the light cord or put a lamp in your cart, then look again.</li>';
      return;
    }
    list.replaceChildren(...found.map((f) => {
      const li = document.createElement('li');
      const name = Object.assign(document.createElement('code'), { textContent: about(f.name)[1] });
      const why = Object.assign(document.createElement('span'), { textContent: `${about(f.name)[2]} (${f.kind})` });
      const button = Object.assign(document.createElement('button'), { type: 'button', textContent: 'Remove' });
      button.setAttribute('aria-label', `Remove ${about(f.name)[1]}`);
      button.onclick = () => { f.drop(); draw(); };
      li.append(name, why, button);
      return li;
    }));
  };
  draw();
  addEventListener('ostra-light', draw);
}

export function startPolicy() { guide(); delivery(); known(); jar(); }