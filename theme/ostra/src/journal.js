// The Journal: every article opens with a scene that lets you test what the article says.
import gsap from 'gsap';

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const time = reduced ? 0 : 0.7;

/** Colour of a white light source, from its temperature in kelvin (Tanner Helland's approximation). */
function kelvin(k) {
  const t = k / 100;
  const cap = (v) => Math.round(Math.max(0, Math.min(255, v)));
  const r = t <= 66 ? 255 : 329.7 * (t - 60) ** -0.1332;
  const g = t <= 66 ? 99.47 * Math.log(t) - 161.12 : 288.12 * (t - 60) ** -0.0755;
  const b = t >= 66 ? 255 : t <= 19 ? 0 : 138.52 * Math.log(t - 10) - 305.04;
  // Eyes get used to warm light, so the real colour is softened towards white.
  const soft = (v) => Math.round(cap(v) * 0.5 + 255 * 0.5);
  return `rgb(${soft(r)} ${soft(g)} ${soft(b)})`;
}

/** Buttons where one is chosen. */
const choose = (buttons, act) => buttons.forEach((b) => b.addEventListener('click', () => {
  buttons.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
  act(b.dataset.set);
}));

const scenes = {
  /* 1.9 units = 1 cm. The table top is at y = 288, eyes at 176, 200 and 624, 200. */
  pendant({ m, say, ranges, view }) {
    const range = ranges[0];
    const draw = () => {
      const h = Number(range.value);
      const rim = 288 - 1.9 * h;
      const half = 46;
      m('lamp').setAttribute('transform', `translate(0 ${rim})`);
      const far = half + (430 - rim) * (half / 22);
      m('beam').setAttribute('d', `M${400 - half} ${rim}h${half * 2}L${400 + far} 430H${400 - far}z`);
      m('rule').setAttribute('d', `M462 ${rim}V288M456 ${rim}h12M456 288h12`);
      m('cm').textContent = `${h} cm`;
      m('cm').setAttribute('y', (rim + 288) / 2 + 7);
      // Can the line from the eye to the bottom of the bulb pass under the rim?
      const bulb = rim - 14;
      const glare = 200 + ((bulb - 200) * (400 - half - 176)) / (396 - 176) > rim;
      const hidden = rim > 192;
      const short = half + (288 - rim) * (half / 22) < 195;
      m('look').setAttribute('visibility', hidden ? 'hidden' : 'visible');
      m('see').setAttribute('visibility', glare ? 'visible' : 'hidden');
      m('see').setAttribute('d', `M180 200 396 ${bulb}`);
      say(short ? 'Too low. The ends of the table are dark, and you are talking to a lamp.'
        : hidden ? 'Too low. The shade hides the person opposite.'
          : glare ? 'Too high. The bulb shines straight into your eyes.'
            : 'Just right. You see each other, not the bulb.');
    };
    // The lamp can be pulled up and down directly, too.
    let from = null;
    const unit = () => view.querySelector('svg').getScreenCTM().a * 1.9;
    m('lamp').addEventListener('pointerdown', (e) => { from = { y: e.clientY, h: Number(range.value) }; m('lamp').setPointerCapture(e.pointerId); e.preventDefault(); });
    m('lamp').addEventListener('pointermove', (e) => { if (!from) return; range.value = from.h - (e.clientY - from.y) / unit(); range.dispatchEvent(new Event('input')); });
    ['pointerup', 'pointercancel'].forEach((n) => m('lamp').addEventListener(n, () => { from = null; }));
    m('lamp').style.touchAction = 'none';
    return { draw, unit: () => `${range.value} cm` };
  },

  layers({ m, say, buttons }) {
    const words = {
      '': 'Dark. You can hear the sofa, but you cannot find it.',
      ceiling: 'Bright and flat. Good for finding your keys, bad for an evening.',
      reading: 'You can read, but the rest of the room has disappeared.',
      corner: 'Pretty. Too dark to read anything.',
      'reading corner': 'An evening. One lamp to read by, one so the room is not black.',
      'ceiling reading': 'Bright enough for homework.',
      'ceiling corner': 'Fine for guests. Nobody can read in the chair.',
      'ceiling reading corner': 'Everything on. This is for cleaning.',
    };
    const draw = (now) => {
      const on = buttons.filter((b) => b.getAttribute('aria-pressed') === 'true').map((b) => b.dataset.set);
      ['ceiling', 'reading', 'corner'].forEach((n) => gsap.to(m(n), { attr: { opacity: on.includes(n) ? 1 : 0 }, duration: now === true ? 0 : time / 2 }));
      const dark = on.includes('ceiling') ? 0.05 : [0.72, 0.52, 0.34][on.length];
      gsap.to(m('dark'), { attr: { opacity: dark }, duration: now === true ? 0 : time });
      say(words[on.join(' ')]);
    };
    buttons.forEach((b) => b.addEventListener('click', () => { b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true')); draw(); }));
    return { draw: () => draw(true) };
  },

  bulb({ m, say, ranges }) {
    const get = (n) => Number(ranges.find((r) => r.name === n).value);
    const draw = () => {
      const [lm, k, cri] = ['lm', 'k', 'cri'].map(get);
      const colour = kelvin(k);
      m('lm').textContent = `${lm} lm`;
      m('k').textContent = `${k} K`;
      m('cri').textContent = `CRI ${cri}`;
      m('tint').setAttribute('fill', colour);
      m('globe').setAttribute('fill', colour);
      m('dim').setAttribute('opacity', Math.max(0, 0.62 - lm / 1800).toFixed(3));
      m('halo').setAttribute('opacity', Math.min(1, 0.25 + lm / 1300).toFixed(3));
      m('halo').ownerSVGElement.querySelectorAll('#g-bulb stop').forEach((s) => s.setAttribute('stop-color', colour));
      m('still').style.filter = `saturate(${(0.25 + ((cri - 70) / 28) * 0.85).toFixed(2)})`;
      const warm = k <= 3000 ? 'Warm' : k <= 4500 ? 'Neutral, like a workshop' : 'Blue and cold, like an office';
      const much = lm < 300 ? 'only enough for a bedside table' : lm < 650 ? 'soft enough for a corner' : 'bright enough for dinner';
      say(`${warm}, ${much}, and the fruit looks ${cri >= 90 ? 'real' : cri >= 80 ? 'a little grey' : 'days old'}.`);
    };
    return { draw, unit: (r) => ({ lm: `${r.value} lm`, k: `${r.value} K`, cri: r.value })[r.name] };
  },

  screen({ m, say, buttons }) {
    const spots = {
      back: { x: 78, y: 214, ray: 'M34 132 534 214 246 201', cone: 1, words: 'The lamp shines on the screen, and the screen shines it back at you.' },
      front: { x: 700, y: 214, ray: 'M652 126 246 200', cone: 1, words: 'You look past the screen, straight at the bulb.' },
      side: { x: 500, y: 300, ray: '', cone: 1, words: 'The light lands on your papers and stays off the screen.' },
    };
    const at = { ...spots.side, up: 0 };
    const move = (id) => {
      const to = spots[id];
      m('ray').setAttribute('visibility', 'hidden');
      const place = () => m('lamp').setAttribute('transform', `translate(${at.x} ${at.y - Math.sin(Math.PI * at.up) * 90})`);
      at.up = 0;
      gsap.to(at, { x: to.x, y: to.y, up: 1, duration: time, ease: 'power2.inOut', overwrite: true, onUpdate: place, onComplete() {
        place();
        if (!to.ray) return;
        m('ray').setAttribute('d', to.ray);
        m('ray').setAttribute('visibility', 'visible');
        const long = m('ray').getTotalLength();
        gsap.fromTo(m('ray'), { attr: { 'stroke-dasharray': long, 'stroke-dashoffset': long } }, { attr: { 'stroke-dashoffset': 0 }, duration: time });
      } });
      m('face').setAttribute('fill', id === 'back' ? '#fff3c9' : '#a9d6ee');
      say(to.words);
    };
    choose(buttons, move);
    return { draw() {} };
  },

  lining({ m, say, buttons }) {
    const kinds = {
      white: ['#fff6e8', '#ffdc9c', 0.5, '#fff8ea', 1, 'Bright and even. White paper looks white.'],
      shiny: ['#cfd6d6', '#ffe9bd', 0.55, '#fffdf4', 0.6, 'Bright, but you see the bulb twice more, in the metal.'],
      red: ['#d2382a', '#ff7a55', 0.3, '#f7b3a0', 0.45, 'Your book just turned pink.'],
      black: ['#1d2426', '#ffdc9c', 0.12, '#b9ae98', 0.15, 'The shade swallows most of the light. Good luck reading.'],
    };
    choose(buttons, (id) => {
      const [lining, beam, power, paper, spot, words] = kinds[id];
      gsap.to(m('lining'), { attr: { fill: lining }, duration: time });
      gsap.to(m('beam'), { attr: { fill: beam, opacity: power }, duration: time });
      gsap.to(m('paper'), { attr: { fill: paper }, duration: time });
      gsap.to(m('spot'), { attr: { opacity: spot, fill: id === 'red' ? '#ff9270' : '#ffe2ad' }, duration: time });
      m('mirror').setAttribute('visibility', id === 'shiny' ? 'visible' : 'hidden');
      say(words);
    });
    return { draw() {} };
  },
};

export function startJournal() {
  const figure = document.querySelector('.scene');
  const make = figure && scenes[figure.dataset.scene];
  if (make) {
    const verdict = figure.querySelector('[data-out=verdict]');
    const ranges = [...figure.querySelectorAll('input[type=range]')];
    const tool = make({
      m: (n) => figure.querySelector(`[data-m="${n}"]`),
      say: (text) => { if (verdict.textContent !== text) verdict.textContent = text; },
      ranges,
      buttons: [...figure.querySelectorAll('[data-set]')],
      view: figure.querySelector('.scene-view'),
    });
    const label = () => ranges.forEach((r) => {
      const text = tool.unit(r);
      r.nextElementSibling.textContent = text;
      r.setAttribute('aria-valuetext', text);
      r.style.setProperty('--fill', `${((r.value - r.min) / (r.max - r.min)) * 100}%`);
    });
    ranges.forEach((r) => r.addEventListener('input', () => { label(); tool.draw(); }));
    label();
    tool.draw();
    figure.classList.add('is-live');
  }
  // On a phone nothing hovers, so in the dark a room lights up when you reach it.
  if (matchMedia('(hover: none)').matches) {
    const seen = new IntersectionObserver((all) => all.forEach((e) => e.target.classList.toggle('is-lit', e.isIntersecting)), { rootMargin: '-35% 0px -35% 0px' });
    document.querySelectorAll('.nook').forEach((n) => seen.observe(n));
  }
}