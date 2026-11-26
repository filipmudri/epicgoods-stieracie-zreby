/**
 * Zvuky žrebu generované cez Web Audio API – žiadne audio súbory ani licencie.
 *
 *  - scratch(intensity)  šúchanie počas stierania (filtrovaný šum, hlasitosť podľa rýchlosti)
 *  - reveal()            „šuch“ keď strieborná vrstva zmizne
 *  - win()               veselá znelka + cinknutie mince
 *  - lose()              jemné „wah-wah“
 *
 * AudioContext sa smie spustiť až po akcii používateľa, preto unlock()
 * voláme pri kliknutí na „Zobraziť žreb“.
 */
const STORAGE_KEY = 'epic-scratch-muted';

class ScratchSound {
  constructor() {
    this.ctx = null;
    this.master = null;
    this.noise = null;
    this.scratchGain = null;
    this.idleTimer = null;
    try {
      this.muted = localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
      this.muted = false;
    }
  }

  get supported() {
    return typeof window.AudioContext === 'function' || typeof window.webkitAudioContext === 'function';
  }

  /** Vytvorí / prebudí AudioContext – volať v obsluhe kliknutia. */
  unlock() {
    if (!this.supported) return;
    if (!this.ctx) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      this.ctx = new Ctx();
      this.master = this.ctx.createGain();
      this.master.gain.value = this.muted ? 0 : 0.9;
      this.master.connect(this.ctx.destination);
    }
    if (this.ctx.state === 'suspended') this.ctx.resume();
  }

  setMuted(muted) {
    this.muted = muted;
    try { localStorage.setItem(STORAGE_KEY, muted ? '1' : '0'); } catch { /* súkromné okno */ }
    if (this.master) this.master.gain.setTargetAtTime(muted ? 0 : 0.9, this.ctx.currentTime, 0.02);
    if (muted) this.stopScratch();
  }

  get ready() {
    return this.ctx && this.ctx.state === 'running' && !this.muted;
  }

  /* ---------- stieranie ---------- */

  ensureNoise() {
    if (this.noise) return;
    const { ctx } = this;

    // 2 s bieleho šumu v slučke
    const buffer = ctx.createBuffer(1, ctx.sampleRate * 2, ctx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < data.length; i++) data[i] = Math.random() * 2 - 1;

    const source = ctx.createBufferSource();
    source.buffer = buffer;
    source.loop = true;

    // pásmový filter = „papierový“ zvuk mince na striebornej vrstve
    const band = ctx.createBiquadFilter();
    band.type = 'bandpass';
    band.frequency.value = 2600;
    band.Q.value = 0.7;

    const high = ctx.createBiquadFilter();
    high.type = 'highpass';
    high.frequency.value = 900;

    this.scratchGain = ctx.createGain();
    this.scratchGain.gain.value = 0;

    source.connect(band).connect(high).connect(this.scratchGain).connect(this.master);
    source.start();
    this.noise = { source, band };
  }

  /** @param {number} intensity 0 – 1 (rýchlosť ťahu) */
  scratch(intensity) {
    if (!this.ready) return;
    this.ensureNoise();

    const now = this.ctx.currentTime;
    const level = 0.05 + Math.min(1, intensity) * 0.22;
    this.scratchGain.gain.setTargetAtTime(level, now, 0.015);
    // rýchlejší ťah = vyšší tón šúchania
    this.noise.band.frequency.setTargetAtTime(2000 + Math.min(1, intensity) * 2200, now, 0.05);

    clearTimeout(this.idleTimer);
    this.idleTimer = setTimeout(() => this.stopScratch(), 70);
  }

  stopScratch() {
    clearTimeout(this.idleTimer);
    if (this.scratchGain && this.ctx) this.scratchGain.gain.setTargetAtTime(0, this.ctx.currentTime, 0.03);
  }

  /* ---------- efekty ---------- */

  tone(freq, start, duration, { type = 'sine', volume = 0.2, attack = 0.01, slideTo = null } = {}) {
    const { ctx } = this;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, start);
    if (slideTo) osc.frequency.exponentialRampToValueAtTime(slideTo, start + duration);
    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(volume, start + attack);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
    osc.connect(gain).connect(this.master);
    osc.start(start);
    osc.stop(start + duration + 0.05);
  }

  /** Krátky „šuch“ – vrstva sa rozplynie. */
  reveal() {
    if (!this.ready) return;
    this.stopScratch();
    this.ensureNoise();
    const now = this.ctx.currentTime;
    this.noise.band.frequency.setValueAtTime(1200, now);
    this.noise.band.frequency.exponentialRampToValueAtTime(6000, now + 0.35);
    this.scratchGain.gain.setValueAtTime(0.0001, now);
    this.scratchGain.gain.exponentialRampToValueAtTime(0.18, now + 0.06);
    this.scratchGain.gain.exponentialRampToValueAtTime(0.0001, now + 0.4);
  }

  /** Odkryté políčko – „pop“, každé ďalšie o kúsok vyššie. */
  pop(step = 0) {
    if (!this.ready) return;
    const t = this.ctx.currentTime;
    const base = [587.33, 739.99, 880][Math.min(step, 2)]; // D5, F#5, A5
    this.tone(base * 0.5, t, 0.12, { type: 'sine', volume: 0.22, attack: 0.004, slideTo: base });
    this.tone(base * 2, t + 0.02, 0.12, { type: 'sine', volume: 0.05, attack: 0.004 });
  }

  /** Dve rovnaké – napätie: dva tlmené „údery srdca“ a stúpajúci tón. */
  tease() {
    if (!this.ready) return;
    const t = this.ctx.currentTime + 0.08;
    this.tone(110, t, 0.16, { type: 'sine', volume: 0.3, attack: 0.005, slideTo: 70 });
    this.tone(110, t + 0.22, 0.16, { type: 'sine', volume: 0.24, attack: 0.005, slideTo: 70 });
    this.tone(440, t + 0.1, 0.7, { type: 'triangle', volume: 0.03, attack: 0.3, slideTo: 660 });
  }

  /** Výhra: vzostupné arpeggio C dur + cinknutie. */
  win() {
    if (!this.ready) return;
    const t = this.ctx.currentTime + 0.05;
    const notes = [523.25, 659.25, 783.99, 1046.5]; // C5 E5 G5 C6
    notes.forEach((f, i) => {
      this.tone(f, t + i * 0.09, 0.32, { type: 'triangle', volume: 0.16 });
      this.tone(f * 2, t + i * 0.09, 0.18, { type: 'sine', volume: 0.04 }); // trblietka
    });
    // záverečný akord
    [523.25, 659.25, 783.99, 1046.5].forEach((f) => this.tone(f, t + 0.42, 0.9, { type: 'triangle', volume: 0.07, attack: 0.02 }));
    // cinknutie mince
    this.tone(1975.5, t + 0.42, 0.5, { type: 'sine', volume: 0.08 });
    this.tone(2637, t + 0.5, 0.6, { type: 'sine', volume: 0.06 });
  }

  /** Prehra: dva klesajúce tóny, nie príliš smutné. */
  lose() {
    if (!this.ready) return;
    const t = this.ctx.currentTime + 0.05;
    this.tone(392, t, 0.28, { type: 'triangle', volume: 0.14, slideTo: 370 });
    this.tone(311.13, t + 0.26, 0.55, { type: 'triangle', volume: 0.13, slideTo: 277.18 });
  }
}

export const sound = new ScratchSound();

// Na mobiloch (iOS Safari, Chrome Android) dotyk – pointerdown – nie je „aktivácia
// používateľa“, takže AudioContext sa pri ňom nespustí. Zvuk preto odomkneme pri
// prvom pustení prsta, kliknutí alebo klávese kdekoľvek na stránke.
const unlockOnGesture = () => sound.unlock();
['pointerup', 'touchend', 'click', 'keydown'].forEach((type) => {
  window.addEventListener(type, unlockOnGesture, { passive: true, capture: true });
});
