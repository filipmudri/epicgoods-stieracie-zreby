/**
 * Stieracia vrstva nad tromi políčkami žrebu (canvas + destination-out).
 *
 * - funguje s myšou, perom aj prstom (Pointer Events),
 * - každé políčko sa odkryje samostatne, keď je zotretá dostatočná časť
 *   jeho stredu (tam, kde je emoji) – zvyšok políčka sa „odfúkne“,
 * - po odkrytí všetkých troch políčok vrstva zmizne a zavolá sa onComplete().
 */
/*
 * Náročnosť stierania – tieto tri čísla určujú, ako rýchlo sa žreb zotrie:
 *   BRUSH_RATIO       hrúbka „mince“ ako podiel šírky žrebu (menšie = viac ťahov)
 *   REVEAL_AREA       aká veľká časť stredu políčka sa meria (0.7 = stredných 70 %)
 *   REVEAL_THRESHOLD  koľko z meranej plochy musí byť zotreté (0.75 = 75 %)
 */
const BRUSH_RATIO = 0.026;
const BRUSH_MIN = 10;
const BRUSH_MAX = 15;
const REVEAL_AREA = 0.7;
const REVEAL_THRESHOLD = 0.75;
const SAMPLE_STEP = 4; // vzorkujeme každý 4. pixel – stačí a je to rýchle

export class ScratchCard {
  /**
   * @param {HTMLCanvasElement} canvas
   * @param {HTMLElement[]} cells
   * @param {{
   *   initialRevealed?: number[],
   *   onCellReveal?: (index: number) => void,
   *   onScratchStart?: () => void,
   *   onScratch?: (intensity: number) => void,
   *   onComplete?: () => void,
   * }} options
   */
  constructor(canvas, cells, options = {}) {
    this.canvas = canvas;
    this.ctx = canvas.getContext('2d', { willReadFrequently: true });
    this.cells = cells;
    this.options = options;
    this.revealed = cells.map((_, i) => (options.initialRevealed ?? []).includes(i));
    this.done = false;
    this.last = null;
    this.pointerId = null;
    this.checkQueued = false;

    this.handleDown = this.handleDown.bind(this);
    this.handleMove = this.handleMove.bind(this);
    this.handleUp = this.handleUp.bind(this);
    this.handleResize = this.handleResize.bind(this);

    canvas.addEventListener('pointerdown', this.handleDown);
    canvas.addEventListener('pointermove', this.handleMove);
    canvas.addEventListener('pointerup', this.handleUp);
    canvas.addEventListener('pointercancel', this.handleUp);
    canvas.addEventListener('lostpointercapture', this.handleUp);

    this.resizeObserver = new ResizeObserver(this.handleResize);
    this.resizeObserver.observe(canvas);

    this.setup();
  }

  setup() {
    const rect = this.canvas.getBoundingClientRect();
    this.dpr = Math.min(window.devicePixelRatio || 1, 2);
    this.width = rect.width;
    this.height = rect.height;
    this.canvas.width = Math.round(rect.width * this.dpr);
    this.canvas.height = Math.round(rect.height * this.dpr);
    this.ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
    this.brush = Math.max(BRUSH_MIN, Math.min(BRUSH_MAX, rect.width * BRUSH_RATIO));
    this.paintCover();
    // už odkryté políčka (napr. po opätovnom otvorení) hneď vyčistíme
    this.revealed.forEach((on, i) => on && this.clearCell(i));
  }

  handleResize() {
    const rect = this.canvas.getBoundingClientRect();
    if (this.done || Math.abs(rect.width - this.width) < 1) return;

    // Pri zmene veľkosti zachováme už zotreté miesta (preškálujeme obsah).
    const snapshot = document.createElement('canvas');
    snapshot.width = this.canvas.width;
    snapshot.height = this.canvas.height;
    snapshot.getContext('2d').drawImage(this.canvas, 0, 0);

    this.setup();
    this.ctx.save();
    this.ctx.setTransform(1, 0, 0, 1, 0, 0);
    this.ctx.globalCompositeOperation = 'copy';
    this.ctx.drawImage(snapshot, 0, 0, this.canvas.width, this.canvas.height);
    this.ctx.restore();
  }

