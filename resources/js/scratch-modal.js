import { api } from './api';
import { emojiHtml, preloadEmoji } from './emoji';
import { ScratchCard } from './scratch-card';
import { sound } from './sound';
import { escapeHtml, formatEur, icon } from './ui';

const CONFETTI_COLORS = ['#f5005e', '#ff4f8f', '#7c3aed', '#ff9d00', '#ffffff', '#08a66c'];
const HINT_DEFAULT = 'Podrž a zotieraj striebornú plochu';

/**
 * Pop-up so žrebom: zobrazí žreb (nový alebo rozotretý), nechá ho zotrieť
 * a ukáže výsledok s kupónom.
 */
export class ScratchModal {
  constructor(root, { onRevealed, onProgress } = {}) {
    this.root = root;
    this.dialog = root.querySelector('.scratch-dialog');
    this.ticketEl = root.querySelector('[data-ticket]');
    this.cells = [...root.querySelectorAll('.ticket__cell')];
    this.rings = [...root.querySelectorAll('.ticket__ring')];
    this.canvas = root.querySelector('[data-scratch-canvas]');
    this.loading = root.querySelector('[data-ticket-loading]');
    this.hint = root.querySelector('[data-hint]');
    this.hintText = root.querySelector('[data-hint-text]');
    this.dots = [...root.querySelectorAll('[data-dot]')];
    this.result = root.querySelector('[data-result]');
    this.number = root.querySelector('[data-ticket-number]');
    this.badge = root.querySelector('[data-ticket-badge]');
    this.confetti = root.querySelector('[data-confetti]');
    this.muteButton = root.querySelector('[data-action="mute"]');
    this.minOrder = Number(root.dataset.minOrder || 50);
    this.onRevealed = onRevealed;
    this.onProgress = onProgress;
    this.card = null;
    this.ticket = null;
    this.revealed = [];
    this.syncMute();

    root.addEventListener('click', (event) => {
      if (event.target.closest('[data-close]')) this.close();
      if (event.target.closest('[data-action="reveal-all"]')) this.card?.revealAll();
      const copy = event.target.closest('[data-action="copy"]');
      if (copy) this.copyCoupon(copy);
      if (event.target.closest('[data-action="mute"]')) {
        sound.unlock();
        sound.setMuted(!sound.muted);
        this.syncMute();
      }
    });

    root.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') this.close();
      if (event.key === 'Tab') this.trapFocus(event);
    });
  }

  syncMute() {
    if (!this.muteButton) return;
    this.muteButton.setAttribute('aria-pressed', String(sound.muted));
    this.muteButton.setAttribute('aria-label', sound.muted ? 'Zapnúť zvuk' : 'Stlmiť zvuk');
    this.muteButton.querySelector('use').setAttribute('href', sound.muted ? '#i-volume-off' : '#i-volume');
  }

  get isOpen() {
    return !this.root.hidden;
  }

  /**
   * @param {{ ticket?: object, load?: () => Promise<object>, onLoadError?: (error: Error) => boolean }} source
   */
  async open({ ticket, load, onLoadError } = {}) {
    sound.unlock(); // open() sa volá z kliknutia – prehliadač povolí zvuk
    this.previousFocus = document.activeElement;
    this.reset();
    this.root.hidden = false;
    this.root.classList.remove('is-closing');
    document.body.classList.add('has-modal');
    this.dialog.focus();

    try {
      const [data] = await Promise.all([
        ticket ? Promise.resolve(ticket) : load(),
        document.fonts?.ready,
        new Promise((resolve) => setTimeout(resolve, ticket ? 150 : 450)), // krátka animácia „miešania“
      ]);
      await preloadEmoji(data.symbols);
      if (!this.isOpen) return;
      this.showTicket(data);
    } catch (error) {
      if (onLoadError?.(error)) {
        this.close({ immediate: true });
        return;
      }
      this.showError(error.message);
    }
  }

  close({ immediate = false } = {}) {
    if (!this.isOpen || this.root.classList.contains('is-closing')) return;
    sound.stopScratch();
    this.card?.destroy();
    this.card = null;

    const finish = () => {
      this.root.hidden = true;
      this.root.classList.remove('is-closing');
      document.body.classList.remove('has-modal');
      this.previousFocus?.focus?.();
    };

    if (immediate) return finish();
    this.root.classList.add('is-closing');
    setTimeout(finish, 200);
  }

  reset() {
    this.card?.destroy();
    this.card = null;
    this.ticket = null;
    this.revealed = [];
    this.ticketEl.classList.remove('is-win', 'is-lost');
    this.cells.forEach((cell) => {
      cell.classList.remove('is-popped');
      cell.querySelector('.ticket__emoji').innerHTML = '';
    });
    this.rings.forEach((ring) => ring.classList.remove('is-teasing'));
    this.canvas.classList.remove('is-done');
    this.canvas.hidden = true;
    this.loading.hidden = false;
    this.hint.hidden = false;
    this.hintText.textContent = HINT_DEFAULT;
    this.dots.forEach((dot) => dot.classList.remove('is-on'));
    this.result.hidden = true;
    this.result.innerHTML = '';
    this.confetti.innerHTML = '';
    this.number.textContent = 'č. ––––';
    this.badge.hidden = true;
  }

  showTicket(ticket) {
    this.ticket = ticket;
    this.number.textContent = `č. ${ticket.number}`;
    this.badge.hidden = !ticket.is_preview;

    ticket.symbols.forEach((symbol, index) => {
      this.cells[index].querySelector('.ticket__emoji').innerHTML = emojiHtml(symbol);
    });
    this.loading.hidden = true;

    // Žreb je už zotretý – iba ukážeme výsledok (bez zvukov a konfiet).
    if (ticket.result) {
      this.dots.forEach((dot) => dot.classList.add('is-on'));
      this.showResult(ticket.result, { celebrate: false });
      return;
    }

    this.revealed = [...(ticket.revealed_cells ?? [])];
    this.revealed.forEach((i) => this.dots[i]?.classList.add('is-on'));
    if (this.revealed.length) this.hintText.textContent = 'Pokračuj – zostáva odkryť ' + this.remainingText();

    this.canvas.hidden = false;
    this.card = new ScratchCard(this.canvas, this.cells, {
      initialRevealed: this.revealed,
      onScratchStart: () => sound.unlock(),
      onScratch: (intensity) => sound.scratch(intensity),
      onCellReveal: (index) => this.cellRevealed(index),
      onComplete: () => {
        sound.reveal();
        this.reveal();
      },
    });
    this.updateTease({ silent: true });
  }

  remainingText() {
    const left = 3 - this.revealed.length;
    return left === 1 ? '1 políčko' : `${left} políčka`;
  }

  cellRevealed(index) {
    if (this.revealed.includes(index)) return;
    this.revealed.push(index);

    this.cells[index].classList.add('is-popped');
    this.rings[index]?.classList.remove('is-teasing');
    this.dots[index]?.classList.add('is-on');
    sound.pop(this.revealed.length - 1);

    // zapamätáme si postup na serveri (aby sa dalo pokračovať po zatvorení)
    api(this.ticket.progress_url, { method: 'POST', body: { cells: [index] } }).catch(() => {});
    this.onProgress?.(this.ticket, [...this.revealed]);

    if (this.revealed.length < 3) {
      this.hintText.textContent = `Super! Zostáva odkryť ${this.remainingText()}`;
    }
    this.updateTease();
  }

  /** Dve odkryté rovnaké emoji → zvýrazníme tretie políčko („ešte jedno…“). */
  updateTease({ silent = false } = {}) {
    this.rings.forEach((ring) => ring.classList.remove('is-teasing'));
    if (this.revealed.length !== 2) return;

    const [a, b] = this.revealed;
    if (this.ticket.symbols[a] !== this.ticket.symbols[b]) return;

    const last = [0, 1, 2].find((i) => !this.revealed.includes(i));
    this.rings[last]?.classList.add('is-teasing');
    this.hintText.textContent = 'Dve rovnaké! Bude aj tretie?';
    if (!silent) sound.tease();
  }

  async reveal() {
    const ticket = this.ticket;
    if (!ticket) return;
    this.rings.forEach((ring) => ring.classList.remove('is-teasing'));

    try {
      const [{ result }] = await Promise.all([
        api(ticket.reveal_url, { method: 'POST' }),
        new Promise((resolve) => setTimeout(resolve, 500)), // nech dobehne animácia zotretia
      ]);
      if (!this.isOpen || this.ticket !== ticket) return;
      ticket.result = result;
      this.showResult(result);
      this.onRevealed?.(result, ticket);
    } catch (error) {
      this.showError(error.message);
    }
  }

  showResult(result, { celebrate = true } = {}) {
    this.canvas.hidden = true;
    this.hint.hidden = true;
    this.ticketEl.classList.add(result.won ? 'is-win' : 'is-lost');
    this.result.className = `scratch-result scratch-result--${result.won ? 'won' : 'lost'}`;
    this.result.innerHTML = result.won ? this.winHtml(result) : this.lostHtml();
    this.result.hidden = false;

    if (celebrate) {
      result.won ? sound.win() : sound.lose();
      if (result.won) {
        this.burstConfetti();
        navigator.vibrate?.(60);
      }
      this.result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    this.result.querySelector('[data-action="copy"], [data-close]')?.focus({ preventScroll: true });
  }

  winHtml(result) {
    const headline = result.type === 'discount'
      ? `Vyhrávaš zľavu <span>${escapeHtml(formatEur(result.value))}</span>`
      : `Vyhrávaš <span>${escapeHtml(result.name)}</span>`;
    const detail = result.type === 'discount'
      ? 'Zľavu uplatníš pri ďalšej objednávke – stačí zadať kupón v košíku.'
      : 'Darček pribalíme k tvojej ďalšej objednávke – stačí zadať kupón v košíku.';

    let note = '';
    if (result.is_preview) {
      note = `<p class="scratch-result__note">${icon('alert')} Testovací žreb z administrácie – kupón sa v pokladni nedá uplatniť.</p>`;
    } else if (result.coupon_used) {
      note = `<p class="scratch-result__note">${icon('check')} Tento kupón je už uplatnený.</p>`;
    }

    const actions = result.apply_url
      ? `<div class="scratch-result__actions">
           <a class="btn btn--primary btn--block" href="${escapeHtml(result.apply_url)}">${icon('cart')} Uplatniť v ďalšej objednávke</a>
           <button type="button" class="btn btn--glass btn--block" data-close>Teraz nie</button>
         </div>`
      : '<button type="button" class="btn btn--primary btn--block" data-close>Pokračovať v nákupe</button>';

    return `
      <span class="scratch-result__badge">${emojiHtml(result.emoji, 'emoji--xs')} Tri rovnaké – výhra!</span>
      <h3>${headline}</h3>
      <p>${detail}</p>
      <div class="coupon${result.coupon_used ? ' coupon--used' : ''}">
        <div>
          <span class="coupon__label">Tvoj kupón</span>
          <code class="coupon__code" data-coupon>${escapeHtml(result.coupon_code)}</code>
          <span class="coupon__meta">Jednorazový · platí do ${escapeHtml(result.expires_at_human)} · nedá sa kombinovať s inými zľavami</span>
        </div>
        <button type="button" class="coupon__copy" data-action="copy">${icon('copy')}<span>Kopírovať</span></button>
      </div>
      ${note}
      ${actions}`;
  }

  lostHtml() {
    return `
      <span class="scratch-result__badge">Tentokrát bez výhry</span>
      <h3>Nevyšlo to, ale nevzdávaj to!</h3>
      <p>Pri ďalšej objednávke nad ${escapeHtml(formatEur(this.minOrder))} dostaneš nový žreb a ďalšiu šancu vyhrať.</p>
      <button type="button" class="btn btn--primary btn--block" data-close>Pokračovať v nákupe</button>`;
  }

  showError(message) {
    this.loading.hidden = true;
    this.canvas.hidden = true;
    this.hint.hidden = true;
    this.result.className = 'scratch-result scratch-result--lost';
    this.result.innerHTML = `
      <span class="scratch-result__badge">${icon('alert')} Chyba</span>
      <p style="margin-top:10px">${escapeHtml(message)}</p>
      <button type="button" class="btn btn--primary btn--block" data-close>Zavrieť</button>`;
    this.result.hidden = false;
  }

  async copyCoupon(button) {
    const codeEl = this.result.querySelector('[data-coupon]');
    const code = codeEl?.textContent ?? '';
    try {
      await navigator.clipboard.writeText(code);
    } catch {
      // fallback pre staršie prehliadače / http bez clipboard API
      const range = document.createRange();
      range.selectNodeContents(codeEl);
      getSelection().removeAllRanges();
      getSelection().addRange(range);
      document.execCommand?.('copy');
    }
    button.classList.add('is-copied');
    button.innerHTML = `${icon('check')}<span>Skopírované</span>`;
    setTimeout(() => {
      button.classList.remove('is-copied');
      button.innerHTML = `${icon('copy')}<span>Kopírovať</span>`;
    }, 2200);
  }

  burstConfetti() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const fragment = document.createDocumentFragment();
    for (let i = 0; i < 90; i++) {
      const piece = document.createElement('i');
      piece.className = 'confetti';
      piece.style.left = `${Math.random() * 100}%`;
      piece.style.background = CONFETTI_COLORS[i % CONFETTI_COLORS.length];
      piece.style.animationDelay = `${Math.random() * 0.35}s`;
      piece.style.setProperty('--d', `${1.8 + Math.random() * 1.6}s`);
      piece.style.setProperty('--x', `${(Math.random() - 0.5) * 220}px`);
      piece.style.setProperty('--r', `${(Math.random() - 0.5) * 1440}deg`);
      if (i % 3 === 0) { piece.style.width = '7px'; piece.style.height = '7px'; piece.style.borderRadius = '50%'; }
      fragment.append(piece);
    }
    this.confetti.append(fragment);
    setTimeout(() => { this.confetti.innerHTML = ''; }, 4200);
  }

  trapFocus(event) {
    const focusable = [...this.dialog.querySelectorAll('button:not([disabled]), [href], [tabindex]:not([tabindex="-1"])')]
      .filter((el) => el.offsetParent !== null);
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable.at(-1);
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
  }
}
