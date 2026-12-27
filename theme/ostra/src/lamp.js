// The 3D lamp stage. Every lamp is built from code, so there are no model files to load.
import {
  NeutralToneMapping, AdditiveBlending, BackSide, CanvasTexture, CatmullRomCurve3, Color,
  CylinderGeometry, DirectionalLight, DoubleSide, Group, LatheGeometry, MathUtils, Mesh,
  MeshPhysicalMaterial, MeshStandardMaterial, PCFShadowMap, PMREMGenerator, PerspectiveCamera,
  PlaneGeometry, PointLight, Scene, SphereGeometry, SplineCurve, Sprite, SpriteMaterial,
  TubeGeometry, Vector2, Vector3, WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import gsap from 'gsap';

export const WARM = 0xffc98a;
const v2 = (list) => list.map(([x, y]) => new Vector2(x, y));
const smooth = (list, n = 60) => new SplineCurve(v2(list)).getPoints(n).map((p) => new Vector2(Math.max(p.x, 0), p.y));
const lathe = (points) => new LatheGeometry(points, 96);

function solid(geometry, material) {
  const mesh = new Mesh(geometry, material);
  mesh.castShadow = true;
  mesh.receiveShadow = true;
  return mesh;
}

/** A shade is coloured outside and white inside, like an enamelled one. */
export function shell(points, mats) {
  const group = new Group();
  const geometry = lathe(points);
  const outside = solid(geometry, mats.shade);
  const inside = new Mesh(geometry, mats.lining);
  group.add(outside, inside);
  return group;
}

function rounded(r, y0, y1, bevel = 0.05) {
  return v2([[0, y0], [r - bevel, y0], [r - bevel * 0.3, y0 + bevel * 0.3], [r, y0 + bevel], [r, y1 - bevel], [r - bevel * 0.3, y1 - bevel * 0.3], [r - bevel, y1], [0, y1]]);
}

export const cord = (y, mats) => {
  const mesh = solid(new CylinderGeometry(0.014, 0.014, 6, 8), mats.dark);
  mesh.position.y = y + 3;
  return mesh;
};

export const SHAPES = {
  fungo(m) {
    const arc = Array.from({ length: 49 }, (_, i) => {
      const a = (i / 48) * Math.PI * 0.5;
      return new Vector2(Math.cos(a) * 0.98, 1.14 + Math.sin(a) * 0.66);
    });
    const stem = solid(lathe(smooth([[0.4, 0.1], [0.24, 0.24], [0.15, 0.55], [0.13, 0.95], [0.13, 1.22]])), m.shade);
    return { light: 1.36, parts: { shade: shell(arc, m), stem, base: solid(lathe(rounded(0.6, 0, 0.12)), m.shade) } };
  },
  piatto(m) {
    const shade = shell(v2([[1.22, 1.5], [1.2, 1.53], [0.32, 1.92], [0.2, 2.0], [0.17, 2.18], [0.05, 2.22], [0, 2.22]]), m);
    return { light: 1.72, hangs: true, parts: { shade, cord: cord(2.2, m) } };
  },
  perla(m) {
    const globe = new Mesh(new SphereGeometry(0.72, 64, 48), m.opal);
    globe.position.y = 1.16;
    const base = solid(lathe(rounded(0.44, 0, 0.56, 0.06)), m.shade);
    return { light: 1.16, glass: true, parts: { shade: globe, base } };
  },
  gancio(m) {
    const curve = new CatmullRomCurve3([[-0.42, 0.05], [-0.42, 0.7], [-0.42, 1.45], [-0.3, 1.88], [0.04, 2.02], [0.36, 1.84], [0.44, 1.6]].map(([x, y]) => new Vector3(x, y, 0)));
    const stem = solid(new TubeGeometry(curve, 90, 0.036, 16), m.metal);
    const base = solid(lathe(rounded(0.46, 0, 0.09, 0.03)), m.shade);
    base.position.x = -0.3;
    const shade = shell(v2([[0.52, 1.02], [0.5, 1.06], [0.2, 1.5], [0.12, 1.62], [0, 1.64]]), m);
    shade.position.x = 0.44;
    return { light: 1.24, lightX: 0.44, small: true, parts: { shade, stem, base } };
  },
  pila(m) {
    const shade = new Group();
    [0.62, 0.56, 0.5, 0.44].forEach((r, i) => {
      const y = 0.22 + i * 0.4;
      shade.add(new Mesh(lathe(smooth([[0.2, y], [r * 0.82, y + 0.03], [r, y + 0.2], [r * 0.82, y + 0.37], [0.2, y + 0.4]], 40)), m.opal));
    });
    const base = new Group();
    const cap = solid(lathe(rounded(0.24, 1.82, 1.94, 0.04)), m.shade);
    base.add(solid(lathe(rounded(0.52, 0, 0.23)), m.shade), cap);
    return { light: 1.02, glass: true, parts: { shade, base } };
  },
  campana(m) {
    const shade = shell(smooth([[0.88, 1.2], [0.84, 1.27], [0.64, 1.48], [0.54, 1.82], [0.47, 2.12], [0.3, 2.34], [0, 2.4]]), m);
    return { light: 1.46, hangs: true, parts: { shade, cord: cord(2.38, m) } };
  },
};

export function glowTexture() {
  const c = document.createElement('canvas');
  c.width = c.height = 128;
  const g = c.getContext('2d');
  const r = g.createRadialGradient(64, 64, 0, 64, 64, 64);
  r.addColorStop(0, 'rgba(255,225,180,1)');
  r.addColorStop(0.25, 'rgba(255,200,140,.35)');
  r.addColorStop(1, 'rgba(255,180,110,0)');
  g.fillStyle = r;
  g.fillRect(0, 0, 128, 128);
  return new CanvasTexture(c);
}

export const makeMats = () => ({
  shade: new MeshPhysicalMaterial({ roughness: 0.32, clearcoat: 0.7, clearcoatRoughness: 0.2, envMapIntensity: 2.1, shadowSide: DoubleSide }),
  lining: new MeshStandardMaterial({ color: 0xfff4e2, roughness: 0.7, side: BackSide, emissive: WARM }),
  opal: new MeshPhysicalMaterial({ color: 0xfff3e2, roughness: 0.28, clearcoat: 0.6, emissive: 0xffbf7a }),
  metal: new MeshStandardMaterial({ color: 0xd9dcd8, metalness: 1, roughness: 0.25 }),
  dark: new MeshStandardMaterial({ color: 0x15191a, roughness: 0.7 }),
  bulb: new MeshStandardMaterial({ color: 0xffffff, roughness: 0.4, emissive: 0xffd9a6 }),
});

export class LampStage {
  /** offset: how far to push the lamp off centre, as a share of the canvas (x right, y down). */
  constructor(canvas, { shape, shade, wall, lit = true, offset = () => [0, 0], distance = () => 6.4, drag = false, still = false, managed = false }) {
    this.canvas = canvas;
    this.offset = offset;
    this.distance = distance;
    this.still = still;
    this.asleep = managed; // a managed stage draws nothing until ready() and is paused from outside
    this.lit = { v: lit ? 1 : 0 };
    this.burst = 0;
    this.aim = { x: 0, y: 0 };
    this.view = { x: 0, y: 0 };

    const renderer = (this.renderer = new WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance', preserveDrawingBuffer: still }));
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.75));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFShadowMap;
    renderer.shadowMap.autoUpdate = false;
    renderer.shadowMap.needsUpdate = true;
    renderer.toneMapping = NeutralToneMapping;

    const scene = (this.scene = new Scene());
    const pmrem = new PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    pmrem.dispose();
    this.camera = new PerspectiveCamera(30, 1, 0.1, 60);

    this.wallColor = new Color(wall);
    this.wallMat = new MeshStandardMaterial({ color: this.wallColor, roughness: 0.95, envMapIntensity: 0.5 });
    this.tableMat = new MeshStandardMaterial({ color: this.wallColor, roughness: 0.6, envMapIntensity: 0.5 });
    const wallMesh = new Mesh(new PlaneGeometry(60, 30), this.wallMat);
    wallMesh.position.set(0, 10, -1.5);
    const table = new Mesh(new PlaneGeometry(60, 30), this.tableMat);
    table.rotation.x = -Math.PI / 2;
    table.position.z = 13.5;
    wallMesh.receiveShadow = table.receiveShadow = true;
    scene.add(wallMesh, table);

    this.daylight = new DirectionalLight(0xdfe9ff, 0.55);
    this.daylight.position.set(-4, 5, 6);
    this.bulbLight = new PointLight(WARM, 0, 0, 1.7);
    this.bulbLight.castShadow = true;
    this.bulbLight.shadow.mapSize.set(1024, 1024);
    this.bulbLight.shadow.bias = -0.0015;
    this.bulbLight.shadow.normalBias = 0.02;
    this.bulbLight.shadow.radius = 5;
    this.bulbLight.shadow.camera.near = 0.03;
    this.bulbLight.shadow.camera.far = 30;
    scene.add(this.daylight);

    this.mats = makeMats();
    this.halo = new Sprite(new SpriteMaterial({ map: glowTexture(), blending: AdditiveBlending, depthWrite: false, transparent: true }));

    this.rig = new Group();
    scene.add(this.rig);
    this.build(shape, shade);

    if (!still) {
      if (drag) this.enableDrag();
      else window.addEventListener('pointermove', (e) => {
        if (e.pointerType === 'touch') return;
        this.aim.x = (e.clientX / innerWidth - 0.5) * 0.5;
        this.aim.y = (e.clientY / innerHeight - 0.5) * 0.12;
      }, { passive: true });
      new ResizeObserver(() => this.resize()).observe(canvas);
      if (!managed) new IntersectionObserver(([entry]) => {
        this.visible = entry.isIntersecting;
        this.tick();
      }).observe(canvas);
      document.addEventListener('visibilitychange', () => this.tick());
    }
    this.resize();
  }

  build(shape, shade) {
    if (this.model) {
      this.rig.remove(this.model.group);
      this.model.group.traverse((o) => o.geometry && !o.isSprite && o.geometry.dispose());
    }
    this.mats.shade.color.set(shade);
    const spec = (SHAPES[shape] || SHAPES.fungo)(this.mats);
    const group = new Group();
    Object.values(spec.parts).forEach((p) => group.add(p));

    const lamp = new Group();
    if (!spec.glass) {
      const bulb = new Mesh(new SphereGeometry(spec.small ? 0.1 : 0.16, 32, 24), this.mats.bulb);
      const neck = new Mesh(new CylinderGeometry(0.07, 0.07, 0.16, 24), this.mats.metal);
      neck.position.y = spec.hangs || spec.small ? 0.2 : -0.18;
      lamp.add(bulb, neck);
    }
    lamp.add(this.bulbLight, this.halo);
    this.halo.scale.setScalar(spec.glass ? 5 : 2.4);
    lamp.position.set(spec.lightX || 0, spec.light, 0);
    group.add(lamp);
    this.rig.add(group);
    this.model = { ...spec, group, lamp };
    this.setBurst(this.burst);
    this.applyLight();
  }

  applyLight() {
    const v = this.lit.v;
    const glass = this.model.glass;
    this.bulbLight.intensity = v * (glass ? 13 : 17);
    this.mats.bulb.emissiveIntensity = v * 5;
    this.mats.lining.emissiveIntensity = v * 0.35;
    this.mats.opal.emissiveIntensity = v * 0.95;
    this.halo.material.opacity = v * (glass ? 0.22 : 0.22);
    this.scene.environmentIntensity = 0.42 - v * 0.16;
    this.daylight.intensity = 0.55 - v * 0.2;
  }

  setLit(on, instant = false) {
    gsap.killTweensOf(this.lit);
    if (instant || this.still) {
      this.lit.v = on ? 1 : 0;
      this.applyLight();
      return this.render();
    }
    const tl = gsap.timeline({ onUpdate: () => this.applyLight() });
    if (on) tl.to(this.lit, { v: 0.5, duration: 0.05 }).to(this.lit, { v: 0.12, duration: 0.07 }).to(this.lit, { v: 1, duration: 0.6, ease: 'power2.out' });
    else tl.to(this.lit, { v: 0, duration: 0.28, ease: 'power3.out' });
  }

  /** Hoist the current lamp out, repaint the wall, lower the next one in. */
  swap({ shape, shade, wall }, on, reduced = false) {
    this.swapping?.kill();
    const next = new Color(wall);
    if (reduced) {
      this.wallMat.color.copy(next);
      this.tableMat.color.copy(next);
      this.build(shape, shade);
      return this.setLit(on, true);
    }
    gsap.killTweensOf(this.lit);
    this.swapping = gsap.timeline({ onUpdate: () => this.applyLight() })
      .to(this.lit, { v: 0, duration: 0.18 })
      .to(this.rig.position, { y: 4, duration: 0.5, ease: 'power2.in' }, 0.05)
      .to([this.wallMat.color, this.tableMat.color], { r: next.r, g: next.g, b: next.b, duration: 0.7 }, 0.15)
      .add(() => this.build(shape, shade))
      .to(this.rig.position, { y: 0, duration: 0.85, ease: 'power3.out' })
      .add(() => this.setLit(on), '-=0.25');
  }

  /** 0 = assembled, 1 = taken apart. */
  setBurst(t) {
    this.burst = t;
    const { parts, lamp, light } = this.model;
    if (parts.stem && !this.model.small) {
      parts.shade.position.y = t * 1.15;
      lamp.position.y = light + t * 0.62;
      parts.stem.position.y = t * 0.3;
    }
  }

  enableDrag() {
    let from = null;
    this.canvas.style.touchAction = 'pan-y';
    this.canvas.addEventListener('pointerdown', (e) => {
      from = { x: e.clientX, y: e.clientY, ax: this.aim.x, ay: this.aim.y };
      this.canvas.setPointerCapture(e.pointerId);
    });
    this.canvas.addEventListener('pointermove', (e) => {
      if (!from) return;
      this.aim.x = MathUtils.clamp(from.ax - (e.clientX - from.x) * 0.005, -0.9, 0.9);
      this.aim.y = MathUtils.clamp(from.ay + (e.clientY - from.y) * 0.004, -0.17, 0.75);
    });
    const end = () => { from = null; };
    this.canvas.addEventListener('pointerup', end);
    this.canvas.addEventListener('pointercancel', end);
  }

  nudge(dx, dy) {
    this.aim.x = MathUtils.clamp(this.aim.x + dx, -0.9, 0.9);
    this.aim.y = MathUtils.clamp(this.aim.y + dy, -0.17, 0.75);
  }

  resize() {
    const w = this.canvas.clientWidth;
    const h = this.canvas.clientHeight;
    if (!w || !h) return;
    this.renderer.setSize(w, h, false);
    this.camera.aspect = w / h;
    const [x, y] = this.offset(w, h);
    this.camera.setViewOffset(w, h, -w * x, -h * y, w, h);
    this.camera.updateProjectionMatrix();
    this.render();
  }

  /** Prepare the graphics in the background, then draw the first picture. */
  async ready() {
    await this.renderer.compileAsync(this.scene, this.camera);
    this.asleep = false;
    this.resize();
  }

  show(visible) {
    if (this.visible === visible) return;
    this.visible = visible;
    this.tick();
  }

  render() {
    if (this.asleep) return;
    // Shadows cost the most, so they are redrawn only when the lamp has moved or changed.
    const pose = `  `;
    if (pose !== this.pose) { this.pose = pose; this.renderer.shadowMap.needsUpdate = true; }
    const d = this.distance(this.canvas.clientWidth, this.canvas.clientHeight);
    const { x, y } = this.view;
    this.camera.position.set(Math.sin(x) * d, 1.55 + Math.sin(y) * d, Math.cos(x) * Math.cos(y) * d);
    this.camera.lookAt(0, 1.12 + this.burst * 0.45, 0);
    this.renderer.render(this.scene, this.camera);
  }

  tick() {
    if (this.running || !this.visible || document.hidden) return;
    this.running = true;
    let before = 0;
    let slow = 0;
    const loop = (time) => {
      if (!this.visible || document.hidden) { this.running = false; return; }
      this.view.x += (this.aim.x - this.view.x) * 0.06;
      this.view.y += (this.aim.y - this.view.y) * 0.06;
      // Hanging lamps sway a little, as they would in a draught.
      this.rig.rotation.z = this.model.hangs && !this.calm ? Math.sin(time / 1400) * 0.012 : 0;
      // If this computer cannot keep up, draw fewer pixels instead of fewer pictures.
      if (before) slow = slow * 0.95 + (time - before > 22 ? 0.05 : 0);
      before = time;
      const ratio = this.renderer.getPixelRatio();
      if (slow > 0.4 && ratio > 0.8) { slow = 0; this.renderer.setPixelRatio(Math.max(0.75, ratio - 0.25)); this.resize(); } else this.render();
      requestAnimationFrame(loop);
    };
    requestAnimationFrame(loop);
  }
}
