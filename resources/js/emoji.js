import map from './emoji-map.json';
import { escapeHtml } from './ui';

/**
 * Emoji ako 3D obrázky (Microsoft Fluent Emoji, MIT) – vyzerajú rovnako
 * na Windows, macOS, Androide aj iOS. Emoji, ktoré v sade nie sú
 * (vlastné zadané), sa zobrazia ako systémové emoji.
 */
const normalize = (emoji) => String(emoji ?? '').trim();

export function emojiSrc(emoji) {
  const e = normalize(emoji);
  const file = map[e] ?? map[e.replace(/️/g, '')] ?? map[`${e}️`];
  return file ? `/emoji/${file}` : null;
}

/** HTML pre emoji – obrázok alebo text. */
export function emojiHtml(emoji, className = '') {
  const e = normalize(emoji);
  const src = emojiSrc(e);
  return src
    ? `<img class="emoji ${className}" src="${src}" alt="${escapeHtml(e)}" draggable="false" loading="lazy">`
    : `<span class="emoji emoji--native ${className}">${escapeHtml(e)}</span>`;
}

/** Nahradí všetky [data-emoji] elementy v koreni obrázkami. */
export function hydrateEmoji(root = document) {
  root.querySelectorAll('[data-emoji]:not([data-emoji-ready])').forEach((el) => {
    el.innerHTML = emojiHtml(el.dataset.emoji);
    el.dataset.emojiReady = '';
  });
}

/** Prednačíta obrázky (napr. symboly žrebu pred zobrazením). */
export function preloadEmoji(list) {
  return Promise.all(list.map((e) => new Promise((resolve) => {
    const src = emojiSrc(e);
    if (!src) return resolve();
    const img = new Image();
    img.onload = img.onerror = resolve;
    img.src = src;
  })));
}
