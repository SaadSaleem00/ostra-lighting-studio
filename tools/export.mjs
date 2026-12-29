// Makes the web copy: reads every page of the local WordPress site and saves it as plain files.
// The arguments are the local address, the folder of the WordPress site, and the public address.
import fs from 'node:fs';
import path from 'node:path';

const [from, site, live = ''] = process.argv.slice(2);
const here = path.dirname(new URL(import.meta.url).pathname.replace(/^\/(\w:)/, '$1'));
const out = path.join(here, '..', 'web');
const files = new Set();
const get = async (url) => { const r = await fetch(from + url); return [await r.text(), r.status]; };
const save = (file, text) => { const to = path.join(out, file); fs.mkdirSync(path.dirname(to), { recursive: true }); fs.writeFileSync(to, text); };

fs.rmSync(out, { recursive: true, force: true });

const field = (id, label, more = '', wide = '') => `<label class="pay-field${wide}" for="p-${id}">${label}<input id="p-${id}" name="${id}" required maxlength="120" ${more}></label>`;
const checkoutPage = `<div class="wrap pay-page"><h1>Checkout</h1>
<div class="pay-empty" hidden><p>Your cart is empty.</p><a class="button" href="/collection/">Walk through the collection</a></div>
<div class="pay" hidden><form class="pay-form">
<fieldset><legend>Contact</legend>${field('email', 'Email', 'type="email" autocomplete="email"', ' is-wide')}</fieldset>
<fieldset><legend>Delivery address</legend>
${field('first', 'First name', 'autocomplete="given-name"')}${field('last', 'Last name', 'autocomplete="family-name"')}
${field('address', 'Address', 'autocomplete="street-address"', ' is-wide')}
${field('city', 'Town or city', 'autocomplete="address-level2"')}${field('postcode', 'Postcode', 'autocomplete="postal-code" pattern=".*[0-9A-Za-z].*[0-9A-Za-z].*" title="Your postcode"')}
${field('country', 'Country', 'autocomplete="country-name"', ' is-wide')}</fieldset>
<fieldset class="pay-regions"><legend>Delivery</legend>
<label><input type="radio" name="region" value="eu" checked> European Union, 2 to 4 days</label>
<label><input type="radio" name="region" value="uk"> United Kingdom, 4 to 6 days</label>
<label><input type="radio" name="region" value="world"> Everywhere else, 7 to 12 days</label></fieldset>
<fieldset><legend>Payment</legend><p class="pay-how"><strong>Payment link by email.</strong> We check your lamp first, then email you a secure payment link. Nothing is charged today.</p></fieldset>
<button class="button" type="submit">Place order</button><p class="pay-small">By ordering you agree to our <a href="/terms/">terms</a> and <a href="/privacy-policy/">privacy policy</a>.</p></form>
<div class="pay-sum"><h2>Your lamps</h2><ul class="pay-lines"></ul><p><span>Delivery</span><strong class="pay-delivery"></strong></p><p class="pay-big"><span>Total</span><strong class="pay-total"></strong></p></div></div>
<div class="pay-done" tabindex="-1" hidden><h2>Thank you, <span class="pay-name"></span>. The lights are on.</h2><p>Order <strong class="pay-number"></strong>, <strong class="pay-paid"></strong> in total. We check your lamp first. Your payment link comes by email within two working days.</p><a class="button" href="/collection/">Back to the lamps</a></div></div>`;
const payStyle = `<style>.pay-page{padding-block:9rem 5rem}.pay-page [hidden]{display:none!important}.pay{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:clamp(2rem,5vw,5rem);margin-top:2rem;align-items:start}.pay-form fieldset{border:0;padding:0;margin:0 0 2.2rem;min-width:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.pay-form legend{font:600 1.5rem/1.2 var(--display);margin-bottom:.8rem;padding:0}.pay-field{display:grid;gap:.35rem;font-weight:600}.is-wide,.pay-regions label,.pay-how{grid-column:1/-1}.pay-field input{width:100%;min-width:0;height:3.1rem;padding:0 .9rem;border:1.5px solid currentColor;border-radius:.6rem;background:#fff;color:#16201f;font:inherit;font-weight:400}.pay-field input:focus-visible{outline:3px solid #e2492f;outline-offset:2px}.pay-regions{gap:0!important}.pay-regions label{display:flex;gap:.7rem;align-items:center;padding:.6rem 0;cursor:pointer}.pay-regions input{flex:none;width:1.2rem;height:1.2rem;accent-color:#e2492f}.pay-how{margin:0;padding:1.1rem 1.2rem;border-radius:.8rem;background:rgb(22 32 31/.07)}.pay-small{font-size:.95rem;margin-top:1rem}.pay-sum{padding:1.6rem;border-radius:1rem;background:rgb(22 32 31/.07)}.pay-sum h2{margin-top:0;font-size:1.5rem}.pay-done{outline:0;margin-top:1.5rem}.pay-done h2{margin:0 0 .8rem}.pay-done p{max-width:36rem;margin:0 0 1.6rem}.pay-lines{list-style:none;padding:0;margin:1rem 0}.pay-lines li{display:grid;grid-template-columns:64px minmax(0,1fr) auto;gap:1rem;align-items:center;padding:.6rem 0}.pay-lines img{border-radius:.6rem}.pay-sum p{display:flex;justify-content:space-between;margin:.5rem 0}.pay-big{font-size:1.35rem}@media(max-width:799px){.pay-page{padding-block:7rem 4rem}.pay{grid-template-columns:minmax(0,1fr)}.pay-sum{order:-1}}</style>`;
function clean(html, page) {
  // The shop's own scripts and WordPress service links have no server to talk to here.
  html = html.replace(/<script\b([^>]*)>[\s\S]*?<\/script>\s*/g, (all, a) => (/ostra-js-module|script-module-data-ostra|write-lamps|ld\+json/.test(a) || all.includes('ostra-light') ? all : ''));
  html = html.replace(/<link\b[^>]*(?:rel=["'](?:alternate|EditURI|shortlink|https:\/\/api\.w\.org\/|modulepreload)["'])[^>]*>\s*/g, '');
  html = html.replace(/<meta name=["']generator["'][^>]*>\s*/g, '').replace(/<input[^>]*name=["'](?:ostra_nonce|_wp_http_referer|action|woocommerce-[^"']*)["'][^>]*>/g, '');
  html = html.replace(/<form class="search-form"[\s\S]*?<\/form>/g, '').replace(/action="[^"]*admin-post\.php"/g, 'action="/contact/"');
  html = html.replace(/"nonce":"[^"]*"/g, '"nonce":""');
  if (page === '/checkout/') html = html.replace(/<main id="main">[\s\S]*<\/main>/, () => `<main id="main">${checkoutPage}</main>`).replace('</head>', `${payStyle}</head>`);
  // Customer accounts need the server, so the live address leaves them out.
  html = html.replace(/<a class="account-link"[\s\S]*?<\/a>/g, '').replace(/<a href="[^"]*\/account\/"><strong>Where is my order\?[\s\S]*?<\/a>/g, '').replace(/ If you made an account, you can[\s\S]*?<\/a>\./g, '').replace(/<h2[^>]*>Your account<\/h2>\s*(?:<p>[\s\S]*?<\/p>\s*){2}/g, '');
  const base = from.replace(/\//g, '\\/');
  html = html.replace(/(<link rel="canonical" href="|<meta property="og:image" content=")[^"]*/g, (all, a) => a + (live + all.slice(a.length).replace(from, '')));
  html = html.replace(/<script type="application\/ld\+json">[\s\S]*?<\/script>/g, (all) => all.replaceAll(from, live).replaceAll(base, live.replace(/\//g, '\\/')));
  html = html.replaceAll(from, '').replaceAll(base, '').replaceAll(encodeURIComponent(from), '');
  html = html.replace(/href=""/g, 'href="/"').replace(/<head>/, '<head>\n<script src="/shop.js"></script>');
  for (const m of html.matchAll(/\/wp-(?:content|includes)\/[^"'\s)<>?&\\]+/g)) files.add(m[0]);
  return html;
}

// Follow every link inside the site, starting at the front page.
const lamps = ['fungo', 'piatto', 'perla', 'gancio', 'pila', 'campana'];
const queue = ['/', '/cart/', '/checkout/'];
const seen = new Set(queue);
const pages = [];
while (queue.length) {
  const batch = queue.splice(0, 4);
  for (const [url, [raw, status]] of await Promise.all(batch.map(async (u) => [u, await get(u)]))) {
    if (status !== 200) { console.log('skipped', status, url); continue; }
    for (const m of raw.matchAll(/href=["']([^"'#?]+)[^"']*["']/g)) {
      const to = m[1].startsWith(from) ? m[1].slice(from.length) : m[1].startsWith('/') && !m[1].startsWith('//') ? m[1] : '';
      if (/^\/(?!wp-)[\w/-]*\/$/.test(to) && !/feed|author|lost-password|^\/account/.test(to) && !seen.has(to)) { seen.add(to); queue.push(to); }
    }
    if (url === '/cart/') continue;
    save(`${url}index.html`, clean(raw, url));
    pages.push(url);
  }
}
for (const lamp of lamps) save(`contact/sent/${lamp}/index.html`, clean((await get(`/contact/?sent=yes&about=${lamp}`))[0], `/contact/sent/${lamp}/`));
save('cart/index.html', fs.readFileSync(path.join(out, 'checkout/index.html'), 'utf8'));
save('404.html', clean((await get('/no-such-page-here/'))[0], '/404'));

// Every colour of every lamp, exactly as the real shop describes it in the cart.
const api = `${from}/wp-json/wc/store/v1`;
const colours = await (await fetch(`${api}/products?type=variation&per_page=100`)).json();
const stock = {};
let token = '';
let nonce = '';
for (const { id } of colours) {
  const first = await fetch(`${api}/cart`, { headers: token ? { 'Cart-Token': token } : {} });
  token = first.headers.get('Cart-Token');
  nonce = first.headers.get('Nonce');
  await first.text();
  const cart = await (await fetch(`${api}/cart/add-item`, { method: 'POST', headers: { 'Content-Type': 'application/json', Nonce: nonce, 'Cart-Token': token }, body: JSON.stringify({ id, quantity: 1 }) })).json();
  const item = cart.items?.find((i) => i.id === id);
  if (!item) { console.log('no cart data for', id, cart.message); continue; }
  const { currency_code, currency_minor_unit, currency_prefix, currency_suffix } = item.totals;
  const local = (u) => { const p = new URL(u).pathname; if (p.startsWith('/wp-')) files.add(p); return p; };
  stock[id] = { name: item.name, price: Number(item.prices.price), permalink: local(item.permalink), variation: item.variation, quantity_limits: { maximum: 99 }, images: item.images.slice(0, 1).map((i) => ({ thumbnail: local(i.thumbnail) })), totals: { currency_code, currency_minor_unit, currency_prefix, currency_suffix } };
}
save('lamps.json', JSON.stringify(stock));
// Today's exchange rates, saved once, so the web copy asks no other website for anything.
const { rates } = await (await fetch('https://open.er-api.com/v6/latest/EUR')).json();
save('rates.json', JSON.stringify(Object.fromEntries(['GBP', 'USD', 'AUD', 'SEK', 'PKR'].map((c) => [c, rates[c]]))));
fs.copyFileSync(path.join(here, 'shop.js'), path.join(out, 'shop.js'));

for (const dir of ['js', 'fonts', 'img']) for (const f of fs.readdirSync(path.join(site, 'wp-content/themes/ostra/assets', dir))) files.add(`/wp-content/themes/ostra/assets/${dir}/${f}`);
let missing = 0;
for (const f of files) {
  const source = path.join(site, decodeURIComponent(f));
  if (!fs.existsSync(source) || !fs.statSync(source).isFile()) { missing++; console.log('missing', f); continue; }
  const to = path.join(out, f);
  fs.mkdirSync(path.dirname(to), { recursive: true });
  fs.copyFileSync(source, to);
}
console.log(pages.length, 'pages,', Object.keys(stock).length, 'lamp colours,', files.size - missing, 'files');