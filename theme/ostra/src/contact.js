// The contact page: the lamp you write about lights the letter, and the room you describe is drawn to scale.
import { CylinderGeometry, Mesh, SphereGeometry } from 'three';
import { LampStage } from './lamp.js';

const $ = (s, el = document) => el.querySelector(s);

/** Furniture in metres, drawn around the middle of the room. */
const FURNITURE = {
  eating: [1.8, 1.9, (x, y) => `<rect x="${x - 0.9}" y="${y - 0.45}" width="1.8" height=".9" rx=".08"/>${[-0.45, 0.45].map((d) => `<rect x="${x + d - 0.22}" y="${y - 0.95}" width=".44" height=".4" rx=".1"/><rect x="${x + d - 0.22}" y="${y + 0.55}" width=".44" height=".4" rx=".1"/>`).join('')}`],
  relaxing: [2.1, 1.7, (x, y) => `<rect x="${x - 1.05}" y="${y - 0.85}" width="2.1" height=".9" rx=".16"/><path d="M${x - 0.8} ${y - 0.58}h1.6"/><rect x="${x - 0.5}" y="${y + 0.35}" width="1" height=".5" rx=".08"/>`],
  reading: [1.5, 0.9, (x, y) => `<rect x="${x - 0.75}" y="${y - 0.45}" width=".9" height=".9" rx=".2"/><path d="M${x - 0.52} ${y - 0.2}v.65M${x - 0.08} ${y - 0.2}v.65"/><circle cx="${x + 0.5}" cy="${y - 0.15}" r=".25"/>`],
  working: [1.4, 1.35, (x, y) => `<rect x="${x - 0.7}" y="${y - 0.67}" width="1.4" height=".7" rx=".05"/><path d="M${x - 0.3} ${y - 0.5}h.6"/><circle cx="${x}" cy="${y + 0.4}" r=".27"/>`],
};

function plan(form) {
  const svg = $('.plan', form);
  if (!svg) return;
  const draw = () => {
    const size = (n) => Math.max(1, Math.min(15, Number(form.elements[n].value) || 1));
    const [w, l] = [size('c_width'), size('c_length')];
    const [fw, fl, furniture] = FURNITURE[form.elements.c_use.value];
    const k = Math.min(150 / w, 104 / l);
    const [x, y] = [(200 - w * k) / 2 - 10, (150 - l * k) / 2 - 8];
    const area = Math.round(w * l * 10) / 10;
    svg.innerHTML = `<g transform="translate(${x} ${y}) scale(${k})"><rect class="plan-room" width="${w}" height="${l}"/>${fw < w && fl < l ? `<g class="plan-things">${furniture(w / 2, l / 2)}</g>` : ''}</g>
      <text x="${x + (w * k) / 2}" y="${y + l * k + 17}" text-anchor="middle">${w} m</text><text x="${x + w * k + 7}" y="${y + (l * k) / 2 + 4}">${l} m</text><text class="plan-area" x="${x + 7}" y="${y + 17}">${area} m²</text>`;
  };
  form.addEventListener('input', (e) => { if (/c_(width|length|use)/.test(e.target.name)) draw(); });
  draw();
}

/** A pendant hangs from an arm on the left wall here, so its cord never runs through the headline. */
class DeskStage extends LampStage {
  build(shape, shade) {
    super.build(shape, shade);
    const { group, parts, hangs } = this.model;
    if (!hangs || !parts.cord) return;
    const foot = parts.cord.position.y - 3;
    const top = foot + 0.42;
    parts.cord.scale.y = 0.42 / 6;
    parts.cord.position.y = foot + 0.21;
    const bar = new Mesh(new CylinderGeometry(0.03, 0.03, 8, 12), this.mats.metal);
    bar.rotation.z = Math.PI / 2;
    bar.position.set(-4, top, 0);
    const end = new Mesh(new SphereGeometry(0.06, 20, 14), this.mats.metal);
    end.position.y = top;
    group.add(bar, end);
  }
}

export function startContact({ stages, isOn, reduced }) {
  const section = $('.write-room');
  const canvas = $('#write-canvas');
  const form = $('.letter');
  const lamps = JSON.parse($('#write-lamps').textContent);
  let stage = null;
  let shape = canvas.dataset.shape;
  try {
    const wide = (w, h) => w > 800 && w / h > 0.9;
    const hangs = () => ['piatto', 'campana'].includes(shape);
    stage = new DeskStage(canvas, {
      shape: canvas.dataset.shape, shade: canvas.dataset.shade, wall: canvas.dataset.wall, lit: isOn(),
      offset: (w, h) => (wide(w, h) ? [-0.25, hangs() ? 0.255 : 0.13] : [-0.03, hangs() ? 0.18 : 0.05]),
      distance: (w, h) => (wide(w, h) ? 8.8 : 9.4),
    });
    stage.calm = reduced;
    stages.push(stage);
    section.classList.add('is-live');
  } catch { section.classList.add('no-3d'); }

  if (!form) return;
  plan(form);
  form.elements.c_lamp.addEventListener('change', (e) => {
    const lamp = lamps.find((l) => l.slug === e.target.value);
    if (!lamp) return;
    section.style.setProperty('--wall', lamp.wall);
    $('.stage-poster', section).src = lamp.poster;
    shape = lamp.shape;
    stage?.swap(lamp, isOn(), reduced);
  });
  // A second click must not send the letter twice.
  form.addEventListener('submit', () => { const b = $('button[type=submit]', form); setTimeout(() => { b.disabled = true; b.textContent = 'Sending'; }); });
  addEventListener('pageshow', (e) => { if (e.persisted) { const b = $('button[type=submit]', form); b.disabled = false; b.textContent = 'Send message'; } });
  const wrong = $('[aria-invalid=true]', form);
  if (wrong) wrong.focus({ preventScroll: true });
}