import { startHome } from './home.js';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { startCart } from './cart.js';

gsap.registerPlugin(ScrollTrigger);

const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const root = document.documentElement;
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const isOn = () => root.dataset.light !== 'off';
const stages = [];

/* ---------- the room light: one switch for the whole site ---------- */
const cord = $('.cord');

function setLight(on) {
  root.dataset.light = on ? 'on' : 'off';
  try { localStorage.setItem('ostra-light', on ? 'on' : 'off'); } catch { /* private mode */ }
  cord?.setAttribute('aria-pressed', String(on));
  stages.forEach((s) => s.setLit(on, reduced));
  dispatchEvent(new Event('ostra-light'));
}

startCart();
if ($('.studio')) import('./studio.js').then((m) => m.startStudio({ stages, isOn, reduced })).catch(() => $$('.stage').forEach((s) => s.classList.add('no-3d')));
if ($('.scene, .nook')) import('./journal.js').then((m) => m.startJournal());
if ($('.hero')) startHome({ stages, isOn, reduced });
if ($('.write')) import('./contact.js').then((m) => m.startContact({ stages, isOn, reduced })).catch(() => $$('.stage').forEach((s) => s.classList.add('no-3d')));
if ($('.policy')) import('./policy.js').then((m) => m.startPolicy());

if (cord) {
  cord.setAttribute('aria-pressed', String(isOn()));
  const line = $('.cord-line', cord);
  const knob = $('.cord-knob', cord);
  const state = { y: 0, x: 0 };
  const draw = () => {
    line.setAttribute('d', `M20 0 Q ${20 + state.x * 0.2} ${35 + state.y * 0.5} ${20 + state.x} ${70 + state.y}`);
    knob.setAttribute('transform', `translate(${20 + state.x} ${70 + state.y})`);
  };
  const release = () => gsap.to(state, { y: 0, x: 0, duration: reduced ? 0 : 1.1, ease: 'elastic.out(1.1, 0.35)', onUpdate: draw });
  let from = null;
  let dragged = false;
  cord.addEventListener('pointerdown', (e) => {
    from = { x: e.clientX, y: e.clientY };
    dragged = false;
    gsap.killTweensOf(state);
    cord.setPointerCapture(e.pointerId);
  });
  cord.addEventListener('pointermove', (e) => {
    if (!from) return;
    state.y = Math.max(0, Math.min(58, e.clientY - from.y));
    state.x = Math.max(-26, Math.min(26, (e.clientX - from.x) * 0.5));
    if (state.y > 6) dragged = true;
    draw();
  });
  const end = () => {
    if (!from) return;
    from = null;
    if (dragged && state.y > 20) setLight(!isOn());
    release();
  };
  cord.addEventListener('pointerup', end);
  cord.addEventListener('pointercancel', end);
  cord.addEventListener('click', () => {
    if (dragged) { dragged = false; return; }
    setLight(!isOn());
    if (!reduced) gsap.to(state, { y: 26, duration: 0.12, onUpdate: draw, onComplete: release });
  });
  draw();
}

/* ---------- header ---------- */
const header = $('.site-header');
let last = scrollY;
const onScroll = () => {
  const y = scrollY;
  header.classList.toggle('is-solid', y > (document.body.classList.contains('has-stage') ? ($('.room') ? $('.room').offsetHeight - 80 : innerHeight * 0.75) : document.body.classList.contains('has-band') ? $('.policy-hero').offsetHeight - 80 : 10));
  if (!root.classList.contains('menu-open')) header.classList.toggle('is-away', y > last && y > 260);
  last = y;
};
addEventListener('scroll', onScroll, { passive: true });
header.addEventListener('focusin', () => header.classList.remove('is-away'));
onScroll();

