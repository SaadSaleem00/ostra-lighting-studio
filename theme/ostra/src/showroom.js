// One long room with every lamp in it. The camera walks along it as the page scrolls.
import {
  AdditiveBlending, Color, CylinderGeometry, DirectionalLight, Group, MathUtils, Mesh, MeshStandardMaterial, NeutralToneMapping,
  PCFShadowMap, PMREMGenerator, PerspectiveCamera, PlaneGeometry, PointLight, Raycaster, Scene, SphereGeometry, Sprite,
  SpriteMaterial, Vector2, Vector3, WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import gsap from 'gsap';
import { SHAPES, WARM, glowTexture, makeMats } from './lamp.js';

const GAP = 5.4;
const LIFT = { fungo: 0.55, perla: 0.95, gancio: 0.35, pila: 0.2, piatto: 0.55, campana: 0.75 };

export class Showroom {
  constructor(canvas, lamps, { lit = true, calm = false } = {}) {
    this.canvas = canvas;
    this.calm = calm;
    this.on = lit;
    this.at = 0; // 0 = the whole room, 1 = first lamp, 2 = second lamp...
    this.sway = { x: 0, y: 0 };
    const small = innerWidth < 800;

    const renderer = (this.renderer = new WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' }));
    renderer.setPixelRatio(Math.min(devicePixelRatio, small ? 1.5 : 1.75));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFShadowMap;
    renderer.shadowMap.autoUpdate = false; // Nothing in the room moves, so shadows are drawn once.
    renderer.toneMapping = NeutralToneMapping;
    this.scene = new Scene();
    const pmrem = new PMREMGenerator(renderer);
    this.scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    pmrem.dispose();
    this.camera = new PerspectiveCamera(30, 1, 0.1, 90);
    this.day = new DirectionalLight(0xdfe9ff, 0.5);
    this.day.position.set(-6, 6, 8);
    this.scene.add(this.day);

    const halo = glowTexture();
    this.lamps = lamps.map((data, i) => this.place(data, i, lamps.length, halo, small ? 512 : 1024));
    renderer.shadowMap.needsUpdate = true;
    this.shown = this.lamps.map((_, i) => i);
    this.lamps.forEach((lamp) => this.glow(lamp));

    new ResizeObserver(() => this.resize()).observe(canvas);
    new IntersectionObserver(([e]) => { this.visible = e.isIntersecting; this.tick(); }).observe(canvas);
    document.addEventListener('visibilitychange', () => this.tick());
    addEventListener('pointermove', (e) => {
      if (e.pointerType === 'touch' || calm) return;
      this.sway.x = e.clientX / innerWidth - 0.5;
      this.sway.y = e.clientY / innerHeight - 0.5;
    }, { passive: true });
    this.resize();
  }

  place(data, i, count, halo, shadowSize) {
    const x = i * GAP;
    const wall = new MeshStandardMaterial({ color: new Color(data.wall), roughness: 0.95, envMapIntensity: 0.45 });
    // The first and last panels run on, so the room never shows its edges.
    const left = i === 0 ? 40 : GAP / 2;
    const right = i === count - 1 ? 40 : GAP / 2;
    const width = left + right;
    const back = new Mesh(new PlaneGeometry(width, 26), wall);
    back.position.set(x + (right - left) / 2, 13, -1.6);
    const floor = new Mesh(new PlaneGeometry(width, 40), wall);
    floor.rotation.x = -Math.PI / 2;
    floor.position.set(x + (right - left) / 2, 0, 18.4);
    back.receiveShadow = floor.receiveShadow = true;

    const mats = makeMats();
    mats.shade.color.set(data.shade);
    const spec = (SHAPES[data.shape] || SHAPES.fungo)(mats);
    const group = new Group();
    Object.values(spec.parts).forEach((p) => group.add(p));
    const y = LIFT[data.shape] ?? 0.4;
    if (!spec.hangs) {
      const plinth = new Mesh(new CylinderGeometry(0.82, 0.82, y, 72), wall);
      plinth.position.set(0, -y / 2, 0);
      plinth.castShadow = plinth.receiveShadow = true;
      group.add(plinth);
    }
    if (!spec.glass) {
      const bulb = new Mesh(new SphereGeometry(spec.small ? 0.1 : 0.16, 32, 24), mats.bulb);
      bulb.position.set(spec.lightX || 0, spec.light, 0);
      group.add(bulb);
    }
    const light = new PointLight(WARM, 0, GAP * 2.2, 1.7);
    light.castShadow = true;
    light.shadow.mapSize.set(shadowSize, shadowSize);
    light.shadow.bias = -0.0015;
    light.shadow.normalBias = 0.02;
    light.shadow.radius = 5;
    light.shadow.camera.near = 0.03;
    light.position.set(spec.lightX || 0, spec.light, 0);
    const glow = new Sprite(new SpriteMaterial({ map: halo, blending: AdditiveBlending, depthWrite: false, transparent: true, opacity: 0 }));
    glow.scale.setScalar(spec.glass ? 5 : 2.4);
    glow.position.copy(light.position);
    group.add(light, glow);
    group.position.set(x, y, 0);
    this.scene.add(back, floor, group);
    return { ...data, x, y, spec, mats, group, light, halo: glow, level: { v: 0 }, chosen: true, want: -1 };
  }

  /** Each lamp has its own switch: the room light, the filter, and which lamp you stand in front of. */
  glow(lamp, instant = false) {
    const index = this.lamps.indexOf(lamp);
    const focus = Math.round(this.at);
    const near = focus === 0 || this.shown[focus - 1] === index;
    const want = !this.on || !lamp.chosen ? 0 : near ? 1 : 0.3;
    if (want === lamp.want) return;
    const start = lamp.want < 0;
    lamp.want = want;
    const apply = () => {
      const { v } = lamp.level;
      lamp.light.intensity = v * (lamp.spec.glass ? 13 : 17);
      lamp.mats.bulb.emissiveIntensity = v * 5;
      lamp.mats.lining.emissiveIntensity = v * 0.35;
      lamp.mats.opal.emissiveIntensity = v * 0.95;
      lamp.halo.material.opacity = v * 0.22;
    };
    // On arrival the lamps come on one after another down the room.
    gsap.to(lamp.level, { v: want, duration: this.calm || instant ? 0 : 0.7, delay: start && !this.calm ? 0.25 + index * 0.16 : 0, ease: 'power2.out', overwrite: true, onUpdate: apply, onComplete: apply });
  }

  relight() {
    this.scene.environmentIntensity = this.on ? 0.26 : 0.42;
    this.day.intensity = this.on ? 0.32 : 0.55;
    this.lamps.forEach((lamp) => this.glow(lamp));
  }

  setLit(on) { this.on = on; this.relight(); }

  choose(slugs) {
    this.lamps.forEach((lamp) => { lamp.chosen = slugs.includes(lamp.slug); });
    this.shown = this.lamps.map((l, i) => (l.chosen ? i : -1)).filter((i) => i >= 0);
    this.relight();
  }

  walk(at) {
    this.at = at;
    this.lamps.forEach((lamp) => this.glow(lamp));
  }

  /** Where the camera stands for a stop. */
  stand(stop) {
    const wide = this.wide;
    if (stop === 0) {
      // From the far end, looking back along the wall: the title sits over the small, distant lamps.
      const end = (this.lamps.length - 1) * GAP;
      const back = Math.min(end, 17);
      return wide
        ? { p: new Vector3(end + 7.4, 3.3, 12.4), t: new Vector3(end - back * 0.53, 1.5, -1.2), ox: 0, oy: 0.2 }
        : { p: new Vector3(end + 6.5, 4.2, 15), t: new Vector3(end - back * 0.42, 1.6, -1.2), ox: 0, oy: 0.16 };
    }
    const lamp = this.lamps[this.shown[Math.min(stop, this.shown.length) - 1]] || this.lamps[0];
    const y = lamp.y + 1.05;
    return wide
      ? { p: new Vector3(lamp.x - 0.5, y + 0.45, 6.5), t: new Vector3(lamp.x, y, 0), ox: 0.2, oy: 0 }
      : { p: new Vector3(lamp.x - 0.4, y + 0.5, 12.6), t: new Vector3(lamp.x, y, 0), ox: 0, oy: -0.27 };
  }

  resize() {
    const w = this.canvas.clientWidth;
    const h = this.canvas.clientHeight;
    if (!w || !h) return;
    this.w = w;
    this.h = h;
    this.wide = w / h > 1;
    this.renderer.setSize(w, h, false);
    this.camera.aspect = w / h;
    this.draw();
  }

  draw() {
    const from = Math.floor(this.at);
    const t = MathUtils.smoothstep(this.at - from, 0.15, 0.85);
    const a = this.stand(from);
    const b = this.stand(from + 1);
    const c = this.camera;
    c.position.lerpVectors(a.p, b.p, t);
    // Step back a little between lamps, as you would when walking.
    if (from > 0) c.position.z += Math.sin(t * Math.PI) * 1.6;
    this.drift = this.drift || { x: 0, y: 0 };
    this.drift.x += (this.sway.x - this.drift.x) * 0.05;
    this.drift.y += (this.sway.y - this.drift.y) * 0.05;
    c.position.x += this.drift.x * 0.9;
    c.position.y -= this.drift.y * 0.35;
    c.lookAt(a.t.lerp(b.t, t));
    c.setViewOffset(this.w, this.h, -this.w * MathUtils.lerp(a.ox, b.ox, t), -this.h * MathUtils.lerp(a.oy, b.oy, t), this.w, this.h);
    c.updateProjectionMatrix();
    this.renderer.render(this.scene, c);
  }

  /** Which lamp is under the pointer? Returns its slug. */
  pick(clientX, clientY) {
    const box = this.canvas.getBoundingClientRect();
    this.ray = this.ray || new Raycaster();
    this.ray.setFromCamera(new Vector2(((clientX - box.left) / box.width) * 2 - 1, 1 - ((clientY - box.top) / box.height) * 2), this.camera);
    const hit = this.lamps.find((l) => l.chosen && this.ray.intersectObject(l.group, true).some((h) => !h.object.isSprite));
    return hit?.slug;
  }

  tick() {
    if (this.running || !this.visible || document.hidden) return;
    this.running = true;
    const loop = () => {
      if (!this.visible || document.hidden) { this.running = false; return; }
      this.draw();
      requestAnimationFrame(loop);
    };
    requestAnimationFrame(loop);
  }
}