  /** Strieborná stieracia vrstva – kovový gradient, šikmé linky a text. */
  paintCover() {
    const { ctx, width: w, height: h } = this;
    ctx.globalCompositeOperation = 'source-over';
    ctx.clearRect(0, 0, w, h);

    const radius = 16;
    ctx.save();
    ctx.beginPath();
    ctx.roundRect(0, 0, w, h, radius);
    ctx.clip();

    const metal = ctx.createLinearGradient(0, 0, w, h);
    metal.addColorStop(0, '#c8ccd5');
    metal.addColorStop(0.25, '#eceef2');
    metal.addColorStop(0.5, '#cfd3db');
    metal.addColorStop(0.75, '#f3f4f7');
    metal.addColorStop(1, '#c3c7d0');
    ctx.fillStyle = metal;
    ctx.fillRect(0, 0, w, h);

    // šikmé linky ako na Figma návrhu
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.55)';
    ctx.lineWidth = 1.2;
    for (let x = -h; x < w; x += 14) {
      ctx.beginPath();
      ctx.moveTo(x, h);
      ctx.lineTo(x + h, 0);
      ctx.stroke();
    }

    // jemné "trblietky"
    for (let i = 0; i < 90; i++) {
      ctx.fillStyle = `rgba(255,255,255,${0.25 + Math.random() * 0.5})`;
      ctx.fillRect(Math.random() * w, Math.random() * h, 1.4, 1.4);
    }

    // ružový vnútorný rámik
    ctx.strokeStyle = 'rgba(245, 0, 94, 0.35)';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.roundRect(5, 5, w - 10, h - 10, radius - 4);
    ctx.stroke();

    // „?“ nad každým políčkom – naznačuje, kde sú symboly
    const font = getComputedStyle(document.body).fontFamily;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    this.cells.forEach((_, i) => {
      const r = this.cellRect(i);
      ctx.fillStyle = 'rgba(125, 131, 148, 0.18)';
      ctx.font = `900 ${Math.round(r.h * 0.5)}px ${font}`;
      ctx.fillText('?', r.x + r.w / 2, r.y + r.h / 2 + 2);
    });

    ctx.fillStyle = '#7d8394';
    ctx.font = `800 ${Math.round(Math.min(24, w * 0.05))}px ${font}`;
    if ('letterSpacing' in ctx) ctx.letterSpacing = '2px';
    ctx.fillText('ZOTRI MA', w / 2, h / 2 - 8);
    if ('letterSpacing' in ctx) ctx.letterSpacing = '0px';
    ctx.font = `600 ${Math.round(Math.min(13, w * 0.03))}px ${font}`;
    ctx.fillStyle = '#8f95a4';
    ctx.fillText('a odhaľ svoju výhru', w / 2, h / 2 + 16);

