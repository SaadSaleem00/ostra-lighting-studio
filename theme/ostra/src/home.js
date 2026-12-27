// The home page. One 3D scene stands still behind everything, and the sections slide over it.
import gsap from 'gsap';

const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const read = (el) => ({ shape: el.dataset.shape, shade: el.dataset.shade, wall: el.dataset.wall });

/** Resolves once the page is loaded and nobody has scrolled for a moment. Heavy work waits for this, so it never causes a jolt. */
function quiet() {
  return new Promise((done) => {
    let timer;
    const again = () => { clearTimeout(timer); timer = setTimeout(end, 280); };
    const end = () => { removeEventListener('scroll', again); (window.requestIdleCallback || setTimeout)(done, { timeout: 600 }); };
    const begin = () => { addEventListener('scroll', again, { passive: true }); again(); };
    if (document.readyState === 'complete') begin(); else addEventListener('load', begin, { once: true });
  });
}

/* ---------- the 3D lamp behind the page ---------- */
async function backdrop({ stages, isOn, reduced }) {
  const box = $('.backdrop');
  const canvas = $('#home-canvas');
  const [next, made] = [$('.family'), $('.made')];
  if (!box || !canvas) return;
  const taken = { shape: 'fungo', shade: made.dataset.shade, wall: made.dataset.wall };
  let lamp = read(canvas);
  let mode = 'hero';
  let stage = null;
  let burst = 0;
  let goal = 0;
  const poster = $('.stage-poster', box);
  const wide = (w, h) => w / h > 1;
  // A hanging lamp's cord passes between two menu words, never through one.
  const gap = (w) => {
    const links = $$('.site-nav a').map((a) => a.getBoundingClientRect());
    const [a, c] = links.slice(-2);
    return a?.width && c.left > a.right ? (a.right + c.left) / 2 / w - 0.5 : 0.23;
  };

  const picks = $$('.hero-pick');
  picks.forEach((pick) => pick.addEventListener('click', () => {
    if (pick.getAttribute('aria-pressed') === 'true') return;
    picks.forEach((p) => p.setAttribute('aria-pressed', String(p === pick)));
    lamp = read(pick);
    box.style.setProperty('--wall', lamp.wall);
    poster.src = pick.dataset.poster;
    box.classList.add('has-picked');
    const link = $('.hero-link');
    link.href = pick.dataset.url;
    link.textContent = `See ${pick.dataset.name}`;
    stage?.swap(lamp, isOn(), reduced);
  }));

  const change = (to) => {
    mode = to;
    box.dataset.mode = to;
    const now = to === 'made' ? taken : lamp;
    box.style.setProperty('--wall', now.wall);
    poster.src = to === 'made' ? made.dataset.poster : ($('.hero-pick[aria-pressed="true"]')?.dataset.poster ?? poster.src);
    if (!stage) return;
    stage.swapping?.kill();
    stage.rig.position.y = 0;
    [stage.wallMat, stage.tableMat].forEach((m) => m.color.set(now.wall));
    burst = to === 'made' && reduced ? 0.8 : 0;
    stage.burst = burst;
    stage.build(now.shape, now.shade);
    stage.setLit(isOn(), true);
    stage.resize();
  };

  const steps = $$('.made-step');
  const track = () => {
    const h = innerHeight;
    const cover = next.getBoundingClientRect().top;
    const m = made.getBoundingClientRect();
    const near = m.top < h * 1.4;
    // The lamp is changed only while a section covers it, so nobody sees the change.
    if (near && mode === 'hero') change('made');
    if (!near && mode === 'made') change('hero');
    stage?.show(cover > 0 || (m.top < h && m.bottom > 0));
    const p = clamp(-m.top / Math.max(1, m.height - h));
    if (!reduced) {
      goal = p < 0.72 ? p / 0.72 : 1 - (p - 0.72) / 0.28;
      const at = Math.min(steps.length - 1, Math.floor(p * steps.length));
      steps.forEach((s, i) => { s.classList.toggle('is-current', i === at); $('button', s)?.setAttribute('aria-expanded', String(i === at)); });
    }
  };
  steps.forEach((s, i) => $('button', s)?.addEventListener('click', () => {
    const top = made.getBoundingClientRect().top + scrollY;
    scrollTo({ top: top + (made.offsetHeight - innerHeight) * ((i + 0.5) / steps.length), behavior: reduced ? 'auto' : 'smooth' });
  }));
  addEventListener('scroll', track, { passive: true });
  addEventListener('resize', track);
  track();

  await quiet();
  try {
    const { LampStage } = await import('./lamp.js');
    await quiet();
    const now = mode === 'made' ? taken : lamp;
    stage = new LampStage(canvas, {
      ...now, lit: isOn(), managed: true,
      offset: (w, h) => (mode === 'made' ? (wide(w, h) ? [0.18, 0.02] : [0, -0.16]) : wide(w, h) ? [stage?.model.hangs ? gap(w) : 0.23, 0] : [0, -0.225]),
      distance: (w, h) => (mode === 'made' ? (wide(w, h) ? 8.2 : 11) : wide(w, h) ? 6.4 : 10.8),
    });
    stage.calm = reduced;
    const build = stage.build.bind(stage);
    stage.build = (...lampNow) => { build(...lampNow); stage.resize(); };
    await stage.ready();
  } catch (error) {
    box.classList.add('no-3d');
    console.warn('3D is not available, showing pictures instead.', error);
    return;
  }
  // Something may have been chosen while the scene was getting ready.
  change(mode);
  stages.push(stage);
  track();
  box.classList.add('is-live');
  if (!reduced) gsap.ticker.add(() => {
    if (mode !== 'made' || Math.abs(goal - burst) < 0.0004) return;
    burst += (goal - burst) * 0.12;
    stage.setBurst(burst);
  });
}

