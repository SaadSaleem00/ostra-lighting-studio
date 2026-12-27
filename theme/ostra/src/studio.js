// The Studio page: shape a lampshade around a bare bulb, and look behind the 3D.
import { Color, CylinderGeometry, Group, Mesh, MeshBasicMaterial, SphereGeometry, Vector2 } from 'three';
import gsap from 'gsap';
import { LampStage, SHAPES, shell } from './lamp.js';

const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const CM = 25; // centimetres in one 3D unit
const BULB = 44; // the bulb hangs 44 cm above the table
const EYE = { out: 90, up: 40 }; // someone sitting at the table

/* ---------- a shade made from four numbers ---------- */
const now = { width: 40, height: 22, drop: 9, curve: 1, lift: 0 };

function profile({ width, height, drop, curve }) {
  const rim = width / 2;
  const neck = Math.min(3, rim * 0.6);
  const points = [];
  for (let i = 0; i <= 40; i++) {
    const t = i / 40;
    const cone = rim + (neck - rim) * t;
    const dome = neck + (rim - neck) * Math.sqrt(1 - t * t);
    points.push(new Vector2((cone + (dome - cone) * curve) / CM, (BULB - drop + height * t) / CM));
  }
  points.push(new Vector2(0, (BULB - drop + height) / CM));
  return points;
}
/** The cord hangs from an arm that comes in from the right, so it never runs through the text. */
function arm(mats) {
  const start = BULB / CM + 0.2;
  const phone = innerWidth < 800;
  const top = Math.max((BULB - now.drop + now.height + 2) / CM, (BULB + (phone ? 18.5 : 24)) / CM);
  const group = new Group();
  const line = new Mesh(new CylinderGeometry(0.014, 0.014, top - start, 8), mats.dark);
  line.position.y = (top + start) / 2;
  const bar = new Mesh(new CylinderGeometry(0.03, 0.03, 8, 12), mats.metal);
  bar.rotation.z = Math.PI / 2;
  bar.position.set(4, top, 0);
  const end = new Mesh(new SphereGeometry(0.06, 20, 14), mats.metal);
  end.position.y = top;
  group.add(line, bar, end);
  return group;
}
SHAPES.sketch = (mats) => {
  const shade = shell(profile(now), mats);
  shade.position.y = now.lift;
  return { light: BULB / CM, hangs: true, parts: { shade, cord: arm(mats) } };
};

/** What the shade does to the room, worked out with plain geometry. */
function effect() {
  if (now.lift > 1) return ['Light goes everywhere, and straight into your eyes.', 'The whole room', 'Yes, all of it'];
  const rim = now.width / 2;
  const spread = now.drop > 0.5 ? (2 * rim * BULB) / now.drop : Infinity;
  // Does the line from your eye to the bottom of the bulb pass under the rim?
  const bottom = BULB - 4;
  const atRim = bottom + ((EYE.up - bottom) * rim) / EYE.out;
  const seen = BULB - now.drop > atRim;
  const pool = spread > 400 ? 'Wider than any table' : `${Math.round(spread / 5) * 5} cm across`;
  const verdict = seen ? 'Too open. The bulb shines in your eyes.'
    : spread < 90 ? 'A tight spot. Good for one book, too small for a dinner.'
      : spread <= 240 ? 'This works. The table is lit and nobody sees the bulb.'
        : 'Soft and wide. Good for a big table.';
  return [verdict, pool, seen ? 'Yes' : 'No'];
}