    ctx.restore();
  }

  /** Obdĺžnik políčka v súradniciach canvasu (CSS px). */
  cellRect(index) {
    const canvasRect = this.canvas.getBoundingClientRect();
    const r = this.cells[index].getBoundingClientRect();
    return { x: r.left - canvasRect.left, y: r.top - canvasRect.top, w: r.width, h: r.height };
  }

  clearCell(index) {
    const { x, y, w, h } = this.cellRect(index);
    const { ctx } = this;
    ctx.save();
    ctx.globalCompositeOperation = 'destination-out';
    ctx.beginPath();
    ctx.roundRect(x - 3, y - 3, w + 6, h + 6, 16);
    ctx.fill();
    ctx.restore();
  }

  point(event) {
    const rect = this.canvas.getBoundingClientRect();
    return { x: event.clientX - rect.left, y: event.clientY - rect.top };
  }

  handleDown(event) {
    if (this.done || this.pointerId !== null) return;
    event.preventDefault();
    this.options.onScratchStart?.();
    this.pointerId = event.pointerId;
    this.canvas.setPointerCapture?.(event.pointerId);
    this.last = this.point(event);
    this.scratch(this.last, this.last);
  }

  handleMove(event) {
    if (event.pointerId !== this.pointerId || this.done) return;
    // coalesced events = plynulejšia čiara pri rýchlom pohybe
    const events = event.getCoalescedEvents?.() ?? [];
    for (const e of events.length ? events : [event]) {
      const p = this.point(e);
      this.scratch(this.last, p);
      this.last = p;
    }
  }

  handleUp(event) {
    if (event.pointerId !== this.pointerId) return;
    this.pointerId = null;
    this.last = null;
    this.check();
  }

  scratch(from, to) {
    const { ctx } = this;
    ctx.globalCompositeOperation = 'destination-out';
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.lineWidth = this.brush * 2;
    ctx.beginPath();
    ctx.moveTo(from.x, from.y);
    ctx.lineTo(to.x + 0.01, to.y);
    ctx.stroke();
    // intenzita pre zvuk: dĺžka ťahu v px (cca 30 px = plná intenzita)
    this.options.onScratch?.(Math.hypot(to.x - from.x, to.y - from.y) / 30);
    this.queueCheck();
  }

  queueCheck() {
    if (this.checkQueued) return;
    this.checkQueued = true;
    setTimeout(() => { this.checkQueued = false; this.check(); }, 100);
  }

  /** Zmeria odkrytú plochu v strede každého ešte zakrytého políčka. */
  check() {
    if (this.done) return;

    const data = this.ctx.getImageData(0, 0, this.canvas.width, this.canvas.height).data;
    const cw = this.canvas.width;
    const ch = this.canvas.height;

    this.cells.forEach((_, index) => {
      if (this.revealed[index]) return;

      const r = this.cellRect(index);
      // meraná plocha v strede políčka (tam, kde je emoji)
      const m = (1 - REVEAL_AREA) / 2;
      const x0 = Math.max(0, Math.round((r.x + r.w * m) * this.dpr));
      const x1 = Math.min(cw, Math.round((r.x + r.w * (1 - m)) * this.dpr));
      const y0 = Math.max(0, Math.round((r.y + r.h * m) * this.dpr));
      const y1 = Math.min(ch, Math.round((r.y + r.h * (1 - m)) * this.dpr));

      let total = 0;
      let clear = 0;
      for (let y = y0; y < y1; y += SAMPLE_STEP) {
        for (let x = x0; x < x1; x += SAMPLE_STEP) {
          total++;
          if (data[(y * cw + x) * 4 + 3] < 64) clear++;
        }
      }

      if (total > 0 && clear / total >= REVEAL_THRESHOLD) this.revealCell(index);
    });
  }

  revealCell(index) {
    if (this.revealed[index] || this.done) return;
    this.revealed[index] = true;
    this.clearCell(index);
    this.options.onCellReveal?.(index);

    if (this.revealed.every(Boolean)) {
      // krátka pauza, nech vynikne posledné políčko
      setTimeout(() => this.complete(), 350);
    }
  }

  /** Odhalí zostávajúce políčka postupne (tlačidlo „Odhaliť naraz“). */
  revealAll() {
    if (this.done) return;
    const remaining = this.revealed.map((on, i) => (on ? null : i)).filter((i) => i !== null);
    remaining.forEach((index, order) => setTimeout(() => this.revealCell(index), order * 260));
  }

  complete() {
    if (this.done) return;
    this.done = true;
    this.canvas.classList.add('is-done');
    this.options.onComplete?.();
  }

  destroy() {
    this.done = true;
    this.resizeObserver.disconnect();
    this.canvas.removeEventListener('pointerdown', this.handleDown);
    this.canvas.removeEventListener('pointermove', this.handleMove);
    this.canvas.removeEventListener('pointerup', this.handleUp);
    this.canvas.removeEventListener('pointercancel', this.handleUp);
    this.canvas.removeEventListener('lostpointercapture', this.handleUp);
  }
}