/* ---------- the family: lamps that wake up ---------- */
function family({ reduced }) {
  const section = $('.family');
  const lamps = $$('.fam', section);
  const cards = $$('.fam-card', section);
  const status = $('.fam-count', section);
  let current = lamps[0];
  const speak = (lamp) => {
    if (!lamp.classList.contains('is-awake')) {
      lamp.classList.add('is-awake');
      const up = lamps.filter((l) => l.classList.contains('is-awake')).length;
      status.textContent = up === lamps.length ? 'Everybody is up. Now nobody will sleep.' : `${up} of ${lamps.length} awake`;
      if (up === lamps.length) section.classList.add('is-party');
    }
    if (lamp === current) return;
    current = lamp;
    lamps.forEach((l) => l.classList.toggle('is-talking', l === lamp));
    cards.forEach((c) => { c.hidden = c.dataset.for !== lamp.dataset.slug; });
    $('.fam-cards', section).style.setProperty('--wall', lamp.dataset.wall);
  };
  lamps.forEach((lamp) => {
    lamp.addEventListener('pointerenter', (e) => { if (e.pointerType !== 'touch') speak(lamp); });
    lamp.addEventListener('focus', () => { if (lamp.matches(':focus-visible')) speak(lamp); });
    // First touch wakes a lamp. The second one opens its page.
    lamp.addEventListener('click', (e) => { if (lamp !== current || !lamp.classList.contains('is-awake')) { e.preventDefault(); speak(lamp); } });
  });
  // Paint a lamp and its character changes colour too.
  cards.forEach((card) => card.addEventListener('change', (e) => {
    if (e.target.dataset.color) lamps.find((l) => l.dataset.slug === card.dataset.for).style.setProperty('--shade', e.target.dataset.color);
  }));
  if (reduced) return;
  // Nothing moves while the family is out of sight. Now and then somebody blinks.
  let blinking;
  new IntersectionObserver(([e]) => {
    section.classList.toggle('in-view', e.isIntersecting);
    clearInterval(blinking);
    if (e.isIntersecting) blinking = setInterval(() => {
      const awake = lamps.filter((l) => l.classList.contains('is-awake'));
      const one = awake[Math.floor(Math.random() * awake.length)];
      one.classList.add('is-blinking');
      setTimeout(() => one.classList.remove('is-blinking'), 260);
    }, 1700);
  }).observe($('.fam-shelf', section));
  // Eyes follow the pointer.
  let pointer = null;
  const look = () => {
    const { x, y } = pointer;
    pointer = null;
    lamps.forEach((lamp) => {
      const r = lamp.getBoundingClientRect();
      const a = Math.atan2(y - (r.top + r.height * 0.45), x - (r.left + r.width / 2));
      lamp.style.setProperty('--look', `${(Math.cos(a) * 1.7).toFixed(2)}px ${(Math.sin(a) * 1.7).toFixed(2)}px`);
    });
  };
  section.addEventListener('pointermove', (e) => { if (!pointer) requestAnimationFrame(look); pointer = { x: e.clientX, y: e.clientY }; }, { passive: true });
}