function shadeTool({ stages, isOn, reduced }) {
  const canvas = $('#shade-canvas');
  const tool = $('.shade-tool');
  if (!canvas) return;
  const section = canvas.closest('.stage');
  now.lift = reduced ? 0 : 3.4;
  let stage;
  try {
    stage = new LampStage(canvas, {
      shape: 'sketch', shade: canvas.dataset.shade, wall: canvas.dataset.wall, lit: isOn(),
      offset: (w, h) => (w / h > 1 ? [0.21, 0.04] : [0, 0.065]),
      distance: (w, h) => (w / h > 1 ? 7.2 : 11.5),
    });
  } catch { section.classList.add('no-3d'); return; }
  stage.calm = true; // it must hang still while you measure it
  stages.push(stage);
  section.classList.add('is-live');

  const ranges = $$('input[type=range]', tool);
  const presets = $$('[data-preset]', tool);
  const send = $('.shade-send', tool);
  const units = { width: ' cm', height: ' cm', drop: ' cm' };
  const say = () => {
    const [verdict, pool, bulb] = effect();
    $('[data-out=verdict]', tool).textContent = verdict;
    $('[data-out=pool]', tool).textContent = pool;
    $('[data-out=bulb]', tool).textContent = bulb;
    const url = new URL(send.dataset.base);
    url.searchParams.set('shade', ['width', 'height', 'drop'].map((k) => Math.round(now[k])).join('x'));
    send.href = url;
    send.hidden = now.lift > 1;
  };
  const draw = () => {
    now.height = Math.max(now.height, now.drop + 7); // the shade always covers the bulb
    ranges.forEach((r) => {
      r.value = now[r.name];
      const v = r.name === 'curve' ? (now.curve > 0.66 ? 'Dome' : now.curve > 0.33 ? 'In between' : 'Cone') : `${Math.round(now[r.name])}${units[r.name]}`;
      r.nextElementSibling.textContent = v;
      r.setAttribute('aria-valuetext', v);
      r.style.setProperty('--fill', `${((now[r.name] - r.min) / (r.max - r.min)) * 100}%`);
    });
    stage.build('sketch', canvas.dataset.shade);
  };
  const go = (to, delay = 0) => gsap.to(now, { ...to, delay, duration: reduced ? 0 : 0.9, ease: 'power3.inOut', overwrite: true, onUpdate: draw, onComplete: () => { draw(); say(); } });
  const press = (name) => presets.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.preset === name)));
  const shapes = {
    none: { lift: 3.4 },
    fungo: { width: 40, height: 22, drop: 9, curve: 1, lift: 0 },
    piatto: { width: 60, height: 17, drop: 7, curve: 0, lift: 0 },
    campana: { width: 34, height: 33, drop: 17, curve: 0.8, lift: 0 },
  };
  let touched = false;
  presets.forEach((b) => b.addEventListener('click', () => { touched = true; press(b.dataset.preset); go(shapes[b.dataset.preset]); }));
  ranges.forEach((r) => {
    r.addEventListener('input', () => { touched = true; gsap.killTweensOf(now); now.lift = 0; now[r.name] = Number(r.value); press(''); draw(); say(); });
  });
  draw();
  say();
  press(reduced ? 'fungo' : 'none');
  // Show the bare bulb first. Then the shade comes down and the room changes.
  if (!reduced) gsap.delayedCall(2, () => { if (!touched) { press('fungo'); go(shapes.fungo); } });
}

/* ---------- finished on the left, wireframe on the right ---------- */
class SplitStage extends LampStage {
  render() {
    if (this.split === undefined) { super.render(); return; }
    const { renderer, scene } = this;
    const w = this.canvas.clientWidth;
    const h = this.canvas.clientHeight;
    const cut = Math.round(w * this.split);
    renderer.setScissorTest(true);
    renderer.shadowMap.autoUpdate = true;
    renderer.setScissor(0, 0, cut, h);
    super.render();
    this.triangles = renderer.info.render.triangles;
    renderer.shadowMap.autoUpdate = false;
    this.halo.visible = false;
    scene.overrideMaterial = this.wire;
    scene.background = this.dark;
    renderer.setScissor(cut, 0, w - cut, h);
    super.render();
    scene.overrideMaterial = null;
    scene.background = null;
    this.halo.visible = true;
    renderer.setScissorTest(false);
  }
}
function splitView({ stages, isOn }) {
  const canvas = $('#split-canvas');
  if (!canvas) return;
  const section = canvas.closest('.stage');
  const range = $('.split-range', section);
  let stage;
  try {
    stage = new SplitStage(canvas, {
      shape: 'fungo', shade: canvas.dataset.shade, wall: canvas.dataset.wall, lit: isOn(),
      distance: (w, h) => (w / h > 1 ? 6.2 : 8),
    });
  } catch { section.classList.add('no-3d'); return; }
  stage.wire = new MeshBasicMaterial({ color: 0x8fd3c8, wireframe: true, transparent: true, opacity: 0.32 });
  stage.dark = new Color('#0c1416');
  stages.push(stage);
  section.classList.add('is-live');
  const set = () => {
    stage.split = range.value / 100;
    section.style.setProperty('--cut', `${range.value}%`);
    stage.render();
  };
  range.addEventListener('input', set);
  set();
  $('[data-out=triangles]').textContent = stage.triangles.toLocaleString('en');
}

/* ---------- drawings ---------- */
function drawings({ reduced }) {
  const sheet = $('.sheet');
  if (sheet && !reduced) {
    sheet.classList.add('will-draw');
    new IntersectionObserver(([e], o) => { if (e.isIntersecting) { sheet.classList.add('is-drawn'); o.disconnect(); } }, { threshold: 0.3 }).observe(sheet);
  }
  const repair = $('.repair');
  if (!repair) return;
  const show = () => {
    const open = $('details[open]', repair);
    repair.classList.toggle('has-part', Boolean(open));
    $$('[data-part]', $('.repair-art', repair)).forEach((p) => p.classList.toggle('is-part', p.dataset.part === open?.dataset.part));
  };
  $$('details', repair).forEach((d) => d.addEventListener('toggle', show));
  $$('.repair-art [data-part]', repair).forEach((p) => p.addEventListener('click', () => { const d = $(`details[data-part="${p.dataset.part}"]`, repair); if (d) d.open = true; }));
  show();
}

export function startStudio(site) {
  shadeTool(site);
  splitView(site);
  drawings(site);
}