const toggle = $('.menu-toggle');
const setMenu = (open) => {
  root.classList.toggle('menu-open', open);
  toggle.setAttribute('aria-expanded', String(open));
  $('.menu-toggle-text').textContent = open ? 'Close' : 'Menu';
  $$('main, .site-footer').forEach((el) => { el.inert = open; });
};
toggle?.addEventListener('click', () => setMenu(!root.classList.contains('menu-open')));
addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && root.classList.contains('menu-open')) { setMenu(false); toggle.focus(); }
});
matchMedia('(min-width: 800px)').addEventListener('change', (e) => e.matches && setMenu(false));

/* ---------- cards switch themselves on as you reach them ---------- */
const cards = $$('.strip-lamp');
if (cards.length && matchMedia('(max-width: 799px)').matches) {
  const seen = new IntersectionObserver((entries) => entries.forEach((e) => e.target.classList.toggle('is-lit', e.isIntersecting)), { rootMargin: '-28% 0px -22% 0px' });
  cards.forEach((c) => seen.observe(c));
}

/* ---------- 3D ---------- */
const read = (el) => ({ shape: el.dataset.shape, shade: el.dataset.shade, wall: el.dataset.wall });

function makeStage(LampStage, canvas, options) {
  try {
    const stage = new LampStage(canvas, { ...read(canvas), lit: isOn(), ...options });
    stage.calm = reduced;
    stages.push(stage);
    canvas.closest('.stage').classList.add('is-live');
    return stage;
  } catch (error) {
    canvas.closest('.stage').classList.add('no-3d');
    console.warn('3D is not available, showing pictures instead.', error);
    return null;
  }
}

