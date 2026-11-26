export const escapeHtml = (value) =>
  String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

export const icon = (name) => `<svg class="i" aria-hidden="true"><use href="#i-${name}"/></svg>`;

/** 32.5 => „32,5“ (slovenský formát) */
export const formatNumber = (value, maxDecimals = 2) =>
  new Intl.NumberFormat('sk-SK', { maximumFractionDigits: maxDecimals }).format(Number(value) || 0);

export const formatEur = (value) =>
  new Intl.NumberFormat('sk-SK', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2, minimumFractionDigits: Number.isInteger(Number(value)) ? 0 : 2 }).format(value);

let toastTimer;

export function toast(message, { error = false } = {}) {
  const el = document.querySelector('[data-toast]');
  if (!el) return;

  el.className = `toast${error ? ' toast--error' : ''}`;
  el.innerHTML = `${icon(error ? 'alert' : 'check')}<span>${escapeHtml(message)}</span>`;
  el.hidden = false;

  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { el.hidden = true; }, 3200);
}

/** Pole sa normalizuje na číslo (podporuje aj desatinnú čiarku). */
export const toNumber = (value) => {
  if (value === '' || value === null || value === undefined) return null;
  const n = Number(String(value).replace(',', '.'));
  return Number.isFinite(n) ? n : null;
};
