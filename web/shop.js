// The live address has no server behind it, so this keeps the cart in the browser.
(() => {
  const KEY = 'ostra-cart';
  try { ['ostra-demo-cart', 'ostra-demo-country'].forEach((old) => localStorage.removeItem(old)); } catch { /* private window */ } // Names from an older version.
  const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch { return {}; } };
  const write = (cart) => { try { localStorage.setItem(KEY, JSON.stringify(cart)); } catch { /* private window */ } };
  let list;
  const products = () => (list ??= realFetch('/lamps.json').then((r) => r.json()));
  const realFetch = window.fetch.bind(window);

  // The WordPress version asks the server for prices in the chosen currency. Here the saved rates do that job.
  const SIGNS = { EU: ['EUR', '€'], GB: ['GBP', '£'], US: ['USD', '$'], AU: ['AUD', '$'], SE: ['SEK', 'kr '], PK: ['PKR', '₨ '] };
  let land = 'EU';
  try { land = SIGNS[localStorage.getItem('ostra-country')] ? localStorage.getItem('ostra-country') : 'EU'; } catch { /* private window */ }
  const [code, sign] = SIGNS[land];
  let rate = 1;
  const rates = land === 'EU' ? Promise.resolve() : realFetch('/rates.json').then((r) => r.json()).then((r) => { rate = r[code] || 1; });
  const turn = (n) => Math.round(n * rate);
  const tag = (n) => `${sign}${n.toLocaleString('en')}`;

  async function view() {
    const all = structuredClone(await products());
    await rates;
    for (const p of Object.values(all)) { p.price = turn(p.price); Object.assign(p.totals, { currency_code: code, currency_prefix: sign }); }
    const items = Object.entries(read()).filter(([id]) => all[id]).map(([id, quantity]) => {
      const p = all[id];
      return { ...p, key: id, id: Number(id), quantity, totals: { ...p.totals, line_total: String(p.price * quantity) } };
    });
    const total = items.reduce((sum, i) => sum + i.price * i.quantity, 0);
    const money = Object.values(all)[0].totals;
    return { items, items_count: items.reduce((n, i) => n + i.quantity, 0), totals: { ...money, total_items: String(total) } };
  }
  const answer = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

  window.fetch = async (url, options = {}) => {
    const path = String(url).split('/wc/store/v1')[1];
    if (!path) return realFetch(url, options);
    const all = await products();
    const sent = options.body ? JSON.parse(options.body) : {};
    const cart = read();
    const amount = Math.floor(Number(sent.quantity));
    if (path.startsWith('/cart/add-item')) {
      if (!all[sent.id] || !(amount > 0)) return answer({ message: 'This lamp could not be added.' }, 400);
      cart[sent.id] = Math.min(99, (cart[sent.id] || 0) + amount);
    } else if (path.startsWith('/cart/update-item') && cart[sent.key] && amount > 0) cart[sent.key] = Math.min(99, amount);
    else if (path.startsWith('/cart/remove-item')) delete cart[sent.key];
    write(cart);
    return answer(await view());
  };

  const money = tag;
  const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids); return n; };

  async function checkout(form) {
    const show = (name, value) => { document.querySelector(`.pay-${name}`).textContent = value; };
    await rates;
    const regions = { eu: [turn(12), turn(400)], uk: [turn(18), turn(400)], world: [turn(35), Infinity] };
    form.elements.region.value = { EU: 'eu', SE: 'eu', GB: 'uk' }[land] || 'world';
    let goods = 0;
    let total = 0;
    const sum = () => {
      const [cost, free] = regions[form.elements.region.value];
      const delivery = goods >= free ? 0 : cost;
      total = goods + delivery;
      show('delivery', delivery ? money(delivery) : 'Free');
      show('total', money(total));
    };
    const draw = async () => {
      const cart = await view();
      goods = Number(cart.totals.total_items);
      document.querySelector('.pay').hidden = !cart.items_count;
      document.querySelector('.pay-empty').hidden = !!cart.items_count;
      document.querySelector('.pay-lines').replaceChildren(...cart.items.map((i) => el('li', {}, el('img', { src: i.images[0]?.thumbnail || '', alt: '', width: 64, height: 64 }), el('span', { textContent: `${i.name}, ${i.variation.map((v) => v.value).join(', ')}, ${i.quantity} ×` }), el('strong', { textContent: money(i.price * i.quantity) }))));
      sum();
    };
    await draw();
    document.querySelector('dialog.cart-drawer, .cart-drawer')?.addEventListener('close', () => { if (document.querySelector('.pay-done').hidden) draw(); });
    form.addEventListener('change', sum);
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      show('name', form.elements.first.value.trim());
      show('number', String(Date.now()).slice(-6));
      show('paid', money(total));
      write({});
      document.querySelectorAll('.cart-count').forEach((n) => { n.hidden = true; });
      document.querySelector('.pay').hidden = true;
      const done = document.querySelector('.pay-done');
      done.hidden = false;
      done.focus();
      scrollTo({ top: 0 });
    });
  }
  function contact(form) {
    const ask = new URLSearchParams(location.search);
    const topic = form.querySelector(`[name=c_topic][value="${CSS.escape(ask.get('topic') || '')}"]`);
    if (topic) topic.checked = true;
    const shade = /^(\d{1,2})x(\d{1,2})x(\d{1,2})$/.exec(ask.get('shade') || '');
    if (shade) {
      form.querySelector('[name=c_topic][value=other]').checked = true;
      form.elements.c_message.value = `I drew a shade in the studio: ${shade[1]} cm wide, ${shade[2]} cm high, ending ${shade[3]} cm below the bulb.\n\nIt is for `;
    }
    const lamp = form.elements.c_lamp;
    if ([...lamp.options].some((o) => o.value && o.value === ask.get('about'))) {
      lamp.value = ask.get('about');
      // The lamp beside the letter is ready a moment later.
      const room = document.querySelector('.write-room');
      const tell = () => lamp.dispatchEvent(new Event('change', { bubbles: true }));
      if (room.matches('.is-live, .no-3d')) tell();
      else new MutationObserver((_, o) => { if (room.matches('.is-live, .no-3d')) { o.disconnect(); setTimeout(tell, 50); } }).observe(room, { attributes: true });
    }
    form.addEventListener('submit', (e) => { e.preventDefault(); location.href = `/contact/sent/${lamp.value || 'gancio'}/`; });
  }

  async function currency() {
    const pick = document.querySelector('.oc-pick select');
    if (!pick) return;
    pick.value = land;
    document.querySelector('.oc-now').textContent = code;
    pick.addEventListener('change', () => { try { localStorage.setItem('ostra-country', pick.value); } catch { /* private window */ } location.reload(); });
    if (land === 'EU' || document.body.classList.contains('has-band')) return; // The policy pages quote euros.
    await rates;
    const change = (node) => {
      if (node.nodeType === 3) { if (/€\s?\d/.test(node.data)) node.data = node.data.replace(/€\s?(\d[\d,]*)/g, (_, n) => tag(turn(Number(n.replace(/,/g, ''))))); return; }
      if (!/^(SCRIPT|STYLE|TEXTAREA)$/.test(node.nodeName)) node.childNodes.forEach(change);
    };
    change(document.body);
    new MutationObserver((all) => all.forEach((m) => (m.type === 'characterData' ? change(m.target) : m.addedNodes.forEach(change)))).observe(document.body, { subtree: true, childList: true, characterData: true });
  }

  document.addEventListener('DOMContentLoaded', () => {
    currency();
    const count = Object.values(read()).reduce((a, b) => a + b, 0);
    document.querySelectorAll('.cart-count').forEach((n) => { n.textContent = count; n.hidden = !count; });
    const pay = document.querySelector('.pay-form');
    if (pay) checkout(pay);
    const letter = document.querySelector('.letter');
    if (letter) contact(letter);
  });
})();