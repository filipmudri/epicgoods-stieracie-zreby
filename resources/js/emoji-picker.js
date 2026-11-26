import { emojiHtml } from './emoji';
import { escapeHtml } from './ui';

const GROUPS = [
  { label: 'Ovocie a jedlo', items: ['🍋', '🍓', '🍒', '🍉', '🍇', '🍍', '🥝', '🍑', '🍌', '🍎', '🥥', '🫐', '🍕', '🍔', '🍟', '🌮'] },
  { label: 'Sladkosti a nápoje', items: ['🍭', '🍬', '🍫', '🍩', '🍪', '🧁', '🍰', '🍦', '🍿', '🥤', '🧃', '🧋', '☕', '🍹', '🥨', '🎂'] },
  { label: 'Symboly', items: ['🎁', '💎', '⭐', '🔥', '⚡', '💰', '🍀', '👑', '🚀', '🛸', '🎉', '🎈', '💜', '❤️', '🫧', '🙈'] },
];

let open = null;

function close() {
  if (!open) return;
  open.el.remove();
  open.anchor.setAttribute('aria-expanded', 'false');
  document.removeEventListener('pointerdown', onOutside, true);
  document.removeEventListener('keydown', onKey, true);
  open = null;
}

function onOutside(event) {
  if (open && !open.el.contains(event.target) && !open.anchor.contains(event.target)) close();
}

function onKey(event) {
  if (event.key === 'Escape') {
    const anchor = open?.anchor;
    close();
    anchor?.focus();
  }
}

/**
 * Otvorí výber emoji pri tlačidle.
 * @param {HTMLElement} anchor
 * @param {{ current: string, taken: string[], onSelect: (emoji: string) => void }} options
 */
export function openEmojiPicker(anchor, { current, taken, onSelect }) {
  if (open?.anchor === anchor) return close();
  close();

  const el = document.createElement('div');
  el.className = 'emoji-picker';
  el.setAttribute('role', 'dialog');
  el.setAttribute('aria-label', 'Vyber emoji');

  el.innerHTML = GROUPS.map((group) => `
    <p class="emoji-picker__group">${group.label}</p>
    <div class="emoji-picker__grid">
      ${group.items.map((emoji) => {
        const isCurrent = emoji === current;
        const isTaken = !isCurrent && taken.includes(emoji);
        return `<button type="button" data-pick="${emoji}" aria-label="${emoji}" aria-pressed="${isCurrent}" ${isTaken ? 'disabled title="Už použité pri inej výhre"' : ''}>${emojiHtml(emoji)}</button>`;
      }).join('')}
    </div>`).join('') + `
    <form class="emoji-picker__custom">
      <input type="text" placeholder="Vlastné emoji (napr. 🦄)" aria-label="Vlastné emoji" value="${escapeHtml(GROUPS.some((g) => g.items.includes(current)) ? '' : current)}">
      <button type="submit" class="btn btn--primary">Použiť</button>
    </form>`;

  document.body.append(el);

  const rect = anchor.getBoundingClientRect();
  const left = Math.min(rect.left + window.scrollX, window.scrollX + document.documentElement.clientWidth - el.offsetWidth - 12);
  el.style.left = `${Math.max(12, left)}px`;
  el.style.top = `${rect.bottom + window.scrollY + 6}px`;

  el.addEventListener('click', (event) => {
    const button = event.target.closest('[data-pick]');
    if (!button || button.disabled) return;
    onSelect(button.dataset.pick);
    close();
    anchor.focus();
  });

  el.querySelector('form').addEventListener('submit', (event) => {
    event.preventDefault();
    const value = el.querySelector('input').value.trim();
    if (!value) return;
    // Použijeme iba prvý grafém (prvé emoji), zvyšok ignorujeme.
    const first = typeof Intl.Segmenter === 'function'
      ? [...new Intl.Segmenter('sk', { granularity: 'grapheme' }).segment(value)][0].segment
      : [...value][0];
    onSelect(first);
    close();
    anchor.focus();
  });

  anchor.setAttribute('aria-expanded', 'true');
  open = { el, anchor };
  setTimeout(() => {
    document.addEventListener('pointerdown', onOutside, true);
    document.addEventListener('keydown', onKey, true);
  });
  el.querySelector('[aria-pressed="true"], [data-pick]:not([disabled])')?.focus();
}