/* ---------- the collection: one room, walked by scrolling ---------- */
async function startRoom() {
  const canvas = $('#room-canvas');
  const room = $('.room');
  const stops = $$('.room-stop');
  let show;
  try {
    const { Showroom } = await import('./showroom.js');
    show = new Showroom(canvas, stops.map((s) => ({ ...read(s), slug: s.id })), { lit: isOn(), calm: reduced });
  } catch (error) {
    room.classList.add('no-3d');
    console.warn('3D is not available, showing pictures instead.', error);
    return;
  }
  stages.push(show);
  show.relight();
  room.classList.add('is-live');
  const marks = $$('.room-marks a');
  const goal = { v: 0 };
  const open = () => stops.filter((s) => !s.hidden);
  const measure = () => {
    const visible = open();
    // Position in the room comes from the sections themselves, so any number of lamps works.
    const middle = innerHeight / 2;
    const centres = [$('.room-intro'), ...visible].map((s) => { const b = s.getBoundingClientRect(); return b.top + b.height / 2; });
    let at = 0;
    for (let i = 0; i < centres.length - 1; i++) if (centres[i] <= middle) at = i + Math.min(1, (middle - centres[i]) / (centres[i + 1] - centres[i]));
    goal.v = Math.max(0, Math.min(visible.length, at));
    const current = visible[Math.round(goal.v) - 1]?.id;
    marks.forEach((m) => (m.hash === `#${current}` ? m.setAttribute('aria-current', 'true') : m.removeAttribute('aria-current')));
    room.classList.toggle('is-walking', goal.v > 0.45);
  };
  measure();
  show.walk(goal.v);
  addEventListener('scroll', measure, { passive: true });
  addEventListener('resize', measure);
  gsap.ticker.add(() => {
    const gap = goal.v - show.at;
    if (Math.abs(gap) > 0.0005) show.walk(reduced ? goal.v : show.at + gap * 0.11);
  });

  $$('.room-filter button').forEach((button, _, all) => button.addEventListener('click', () => {
    all.forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
    stops.forEach((s) => { s.hidden = Boolean(button.dataset.type) && s.dataset.type !== button.dataset.type; });
    marks.forEach((m) => { m.hidden = $(m.hash).hidden; });
    show.choose(open().map((s) => s.id));
    measure();
  }));

  const intro = $('.room-intro');
  const hit = (e) => (e.target.closest('a, button') ? null : show.pick(e.clientX, e.clientY));
  intro.addEventListener('pointermove', (e) => { intro.style.cursor = hit(e) ? 'pointer' : ''; });
  intro.addEventListener('click', (e) => { const slug = hit(e); if (slug) document.getElementById(slug).scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' }); });

  $$('.room-stop .swatch input').forEach((input) => input.addEventListener('change', () => {
    const lamp = show.lamps.find((l) => l.slug === input.closest('.room-stop').id);
    const c = lamp.mats.shade.color.clone().set(input.dataset.color);
    gsap.to(lamp.mats.shade.color, { r: c.r, g: c.g, b: c.b, duration: reduced ? 0 : 0.5 });
  }));
}

/* ---------- colour choice: say which colour, and when it ships ---------- */
$$('.buy-count').forEach((box) => {
  const input = $('input', box);
  const [less, more] = $$('button', box);
  const set = (n) => {
    input.value = Math.max(1, Math.min(Number(input.max), Math.floor(n) || 1));
    less.disabled = input.value === '1';
    more.disabled = input.value === input.max;
  };
  [less, more].forEach((b) => b.addEventListener('click', () => set(Number(input.value) + Number(b.dataset.step))));
  input.addEventListener('change', () => set(Number(input.value)));
});

$$('.buy').forEach((form) => form.addEventListener('change', (e) => {
  if (!e.target.matches('.swatch input')) return;
  $('.buy-note', form).textContent = `${e.target.dataset.name}. ${e.target.dataset.note}`;
}));

/* ---------- footer: the letters hang from cords and swing ---------- */
const hung = $$('.site-footer .hang');
if (hung.length && !reduced) {
  const swing = (g, power) => gsap.timeline({ overwrite: true }).to(g, { rotation: power, duration: 0.25, ease: 'power2.out' }).to(g, { rotation: 0, duration: 3.2, ease: 'elastic.out(1.4, 0.16)' });
  hung.forEach((g) => {
    gsap.set(g, { svgOrigin: `${g.dataset.x} -150` });
    g.addEventListener('pointerenter', (e) => swing(g, Math.max(-9, Math.min(9, (e.movementX || 4) * 0.7))));
  });
  ScrollTrigger.create({ trigger: '.footer-sign', start: 'top 85%', onEnter: () => hung.forEach((g, i) => gsap.delayedCall(i * 0.09, swing, [g, i % 2 ? 6 : -7])) });
}
const footer = $('.site-footer');
$$('.footer-lamps a').forEach((a) => {
  const paint = () => { footer.style.setProperty('--foot', a.dataset.wall); footer.style.setProperty('--foot-shade', a.dataset.shade); };
  a.addEventListener('pointerenter', paint);
  a.addEventListener('focus', paint);
});

async function start3D() {
  const viewer = $('#viewer-canvas');
  if ($('#room-canvas')) await startRoom();
  if (!viewer) return;
  const { LampStage } = await import('./lamp.js');

  if (viewer) {
    const stage = makeStage(LampStage, viewer, {
      drag: true,
      offset: (w, h) => (w > 800 ? [0.19, 0.01] : [0, -0.02]),
      distance: (w, h) => (w > 800 ? 6.3 : 7.2),
    });
    if (stage) {
      $$('.swatch input').forEach((s) => s.addEventListener('change', () => {
        const c = stage.mats.shade.color.clone().set(s.dataset.color);
        gsap.to(stage.mats.shade.color, { r: c.r, g: c.g, b: c.b, duration: reduced ? 0 : 0.5 });
      }));
      viewer.addEventListener('keydown', (e) => {
        const step = { ArrowLeft: [-0.15, 0], ArrowRight: [0.15, 0], ArrowUp: [0, 0.1], ArrowDown: [0, -0.1] }[e.key];
        if (step) { e.preventDefault(); stage.nudge(...step); }
      });
    }
  }

  ScrollTrigger.refresh();
}
start3D().catch(() => $$('.stage').forEach((s) => s.classList.add('no-3d')));