/* ---------- the evening: drag the sun down ---------- */
const SKY = [[12, 169, 220, 234], [16, 178, 219, 226], [17.8, 247, 207, 143], [19.2, 240, 145, 110], [20.4, 104, 72, 134], [22, 30, 40, 92], [24, 14, 20, 48]];
function sky(hour) {
  const i = Math.max(0, SKY.findIndex((s) => s[0] >= hour) - 1);
  const [a, b] = [SKY[i], SKY[i + 1] ?? SKY[i]];
  const t = b === a ? 0 : (hour - a[0]) / (b[0] - a[0]);
  return `rgb(${[1, 2, 3].map((n) => Math.round(a[n] + (b[n] - a[n]) * t)).join(' ')})`;
}
function evening({ reduced }) {
  const section = $('.evening');
  const range = $('input', section);
  const sun = $('.sun', section);
  const wins = $$('.win', section).map((el) => ({ el, on: Number(el.dataset.on), off: Number(el.dataset.off), lit: null, own: null }));
  const words = (h) => (h < 16.5 ? 'Nobody needs us yet.' : h < 18.6 ? 'Somebody always switches on first.' : h < 20.9 ? 'Dinner.' : h < 22.8 ? 'Reading, talking, doing nothing.' : 'One cat is still up.');
  const at = { hour: 20.5 };
  let painted;
  const draw = () => {
    const h = at.hour;
    const night = clamp((h - 18.2) / 3);
    section.style.backgroundColor = sky(h);
    // The houses are repainted in small steps, not on every picture.
    const shade = (Math.round(night * 24) / 24).toFixed(3);
    if (shade !== painted) { painted = shade; section.style.setProperty('--night', shade); }
    section.classList.toggle('is-night', h > 19.9);
    const down = clamp((h - 12) / 8.6);
    sun.setAttribute('transform', `translate(${(1010 - down * 330).toFixed(1)} ${(95 + down * down * 520).toFixed(1)})`);
    const up = clamp((h - 20) / 3.4);
    $('.moon', section).setAttribute('transform', `translate(${(740 + up * 300).toFixed(1)} ${(520 - Math.sin(up * Math.PI * 0.5) * 410).toFixed(1)})`);
    let n = 0;
    wins.forEach((w) => {
      const lit = w.own ?? (h >= w.on && h < w.off);
      if (lit) n += 1;
      if (lit !== w.lit) { w.lit = lit; w.el.classList.toggle('is-lit', lit); }
    });
    range.value = h;
    range.style.setProperty('--fill', `${((h - 12) / 12) * 100}%`);
    const minutes = Math.min(1439, Math.round(h * 12) * 5);
    const clock = `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')}`;
    $('.clock', section).textContent = clock;
    $('.lamps-on', section).textContent = `${n} ${n === 1 ? 'lamp is' : 'lamps are'} on. ${words(h)}`;
    range.setAttribute('aria-valuetext', `${clock}, ${n} lamps on`);
  };
  let touched = false;
  const take = () => { touched = true; gsap.killTweensOf(at); };
  range.addEventListener('input', () => { take(); wins.forEach((w) => { w.own = null; }); at.hour = Number(range.value); draw(); });
  let from = null;
  sun.addEventListener('pointerdown', (e) => { take(); from = { y: e.clientY, hour: at.hour }; sun.setPointerCapture(e.pointerId); e.preventDefault(); });
  sun.addEventListener('pointermove', (e) => { if (!from) return; at.hour = clamp(from.hour + (e.clientY - from.y) / 45, 12, 24); draw(); });
  ['pointerup', 'pointercancel'].forEach((n) => sun.addEventListener(n, () => { from = null; }));
  wins.forEach((w) => w.el.addEventListener('click', () => { take(); w.own = !w.lit; draw(); }));
  if (reduced) { draw(); return; }
  at.hour = 14;
  draw();
  new IntersectionObserver(([e], o) => {
    if (!e.isIntersecting) return;
    o.disconnect();
    if (!touched) gsap.to(at, { hour: 20.5, duration: 4.2, ease: 'power1.inOut', onUpdate: draw });
  }, { threshold: 0.45 }).observe(section);
}

export function startHome(site) {
  family(site);
  evening(site);
  backdrop(site);
}